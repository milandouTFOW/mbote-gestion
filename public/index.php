<?php
/**
 * Mboté Gestion — contrôleur frontal (front controller).
 *
 * Toutes les requêtes passent par ce fichier : index.php?page=ventes&action=store
 * 1. Amorçage (autoloader, configuration, session durcie)
 * 2. Vérification du jeton CSRF sur toute requête POST
 * 3. Résolution page → contrôleur → action (liste blanche)
 * 4. Gestion centralisée des erreurs
 */
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('PUBLIC_PATH', __DIR__);

require APP_PATH . '/bootstrap.php';

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Flash;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\VenteController;
use App\Controllers\ClientController;
use App\Controllers\RemboursementController;
use App\Controllers\ProduitController;
use App\Controllers\CategorieController;
use App\Controllers\FournisseurController;
use App\Controllers\ApprovisionnementController;
use App\Controllers\StockController;
use App\Controllers\DepenseController;
use App\Controllers\RapportController;
use App\Controllers\UtilisateurController;
use App\Controllers\ParametreController;
use App\Controllers\JournalController;

// En-têtes de sécurité HTTP
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, no-cache, must-revalidate');

/** Table de routage : page → contrôleur. */
$routes = [
    'auth'             => AuthController::class,
    'dashboard'        => DashboardController::class,
    'ventes'           => VenteController::class,
    'clients'          => ClientController::class,
    'remboursements'   => RemboursementController::class,
    'produits'         => ProduitController::class,
    'categories'       => CategorieController::class,
    'fournisseurs'     => FournisseurController::class,
    'approvisionnements' => ApprovisionnementController::class,
    'stock'            => StockController::class,
    'depenses'         => DepenseController::class,
    'rapports'         => RapportController::class,
    'utilisateurs'     => UtilisateurController::class,
    'parametres'       => ParametreController::class,
    'journal'          => JournalController::class,
];

$pageFournie = isset($_GET['page']) && is_string($_GET['page']) && $_GET['page'] !== '';
if ($pageFournie) {
    $page = $_GET['page'];
    $action = isset($_GET['action']) && is_string($_GET['action']) && $_GET['action'] !== '' ? $_GET['action'] : 'index';
} else {
    // URL racine : tableau de bord si connecté, sinon écran de connexion
    $connecte = Auth::check();
    $page = $connecte ? 'dashboard' : 'auth';
    $action = $connecte ? 'index' : 'login';
}

// --- Protection CSRF sur toutes les requêtes POST ---
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = $_POST[Csrf::FIELD] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!Csrf::verify(is_string($token) ? $token : null)) {
        // Requête POST rejetée AVANT toute exécution (rien n'est enregistré).
        Flash::error('Session expirée ou jeton de sécurité invalide. Merci de réessayer.');
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($ref !== '' && $host !== '' && str_contains($ref, $host)) {
            redirect_to($ref);
        }
        redirect_to(Auth::check() ? url('dashboard') : url('auth', 'login'));
    }
}

// --- Résolution de la route ---
if (!isset($routes[$page]) || !preg_match('/^[a-z][a-zA-Z0-9]*$/', $action)) {
    http_response_code(404);
    require APP_PATH . '/Views/errors/404.php';
    exit;
}

$controllerClass = $routes[$page];

try {
    $controller = new $controllerClass();
    if (!method_exists($controller, $action)) {
        http_response_code(404);
        require APP_PATH . '/Views/errors/404.php';
        exit;
    }
    $reflection = new ReflectionMethod($controller, $action);
    if (!$reflection->isPublic() || $reflection->isStatic() || str_starts_with($action, '_')) {
        http_response_code(404);
        require APP_PATH . '/Views/errors/404.php';
        exit;
    }
    $controller->$action();
} catch (Throwable $e) {
    error_log('[Mboté Gestion] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $debug = (bool) Config::get('app.debug');
    $message = $e->getMessage();
    $isDbError = $e instanceof RuntimeException && str_contains($message, 'Connexion à la base');
    $trace = $debug ? $e->getTraceAsString() : '';
    http_response_code($isDbError ? 503 : 500);
    $errorMessage = $isDbError ? $message : ($debug ? $message : "Une erreur interne est survenue. Veuillez réessayer ou contacter l'administrateur.");
    require APP_PATH . '/Views/errors/500.php';
    exit;
}
