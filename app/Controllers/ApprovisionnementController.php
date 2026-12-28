<?php
/**
 * Module 3 — Approvisionnements (entrées de stock multi-produits).
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Paginator;
use App\Models\Approvisionnement;
use App\Models\Fournisseur;
use App\Models\Produit;
use DomainException;

final class ApprovisionnementController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $filtres = [
            'q'              => $this->input('q'),
            'fournisseur_id' => $this->intInput('fournisseur_id', 0, true),
            'statut'         => $this->input('statut'),
            'date_debut'     => $this->input('date_debut'),
            'date_fin'       => $this->input('date_fin'),
        ];
        $total = Approvisionnement::count($filtres);
        $pag = new Paginator($total, 10, $this->intInput('p', 1, true));
        $appros = Approvisionnement::all($filtres, $pag->parPage, $pag->offset);

        $this->view('approvisionnements/index', [
            'title'        => 'Approvisionnements',
            'active'       => 'approvisionnements',
            'appros'       => $appros,
            'pag'          => $pag,
            'filtres'      => $filtres,
            'fournisseurs' => Fournisseur::all(),
        ]);
    }

    public function create(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->view('approvisionnements/form', [
            'title'        => 'Nouvel approvisionnement',
            'active'       => 'approvisionnements',
            'fournisseurs' => Fournisseur::all(),
            'produits'     => Produit::all(['actif' => 1], 1000, 0),
        ]);
    }

    public function store(): void
    {
        $user = $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('approvisionnements');

        $fournisseurId = $this->intInput('fournisseur_id');
        $pids = $_POST['produit_id'] ?? [];
        $qtes = $_POST['quantite'] ?? [];
        $prix = $_POST['prix_achat_unitaire'] ?? [];
        $lignes = [];
        if (is_array($pids)) {
            foreach ($pids as $i => $pid) {
                if ((int) $pid <= 0) {
                    continue; // ligne vide ignorée
                }
                $lignes[] = [
                    'produit_id'           => (int) $pid,
                    'quantite'             => (int) ($qtes[$i] ?? 0),
                    'prix_achat_unitaire'  => (int) ($prix[$i] ?? 0),
                ];
            }
        }

        try {
            $res = Approvisionnement::creer($fournisseurId, $lignes, (int) $user['id']);
            Flash::success("Approvisionnement {$res['numero']} enregistré · total " . fcfa($res['total']) . '. Le stock et les prix d\'achat ont été mis à jour.');
            $this->redirect('approvisionnements', 'show', ['id' => $res['id']]);
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
            $this->back('approvisionnements', 'create');
        }
    }

    public function show(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $id = $this->intInput('id', 0, true);
        $appro = Approvisionnement::find($id);
        if (!$appro) {
            Flash::error('Approvisionnement introuvable.');
            $this->redirect('approvisionnements');
        }
        $this->view('approvisionnements/show', [
            'title'  => 'Approvisionnement ' . $appro['numero'],
            'active' => 'approvisionnements',
            'appro'  => $appro,
            'lignes' => Approvisionnement::lignes($id),
        ]);
    }

    /** Annulation (Administrateur uniquement, motif obligatoire — RG11). */
    public function annuler(): void
    {
        $user = $this->requireRole(['administrateur']);
        $this->requirePost('approvisionnements');
        $id = $this->intInput('id');
        try {
            $numero = Approvisionnement::annuler($id, $this->input('motif'), (int) $user['id']);
            Flash::success("Approvisionnement {$numero} annulé. Le stock a été corrigé et l'opération est tracée.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('approvisionnements', 'show', ['id' => $id]);
    }
}
