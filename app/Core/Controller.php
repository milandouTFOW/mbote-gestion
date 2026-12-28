<?php
/**
 * Contrôleur de base : contrôle d'accès par rôle, rendu de vue, redirections, lecture des entrées.
 */
declare(strict_types=1);

namespace App\Core;

use DomainException;

abstract class Controller
{
    /** Exige un utilisateur connecté ; retourne ses informations. */
    protected function requireLogin(): array
    {
        $user = Auth::user();
        if (!$user) {
            Flash::info('Veuillez vous connecter pour accéder à cette page.');
            redirect_to(url('auth', 'login'));
        }
        return $user;
    }

    /**
     * Exige un rôle parmi ceux autorisés (contrôle des droits CÔTÉ SERVEUR).
     * @param string[] $roles
     */
    protected function requireRole(array $roles): array
    {
        $user = $this->requireLogin();
        if (!in_array($user['role'], $roles, true)) {
            // Action refusée AVANT toute exécution : message d'erreur puis redirection (302).
            Flash::error("Accès refusé : votre rôle (" . role_label($user['role']) . ") ne permet pas d'utiliser cette fonction.");
            // Le vendeur n'a pas accès au tableau de bord : on le renvoie vers la caisse.
            redirect_to($user['role'] === 'vendeur' ? url('ventes') : url('dashboard'));
        }
        return $user;
    }

    /** Méthode HTTP POST ? */
    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /** Force le POST (sinon retour à l'accueil de la page). */
    protected function requirePost(string $fallbackPage = 'dashboard'): void
    {
        if (!$this->isPost()) {
            redirect_to(url($fallbackPage));
        }
    }

    /** Champ texte nettoyé. */
    protected function input(string $key, string $default = ''): string
    {
        $v = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    /** Entier (prix, quantité, identifiant) depuis POST ou GET. */
    protected function intInput(string $key, int $default = 0, bool $fromGet = false): int
    {
        $src = $fromGet ? $_GET : $_POST;
        $v = $src[$key] ?? null;
        if ($v === null || $v === '' || !is_scalar($v)) {
            return $default;
        }
        // Accepte « 12 500 » ou « 12.500 » saisis par l'utilisateur
        $clean = preg_replace('/[^\d-]/', '', (string) $v);
        return $clean === '' || $clean === '-' ? $default : (int) $clean;
    }

    /** Affiche une vue dans un layout. */
    protected function view(string $view, array $data = [], string $layout = 'app'): void
    {
        View::render($view, $data, $layout);
    }

    /** Redirige vers une page/action de l'application. */
    protected function redirect(string $page, string $action = 'index', array $params = []): never
    {
        redirect_to(url($page, $action, $params));
    }

    /** Retourne à la page précédente de l'application (fallback si absente). */
    protected function back(string $fallbackPage = 'dashboard', string $fallbackAction = 'index'): never
    {
        $ref = $_POST['_retour'] ?? $_SERVER['HTTP_REFERER'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if (is_string($ref) && $ref !== '' && $host !== '' && str_contains($ref, $host)) {
            redirect_to($ref);
        }
        $this->redirect($fallbackPage, $fallbackAction);
    }

    /** Gestion centralisée des erreurs métier (règles RG1–RG11). */
    protected function handleDomain(callable $fn, string $fallbackPage = 'dashboard', string $fallbackAction = 'index'): mixed
    {
        try {
            return $fn();
        } catch (DomainException $e) {
            Flash::error($e->getMessage());
            $this->back($fallbackPage, $fallbackAction);
        }
    }
}
