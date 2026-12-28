<?php
/**
 * Protection CSRF : un jeton par session, vérifié sur chaque requête POST.
 */
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public const FIELD = '_csrf';

    public static function token(): string
    {
        if (empty($_SESSION[self::FIELD])) {
            $_SESSION[self::FIELD] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::FIELD];
    }

    /** Champ caché à placer dans chaque formulaire POST. */
    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $token): bool
    {
        $expected = $_SESSION[self::FIELD] ?? '';
        return is_string($token) && $token !== '' && is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }
}
