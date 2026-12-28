<?php
/**
 * Module 8 — Dépenses (charges), filtres période et catégorie.
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Paginator;
use App\Models\Depense;
use DomainException;

final class DepenseController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $debut = $this->input('date_debut') ?: date('Y-m-01');
        $fin = $this->input('date_fin') ?: date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $debut) || strtotime($debut) === false) {
            $debut = date('Y-m-01');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fin) || strtotime($fin) === false) {
            $fin = date('Y-m-d');
        }
        if ($debut > $fin) {
            [$debut, $fin] = [$fin, $debut];
        }
        $filtres = [
            'q'          => $this->input('q'),
            'categorie'  => $this->input('categorie'),
            'date_debut' => $debut,
            'date_fin'   => $fin,
        ];
        $total = Depense::count($filtres);
        $pag = new Paginator($total, 10, $this->intInput('p', 1, true));
        $depenses = Depense::all($filtres, $pag->parPage, $pag->offset);

        $edit = null;
        $editId = $this->intInput('id', 0, true);
        if ($editId > 0) {
            $edit = Depense::find($editId);
        }

        $this->view('depenses/index', [
            'title'       => 'Dépenses',
            'active'      => 'depenses',
            'depenses'    => $depenses,
            'pag'         => $pag,
            'filtres'     => $filtres,
            'totalPeriode' => Depense::total($debut, $fin),
            'parCategorie' => Depense::parCategorie($debut, $fin),
            'categories'  => Depense::CATEGORIES,
            'edit'        => $edit,
        ]);
    }

    public function store(): void
    {
        $user = $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('depenses');
        try {
            Depense::creer($this->input('libelle'), $this->input('categorie'), $this->intInput('montant'), $this->input('date_depense'), (int) $user['id']);
            Flash::success('Dépense enregistrée. Le bénéfice net de la période en tient compte (RG10).');
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->back('depenses');
    }

    public function update(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('depenses');
        try {
            Depense::modifier($this->intInput('id'), $this->input('libelle'), $this->input('categorie'), $this->intInput('montant'), $this->input('date_depense'));
            Flash::success('Dépense mise à jour.');
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('depenses');
    }

    /** Suppression d'une dépense : réservée à l'administrateur (tracée dans le journal). */
    public function delete(): void
    {
        $this->requireRole(['administrateur']);
        $this->requirePost('depenses');
        try {
            Depense::supprimer($this->intInput('id'));
            Flash::success('Dépense supprimée.');
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->back('depenses');
    }
}
