<?php
/**
 * Module 3 — Fournisseurs.
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\Fournisseur;
use DomainException;

final class FournisseurController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $edit = null;
        $editId = $this->intInput('id', 0, true);
        if ($editId > 0) {
            $edit = Fournisseur::find($editId);
        }
        $this->view('fournisseurs/index', [
            'title'        => 'Fournisseurs',
            'active'       => 'fournisseurs',
            'fournisseurs' => Fournisseur::all(),
            'edit'         => $edit,
        ]);
    }

    public function store(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('fournisseurs');
        try {
            [$nom, $tel, $adresse] = $this->donnees();
            $id = Fournisseur::create($nom, $tel, $adresse);
            Audit::log('creation', 'fournisseurs', $id, "Fournisseur « {$nom} » créé.");
            Flash::success("Fournisseur « {$nom} » ajouté.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('fournisseurs');
    }

    public function update(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('fournisseurs');
        $id = $this->intInput('id');
        try {
            if (!Fournisseur::find($id)) {
                throw new DomainException('Fournisseur introuvable.');
            }
            [$nom, $tel, $adresse] = $this->donnees();
            Fournisseur::update($id, $nom, $tel, $adresse);
            Audit::log('modification', 'fournisseurs', $id, "Fournisseur « {$nom} » modifié.");
            Flash::success("Fournisseur « {$nom} » mis à jour.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('fournisseurs');
    }

    public function delete(): void
    {
        $this->requireRole(['administrateur', 'gerant']);
        $this->requirePost('fournisseurs');
        $id = $this->intInput('id');
        try {
            $f = Fournisseur::find($id);
            if (!$f) {
                throw new DomainException('Fournisseur introuvable.');
            }
            Fournisseur::delete($id);
            Audit::log('suppression', 'fournisseurs', $id, "Fournisseur « {$f['nom']} » supprimé.");
            Flash::success("Fournisseur « {$f['nom']} » supprimé.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('fournisseurs');
    }

    /** @return array{0:string,1:string,2:string} */
    private function donnees(): array
    {
        $nom = $this->input('nom');
        $tel = $this->input('telephone');
        $adresse = $this->input('adresse');
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            throw new DomainException('Le nom du fournisseur est obligatoire (2 à 100 caractères).');
        }
        if ($tel !== '' && !preg_match('/^[0-9 +().-]{6,30}$/', $tel)) {
            throw new DomainException('Numéro de téléphone invalide.');
        }
        if (mb_strlen($adresse) > 255) {
            throw new DomainException("L'adresse ne doit pas dépasser 255 caractères.");
        }
        return [$nom, $tel, $adresse];
    }
}
