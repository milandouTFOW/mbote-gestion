<?php
/**
 * Module 1 — Utilisateurs & rôles (Administrateur uniquement).
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\Utilisateur;
use DomainException;

final class UtilisateurController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['administrateur']);
        $edit = null;
        $editId = $this->intInput('id', 0, true);
        if ($editId > 0) {
            $edit = Utilisateur::findWithRole($editId);
        }
        $this->view('utilisateurs/index', [
            'title'   => 'Utilisateurs & rôles',
            'active'  => 'utilisateurs',
            'users'   => Utilisateur::all(),
            'roles'   => Utilisateur::roles(),
            'edit'    => $edit,
        ]);
    }

    public function store(): void
    {
        $this->requireRole(['administrateur']);
        $this->requirePost('utilisateurs');
        try {
            [$nom, $login, $roleId, $actif, $password] = $this->donnees(null);
            if ($password === null || strlen($password) < 6) {
                throw new DomainException('Le mot de passe est obligatoire et doit contenir au moins 6 caractères.');
            }
            if (Utilisateur::loginExists($login)) {
                throw new DomainException("L'identifiant « {$login} » est déjà utilisé.");
            }
            $id = Utilisateur::create($nom, $login, $password, $roleId, $actif);
            Audit::log('creation', 'utilisateurs', $id, "Utilisateur « {$nom} » ({$login}) créé.");
            Flash::success("Utilisateur « {$nom} » créé. Communiquez-lui son identifiant et son mot de passe.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('utilisateurs');
    }

    public function update(): void
    {
        $me = $this->requireRole(['administrateur']);
        $this->requirePost('utilisateurs');
        $id = $this->intInput('id');
        try {
            $existant = Utilisateur::findWithRole($id);
            if (!$existant) {
                throw new DomainException('Utilisateur introuvable.');
            }
            [$nom, $login, $roleId, $actif, $password] = $this->donnees($id);
            if (Utilisateur::loginExists($login, $id)) {
                throw new DomainException("L'identifiant « {$login} » est déjà utilisé.");
            }
            if ($password !== null && $password !== '' && strlen($password) < 6) {
                throw new DomainException('Le nouveau mot de passe doit contenir au moins 6 caractères.');
            }
            // Protections : pas d'auto-désactivation, pas de suppression du dernier administrateur actif
            if ($id === (int) $me['id'] && $actif === 0) {
                throw new DomainException('Vous ne pouvez pas désactiver votre propre compte.');
            }
            if ($existant['role'] === 'administrateur' && ($actif === 0 || $roleId !== $this->roleId('administrateur'))) {
                $this->verifierDernierAdmin($id);
            }
            Utilisateur::update($id, $nom, $login, $roleId, $actif, $password);
            Audit::log('modification', 'utilisateurs', $id, "Utilisateur « {$nom} » ({$login}) modifié.");
            Flash::success("Utilisateur « {$nom} » mis à jour.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
            $this->redirect('utilisateurs', 'index', ['id' => $id]);
        }
        $this->redirect('utilisateurs');
    }

    /** Active / désactive un compte. */
    public function toggle(): void
    {
        $me = $this->requireRole(['administrateur']);
        $this->requirePost('utilisateurs');
        $id = $this->intInput('id');
        try {
            $u = Utilisateur::findWithRole($id);
            if (!$u) {
                throw new DomainException('Utilisateur introuvable.');
            }
            if ($id === (int) $me['id']) {
                throw new DomainException('Vous ne pouvez pas désactiver votre propre compte.');
            }
            $nouveau = (int) $u['actif'] === 1 ? 0 : 1;
            if ($nouveau === 0 && $u['role'] === 'administrateur') {
                $this->verifierDernierAdmin($id);
            }
            Utilisateur::update($id, (string) $u['nom'], (string) $u['login'], (int) $u['role_id'], $nouveau, null);
            Audit::log('modification', 'utilisateurs', $id, ($nouveau ? 'Compte réactivé : ' : 'Compte désactivé : ') . $u['login']);
            Flash::success($nouveau ? "Compte de {$u['nom']} réactivé." : "Compte de {$u['nom']} désactivé : il ne peut plus se connecter.");
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
        }
        $this->redirect('utilisateurs');
    }

    private function roleId(string $libelle): int
    {
        foreach (Utilisateur::roles() as $r) {
            if ($r['libelle'] === $libelle) {
                return (int) $r['id'];
            }
        }
        return 0;
    }

    /** Refuse si l'utilisateur est le dernier administrateur actif. */
    private function verifierDernierAdmin(int $exceptId): void
    {
        $autres = 0;
        foreach (Utilisateur::all() as $u) {
            if ((int) $u['id'] !== $exceptId && $u['role'] === 'administrateur' && (int) $u['actif'] === 1) {
                $autres++;
            }
        }
        if ($autres === 0) {
            throw new DomainException('Impossible : il doit rester au moins un administrateur actif.');
        }
    }

    /** @return array{0:string,1:string,2:int,3:int,4:?string} */
    private function donnees(?int $exceptId): array
    {
        $nom = $this->input('nom');
        $login = mb_strtolower($this->input('login'));
        $roleId = $this->intInput('role_id');
        $actif = $this->intInput('actif', 1) === 1 ? 1 : 0;
        $password = (string) ($_POST['mot_de_passe'] ?? '');

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 80) {
            throw new DomainException('Le nom complet est obligatoire (2 à 80 caractères).');
        }
        if (!preg_match('/^[a-z0-9._-]{3,30}$/', $login)) {
            throw new DomainException("L'identifiant doit contenir 3 à 30 caractères : lettres minuscules, chiffres, point, tiret ou underscore.");
        }
        $roleValide = false;
        foreach (Utilisateur::roles() as $r) {
            if ((int) $r['id'] === $roleId) {
                $roleValide = true;
                break;
            }
        }
        if (!$roleValide) {
            throw new DomainException('Sélectionnez un rôle valide.');
        }
        return [$nom, $login, $roleId, $actif, $password];
    }
}
