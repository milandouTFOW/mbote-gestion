<?php
/**
 * Mboté Gestion — configuration générale
 * Ce fichier est propre à la machine (non versionné sur un dépôt public).
 * Voir config.example.php pour un modèle.
 */
declare(strict_types=1);

return [
    // Connexion MySQL / MariaDB (XAMPP par défaut : root sans mot de passe)
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'mbote_gestion',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    // Application
    'app' => [
        'name'      => 'Mboté Gestion',
        'timezone'  => 'Africa/Brazzaville',
        'debug'     => false, // true en développement : affiche les erreurs PHP
        'version'   => '1.0.0',
    ],
];
