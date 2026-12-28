<?php
/**
 * Authentification par session (mot de passe vérifié avec password_verify).
 */
declare(strict_types=1);

namespace App\Core;

use App\Models\Utilisateur;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    /** Démarre la session avec des cookies durcis. */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => base_url() !== '' ? base_url() . '/' : '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        ]);
        session_name('MBOTESESSID');
        session_start();
    }

    /** Tente une connexion. Retourne true si le compte existe, est actif et le mot de passe correspond. */
    public static function attempt(string $login, string $password): bool
    {
        $user = Utilisateur::findByLogin($login);
        if (!$user || (int) $user['actif'] !== 1) {
            return false;
        }
        if (!password_verify($password, (string) $user['mot_de_passe_hash'])) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        self::$user = null;
        self::$loaded = false;
        Utilisateur::touchLogin((int) $user['id']);
        return true;
    }

    /** Utilisateur connecté (avec son rôle) ou null. */
    public static function user(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        if (!self::$loaded) {
            self::$loaded = true;
            $u = Utilisateur::findWithRole((int) $_SESSION['user_id']);
            if (!$u || (int) $u['actif'] !== 1) {
                self::$user = null;
                unset($_SESSION['user_id']);
            } else {
                self::$user = $u;
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        $u = self::user();
        return $u ? (int) $u['id'] : 0;
    }

    public static function role(): string
    {
        $u = self::user();
        return $u ? (string) $u['role'] : '';
    }

    /** L'utilisateur connecté fait-il partie des rôles autorisés ? */
    public static function hasRole(array|string $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];
        return in_array(self::role(), $roles, true);
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'administrateur';
    }

    /** Déconnexion complète (session vidée et cookie supprimé). */
    public static function logout(): void
    {
        self::$user = null;
        self::$loaded = false;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool) ($p['secure'] ?? false), (bool) ($p['httponly'] ?? true));
        }
        session_destroy();
    }
}
