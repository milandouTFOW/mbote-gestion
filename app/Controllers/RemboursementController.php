<?php
/**
 * Module 7 — Remboursements des ventes à crédit (partiel / complet).
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Paginator;
use App\Models\Remboursement;
use App\Models\Vente;
use DomainException;

final class RemboursementController extends Controller
{
    public function index(): void
    {
        $user = $this->requireLogin();

        // Vente à crédit sélectionnée (celle du paramètre vente_id, sinon la première de la liste)
        $filtreCredits = ['q' => $this->input('q_credit')];
        $credits = Vente::creditsEnCours($filtreCredits, 12, 0);
        $venteId = $this->intInput('vente_id', 0, true);
        $selection = null;
        if ($venteId > 0) {
            foreach (Vente::creditsEnCours(['client_id' => null], 500, 0) as $c) {
                if ((int) $c['id'] === $venteId) {
                    $selection = $c;
                    break;
                }
            }
            if (!$selection) {
                $v = Vente::find($venteId);
                if ($v && $v['mode'] === 'credit' && $v['statut'] !== 'annulee' && (int) $v['reste'] > 0) {
                    $selection = [
                        'id' => $v['id'], 'numero' => $v['numero'], 'client_id' => $v['client_id'], 'client_nom' => $v['client_nom'],
                        'client_telephone' => $v['client_telephone'], 'client_quartier' => $v['client_quartier'], 'plafond_credit' => $v['plafond_credit'],
                        'montant_total' => $v['montant_total'], 'acompte' => $v['acompte'], 'total_rembourse' => $v['total_rembourse'],
                        'reste' => $v['reste'], 'date_vente' => $v['date_vente'],
                    ];
                }
            }
        }
        if (!$selection && $credits) {
            $selection = $credits[0];
        }

        $filtres = [
            'q'          => $this->input('q'),
            'statut'     => $this->input('statut'),
            'date_debut' => $this->input('date_debut'),
            'date_fin'   => $this->input('date_fin'),
        ];
        $total = Remboursement::countHistorique($filtres);
        $pag = new Paginator($total, 8, $this->intInput('p', 1, true));
        $remboursements = Remboursement::historique($filtres, $pag->parPage, $pag->offset);

        $this->view('remboursements/index', [
            'title'          => 'Remboursements',
            'active'         => 'remboursements',
            'user'           => $user,
            'credits'        => $credits,
            'selection'      => $selection,
            'remboursements' => $remboursements,
            'pag'            => $pag,
            'filtres'        => $filtres,
            'qCredit'        => $filtreCredits['q'],
        ]);
    }

    /** Enregistre un remboursement (POST). */
    public function store(): void
    {
        $user = $this->requireLogin();
        $this->requirePost('remboursements');
        $venteId = $this->intInput('vente_id');
        try {
            $res = Remboursement::creer($venteId, $this->intInput('montant'), $this->input('mode'), (int) $user['id']);
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
            $this->redirect('remboursements', 'index', $venteId ? ['vente_id' => $venteId] : []);
        }
        Flash::success(
            "Remboursement {$res['numero']} enregistré sur la vente {$res['vente_numero']}."
            . ($res['soldee'] ? ' La vente est désormais SOLDÉE.' : ' Reste dû : ' . fcfa($res['reste_apres']) . '.')
        );
        $this->redirect('remboursements', 'recu', ['id' => $res['id']]);
    }

    /** Reçu de remboursement imprimable. */
    public function recu(): void
    {
        $this->requireLogin();
        $id = $this->intInput('id', 0, true);
        $r = Remboursement::find($id);
        if (!$r) {
            Flash::error('Remboursement introuvable.');
            $this->redirect('remboursements');
        }
        $this->view('remboursements/recu', [
            'title' => 'Reçu ' . $r['numero'],
            'r'     => $r,
        ], 'print');
    }

    /** Annulation d'un remboursement (Administrateur, motif obligatoire — RG11). */
    public function annuler(): void
    {
        $user = $this->requireRole(['administrateur']);
        $this->requirePost('remboursements');
        $id = $this->intInput('id');
        $venteId = $this->intInput('vente_id');
        try {
            $res = Remboursement::annuler($id, $this->input('motif'), (int) $user['id']);
            Flash::success("Remboursement {$res['numero']} annulé. La créance de la vente {$res['vente_numero']} redevient due.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('remboursements', 'index', $venteId ? ['vente_id' => $venteId] : []);
    }
}
