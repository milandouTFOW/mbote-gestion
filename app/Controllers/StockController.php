<?php
/**
 * Module 4 — Stocks : consultation des mouvements (tous) et ajustements motivés (gérant / admin).
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Paginator;
use App\Models\Produit;
use App\Models\Stock;
use DomainException;

final class StockController extends Controller
{
    public function index(): void
    {
        $user = $this->requireLogin();
        $filtres = [
            'q'          => $this->input('q'),
            'produit_id' => $this->intInput('produit_id', 0, true),
            'type'       => $this->input('type'),
            'date_debut' => $this->input('date_debut'),
            'date_fin'   => $this->input('date_fin'),
        ];
        $total = Stock::countMouvements($filtres);
        $pag = new Paginator($total, 12, $this->intInput('p', 1, true));
        $mouvements = Stock::mouvements($filtres, $pag->parPage, $pag->offset);

        $this->view('stock/index', [
            'title'      => 'Mouvements de stock',
            'active'     => 'stock',
            'user'       => $user,
            'mouvements' => $mouvements,
            'pag'        => $pag,
            'filtres'    => $filtres,
            'stats'      => Produit::stats(),
            'alerte'     => Produit::enAlerte(8),
            'produits'   => Produit::all([], 1000, 0),
        ]);
    }

    /** Ajustement manuel du stock, toujours motivé (RG4). */
    public function ajuster(): void
    {
        $user = $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('stock');
        try {
            $res = Stock::ajuster($this->intInput('produit_id'), $this->intInput('nouvelle_quantite'), $this->input('motif'), (int) $user['id']);
            $ecart = $res['ecart'] > 0 ? '+' . $res['ecart'] : (string) $res['ecart'];
            Flash::success("Stock de « {$res['designation']} » ajusté : {$res['actuel']} → {$res['nouveau']} (écart {$ecart}). Mouvement tracé.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->back('stock');
    }
}
