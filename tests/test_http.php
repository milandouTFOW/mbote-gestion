<?php
/**
 * Mboté Gestion — tests d'intégration HTTP (sécurité et règles de gestion côté serveur).
 *
 * Prérequis : Apache (ou `php -S`) sert l'application, et la base contient le jeu de démonstration (database/seed.sql).
 * Usage :
 *     php tests/test_http.php [URL_de_base]
 *     php tests/test_http.php "http://localhost/mbote-gestion/public/index.php"
 *
 * Ce script vérifie notamment :
 *  - l'accès anonyme (redirection vers la connexion), la 404, et l'interdiction d'accès aux dossiers internes ;
 *  - la protection CSRF sur les POST ;
 *  - le contrôle des droits CÔTÉ SERVEUR pour les 3 rôles (vendeur, gérant, administrateur) ;
 *  - le refus serveur des règles RG3, RG5, RG6 même si le contrôle JavaScript est contourné ;
 *  - la création d'une vente, d'un reçu, d'une annulation par l'administrateur, l'export CSV, le journal.
 *
 * ⚠ Les tests créent puis annulent des ventes : réimportez database/seed.sql après exécution.
 * Code de sortie : 0 si tous les tests passent, 1 sinon.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\Client;

$base = $argv[1] ?? 'http://localhost/mbote-gestion/public/index.php';
$pdo = Database::pdo();

/* -------------------------------------------------------------------------
 * Mini-client HTTP (cURL + cookie jar personnel)
 * ---------------------------------------------------------------------- */
final class Http
{
    private string $jar;

    public function __construct(private string $base)
    {
        $this->jar = (string) tempnam(sys_get_temp_dir(), 'mbote_http_');
    }

    /**
     * @param array<string, scalar> $query
     * @param array<string, scalar>|null $post
     * @return array{code:int, headers:string, body:string, location:string, content_type:string}
     */
    public function req(string $method, array $query = [], ?array $post = null, bool $follow = true): array
    {
        $url = $this->base . ($query ? '?' . http_build_query($query) : '');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR      => $this->jar,
            CURLOPT_COOKIEFILE     => $this->jar,
            CURLOPT_FOLLOWLOCATION => $follow,
            CURLOPT_HEADER         => true,
            CURLOPT_TIMEOUT        => 30,
        ]);
        if ($method === 'POST') {
            // CURLOPT_POST (et non CURLOPT_CUSTOMREQUEST) : après une redirection 302, cURL bascule
            // bien en GET au lieu de rejouer le POST en boucle.
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post ?? []));
        }
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hsize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $err = curl_error($ch);
        if ($resp === false) {
            return ['code' => 0, 'headers' => '', 'body' => $err, 'location' => '', 'content_type' => ''];
        }
        $headers = substr($resp, 0, $hsize);
        $body = substr($resp, $hsize);
        $loc = '';
        if (preg_match_all('/^Location:\s*(.+)$/mi', $headers, $m)) {
            $loc = trim((string) end($m[1]));
        }
        $type = '';
        if (preg_match_all('/^Content-Type:\s*(.+)$/mi', $headers, $m)) {
            $type = trim((string) end($m[1]));
        }
        return ['code' => $code, 'headers' => $headers, 'body' => $body, 'location' => $loc, 'content_type' => $type];
    }

    /** @param array<string, scalar> $params */
    public function get(string $page, string $action = 'index', array $params = [], bool $follow = true): array
    {
        return $this->req('GET', array_merge(['page' => $page, 'action' => $action], $params), null, $follow);
    }

    /** @param array<string, scalar> $data @param array<string, scalar> $params */
    public function post(string $page, string $action, array $data, bool $follow = true, array $params = []): array
    {
        return $this->req('POST', array_merge(['page' => $page, 'action' => $action], $params), $data, $follow);
    }

    /** Jeton CSRF lu dans une page (le jeton est unique par session). */
    public function token(string $page = 'ventes', string $action = 'index'): string
    {
        return self::extractToken($this->get($page, $action)['body']);
    }

    public static function extractToken(string $html): string
    {
        if (preg_match('/name="_csrf"\s+value="([a-f0-9]{64})"/', $html, $m)) {
            return $m[1];
        }
        if (preg_match('/value="([a-f0-9]{64})"\s+name="_csrf"/', $html, $m)) {
            return $m[1];
        }
        return '';
    }

    /** Connexion : charge le formulaire (jeton CSRF) puis soumet identifiant + mot de passe. */
    public function login(string $login, string $password): array
    {
        $page = $this->get('auth', 'login', [], false);
        $token = self::extractToken($page['body']);
        return $this->post('auth', 'login', ['_csrf' => $token, 'login' => $login, 'mot_de_passe' => $password]);
    }
}

/* -------------------------------------------------------------------------
 * Assertions
 * ---------------------------------------------------------------------- */
$T = ['pass' => 0, 'fail' => 0, 'echecs' => []];

function ok(string $id, string $libelle, bool $cond, string $detail = ''): void
{
    global $T;
    if ($cond) {
        $T['pass']++;
        echo "  OK   [{$id}] {$libelle}\n";
    } else {
        $T['fail']++;
        $T['echecs'][] = "[{$id}] {$libelle}" . ($detail !== '' ? " :: {$detail}" : '');
        echo "  FAIL [{$id}] {$libelle}" . ($detail !== '' ? " :: {$detail}" : '') . "\n";
    }
}

function section(string $titre): void
{
    echo "\n== {$titre}\n";
}

/** La page contient-elle le texte (insensible à la casse et aux espaces multiples) ? */
function contient(string $html, string $texte): bool
{
    // html_entity_decode : « Produits &amp; catégories » dans le HTML se compare à « Produits & catégories ».
    $norm = static fn (string $s): string => mb_strtolower(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? $s);
    return str_contains($norm($html), $norm($texte));
}

/** Aucune trace d'erreur PHP dans la page. */
function sansErreur(string $html): bool
{
    foreach (['Fatal error', 'Parse error', 'Warning:', 'Notice:', 'Deprecated:', 'Uncaught', 'Stack trace'] as $n) {
        if (stripos($html, $n) !== false) {
            return false;
        }
    }
    return true;
}

/** Extrait l'identifiant de vente d'une URL de redirection (page=ventes&action=show&id=180&nouveau=1). */
function venteIdDepuisUrl(string $url): int
{
    return preg_match('/[?&]id=(\d+)/', $url, $m) ? (int) $m[1] : 0;
}

function scalar(string $sql, array $params = []): mixed
{
    $st = Database::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchColumn();
}

echo "Mboté Gestion — tests HTTP ({$base})\n";

/* -------------------------------------------------------------------------
 * Fixtures lues en base (lecture seule)
 * ---------------------------------------------------------------------- */
$pVente = $pdo->query('SELECT id, designation, prix_vente, stock FROM produits WHERE actif = 1 AND stock >= 5 ORDER BY prix_vente ASC, id ASC LIMIT 1')->fetch();
$tousProduits = $pdo->query('SELECT id, designation, prix_vente, stock FROM produits WHERE actif = 1 AND stock >= 1 ORDER BY prix_vente DESC, id ASC')->fetchAll();
$clientsListe = Client::allWithDebt(['tri' => 'nom'], 500, 0);

$creditImpossible = null; // [client (avec dette/dispo), produit, quantite] tels que quantite × prix > disponible et quantite ≤ stock
foreach ($clientsListe as $c) {
    $dispo = max(0, (int) $c['plafond_credit'] - (int) $c['dette']);
    foreach ($tousProduits as $p) {
        $qte = intdiv($dispo, (int) $p['prix_vente']) + 1;
        if ($qte <= (int) $p['stock'] && $qte * (int) $p['prix_vente'] > $dispo) {
            $creditImpossible = ['client' => $c, 'produit' => $p, 'qte' => $qte, 'dispo' => $dispo];
            break 2;
        }
    }
}
// (Toutes les ventes du seed appartiennent au vendeur ; l'administrateur créera plus loin une vente
//  pour vérifier qu'un vendeur ne peut ni la consulter ni imprimer son reçu.)
$rembValide = $pdo->query("SELECT id, vente_id, statut FROM remboursements WHERE statut = 'valide' ORDER BY id ASC LIMIT 1")->fetch();
$nbVentesInit = (int) scalar('SELECT COUNT(*) FROM ventes');
$nbProduitsInit = (int) scalar('SELECT COUNT(*) FROM produits');
$nbMouvementsInit = (int) scalar('SELECT COUNT(*) FROM mouvements_stock');
$nbClientsInit = (int) scalar('SELECT COUNT(*) FROM clients');
$nbUtilisateursInit = (int) scalar('SELECT COUNT(*) FROM utilisateurs');
$nbCategoriesInit = (int) scalar('SELECT COUNT(*) FROM categories');
$nbFournisseursInit = (int) scalar('SELECT COUNT(*) FROM fournisseurs');
$nbDepensesInit = (int) scalar('SELECT COUNT(*) FROM depenses');
$nbApprosInit = (int) scalar('SELECT COUNT(*) FROM approvisionnements');

ok('FIX-1', 'fixtures : produit disponible pour les ventes', is_array($pVente) && $pVente !== false);
ok('FIX-2', 'fixtures : cas de dépassement de plafond calculé (client, produit, quantité)', $creditImpossible !== null, $creditImpossible ? "{$creditImpossible['client']['nom']} dispo {$creditImpossible['dispo']} · {$creditImpossible['produit']['designation']} × {$creditImpossible['qte']}" : 'aucun couple trouvé');
ok('FIX-3', 'fixtures : remboursement valide disponible pour les tests', is_array($rembValide));

$anonyme = new Http($base);
$vendeur = new Http($base);
$gerant = new Http($base);
$admin = new Http($base);

/* =========================================================================
 * 1. Accès anonyme, CSRF, 404, fichiers internes
 * ====================================================================== */
section('1. Accès anonyme, CSRF, 404, protection des dossiers internes');

$r = $anonyme->get('dashboard', 'index', [], false);
ok('ANON-1', 'anonyme → tableau de bord : redirection 302 vers la connexion', $r['code'] === 302 && str_contains($r['location'], 'page=auth') && str_contains($r['location'], 'action=login'), "code={$r['code']} loc={$r['location']}");

$r = $anonyme->get('ventes', 'index');
ok('ANON-2', 'anonyme → caisse : renvoyé au formulaire de connexion (aucun produit affiché)', $r['code'] === 200 && contient($r['body'], 'Connexion') && contient($r['body'], 'Veuillez vous connecter') && !str_contains($r['body'], 'id="productGrid"') && sansErreur($r['body']));

$r = $anonyme->req('GET', [], null, true);
ok('ANON-3', 'URL racine sans session : formulaire de connexion', $r['code'] === 200 && contient($r['body'], 'Connexion') && str_contains($r['body'], 'login-form'), 'code=' . $r['code']);

$r = $anonyme->get('inconnue', 'index');
ok('ANON-4', 'page inconnue → HTTP 404 avec page « introuvable »', $r['code'] === 404 && contient($r['body'], 'Page introuvable') && sansErreur($r['body']), 'code=' . $r['code']);

$r = $anonyme->get('ventes', 'actionInexistante');
ok('ANON-5', 'action inconnue → HTTP 404', $r['code'] === 404, 'code=' . $r['code']);

$r = $anonyme->post('auth', 'login', ['_csrf' => str_repeat('a', 64), 'login' => 'admin', 'mot_de_passe' => 'admin123']);
ok('ANON-6', 'POST avec jeton CSRF invalide rejeté (message « jeton de sécurité invalide »)', $r['code'] === 200 && contient($r['body'], 'jeton de sécurité invalide') && contient($r['body'], 'Connexion'), 'code=' . $r['code']);

$r = $anonyme->get('dashboard', 'index', [], false);
ok('ANON-7', 'le POST rejeté n\'a pas connecté l\'utilisateur (toujours anonyme)', $r['code'] === 302 && str_contains($r['location'], 'page=auth'), 'code=' . $r['code']);

$r = $anonyme->login('admin', 'mauvais-mot-de-passe');
ok('ANON-8', 'mauvais mot de passe refusé avec message générique', $r['code'] === 200 && contient($r['body'], 'Identifiant ou mot de passe incorrect') && contient($r['body'], 'Connexion'));

$r = $anonyme->get('dashboard', 'index', [], false);
ok('ANON-9', 'après échec de connexion : toujours anonyme', $r['code'] === 302 && str_contains($r['location'], 'page=auth'));
ok('ANON-10', 'tentative échouée tracée dans le journal (connexion_echouee)', (int) scalar("SELECT COUNT(*) FROM journal_actions WHERE action = 'connexion_echouee'") >= 1);

// Dossiers internes : interdits par le .htaccess racine (403 sous Apache, 404 sous php -S : jamais 200).
$racine = preg_replace('#/public/index\.php$#', '', $base);
foreach (['config/config.php', 'config/boutique.json', 'app/Core/Database.php', 'database/seed.sql', 'tests/test_rg.php'] as $chemin) {
    $ch = curl_init($racine . '/' . $chemin);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    $body = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    ok('ANON-11-' . $chemin, "accès web interdit à {$chemin}", in_array($code, [403, 404], true) && !str_contains($body, 'password') && !str_contains($body, 'CREATE TABLE'), "code={$code}");
}

/* =========================================================================
 * 2. Vendeur / caissier
 * ====================================================================== */
section('2. Rôle vendeur / caissier — accès limité et ventes');

$r = $vendeur->login('vendeur', 'vendeur123');
ok('VEN-1', 'connexion vendeur → arrive directement sur la caisse (« Nouvelle vente »)', $r['code'] === 200 && str_contains($r['body'], 'id="posForm"') && contient($r['body'], 'Nouvelle vente') && contient($r['body'], 'Bonne journée de travail'), 'loc=' . $r['location'] . ' code=' . $r['code']);
ok('VEN-2', 'flash de bienvenue et session vendeur active', contient($r['body'], 'Mboté Prince') && sansErreur($r['body']));

$r = $vendeur->get('dashboard', 'index');
ok('VEN-3', 'vendeur → tableau de bord : accès refusé et redirection vers la caisse', contient($r['body'], 'Accès refusé') && !contient($r['body'], 'Évolution du chiffre d\'affaires') && str_contains($r['body'], 'id="posForm"') && sansErreur($r['body']));

foreach (['utilisateurs', 'parametres', 'journal', 'depenses', 'rapports', 'categories', 'fournisseurs', 'approvisionnements'] as $pageInterdite) {
    $r = $vendeur->get($pageInterdite, 'index');
    ok('VEN-4-' . $pageInterdite, "vendeur → {$pageInterdite} : accès refusé (contrôle serveur)", $r['code'] === 200 && contient($r['body'], 'Accès refusé') && sansErreur($r['body']));
}
$r = $vendeur->get('produits', 'create');
ok('VEN-5', 'vendeur → création de produit : accès refusé', contient($r['body'], 'Accès refusé') && !str_contains($r['body'], 'name="designation"'));
$r = $vendeur->get('ventes', 'export');
ok('VEN-6', 'vendeur → export CSV : accès refusé (pas de fichier CSV)', contient($r['body'], 'Accès refusé') && !str_contains(strtolower($r['content_type']), 'text/csv'));

// Pages autorisées en consultation
$r = $vendeur->get('produits', 'index');
ok('VEN-7', 'vendeur → catalogue produits consultable (sans bouton « Nouveau produit »)', $r['code'] === 200 && !contient($r['body'], 'Accès refusé') && contient($r['body'], 'Produits & catégories') && !contient($r['body'], 'Nouveau produit') && sansErreur($r['body']));
$r = $vendeur->get('stock', 'index');
ok('VEN-8', 'vendeur → mouvements de stock consultables, sans formulaire d\'ajustement', $r['code'] === 200 && contient($r['body'], 'Mouvements de stock') && !str_contains($r['body'], 'data-stock-adjust') && sansErreur($r['body']));
$r = $vendeur->get('clients', 'index');
ok('VEN-9', 'vendeur → clients consultables', $r['code'] === 200 && contient($r['body'], 'Clients') && !contient($r['body'], 'Accès refusé') && sansErreur($r['body']));
$r = $vendeur->get('clients', 'show', ['id' => 1]);
ok('VEN-10', 'vendeur → fiche client consultable (situation du crédit)', $r['code'] === 200 && contient($r['body'], 'Sylvie Ondongo') && !contient($r['body'], 'Accès refusé') && sansErreur($r['body']));
$r = $vendeur->get('remboursements', 'index');
ok('VEN-11', 'vendeur → remboursements accessibles', $r['code'] === 200 && contient($r['body'], 'Remboursement') && !contient($r['body'], 'Accès refusé') && sansErreur($r['body']));
$r = $vendeur->get('ventes', 'historique');
ok('VEN-12', 'vendeur → historique limité à ses propres ventes', $r['code'] === 200 && contient($r['body'], 'Retrouvez les ventes que vous avez enregistrées') && !contient($r['body'], 'Toutes les ventes de la boutique') && sansErreur($r['body']));

$tokenVen = $vendeur->token('ventes', 'index');
ok('VEN-13', 'jeton CSRF récupéré depuis la caisse', preg_match('/^[a-f0-9]{64}$/', $tokenVen) === 1);

// --- RG5 côté serveur : crédit sans client ---
$r = $vendeur->post('ventes', 'store', ['_csrf' => $tokenVen, 'mode' => 'credit', 'client_id' => '', 'acompte' => '0', 'items' => json_encode([['produit_id' => (int) $pVente['id'], 'quantite' => 1]])]);
ok('VEN-14', 'RG5 serveur : vente à crédit sans client refusée (message RG5)', $r['code'] === 200 && contient($r['body'], 'RG5') && str_contains($r['body'], 'id="posForm"') && sansErreur($r['body']));
ok('VEN-15', 'RG5 : aucune vente créée et stock inchangé', (int) scalar('SELECT COUNT(*) FROM ventes') === $nbVentesInit && (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]) === (int) $pVente['stock']);

// --- RG6 côté serveur : plafond dépassé (le contrôle JS est contourné) ---
if ($creditImpossible !== null) {
    $r = $vendeur->post('ventes', 'store', [
        '_csrf' => $tokenVen, 'mode' => 'credit', 'client_id' => (int) $creditImpossible['client']['id'], 'acompte' => '0',
        'items' => json_encode([['produit_id' => (int) $creditImpossible['produit']['id'], 'quantite' => (int) $creditImpossible['qte']]]),
    ]);
    ok('VEN-16', 'RG6 serveur : crédit au-delà du plafond refusé (message RG6)', $r['code'] === 200 && contient($r['body'], 'RG6') && contient($r['body'], 'Plafond de crédit dépassé') && sansErreur($r['body']), 'client=' . $creditImpossible['client']['nom'] . ' qte=' . $creditImpossible['qte']);
    ok('VEN-17', 'RG6 : aucune vente créée, stock et dette client inchangés', (int) scalar('SELECT COUNT(*) FROM ventes') === $nbVentesInit && (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $creditImpossible['produit']['id']]) === (int) $creditImpossible['produit']['stock'] && Client::dette((int) $creditImpossible['client']['id']) === (int) $creditImpossible['client']['dette']);
}

// --- RG3 côté serveur : quantité > stock ---
$r = $vendeur->post('ventes', 'store', [
    '_csrf' => $tokenVen, 'mode' => 'especes', 'client_id' => '', 'acompte' => '0',
    'items' => json_encode([['produit_id' => (int) $pVente['id'], 'quantite' => (int) $pVente['stock'] + 1]]),
]);
ok('VEN-18', 'RG3 serveur : quantité supérieure au stock refusée (message RG3)', $r['code'] === 200 && contient($r['body'], 'RG3') && contient($r['body'], 'Stock insuffisant') && sansErreur($r['body']));
ok('VEN-19', 'RG3 : aucune vente créée, aucun mouvement de stock, stock inchangé', (int) scalar('SELECT COUNT(*) FROM ventes') === $nbVentesInit && (int) scalar('SELECT COUNT(*) FROM mouvements_stock') === $nbMouvementsInit && (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]) === (int) $pVente['stock']);

// --- Vente valide 1 : Mobile Money, 2 unités (prix recalculé par le serveur) ---
$r = $vendeur->post('ventes', 'store', [
    '_csrf' => $tokenVen, 'mode' => 'mobile', 'client_id' => '', 'acompte' => '0',
    'items' => json_encode([['produit_id' => (int) $pVente['id'], 'quantite' => 2]]),
]);
$vente1 = venteIdDepuisUrl($r['location']);
$row1 = $vente1 ? $pdo->query("SELECT * FROM ventes WHERE id = {$vente1}")->fetch() : null;
ok('VEN-20', 'vente Mobile Money enregistrée : redirection vers la vente créée + message de succès', $r['code'] === 200 && $vente1 > $nbVentesInit && $row1 && contient($r['body'], 'enregistrée avec succès') && contient($r['body'], $row1['numero']) && sansErreur($r['body']), 'loc=' . $r['location']);
ok('VEN-21', 'vente : total recalculé côté serveur = 2 × prix, mode mobile, vendeur = vendeur connecté, sans client', $row1 && (int) $row1['montant_total'] === 2 * (int) $pVente['prix_vente'] && $row1['mode'] === 'mobile' && (int) $row1['utilisateur_id'] === 3 && $row1['client_id'] === null && (int) $row1['acompte'] === 0 && $row1['statut'] === 'validee');
ok('VEN-22', 'vente : numéro V-0000, ligne avec prix figé et marge correcte', $row1 && $row1['numero'] === 'V-' . str_pad((string) $vente1, 4, '0', STR_PAD_LEFT) && (int) scalar('SELECT COUNT(*) FROM lignes_vente WHERE vente_id = ? AND quantite = 2 AND prix_vente = ? AND marge_ligne = (prix_vente - prix_achat) * 2', [$vente1, (int) $pVente['prix_vente']]) === 1);
ok('VEN-23', 'vente : stock décrémenté de 2 et mouvement de sortie motivé', (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]) === (int) $pVente['stock'] - 2 && (int) scalar("SELECT COUNT(*) FROM mouvements_stock WHERE produit_id = ? AND type = 'sortie' AND quantite = 2 AND motif = ?", [(int) $pVente['id'], 'Vente ' . $row1['numero']]) === 1);
ok('VEN-24', 'vente : trace dans le journal (action « vente »)', (int) scalar("SELECT COUNT(*) FROM journal_actions WHERE action = 'vente' AND entite = 'ventes' AND entite_id = ?", [$vente1]) === 1);

// --- Vente valide 2 : espèces, 1 unité (servira aux tests d'annulation) ---
$r = $vendeur->post('ventes', 'store', [
    '_csrf' => $tokenVen, 'mode' => 'especes', 'client_id' => '', 'acompte' => '0',
    'items' => json_encode([['produit_id' => (int) $pVente['id'], 'quantite' => 1]]),
]);
$vente2 = venteIdDepuisUrl($r['location']);
$row2 = $vente2 ? $pdo->query("SELECT * FROM ventes WHERE id = {$vente2}")->fetch() : null;
ok('VEN-25', 'seconde vente (espèces, 1 unité) enregistrée : stock -1 de plus', $row2 && (int) $row2['montant_total'] === (int) $pVente['prix_vente'] && (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]) === (int) $pVente['stock'] - 3);

// --- Un vendeur ne consulte que ses propres ventes ---
// (La vente d'un autre utilisateur est créée par l'administrateur à la section 4 ; on vérifie ici
//  d'abord que le vendeur accède bien à SA vente et à SON reçu, puis l'inverse à la section 4.)
$r = $vendeur->get('ventes', 'show', ['id' => $vente1]);
ok('VEN-28', 'vendeur → détail de sa propre vente : accessible', $r['code'] === 200 && $row1 && contient($r['body'], (string) $row1['numero']) && contient($r['body'], 'Mobile Money') && !contient($r['body'], 'Accès refusé') && sansErreur($r['body']));
$r = $vendeur->get('ventes', 'recu', ['id' => $vente1]);
ok('VEN-29', 'vendeur → reçu imprimable (ticket) de sa vente : accessible, feuille print.css et window.print()', $r['code'] === 200 && $row1 && contient($r['body'], (string) $row1['numero']) && str_contains($r['body'], 'print.css') && str_contains($r['body'], 'window.print()') && !str_contains($r['body'], 'app.css') && sansErreur($r['body']));
$r = $vendeur->get('ventes', 'recu', ['id' => '999999']);
ok('VEN-30', 'reçu d\'une vente inexistante : message d\'erreur, pas de crash', $r['code'] === 200 && contient($r['body'], 'introuvable') && sansErreur($r['body']));

// --- Un vendeur ne peut pas annuler ni ajuster le stock (même en forgeant la requête) ---
$r = $vendeur->post('ventes', 'annuler', ['_csrf' => $tokenVen, 'id' => $vente2, 'motif' => 'Tentative vendeur']);
ok('VEN-31', 'vendeur → annulation de vente refusée (réservée à l\'administrateur)', contient($r['body'], 'Accès refusé') && scalar('SELECT statut FROM ventes WHERE id = ?', [$vente2]) === 'validee');

$r = $vendeur->post('stock', 'ajuster', ['_csrf' => $tokenVen, 'produit_id' => (int) $pVente['id'], 'nouvelle_quantite' => (int) $pVente['stock'] + 3, 'motif' => 'Tentative vendeur']);
ok('VEN-32', 'vendeur → ajustement de stock refusé, stock inchangé, aucun mouvement', contient($r['body'], 'Accès refusé') && (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]) === (int) $pVente['stock'] - 3 && (int) scalar('SELECT COUNT(*) FROM mouvements_stock') === $nbMouvementsInit + 2);

foreach ([
    ['produits', 'store'],
    ['categories', 'store'],
    ['fournisseurs', 'store'],
    ['depenses', 'store'],
    ['utilisateurs', 'store'],
    ['parametres', 'update'],
    ['clients', 'store'],
    ['approvisionnements', 'store'],
] as [$p, $a]) {
    $r = $vendeur->post($p, $a, ['_csrf' => $tokenVen, 'nom' => 'Tentative', 'designation' => 'Tentative', 'libelle' => 'Tentative', 'montant' => '1000', 'categorie' => 'Loyer', 'login' => 'pirate', 'mot_de_passe' => 'pirate123', 'role_id' => '1', 'plafond_credit' => '5000']);
    ok('VEN-33-' . $p . '-' . $a, "vendeur → POST {$p}/{$a} : refusé", contient($r['body'], 'Accès refusé') && sansErreur($r['body']));
}
ok('VEN-34', 'aucune donnée créée par les tentatives du vendeur (produits, clients, utilisateurs, catégories, fournisseurs, dépenses, approvisionnements)', (int) scalar('SELECT COUNT(*) FROM produits') === $nbProduitsInit && (int) scalar('SELECT COUNT(*) FROM clients') === $nbClientsInit && (int) scalar('SELECT COUNT(*) FROM utilisateurs') === $nbUtilisateursInit && (int) scalar('SELECT COUNT(*) FROM categories') === $nbCategoriesInit && (int) scalar('SELECT COUNT(*) FROM fournisseurs') === $nbFournisseursInit && (int) scalar('SELECT COUNT(*) FROM depenses') === $nbDepensesInit && (int) scalar('SELECT COUNT(*) FROM approvisionnements') === $nbApprosInit);

if (is_array($rembValide)) {
    $r = $vendeur->post('remboursements', 'annuler', ['_csrf' => $tokenVen, 'id' => (int) $rembValide['id'], 'vente_id' => (int) $rembValide['vente_id'], 'motif' => 'Tentative vendeur']);
    ok('VEN-35', 'vendeur → annulation d\'un remboursement refusée (admin uniquement)', contient($r['body'], 'Accès refusé') && scalar('SELECT statut FROM remboursements WHERE id = ?', [(int) $rembValide['id']]) === 'valide');
}

// Remboursement par le vendeur : autorisé, RG8 contrôlé côté serveur
if (is_array($rembValide)) {
    $resteR = (int) $pdo->query("SELECT v.montant_total - v.acompte - (SELECT COALESCE(SUM(r.montant),0) FROM remboursements r WHERE r.vente_id = v.id AND r.statut = 'valide') FROM ventes v WHERE v.id = {$rembValide['vente_id']}")->fetchColumn();
    if ($resteR > 0) {
        $r = $vendeur->post('remboursements', 'store', ['_csrf' => $tokenVen, 'vente_id' => (int) $rembValide['vente_id'], 'montant' => $resteR + 100, 'mode' => 'especes']);
        ok('VEN-36', 'RG8 serveur : remboursement supérieur au reste dû refusé', $r['code'] === 200 && contient($r['body'], 'RG8') && sansErreur($r['body']));
    }
}

/* =========================================================================
 * 3. Gérant
 * ====================================================================== */
section('3. Rôle gérant — gestion complète sauf administration');

$r = $gerant->login('gerant', 'gerant123');
ok('GER-1', 'connexion gérante → tableau de bord', $r['code'] === 200 && contient($r['body'], 'Tableau de bord') && contient($r['body'], 'Mboté, Mireille') && sansErreur($r['body']), 'loc=' . $r['location']);

foreach (['utilisateurs', 'parametres', 'journal'] as $pageAdmin) {
    $r = $gerant->get($pageAdmin, 'index');
    ok('GER-2-' . $pageAdmin, "gérant → {$pageAdmin} : accès refusé (réservé à l'administrateur)", contient($r['body'], 'Accès refusé') && sansErreur($r['body']));
}

foreach (['produits', 'categories', 'fournisseurs', 'approvisionnements', 'clients', 'stock', 'depenses', 'rapports', 'remboursements'] as $pageGerant) {
    $r = $gerant->get($pageGerant, 'index');
    $attendu = $pageGerant === 'rapports' ? 'Rapports' : ($pageGerant === 'stock' ? 'Mouvements de stock' : ($pageGerant === 'depenses' ? 'Dépenses' : ''));
    ok('GER-3-' . $pageGerant, "gérant → {$pageGerant} : accessible", $r['code'] === 200 && !contient($r['body'], 'Accès refusé') && sansErreur($r['body']) && ($attendu === '' || contient($r['body'], $attendu)), 'code=' . $r['code']);
}
$r = $gerant->get('produits', 'create');
ok('GER-4', 'gérant → formulaire de création de produit accessible', $r['code'] === 200 && str_contains($r['body'], 'name="designation"') && !contient($r['body'], 'Accès refusé') && sansErreur($r['body']));
$r = $gerant->get('stock', 'index');
ok('GER-5', 'gérant → formulaire d\'ajustement de stock présent', str_contains($r['body'], 'data-stock-adjust') && sansErreur($r['body']));
$r = $gerant->get('rapports', 'imprimer');
ok('GER-6', 'gérant → rapport imprimable (A4) accessible, sans erreur', $r['code'] === 200 && contient($r['body'], 'Rapport') && str_contains($r['body'], 'print.css') && sansErreur($r['body']));

$tokenGer = $gerant->token('produits', 'index');
$r = $gerant->post('ventes', 'annuler', ['_csrf' => $tokenGer, 'id' => $vente2, 'motif' => 'Tentative gérant']);
ok('GER-7', 'gérant → annulation de vente refusée (administrateur uniquement)', contient($r['body'], 'Accès refusé') && scalar('SELECT statut FROM ventes WHERE id = ?', [$vente2]) === 'validee');
if (is_array($rembValide)) {
    $r = $gerant->post('remboursements', 'annuler', ['_csrf' => $tokenGer, 'id' => (int) $rembValide['id'], 'vente_id' => (int) $rembValide['vente_id'], 'motif' => 'Tentative gérant']);
    ok('GER-8', 'gérant → annulation de remboursement refusée (administrateur uniquement)', contient($r['body'], 'Accès refusé') && scalar('SELECT statut FROM remboursements WHERE id = ?', [(int) $rembValide['id']]) === 'valide');
}

// Le gérant peut ajuster le stock (RG4) : ajustement -1 puis +1 pour laisser les données cohérentes.
$stockAvantAj = (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]);
$r = $gerant->post('stock', 'ajuster', ['_csrf' => $tokenGer, 'produit_id' => (int) $pVente['id'], 'nouvelle_quantite' => $stockAvantAj - 1, 'motif' => 'Casse constatée (test HTTP)']);
ok('GER-9', 'gérant → ajustement de stock motivé accepté : stock -1 et message de confirmation', $r['code'] === 200 && contient($r['body'], 'ajusté') && (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]) === $stockAvantAj - 1 && sansErreur($r['body']));
$r = $gerant->post('stock', 'ajuster', ['_csrf' => $tokenGer, 'produit_id' => (int) $pVente['id'], 'nouvelle_quantite' => $stockAvantAj - 1, 'motif' => 'k']);
ok('GER-10', 'gérant → ajustement sans motif (< 3 caractères) refusé (RG4)', contient($r['body'], 'RG4') && (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]) === $stockAvantAj - 1);
$r = $gerant->post('stock', 'ajuster', ['_csrf' => $tokenGer, 'produit_id' => (int) $pVente['id'], 'nouvelle_quantite' => $stockAvantAj, 'motif' => 'Correction après inventaire (test HTTP)']);
ok('GER-11', 'gérant → ajustement inverse accepté : stock restauré', (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]) === $stockAvantAj);

/* =========================================================================
 * 4. Administrateur
 * ====================================================================== */
section('4. Rôle administrateur — annulation, CSRF, journal, export CSV');

$r = $admin->login('admin', 'admin123');
ok('ADM-1', 'connexion administrateur → tableau de bord', $r['code'] === 200 && contient($r['body'], 'Tableau de bord') && contient($r['body'], 'Mboté, Pavel') && sansErreur($r['body']));

foreach (['utilisateurs', 'parametres', 'journal', 'depenses', 'rapports', 'stock', 'approvisionnements', 'clients', 'produits', 'ventes', 'remboursements'] as $pageAdmin) {
    $r = $admin->get($pageAdmin, 'index');
    ok('ADM-2-' . $pageAdmin, "administrateur → {$pageAdmin} : accessible", $r['code'] === 200 && !contient($r['body'], 'Accès refusé') && sansErreur($r['body']), 'code=' . $r['code']);
}

// Vente enregistrée par l'administrateur : un vendeur ne doit ni la consulter ni imprimer son reçu.
$tokenAdm = $admin->token('ventes', 'index');
$rAdminVente = $admin->post('ventes', 'store', [
    '_csrf' => $tokenAdm, 'mode' => 'especes', 'client_id' => '', 'acompte' => '0',
    'items' => json_encode([['produit_id' => (int) $pVente['id'], 'quantite' => 1]]),
]);
$venteAdmin = venteIdDepuisUrl($rAdminVente['location']);
$rowAdmin = $venteAdmin ? $pdo->query("SELECT * FROM ventes WHERE id = {$venteAdmin}")->fetch() : null;
ok('ADM-2B', 'vente enregistrée par l\'administrateur (1 unité, espèces)', $rowAdmin && (int) $rowAdmin['utilisateur_id'] === 1 && $rowAdmin['statut'] === 'validee' && (int) $rowAdmin['montant_total'] === (int) $pVente['prix_vente'], 'loc=' . $rAdminVente['location']);

$r = $vendeur->get('ventes', 'show', ['id' => $venteAdmin]);
ok('VEN-26', 'vendeur → détail d\'une vente d\'un autre utilisateur : refusé et redirigé vers son historique', contient($r['body'], 'Vous ne pouvez consulter que les ventes que vous avez enregistrées') && contient($r['body'], 'Retrouvez les ventes que vous avez enregistrées') && sansErreur($r['body']), 'vente=' . ($rowAdmin['numero'] ?? '?'));
$r = $vendeur->get('ventes', 'recu', ['id' => $venteAdmin]);
ok('VEN-27', 'vendeur → reçu d\'une vente d\'un autre utilisateur : refusé', contient($r['body'], 'Accès refusé à ce reçu') && contient($r['body'], 'Retrouvez les ventes que vous avez enregistrées') && sansErreur($r['body']));

// CSRF : même l'administrateur ne peut pas annuler sans jeton valide
$stockAvantAnnul = (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]);
$r = $admin->post('ventes', 'annuler', ['_csrf' => 'invalide', 'id' => $vente2, 'motif' => 'Sans jeton CSRF']);
ok('ADM-3', 'POST admin sans jeton CSRF valide : rejeté, vente non annulée', contient($r['body'], 'jeton de sécurité invalide') && scalar('SELECT statut FROM ventes WHERE id = ?', [$vente2]) === 'validee' && (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]) === $stockAvantAnnul);

$tokenAdm = $admin->token('ventes', 'show', ['id' => $vente2]);
ok('ADM-4', 'jeton CSRF récupéré sur la page de la vente', preg_match('/^[a-f0-9]{64}$/', $tokenAdm) === 1);

$r = $admin->post('ventes', 'annuler', ['_csrf' => $tokenAdm, 'id' => $vente2, 'motif' => 'ab']);
ok('ADM-5', 'annulation avec motif trop court refusée (RG11)', contient($r['body'], 'RG11') && scalar('SELECT statut FROM ventes WHERE id = ?', [$vente2]) === 'validee');

$r = $admin->post('ventes', 'annuler', ['_csrf' => $tokenAdm, 'id' => $vente2, 'motif' => 'Erreur de saisie (test HTTP)']);
$row2Apres = $pdo->query("SELECT * FROM ventes WHERE id = {$vente2}")->fetch();
ok('ADM-6', 'annulation par l\'administrateur : message de succès, statut « annulee », motif et auteur tracés', $r['code'] === 200 && contient($r['body'], 'annulée') && contient($r['body'], 'stock a été restitué') && $row2Apres['statut'] === 'annulee' && str_contains((string) $row2Apres['motif_annulation'], 'Erreur de saisie') && (int) $row2Apres['annule_par'] === 1 && $row2Apres['date_annulation'] !== null && sansErreur($r['body']));
ok('ADM-7', 'stock restitué (+1) et mouvement d\'ajustement motivé créé', (int) scalar('SELECT stock FROM produits WHERE id = ?', [(int) $pVente['id']]) === $stockAvantAnnul + 1 && (int) scalar("SELECT COUNT(*) FROM mouvements_stock WHERE produit_id = ? AND type = 'ajustement' AND quantite = 1 AND motif LIKE 'Annulation vente%Erreur de saisie (test HTTP)%'", [(int) $pVente['id']]) === 1);
ok('ADM-8', 'vente annulée conservée avec ses lignes (aucune suppression)', (int) scalar('SELECT COUNT(*) FROM lignes_vente WHERE vente_id = ?', [$vente2]) === 1);

$r = $admin->post('ventes', 'annuler', ['_csrf' => $tokenAdm, 'id' => $vente2, 'motif' => 'Seconde annulation']);
ok('ADM-9', 'seconde annulation de la même vente refusée (« déjà annulée »)', contient($r['body'], 'déjà annulée') && scalar('SELECT statut FROM ventes WHERE id = ?', [$vente2]) === 'annulee');

// Journal des actions : l'annulation y figure avec son motif
$r = $admin->get('journal', 'index', ['q' => 'Erreur de saisie (test HTTP)']);
ok('ADM-10', 'journal des actions : l\'annulation apparaît avec son motif (filtre de recherche)', $r['code'] === 200 && contient($r['body'], 'Annulation de la vente') && contient($r['body'], 'Erreur de saisie (test HTTP)') && sansErreur($r['body']));

$r = $admin->get('journal', 'index', ['entite' => 'ventes', 'action_journal' => 'annulation']);
ok('ADM-11', 'journal des actions : filtre par entité fonctionnel', $r['code'] === 200 && contient($r['body'], 'journal') && sansErreur($r['body']));

// Export CSV (bonus)
$r = $admin->get('ventes', 'export', [], false);
ok('ADM-12', 'export CSV : réponse 200 de type text/csv, pièce jointe nommée ventes_mbote_*.csv, en-tête de colonnes', $r['code'] === 200 && str_contains(strtolower($r['content_type']), 'text/csv') && str_contains($r['body'], 'Numero;Date;Client;Vendeur;Mode;Statut') && str_contains(strtolower($r['headers']), 'content-disposition: attachment') && str_contains(strtolower($r['headers']), 'ventes_mbote_'), 'code=' . $r['code'] . ' type=' . $r['content_type'] . ' headers=' . str_replace("\n", ' ', substr($r['headers'], 0, 400)));
ok('ADM-13', 'export CSV : la vente annulée y figure avec le statut « Annulée »', $row2 && str_contains($r['body'], (string) $row2['numero']) && str_contains($r['body'], 'Annulée'));
$rGer = $gerant->get('ventes', 'export', [], false);
ok('ADM-14', 'export CSV : également autorisé pour le gérant', $rGer['code'] === 200 && str_contains(strtolower($rGer['content_type']), 'text/csv'));

// Page de vente après annulation : bouton d'annulation masqué, trace visible
$r = $admin->get('ventes', 'show', ['id' => $vente2]);
ok('ADM-15', 'détail d\'une vente annulée : statut Annulée, motif affiché, plus de formulaire d\'annulation', $r['code'] === 200 && contient($r['body'], 'Vente annulée') && contient($r['body'], 'Erreur de saisie (test HTTP)') && !contient($r['body'], 'Annuler la vente') && sansErreur($r['body']));

/* =========================================================================
 * 5. Invariants finaux
 * ====================================================================== */
section('5. Invariants de la base après les tests HTTP');

ok('FIN-1', 'aucun stock négatif', (int) scalar('SELECT COUNT(*) FROM produits WHERE stock < 0') === 0);
ok('FIN-2', 'stock = Σ mouvements pour chaque produit', (int) scalar(
    "SELECT COUNT(*) FROM produits p WHERE p.stock <> (SELECT COALESCE(SUM(CASE m.type WHEN 'entree' THEN m.quantite WHEN 'sortie' THEN -m.quantite ELSE m.quantite END), 0) FROM mouvements_stock m WHERE m.produit_id = p.id)"
) === 0);
ok('FIN-3', 'aucune vente à crédit sans client', (int) scalar("SELECT COUNT(*) FROM ventes WHERE mode = 'credit' AND client_id IS NULL") === 0);
ok('FIN-4', '3 ventes en plus par rapport au départ (vente vendeur, vente annulée conservée, vente administrateur)', (int) scalar('SELECT COUNT(*) FROM ventes') === $nbVentesInit + 3);
ok('FIN-5', 'statut de toutes les ventes à crédit cohérent avec le reste dû', (int) scalar(
    "SELECT COUNT(*) FROM (SELECT v.statut, v.montant_total - v.acompte - (SELECT COALESCE(SUM(r.montant), 0) FROM remboursements r WHERE r.vente_id = v.id AND r.statut = 'valide') AS reste FROM ventes v WHERE v.mode = 'credit' AND v.statut <> 'annulee') t WHERE (t.reste = 0 AND t.statut <> 'soldee') OR (t.reste > 0 AND t.statut <> 'validee') OR t.reste < 0"
) === 0);

echo "\n" . str_repeat('─', 70) . "\n";
echo "Résultat : {$T['pass']} test(s) réussi(s), {$T['fail']} échec(s).\n";
if ($T['fail'] > 0) {
    echo "\nÉchecs :\n";
    foreach ($T['echecs'] as $e) {
        echo "  - {$e}\n";
    }
} else {
    echo "Sécurité (CSRF, rôles, accès anonyme) et règles serveur (RG3, RG5, RG6, RG8, RG11) vérifiées.\n";
}
echo "Rappel : ces tests créent des ventes → réimportez database/seed.sql pour restaurer la démonstration.\n";
exit($T['fail'] > 0 ? 1 : 0);
