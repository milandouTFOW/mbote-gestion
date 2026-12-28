<?php
/**
 * Module 5 — Ventes : caisse multi-produits, historique, reçu, annulation, export.
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Paginator;
use App\Models\Client;
use App\Models\Produit;
use App\Models\Utilisateur;
use App\Models\Vente;
use DomainException;

final class VenteController extends Controller
{
    /** Écran de caisse (POS) avec les produits en photos. */
    public function index(): void
    {
        $user = $this->requireLogin();
        $produits = Produit::pourCaisse();
        $categories = [];
        foreach ($produits as $p) {
            $categories[$p['categorie_nom']] = true;
        }
        $categories = array_keys($categories);
        sort($categories);

        $this->view('ventes/index', [
            'title'      => 'Ventes · Caisse',
            'active'     => 'ventes',
            'user'       => $user,
            'produits'   => $produits,
            'categories' => $categories,
            'clients'    => Client::allWithDebt(['tri' => 'nom'], 500, 0),
        ]);
    }

    /** Enregistre une vente (POST). */
    public function store(): void
    {
        $user = $this->requireLogin();
        $this->requirePost('ventes');

        try {
            $mode = $this->input('mode');
            $clientId = $this->intInput('client_id') ?: null;
            $acompte = $this->intInput('acompte');
            $items = json_decode((string) ($_POST['items'] ?? '[]'), true);
            if (!is_array($items)) {
                throw new DomainException('Le panier envoyé est invalide.');
            }
            $res = Vente::creer((int) $user['id'], $mode, $clientId, $acompte, $items);
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
            $this->redirect('ventes');
        }

        $message = "Vente {$res['numero']} enregistrée avec succès · total " . fcfa($res['total']) . '. Stock mis à jour.';
        if ($res['reste'] > 0) {
            $message .= ' Reste à crédit : ' . fcfa($res['reste']) . '.';
        }
        Flash::success($message);
        $this->redirect('ventes', 'show', ['id' => $res['id'], 'nouveau' => 1]);
    }

    /** Historique des ventes avec filtres (date, vendeur, client, mode, statut). */
    public function historique(): void
    {
        $user = $this->requireLogin();
        $forceVendeur = $user['role'] === 'vendeur' ? (int) $user['id'] : null;

        $filtres = [
            'q'          => $this->input('q'),
            'date_debut' => $this->input('date_debut'),
            'date_fin'   => $this->input('date_fin'),
            'vendeur_id' => $this->intInput('vendeur_id', 0, true),
            'client_id'  => $this->intInput('client_id', 0, true),
            'mode'       => $this->input('mode'),
            'statut'     => $this->input('statut'),
        ];
        $total = Vente::countHistorique($filtres, $forceVendeur);
        $pag = new Paginator($total, 12, $this->intInput('p', 1, true));
        $ventes = Vente::historique($filtres, $pag->parPage, $pag->offset, $forceVendeur);

        $this->view('ventes/historique', [
            'title'     => 'Historique des ventes',
            'active'    => 'ventes',
            'user'      => $user,
            'ventes'    => $ventes,
            'pag'       => $pag,
            'filtres'   => $filtres,
            'vendeurs'  => $forceVendeur === null ? Utilisateur::all() : [],
            'clients'   => Client::allSimple(),
            'forceOwn'  => $forceVendeur !== null,
        ]);
    }

    /** Détail d'une vente (ticket + actions). */
    public function show(): void
    {
        $user = $this->requireLogin();
        $id = $this->intInput('id', 0, true);
        $vente = Vente::find($id);
        if (!$vente) {
            Flash::error('Vente introuvable.');
            $this->redirect('ventes', 'historique');
        }
        if ($user['role'] === 'vendeur' && (int) $vente['utilisateur_id'] !== (int) $user['id']) {
            Flash::error("Vous ne pouvez consulter que les ventes que vous avez enregistrées.");
            $this->redirect('ventes', 'historique');
        }

        $this->view('ventes/show', [
            'title'          => 'Vente ' . $vente['numero'],
            'active'         => 'ventes',
            'user'           => $user,
            'vente'          => $vente,
            'lignes'         => Vente::lignes($id),
            'remboursements' => Vente::remboursements($id),
            'nouveau'        => $this->intInput('nouveau', 0, true) === 1,
        ]);
    }

    /** Reçu imprimable (ticket 80 mm). */
    public function recu(): void
    {
        $user = $this->requireLogin();
        $id = $this->intInput('id', 0, true);
        $vente = Vente::find($id);
        if (!$vente) {
            Flash::error('Vente introuvable.');
            $this->redirect('ventes', 'historique');
        }
        if ($user['role'] === 'vendeur' && (int) $vente['utilisateur_id'] !== (int) $user['id']) {
            Flash::error('Accès refusé à ce reçu.');
            $this->redirect('ventes', 'historique');
        }
        $this->view('ventes/recu', [
            'title'  => 'Reçu ' . $vente['numero'],
            'vente'  => $vente,
            'lignes' => Vente::lignes($id),
        ], 'print');
    }

    /** Annulation d'une vente (Administrateur uniquement, motif obligatoire — RG11). */
    public function annuler(): void
    {
        $user = $this->requireRole(['administrateur']);
        $this->requirePost('ventes');
        $id = $this->intInput('id');
        try {
            $numero = Vente::annuler($id, $this->input('motif'), (int) $user['id']);
            Flash::success("Vente {$numero} annulée. Le stock a été restitué et l'opération est tracée dans le journal.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('ventes', 'show', ['id' => $id]);
    }

    /** Export CSV (compatible Excel) de l'historique filtré — bonus. */
    public function export(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $filtres = [
            'q'          => $this->input('q'),
            'date_debut' => $this->input('date_debut'),
            'date_fin'   => $this->input('date_fin'),
            'vendeur_id' => $this->intInput('vendeur_id', 0, true),
            'client_id'  => $this->intInput('client_id', 0, true),
            'mode'       => $this->input('mode'),
            'statut'     => $this->input('statut'),
        ];
        $ventes = Vente::historique($filtres, 100000, 0);

        Audit::log('export', 'ventes', null, 'Export CSV de ' . count($ventes) . ' vente(s)');

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="ventes_mbote_' . date('Y-m-d_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 pour Excel
        fputcsv($out, ['Numero', 'Date', 'Client', 'Vendeur', 'Mode', 'Statut', 'Montant total (FCFA)', 'Acompte (FCFA)', 'Rembourse (FCFA)', 'Reste (FCFA)'], ';');
        foreach ($ventes as $v) {
            $reste = $v['mode'] === 'credit' && $v['statut'] !== 'annulee'
                ? max(0, (int) $v['montant_total'] - (int) $v['acompte'] - (int) $v['total_rembourse']) : 0;
            fputcsv($out, [
                $v['numero'],
                date('d/m/Y H:i', strtotime((string) $v['date_vente'])),
                $v['client_nom'] ?? 'Client comptant',
                $v['vendeur_nom'],
                mode_label((string) $v['mode']),
                match ($v['statut']) { 'annulee' => 'Annulée', 'soldee' => 'Soldée', default => $v['mode'] === 'credit' ? 'Crédit en cours' : 'Validée' },
                (int) $v['montant_total'],
                (int) $v['acompte'],
                (int) $v['total_rembourse'],
                $reste,
            ], ';');
        }
        fclose($out);
        exit;
    }
}
