<?php
/**
 * Module 2 — Catégories de produits.
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\Categorie;
use DomainException;

final class CategorieController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $edit = null;
        $editId = $this->intInput('id', 0, true);
        if ($editId > 0) {
            $edit = Categorie::find($editId);
        }
        $this->view('categories/index', [
            'title'      => 'Catégories de produits',
            'active'     => 'produits',
            'categories' => Categorie::all(),
            'edit'       => $edit,
        ]);
    }

    public function store(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('categories');
        try {
            $nom = $this->input('nom');
            $description = $this->input('description');
            $this->valider($nom, $description, null);
            $id = Categorie::create($nom, $description);
            Audit::log('creation', 'categories', $id, "Catégorie « {$nom} » créée.");
            Flash::success("Catégorie « {$nom} » créée.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('categories');
    }

    public function update(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('categories');
        $id = $this->intInput('id');
        try {
            if (!Categorie::find($id)) {
                throw new DomainException('Catégorie introuvable.');
            }
            $nom = $this->input('nom');
            $description = $this->input('description');
            $this->valider($nom, $description, $id);
            Categorie::update($id, $nom, $description);
            Audit::log('modification', 'categories', $id, "Catégorie « {$nom} » modifiée.");
            Flash::success("Catégorie « {$nom} » mise à jour.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('categories');
    }

    public function delete(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('categories');
        $id = $this->intInput('id');
        try {
            $cat = Categorie::find($id);
            if (!$cat) {
                throw new DomainException('Catégorie introuvable.');
            }
            Categorie::delete($id);
            Audit::log('suppression', 'categories', $id, "Catégorie « {$cat['nom']} » supprimée.");
            Flash::success("Catégorie « {$cat['nom']} » supprimée.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('categories');
    }

    private function valider(string $nom, string $description, ?int $exceptId): void
    {
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 60) {
            throw new DomainException('Le nom de la catégorie est obligatoire (2 à 60 caractères).');
        }
        if (Categorie::nomExists($nom, $exceptId)) {
            throw new DomainException("Une catégorie nommée « {$nom} » existe déjà.");
        }
        if (mb_strlen($description) > 255) {
            throw new DomainException('La description ne doit pas dépasser 255 caractères.');
        }
    }
}
