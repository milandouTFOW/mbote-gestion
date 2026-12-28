<?php
/**
 * Journal des actions (Administrateur uniquement) — bonus historique des actions utilisateurs.
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Paginator;
use App\Models\Journal;
use App\Models\Utilisateur;

final class JournalController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['administrateur']);
        $filtres = [
            'q'              => $this->input('q'),
            'utilisateur_id' => $this->intInput('utilisateur_id', 0, true),
            'entite'         => $this->input('entite'),
            'date_debut'     => $this->input('date_debut'),
            'date_fin'       => $this->input('date_fin'),
        ];
        $total = Journal::count($filtres);
        $pag = new Paginator($total, 15, $this->intInput('p', 1, true));
        $actions = Journal::all($filtres, $pag->parPage, $pag->offset);
        $entites = \App\Core\Database::pdo()->query('SELECT DISTINCT entite FROM journal_actions ORDER BY entite')->fetchAll(\PDO::FETCH_COLUMN);

        $this->view('journal/index', [
            'title'   => 'Journal des actions',
            'active'  => 'journal',
            'actions' => $actions,
            'pag'     => $pag,
            'filtres' => $filtres,
            'users'   => Utilisateur::all(),
            'entites' => $entites,
        ]);
    }
}
