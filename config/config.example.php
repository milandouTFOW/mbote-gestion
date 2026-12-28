<?php
/**
 * Mboté Gestion — modèle de configuration
 * Copiez ce fichier en « config.php » puis adaptez les identifiants de la base.
 */
declare(strict_types=1);

return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'mbote_gestion',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'      => 'Mboté Gestion',
        'timezone'  => 'Africa/Brazzaville',
        'debug'     => false,
        'version'   => '1.0.0',
    ],
];
