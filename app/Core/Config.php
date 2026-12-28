<?php
/**
 * Accès à la configuration (base de données, application, boutique).
 */
declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static ?array $config = null;
    private static ?array $boutique = null;

    public static function load(): array
    {
        if (self::$config === null) {
            $file = ROOT_PATH . '/config/config.php';
            if (!is_file($file)) {
                $file = ROOT_PATH . '/config/config.example.php';
            }
            self::$config = require $file;
        }
        return self::$config;
    }

    /** Valeur de configuration par clé pointée : config('db'), config('app.debug')… */
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::load();
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    /** Paramètres de la boutique (fichier JSON modifiable depuis l'écran Paramètres). */
    public static function boutique(?string $key = null, mixed $default = null): mixed
    {
        if (self::$boutique === null) {
            $defaults = [
                'nom'               => 'Ma boutique',
                'adresse'           => '',
                'telephone'         => '',
                'message_recu'      => 'Merci de votre visite !',
                'objectif_mensuel'  => 3000000,
            ];
            $file = ROOT_PATH . '/config/boutique.json';
            $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
            self::$boutique = array_merge($defaults, is_array($data) ? $data : []);
        }
        if ($key === null) {
            return self::$boutique;
        }
        return self::$boutique[$key] ?? $default;
    }

    public static function saveBoutique(array $data): void
    {
        $file = ROOT_PATH . '/config/boutique.json';
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        file_put_contents($file, $json . "\n", LOCK_EX);
        self::$boutique = null;
    }
}
