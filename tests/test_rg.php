<?php
/**
 * Mboté Gestion — tests automatisés des règles de gestion (RG1 à RG11) et de la cohérence du jeu de données.
 *
 * Usage (ligne de commande, sans PHPUnit ni dépendance) :
 *     php tests/test_rg.php
 *
 * ⚠ Les tests créent des produits, clients, ventes, remboursements, appros et dépenses dans la base
 *   configurée (config/config.php). Ils vérifient la cohérence globale du jeu de données juste après,
 *   mais la base est modifiée : réimportez database/seed.sql pour revenir au jeu de démonstration :
 *     mysql -u root --default-character-set=utf8mb4 -e "source database/seed.sql"
 *
 * Code de sortie : 0 si tous les tests passent, 1 sinon.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Paginator;
use App\Models\Approvisionnement;
use App\Models\Client;
use App\Models\Depense;
use App\Models\Produit;
use App\Models\Rapport;
use App\Models\Remboursement;
use App\Models\Stock;
use App\Models\Utilisateur;
use App\Models\Vente;

$pdo = Database::pdo();

/* -------------------------------------------------------------------------
 * Mini-harnais de test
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

/** Vérifie qu'un appel lève une exception (DomainException ou PDOException) dont le message contient $contient. */
function refuse(string $id, string $libelle, callable $fn, ?string $contient = null): void
{
    try {
        $fn();
        ok($id, $libelle, false, 'aucune exception levée');
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        $ok = $contient === null || mb_stripos($msg, $contient) !== false;
        ok($id, "$libelle → refusé", $ok, mb_substr(preg_replace('/\s+/', ' ', $msg) ?? $msg, 0, 160));
    }
}

/** Valeur scalaire d'une requête SQL préparée. */
function scalar(string $sql, array $params = []): mixed
{
    $st = Database::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchColumn();
}

/** Crée un produit de test (catégorie 1) et retourne son id. */
function produitTest(string $suffixe, int $pa, int $pv, int $stock): int
{
    return Produit::create([
        'code'         => 'TST-' . $suffixe,
        'designation'  => 'Produit test ' . $suffixe,
        'categorie_id' => 1,
        'unite'        => 'pièce',
        'prix_achat'   => $pa,
        'prix_vente'   => $pv,
        'seuil_alerte' => 2,
        'image'        => null,
        'actif'        => 1,
    ], $stock, 1);
}

$aAdmin = 1;
$aGerant = 2;
$aVendeur = 3;
$today = date('Y-m-d');
$debut35 = date('Y-m-d', strtotime('-34 day'));
$salt = bin2hex(random_bytes(3));

echo "Mboté Gestion — tests RG (" . date('d/m/Y H:i:s') . ", base " . Config::get('db')['name'] . ")\n";

/* =========================================================================
 * 0. Socle : schéma, 14 tables InnoDB, comptes de test, sécurité de base
 * ====================================================================== */
section('0. Socle technique (schéma, comptes, helpers de sécurité)');

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
ok('SOCLE-1', '14 tables présentes dans la base', count($tables) === 14, 'tables=' . count($tables) . ' : ' . implode(', ', $tables));

$nonInno = (int) scalar("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND (ENGINE <> 'InnoDB' OR TABLE_COLLATION NOT LIKE 'utf8mb4%')");
ok('SOCLE-2', 'toutes les tables sont InnoDB et utf8mb4', $nonInno === 0, "tables non conformes={$nonInno}");

$roles = $pdo->query('SELECT libelle FROM roles ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
ok('SOCLE-3', 'rôles en base : administrateur, gerant, vendeur (minuscules)', $roles === ['administrateur', 'gerant', 'vendeur'], implode(',', $roles));

$comptes = ['admin' => 'admin123', 'gerant' => 'gerant123', 'vendeur' => 'vendeur123'];
$hashOk = true;
foreach ($comptes as $login => $mdp) {
    $u = Utilisateur::findByLogin($login);
    $hashOk = $hashOk && $u && password_verify($mdp, (string) $u['mot_de_passe_hash']) && str_starts_with((string) $u['mot_de_passe_hash'], '$2y$');
}
ok('SOCLE-4', 'comptes de test : mots de passe hachés (bcrypt) et vérifiés par password_verify', $hashOk);

ok('SOCLE-5', 'e() échappe le HTML et les guillemets (XSS)', e('<script>"\'&</script>') === '&lt;script&gt;&quot;&#039;&amp;&lt;/script&gt;', e('<script>"\'&</script>'));

$tok1 = Csrf::token();
$tok2 = Csrf::token();
ok('SOCLE-6', 'jeton CSRF : 64 caractères hexadécimaux, stable pour la session', preg_match('/^[a-f0-9]{64}$/', $tok1) === 1 && $tok1 === $tok2);
ok('SOCLE-7', 'champ CSRF caché présent dans Csrf::field()', str_contains(Csrf::field(), 'name="_csrf"') && str_contains(Csrf::field(), $tok1));
ok('SOCLE-8', 'Csrf::verify refuse un jeton erroné', Csrf::verify(str_repeat('a', 64)) === false || $tok1 === str_repeat('a', 64));

$pag = new Paginator(100, 12, 999);
ok('SOCLE-9', 'pagination : bornage de la page et calcul de l\'offset', $pag->pages === 9 && $pag->page === 9 && $pag->offset === 96 && $pag->from() === 97 && $pag->to() === 100);
$pagVide = new Paginator(0, 12, 1);
ok('SOCLE-10', 'pagination : liste vide gérée (1 page, from = 0)', $pagVide->pages === 1 && $pagVide->from() === 0 && $pagVide->to() === 0);

/* =========================================================================
 * 1. RG1 — FCFA entiers, sans décimale
 * ====================================================================== */
section('RG1 — montants entiers en FCFA');

ok('RG1-1', 'fcfa(1500) = « 1 500 FCFA » (sans décimale)', fcfa(1500) === '1 500 FCFA', fcfa(1500));
ok('RG1-2', 'fcfa(0) = « 0 FCFA » et nombre négatif formaté sans décimale', fcfa(0) === '0 FCFA' && fcfa(-2500) === '-2 500 FCFA', fcfa(-2500));
ok('RG1-3', 'num() arrondit à l\'entier (pas de séparateur décimal)', num(1234567.6) === '1 234 568', num(1234567.6));

$colsDecimales = (int) scalar("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE IN ('decimal','float','double','real')");
ok('RG1-4', 'aucune colonne décimale/float dans le schéma (montants = entiers)', $colsDecimales === 0, "colonnes={$colsDecimales}");

$incoherents = (int) scalar('SELECT COUNT(*) FROM ventes WHERE montant_total < 0 OR acompte < 0 OR acompte > montant_total');
ok('RG1-5', 'données : aucun montant négatif ni acompte > total', $incoherents === 0, "lignes={$incoherents}");

/* =========================================================================
 * 2. Seed : volume et cohérence du jeu de démonstration
 * ====================================================================== */
section('Jeu de données de démonstration (contrôles de cohérence)');

ok('SEED-1', 'au moins 30 produits', (int) scalar('SELECT COUNT(*) FROM produits') >= 30, 'produits=' . scalar('SELECT COUNT(*) FROM produits'));
ok('SEED-2', 'au moins 10 clients', (int) scalar('SELECT COUNT(*) FROM clients') >= 10, 'clients=' . scalar('SELECT COUNT(*) FROM clients'));
ok('SEED-3', 'au moins 50 ventes', (int) scalar('SELECT COUNT(*) FROM ventes') >= 50, 'ventes=' . scalar('SELECT COUNT(*) FROM ventes'));
ok('SEED-4', '3 rôles, 3 utilisateurs actifs, 5 catégories, 5 fournisseurs', (int) scalar('SELECT COUNT(*) FROM utilisateurs WHERE actif = 1') === 3 && (int) scalar('SELECT COUNT(*) FROM categories') >= 5 && (int) scalar('SELECT COUNT(*) FROM fournisseurs') >= 5);
ok('SEED-5', 'historique des ventes sur au moins 30 jours', (int) scalar('SELECT COUNT(DISTINCT DATE(date_vente)) FROM ventes') >= 30, 'jours=' . scalar('SELECT COUNT(DISTINCT DATE(date_vente)) FROM ventes'));
ok('SEED-6', 'aucune vente datée dans le futur', (int) scalar('SELECT COUNT(*) FROM ventes WHERE date_vente > NOW()') === 0);
ok('SEED-7', 'tous les produits ont une photo existante', (int) scalar("SELECT COUNT(*) FROM produits WHERE image IS NOT NULL AND image <> ''") === (int) scalar('SELECT COUNT(*) FROM produits'));
$imagesManquantes = 0;
foreach ($pdo->query("SELECT image FROM produits WHERE image IS NOT NULL AND image <> ''")->fetchAll(PDO::FETCH_COLUMN) as $img) {
    if (!is_file(PUBLIC_PATH . '/assets/img/produits/' . $img)) {
        $imagesManquantes++;
    }
}
ok('SEED-8', 'les fichiers photos produits existent sur le disque', $imagesManquantes === 0, "manquants={$imagesManquantes}");
ok('SEED-9', 'journal des actions alimenté (bonus)', (int) scalar('SELECT COUNT(*) FROM journal_actions') >= 100, 'actions=' . scalar('SELECT COUNT(*) FROM journal_actions'));
ok('SEED-10', 'paramètres boutique présents (config/boutique.json)', Config::boutique('nom', '') !== '' && is_file(ROOT_PATH . '/config/boutique.json'));

/* =========================================================================
 * 3. RG2 — prix de vente ≥ prix d'achat
 * ====================================================================== */
section('RG2 — prix de vente ≥ prix d\'achat');

$nbProduitsAvant = (int) scalar('SELECT COUNT(*) FROM produits');
refuse('RG2-1', 'création d\'un produit avec PV < PA', fn () => produitTest('RG2-KO-' . $salt, 1000, 800, 5));
ok('RG2-2', 'produit refusé non enregistré (transaction annulée)', (int) scalar('SELECT COUNT(*) FROM produits') === $nbProduitsAvant);
ok('RG2-3', 'données : aucun produit avec prix_vente < prix_achat', (int) scalar('SELECT COUNT(*) FROM produits WHERE prix_vente < prix_achat') === 0);

$p0 = produitTest('RG2-EGAL-' . $salt, 500, 500, 1);
ok('RG2-4', 'création autorisée avec PV = PA (égalité admise)', (int) scalar('SELECT COUNT(*) FROM produits WHERE id = ?', [$p0]) === 1);

$p1 = produitTest('RG2-' . $salt, 1000, 1500, 10);
refuse('RG2-5', 'modification d\'un produit avec PV < PA', function () use ($p1, $salt): void {
    Produit::update($p1, [
        'code' => 'TST-RG2-' . $salt, 'designation' => 'Produit test RG2', 'categorie_id' => 1, 'unite' => 'pièce',
        'prix_achat' => 1600, 'prix_vente' => 1500, 'seuil_alerte' => 2, 'image' => null, 'actif' => 1,
    ]);
});
ok('RG2-6', 'données : prix d\'achat inchangé après refus', (int) scalar('SELECT prix_achat FROM produits WHERE id = ?', [$p1]) === 1000);

refuse('RG2-7', 'approvisionnement avec prix d\'achat unitaire > prix de vente', fn () => Approvisionnement::creer(1, [['produit_id' => $p1, 'quantite' => 2, 'prix_achat_unitaire' => 1600]], $aGerant), 'RG2');
ok('RG2-8', 'appro refusé : stock et prix d\'achat inchangés', (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p1]) === 10 && (int) scalar('SELECT prix_achat FROM produits WHERE id = ?', [$p1]) === 1000);

/* =========================================================================
 * 4. RG4 — mouvements de stock motivés
 * ====================================================================== */
section('RG4 — mouvements de stock et ajustements motivés');

ok('RG4-1', 'stock initial tracé par un mouvement « entree » motivé', (int) scalar("SELECT COUNT(*) FROM mouvements_stock WHERE produit_id = ? AND type = 'entree' AND quantite = 10 AND motif LIKE 'Stock initial%'", [$p1]) === 1);
ok('RG4-2', 'création d\'un produit avec stock négatif refusée', (function (): bool {
    try { produitTest('NEG-' . bin2hex(random_bytes(2)), 100, 200, -1); return false; } catch (DomainException) { return true; }
})());

refuse('RG4-3', 'ajustement sans motif (vide)', fn () => Stock::ajuster($p1, 8, '   ', $aGerant), 'RG4');
refuse('RG4-4', 'ajustement avec motif trop court (< 3 caractères)', fn () => Stock::ajuster($p1, 8, 'ab', $aGerant), 'RG4');
refuse('RG4-5', 'ajustement vers une quantité négative', fn () => Stock::ajuster($p1, -1, 'Test quantité négative', $aGerant), 'négative');
refuse('RG4-6', 'ajustement sans écart (même quantité)', fn () => Stock::ajuster($p1, 10, 'Aucun changement attendu', $aGerant), 'aucun ajustement');

$aj = Stock::ajuster($p1, 8, 'Casse constatée lors du test automatisé', $aGerant);
$mvtAj = $pdo->query("SELECT * FROM mouvements_stock WHERE produit_id = {$p1} AND type = 'ajustement' ORDER BY id DESC LIMIT 1")->fetch();
ok('RG4-7', 'ajustement motivé : stock porté à 8, écart -2 tracé', $aj['ecart'] === -2 && (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p1]) === 8 && $mvtAj && (int) $mvtAj['quantite'] === -2 && str_contains((string) $mvtAj['motif'], 'Casse constatée'));
ok('RG4-8', 'ajustement journalisé (journal_actions)', (int) scalar("SELECT COUNT(*) FROM journal_actions WHERE action = 'ajustement' AND entite = 'produits' AND entite_id = ?", [$p1]) >= 1);
$aj2 = Stock::ajuster($p1, 10, 'Remise à niveau après test', $aGerant);
ok('RG4-9', 'ajustement positif : écart +2 tracé', $aj2['ecart'] === 2 && (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p1]) === 10);

ok('RG4-10', 'données : aucun mouvement sans motif', (int) scalar("SELECT COUNT(*) FROM mouvements_stock WHERE motif IS NULL OR TRIM(motif) = ''") === 0);
$stockIncoherent = (int) scalar(
    "SELECT COUNT(*) FROM produits p
     WHERE p.stock <> (SELECT COALESCE(SUM(CASE m.type WHEN 'entree' THEN m.quantite WHEN 'sortie' THEN -m.quantite ELSE m.quantite END), 0)
                       FROM mouvements_stock m WHERE m.produit_id = p.id)"
);
ok('RG4-11', 'données : pour chaque produit, stock = Σ mouvements (entrées +, sorties −, ajustements signés)', $stockIncoherent === 0, "produits incohérents={$stockIncoherent}");
ok('RG4-12', 'données : aucun stock négatif', (int) scalar('SELECT COUNT(*) FROM produits WHERE stock < 0') === 0);

/* =========================================================================
 * 5. RG3 & RG9 — vente : stock suffisant, marge figée par ligne
 * ====================================================================== */
section('RG3 / RG9 — contrôle du stock et marge figée à la vente');

$p2 = produitTest('RG3-' . $salt, 600, 1000, 3);
$nbVentesAvant = (int) scalar('SELECT COUNT(*) FROM ventes');

refuse('RG3-1', 'vente refusée si quantité demandée > stock (4 > 3)', fn () => Vente::creer($aVendeur, 'especes', null, 0, [['produit_id' => $p2, 'quantite' => 4]]), 'RG3');
ok('RG3-2', 'vente refusée : aucune vente créée, stock intact (3), aucun mouvement de sortie', (int) scalar('SELECT COUNT(*) FROM ventes') === $nbVentesAvant && (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p2]) === 3 && (int) scalar("SELECT COUNT(*) FROM mouvements_stock WHERE produit_id = ? AND type = 'sortie'", [$p2]) === 0);

refuse('RG3-3', 'vente avec panier vide refusée', fn () => Vente::creer($aVendeur, 'especes', null, 0, []), 'panier est vide');
refuse('RG3-4', 'vente avec mode de règlement invalide refusée', fn () => Vente::creer($aVendeur, 'cheque', null, 0, [['produit_id' => $p2, 'quantite' => 1]]), 'Mode de règlement invalide');
$pInactif = produitTest('INACTIF-' . $salt, 100, 200, 5);
$pdo->prepare('UPDATE produits SET actif = 0 WHERE id = ?')->execute([$pInactif]);
refuse('RG3-5', 'vente d\'un produit désactivé refusée', fn () => Vente::creer($aVendeur, 'especes', null, 0, [['produit_id' => $pInactif, 'quantite' => 1]]), "n'est plus disponible");

$resumeAvant = Rapport::resume($today, $today);
$venteEspeces = Vente::creer($aVendeur, 'especes', 1, 0, [['produit_id' => $p2, 'quantite' => 3]]);
$resumeApres = Rapport::resume($today, $today);
$ligne = $pdo->query("SELECT * FROM lignes_vente WHERE vente_id = {$venteEspeces['id']}")->fetch();
$venteRow = $pdo->query("SELECT * FROM ventes WHERE id = {$venteEspeces['id']}")->fetch();

ok('RG3-6', 'vente au comptant : total = 3 × 1 000 = 3 000 FCFA, stock 3 → 0', $venteEspeces['total'] === 3000 && (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p2]) === 0);
ok('RG3-7', 'vente au comptant : client_id forcé à NULL et acompte à 0', $venteRow['client_id'] === null && (int) $venteRow['acompte'] === 0 && $venteRow['statut'] === 'validee');
ok('RG3-8', 'numéro de vente généré au format V-0000', preg_match('/^V-\d{4}$/', (string) $venteRow['numero']) === 1, (string) $venteRow['numero']);
ok('RG3-9', 'mouvement de sortie motivé « Vente V-xxxx » (quantité positive, type sortie)', (int) scalar("SELECT COUNT(*) FROM mouvements_stock WHERE produit_id = ? AND type = 'sortie' AND quantite = 3 AND motif = ?", [$p2, 'Vente ' . $venteRow['numero']]) === 1);
ok('RG3-10', 'vente journalisée (action « vente »)', (int) scalar("SELECT COUNT(*) FROM journal_actions WHERE action = 'vente' AND entite = 'ventes' AND entite_id = ?", [$venteEspeces['id']]) === 1);

ok('RG9-1', 'marge de la ligne figée : (1 000 − 600) × 3 = 1 200 FCFA', (int) $ligne['prix_achat'] === 600 && (int) $ligne['prix_vente'] === 1000 && (int) $ligne['marge_ligne'] === 1200);
ok('RG9-2', 'la vente augmente la marge brute du jour de 1 200 FCFA exactement', $resumeApres['marge'] - $resumeAvant['marge'] === 1200, ($resumeApres['marge'] - $resumeAvant['marge']) . ' vs 1200');
ok('RG9-3', 'la vente augmente le CA du jour de 3 000 FCFA', $resumeApres['ca'] - $resumeAvant['ca'] === 3000);
ok('RG9-4', 'la vente ne modifie pas les dépenses du jour', $resumeApres['depenses'] === $resumeAvant['depenses']);

// Le prix d'achat du produit change APRÈS la vente : la marge de la ligne vendue ne doit pas bouger.
Produit::update($p2, [
    'code' => 'TST-RG3-' . $salt, 'designation' => 'Produit test RG3', 'categorie_id' => 1, 'unite' => 'pièce',
    'prix_achat' => 750, 'prix_vente' => 1000, 'seuil_alerte' => 2, 'image' => null, 'actif' => 1,
]);
$ligneApres = $pdo->query("SELECT * FROM lignes_vente WHERE vente_id = {$venteEspeces['id']}")->fetch();
$resumeApres2 = Rapport::resume($today, $today);
ok('RG9-5', 'prix d\'achat du produit modifié (600 → 750) : la marge figée de la ligne reste 1 200', (int) $ligneApres['prix_achat'] === 600 && (int) $ligneApres['marge_ligne'] === 1200);
ok('RG9-6', 'la marge brute du jour ne change pas après modification du prix d\'achat', $resumeApres2['marge'] === $resumeApres['marge']);
ok('RG9-7', 'données : chaque ligne respecte marge_ligne = (prix_vente − prix_achat) × quantite', (int) scalar('SELECT COUNT(*) FROM lignes_vente WHERE marge_ligne <> (prix_vente - prix_achat) * quantite') === 0);
ok('RG9-8', 'données : chaque ligne respecte prix_vente ≥ prix_achat', (int) scalar('SELECT COUNT(*) FROM lignes_vente WHERE prix_vente < prix_achat') === 0);
ok('RG9-9', 'données : montant_total de chaque vente = Σ quantité × prix_vente des lignes', (int) scalar(
    'SELECT COUNT(*) FROM ventes v WHERE v.montant_total <> (SELECT COALESCE(SUM(lv.quantite * lv.prix_vente), 0) FROM lignes_vente lv WHERE lv.vente_id = v.id)'
) === 0);

/* =========================================================================
 * 6. RG5, RG6, RG7, RG8 — crédit, plafond, remboursements, solde
 * ====================================================================== */
section('RG5 / RG6 / RG7 / RG8 — ventes à crédit, plafond et remboursements');

$p3 = produitTest('CREDIT-' . $salt, 500, 1000, 10);

// RG5
refuse('RG5-1', 'vente à crédit sans client refusée', fn () => Vente::creer($aVendeur, 'credit', null, 0, [['produit_id' => $p3, 'quantite' => 1]]), 'RG5');
refuse('RG5-2', 'vente à crédit avec un client inexistant refusée', fn () => Vente::creer($aVendeur, 'credit', 999999, 0, [['produit_id' => $p3, 'quantite' => 1]]), 'Client introuvable');
ok('RG5-3', 'données : aucune vente à crédit sans client', (int) scalar("SELECT COUNT(*) FROM ventes WHERE mode = 'credit' AND client_id IS NULL") === 0);
ok('RG5-4', 'ventes à crédit refusées : stock du produit intact (10)', (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p3]) === 10);

// RG6
$clientTest = Client::create(['nom' => 'Client Test RG ' . $salt, 'telephone' => '+242 06 000 00 00', 'quartier' => 'Bacongo', 'plafond_credit' => 1000]);
ok('RG6-1', 'client de test créé : plafond 1 000 FCFA, dette initiale 0', Client::dette($clientTest) === 0 && (int) scalar('SELECT plafond_credit FROM clients WHERE id = ?', [$clientTest]) === 1000);

refuse('RG6-2', 'crédit de 2 000 FCFA > plafond 1 000 (sans acompte) refusé', fn () => Vente::creer($aVendeur, 'credit', $clientTest, 0, [['produit_id' => $p3, 'quantite' => 2]]), 'RG6');
refuse('RG6-3', 'crédit de 2 000 avec acompte 800 → reste 1 200 > plafond 1 000 refusé', fn () => Vente::creer($aVendeur, 'credit', $clientTest, 800, [['produit_id' => $p3, 'quantite' => 2]]), 'RG6');
refuse('RG6-4', 'acompte supérieur au total refusé', fn () => Vente::creer($aVendeur, 'credit', $clientTest, 2500, [['produit_id' => $p3, 'quantite' => 2]]), 'acompte');
refuse('RG6-5', 'acompte négatif refusé', fn () => Vente::creer($aVendeur, 'credit', $clientTest, -100, [['produit_id' => $p3, 'quantite' => 1]]), 'négatif');
ok('RG6-6', 'après refus : stock intact (10), dette 0, aucune vente crédit pour ce client', (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p3]) === 10 && Client::dette($clientTest) === 0);

$c1 = Vente::creer($aVendeur, 'credit', $clientTest, 1000, [['produit_id' => $p3, 'quantite' => 2]]);
$v1 = $pdo->query("SELECT * FROM ventes WHERE id = {$c1['id']}")->fetch();
ok('RG6-7', 'crédit de 2 000 avec acompte 1 000 → reste 1 000 ≤ plafond : accepté', $c1['total'] === 2000 && $c1['reste'] === 1000 && $v1['statut'] === 'validee');
ok('RG6-8', 'stock décrémenté de 2 (10 → 8) et dette client = 1 000', (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p3]) === 8 && Client::dette($clientTest) === 1000);
ok('RG6-9', 'plafond atteint : disponible = 0', max(0, 1000 - Client::dette($clientTest)) === 0);

refuse('RG6-10', 'nouveau crédit de 1 000 alors que le plafond est atteint → refusé', fn () => Vente::creer($aVendeur, 'credit', $clientTest, 0, [['produit_id' => $p3, 'quantite' => 1]]), 'RG6');
refuse('RG6-11', 'nouveau crédit avec acompte 500 (reste 500) toujours > disponible 0 → refusé', fn () => Vente::creer($aVendeur, 'credit', $clientTest, 500, [['produit_id' => $p3, 'quantite' => 1]]), 'RG6');
ok('RG6-12', 'crédit entièrement payé par acompte (acompte = total) : accepté et statut « soldee »', (function () use ($aVendeur, $clientTest, $p3, &$cSoldee): bool {
    $cSoldee = Vente::creer($aVendeur, 'credit', $clientTest, 1000, [['produit_id' => $p3, 'quantite' => 1]]);
    $st = scalar('SELECT statut FROM ventes WHERE id = ?', [$cSoldee['id']]);
    return $cSoldee['reste'] === 0 && $st === 'soldee' && Client::dette($clientTest) === 1000;
})());
refuse('RG6-13', 'baisse du plafond client en dessous de la dette actuelle refusée', fn () => Client::update($clientTest, ['nom' => 'Client Test RG', 'telephone' => '+242 06 000 00 00', 'quartier' => 'Bacongo', 'plafond_credit' => 500]), 'inférieur à la dette');

// RG8
refuse('RG8-1', 'remboursement de 0 FCFA refusé', fn () => Remboursement::creer($c1['id'], 0, 'especes', $aVendeur), 'supérieur à 0');
refuse('RG8-2', 'remboursement négatif refusé', fn () => Remboursement::creer($c1['id'], -100, 'especes', $aVendeur), 'supérieur à 0');
refuse('RG8-3', 'remboursement supérieur au reste dû (1 001 > 1 000) refusé (RG8)', fn () => Remboursement::creer($c1['id'], 1001, 'especes', $aVendeur), 'RG8');
refuse('RG8-4', 'remboursement avec mode invalide (« credit ») refusé', fn () => Remboursement::creer($c1['id'], 100, 'credit', $aVendeur), 'Mode de remboursement invalide');
refuse('RG8-5', 'remboursement sur une vente au comptant refusé', fn () => Remboursement::creer($venteEspeces['id'], 100, 'especes', $aVendeur), "n'est pas une vente à crédit");
ok('RG8-6', 'remboursements refusés : dette inchangée (1 000) et aucun remboursement enregistré pour la vente', Client::dette($clientTest) === 1000 && (int) scalar('SELECT COUNT(*) FROM remboursements WHERE vente_id = ?', [$c1['id']]) === 0);

// RG7 / RG8 : remboursement partiel puis complet
$r1 = Remboursement::creer($c1['id'], 400, 'especes', $aVendeur);
ok('RG8-7', 'remboursement partiel de 400 : reste après = 600, vente toujours « validee »', $r1['reste_apres'] === 600 && $r1['soldee'] === false && scalar('SELECT statut FROM ventes WHERE id = ?', [$c1['id']]) === 'validee');
ok('RG7-1', 'reste = montant_total − acompte − Σ remboursements valides : 2 000 − 1 000 − 400 = 600', Vente::find($c1['id'])['reste'] === 600 && Client::dette($clientTest) === 600);
ok('RG7-2', 'numéro de remboursement au format R-0000', preg_match('/^R-\d{4}$/', $r1['numero']) === 1, $r1['numero']);

refuse('RG8-8', 'remboursement de 601 alors que le reste est 600 → refusé (RG8)', fn () => Remboursement::creer($c1['id'], 601, 'mobile', $aVendeur), 'RG8');

// Un second crédit qui tient dans le disponible retrouvé (600) : total 1 000, acompte 600 → reste 400.
$c2 = Vente::creer($aVendeur, 'credit', $clientTest, 600, [['produit_id' => $p3, 'quantite' => 1]]);
ok('RG6-14', 'après remboursement partiel, le disponible (600) permet un nouveau crédit de reste 400', $c2['reste'] === 400 && Client::dette($clientTest) === 1000);

$totalCreditsAvant = Rapport::creditsEnCours();
$r2 = Remboursement::creer($c1['id'], 600, 'mobile', $aVendeur);
$v1Apres = $pdo->query("SELECT * FROM ventes WHERE id = {$c1['id']}")->fetch();
ok('RG7-3', 'remboursement complet (600) : reste 0, vente passée automatiquement au statut « soldee »', $r2['reste_apres'] === 0 && $r2['soldee'] === true && $v1Apres['statut'] === 'soldee');
ok('RG7-4', 'dette du client après solde de la 1re vente = reste de la 2e vente = 400', Client::dette($clientTest) === 400);
ok('RG7-5', 'crédits en cours (Rapport) : total diminué de 600, vente soldée retirée du décompte', Rapport::creditsEnCours()['total'] === $totalCreditsAvant['total'] - 600 && Rapport::creditsEnCours()['nb'] === $totalCreditsAvant['nb'] - 1, $totalCreditsAvant['total'] . ' → ' . Rapport::creditsEnCours()['total'] . ' / nb ' . $totalCreditsAvant['nb'] . ' → ' . Rapport::creditsEnCours()['nb']);
refuse('RG7-6', 'nouveau remboursement sur une vente soldée refusé', fn () => Remboursement::creer($c1['id'], 1, 'especes', $aVendeur), 'déjà soldée');
ok('RG7-7', 'remboursement journalisé (action « remboursement »)', (int) scalar("SELECT COUNT(*) FROM journal_actions WHERE action = 'remboursement' AND entite = 'remboursements' AND entite_id = ?", [$r2['id']]) === 1);

/* =========================================================================
 * 7. RG11 — pas de suppression : annulation motivée par l'administrateur, avec trace
 * ====================================================================== */
section('RG11 — annulations motivées (vente, remboursement, approvisionnement)');

// Annulation d'un remboursement : la créance redevient due, la vente soldée redevient « validee ».
$annR2 = Remboursement::annuler($r2['id'], 'Erreur de saisie du montant (test)', $aAdmin);
$v1Rouverte = $pdo->query("SELECT * FROM ventes WHERE id = {$c1['id']}")->fetch();
$r2Row = $pdo->query("SELECT * FROM remboursements WHERE id = {$r2['id']}")->fetch();
ok('RG11-R1', 'remboursement annulé : statut « annule », motif, auteur et date d\'annulation tracés', $r2Row['statut'] === 'annule' && str_contains((string) $r2Row['motif_annulation'], 'Erreur de saisie') && (int) $r2Row['annule_par'] === $aAdmin && $r2Row['date_annulation'] !== null);
ok('RG11-R2', 'vente soldée rouverte : statut « validee », reste recalculé à 600, dette client 1 000', $v1Rouverte['statut'] === 'validee' && Vente::find($c1['id'])['reste'] === 600 && Client::dette($clientTest) === 1000);
refuse('RG11-R3', 'annulation d\'un remboursement déjà annulé refusée', fn () => Remboursement::annuler($r2['id'], 'Deuxième annulation', $aAdmin), 'déjà annulé');
refuse('RG11-R4', 'annulation d\'un remboursement sans motif (ou < 3 caractères) refusée', fn () => Remboursement::annuler($r1['id'], 'ab', $aAdmin), 'motif');
refuse('RG11-R5', 'annulation d\'un remboursement inexistant refusée', fn () => Remboursement::annuler(999999, 'Test inexistant', $aAdmin), 'introuvable');

$r3 = Remboursement::creer($c1['id'], 600, 'especes', $aVendeur); // solde à nouveau la vente 1
ok('RG11-R6', 'nouveau remboursement de 600 après annulation : vente 1 soldée', $r3['soldee'] === true && scalar('SELECT statut FROM ventes WHERE id = ?', [$c1['id']]) === 'soldee' && Client::dette($clientTest) === 400);
ok('RG11-R7', 'le remboursement annulé est conservé (aucune suppression) : 3 lignes pour la vente 1', (int) scalar('SELECT COUNT(*) FROM remboursements WHERE vente_id = ?', [$c1['id']]) === 3);
ok('RG11-R8', 'annulation de remboursement journalisée', (int) scalar("SELECT COUNT(*) FROM journal_actions WHERE action = 'annulation' AND entite = 'remboursements' AND entite_id = ?", [$r2['id']]) === 1);

// RG7 : cohérence globale statut / reste
ok('RG7-8', 'données : statut cohérent avec le reste pour toutes les ventes à crédit (reste 0 ⇔ soldée, reste > 0 ⇔ validée)', (int) scalar(
    "SELECT COUNT(*) FROM (
        SELECT v.statut,
               v.montant_total - v.acompte - (SELECT COALESCE(SUM(r.montant), 0) FROM remboursements r WHERE r.vente_id = v.id AND r.statut = 'valide') AS reste
        FROM ventes v WHERE v.mode = 'credit' AND v.statut <> 'annulee'
     ) t WHERE (t.reste = 0 AND t.statut <> 'soldee') OR (t.reste > 0 AND t.statut <> 'validee') OR t.reste < 0"
) === 0);
ok('RG7-9', 'données : Σ remboursements valides ≤ montant_total − acompte pour chaque vente', (int) scalar(
    "SELECT COUNT(*) FROM ventes v WHERE v.mode = 'credit' AND (SELECT COALESCE(SUM(r.montant), 0) FROM remboursements r WHERE r.vente_id = v.id AND r.statut = 'valide') > v.montant_total - v.acompte"
) === 0);
ok('RG7-10', 'données : créances clients (Client::stats) = total des crédits en cours (Rapport)', Client::stats()['creances'] === Rapport::creditsEnCours()['total'], Client::stats()['creances'] . ' vs ' . Rapport::creditsEnCours()['total']);
ok('RG7-11', 'données : aucun remboursement de montant ≤ 0', (int) scalar('SELECT COUNT(*) FROM remboursements WHERE montant <= 0') === 0);

// RG11 : annulation d'une vente (espèces) par l'administrateur
$p3StockAvantVente = (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p3]); // 8 - 1 (c2) = 7
$vente3 = Vente::creer($aVendeur, 'especes', null, 0, [['produit_id' => $p3, 'quantite' => 2]]);
$stockApresVente3 = (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p3]);
ok('RG11-V0', 'vente de test créée : stock diminué de 2', $stockApresVente3 === $p3StockAvantVente - 2, "{$p3StockAvantVente} → {$stockApresVente3}");

refuse('RG11-V1', 'annulation de vente sans motif refusée', fn () => Vente::annuler($vente3['id'], '   ', $aAdmin), 'motif');
refuse('RG11-V2', 'annulation de vente avec motif trop court refusée', fn () => Vente::annuler($vente3['id'], 'ab', $aAdmin), 'RG11');

$v3Numero = Vente::annuler($vente3['id'], 'Erreur de saisie (test automatisé)', $aAdmin);
$v3Row = $pdo->query("SELECT * FROM ventes WHERE id = {$vente3['id']}")->fetch();
ok('RG11-V3', 'vente annulée : statut « annulee », motif, auteur (admin) et date tracés', $v3Row['statut'] === 'annulee' && str_contains((string) $v3Row['motif_annulation'], 'Erreur de saisie') && (int) $v3Row['annule_par'] === $aAdmin && $v3Row['date_annulation'] !== null && $v3Numero === $v3Row['numero']);
ok('RG11-V4', 'stock restitué (+2)', (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p3]) === $stockApresVente3 + 2);
$mvtAnnul = $pdo->query("SELECT * FROM mouvements_stock WHERE produit_id = {$p3} AND type = 'ajustement' AND motif LIKE 'Annulation vente%' ORDER BY id DESC LIMIT 1")->fetch();
ok('RG11-V5', 'mouvement d\'ajustement motivé créé : +2, motif « Annulation vente V-xxxx : … »', $mvtAnnul && (int) $mvtAnnul['quantite'] === 2 && str_contains((string) $mvtAnnul['motif'], $v3Numero) && str_contains((string) $mvtAnnul['motif'], 'Erreur de saisie'));
ok('RG11-V6', 'annulation journalisée avec le motif', (int) scalar("SELECT COUNT(*) FROM journal_actions WHERE action = 'annulation' AND entite = 'ventes' AND entite_id = ? AND details LIKE '%Erreur de saisie%'", [$vente3['id']]) === 1);
ok('RG11-V7', 'la vente annulée et ses lignes sont conservées (aucune suppression)', (int) scalar('SELECT COUNT(*) FROM lignes_vente WHERE vente_id = ?', [$vente3['id']]) === 1);
refuse('RG11-V8', 'annulation d\'une vente déjà annulée refusée', fn () => Vente::annuler($vente3['id'], 'Seconde annulation', $aAdmin), 'déjà annulée');
ok('RG11-V9', 'vente annulée exclue du CA du jour', Rapport::resume($today, $today)['ca'] === (int) scalar("SELECT COALESCE(SUM(montant_total), 0) FROM ventes WHERE statut <> 'annulee' AND DATE(date_vente) = ?", [$today]));
ok('RG11-V10', 'vente annulée exclue des crédits en cours et de la dette client', Client::dette($clientTest) === 400);

refuse('RG11-V11', 'annulation d\'une vente à crédit comportant un remboursement valide refusée', fn () => Vente::annuler($c1['id'], 'Tentative sur crédit remboursé', $aAdmin), 'remboursements valides');
ok('RG11-V12', 'vente à crédit refusée : statut inchangé (soldee)', scalar('SELECT statut FROM ventes WHERE id = ?', [$c1['id']]) === 'soldee');
refuse('RG11-V13', 'annulation d\'une vente inexistante refusée', fn () => Vente::annuler(999999, 'Test inexistant', $aAdmin), 'introuvable');
refuse('RG11-V14', 'suppression SQL directe d\'une vente bloquée par les clés étrangères', fn () => $pdo->exec('DELETE FROM ventes WHERE id = ' . (int) $vente3['id']));
ok('RG11-V15', 'la vente est toujours présente après la tentative de suppression', (int) scalar('SELECT COUNT(*) FROM ventes WHERE id = ?', [$vente3['id']]) === 1);

// RG11 : annulation d'un approvisionnement
$p4 = produitTest('APPRO-' . $salt, 200, 400, 2);
$appro1 = Approvisionnement::creer(1, [['produit_id' => $p4, 'quantite' => 5, 'prix_achat_unitaire' => 250]], $aGerant);
$p4Apres = $pdo->query("SELECT * FROM produits WHERE id = {$p4}")->fetch();
$approRow = $pdo->query("SELECT * FROM approvisionnements WHERE id = {$appro1['id']}")->fetch();
ok('RG11-A0', 'approvisionnement créé : stock 2 → 7, prix d\'achat mis à jour (200 → 250), total 1 250 FCFA', (int) $p4Apres['stock'] === 7 && (int) $p4Apres['prix_achat'] === 250 && $appro1['total'] === 1250);
ok('RG11-A1', 'approvisionnement : numéro A-0000, ligne enregistrée, mouvement « entree » motivé', preg_match('/^A-\d{4}$/', (string) $approRow['numero']) === 1 && (int) scalar('SELECT COUNT(*) FROM lignes_appro WHERE appro_id = ? AND quantite = 5 AND prix_achat_unitaire = 250', [$appro1['id']]) === 1 && (int) scalar("SELECT COUNT(*) FROM mouvements_stock WHERE produit_id = ? AND type = 'entree' AND quantite = 5 AND motif LIKE ?", [$p4, 'Approvisionnement ' . $approRow['numero'] . '%']) === 1);
refuse('RG11-A2', 'annulation d\'appro sans motif refusée', fn () => Approvisionnement::annuler($appro1['id'], '', $aAdmin), 'motif');
Approvisionnement::annuler($appro1['id'], 'Facture fournisseur erronée (test)', $aAdmin);
$approApres = $pdo->query("SELECT * FROM approvisionnements WHERE id = {$appro1['id']}")->fetch();
ok('RG11-A3', 'approvisionnement annulé : statut « annule », motif et auteur tracés, stock restitué (7 → 2)', $approApres['statut'] === 'annule' && str_contains((string) $approApres['motif_annulation'], 'Facture fournisseur') && (int) $approApres['annule_par'] === $aAdmin && (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p4]) === 2);
ok('RG11-A4', 'mouvement contraire motivé créé (−5, type ajustement)', (int) scalar("SELECT COUNT(*) FROM mouvements_stock WHERE produit_id = ? AND type = 'ajustement' AND quantite = -5 AND motif LIKE 'Annulation appro%'", [$p4]) === 1);
ok('RG11-A5', 'annulation d\'appro journalisée et lignes conservées', (int) scalar("SELECT COUNT(*) FROM journal_actions WHERE action = 'annulation' AND entite = 'approvisionnements' AND entite_id = ?", [$appro1['id']]) === 1 && (int) scalar('SELECT COUNT(*) FROM lignes_appro WHERE appro_id = ?', [$appro1['id']]) === 1);
refuse('RG11-A6', 'annulation d\'un appro déjà annulé refusée', fn () => Approvisionnement::annuler($appro1['id'], 'Deuxième annulation', $aAdmin), 'déjà annulé');

$appro2 = Approvisionnement::creer(1, [['produit_id' => $p4, 'quantite' => 3, 'prix_achat_unitaire' => 200]], $aGerant);
ok('RG11-A7', 'deuxième appro : stock 2 → 5, prix d\'achat 200', (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p4]) === 5 && (int) scalar('SELECT prix_achat FROM produits WHERE id = ?', [$p4]) === 200);
$venteP4 = Vente::creer($aVendeur, 'especes', null, 0, [['produit_id' => $p4, 'quantite' => 4]]);
ok('RG11-A8', 'vente de 4 unités : stock 5 → 1', (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p4]) === 1);
refuse('RG11-A9', 'annulation de l\'appro refusée car le stock actuel (1) < quantité entrée (3)', fn () => Approvisionnement::annuler($appro2['id'], 'Tentative après ventes', $aAdmin), 'stock actuel');
ok('RG11-A10', 'appro refusé : statut toujours « valide » et stock inchangé (1)', scalar('SELECT statut FROM approvisionnements WHERE id = ?', [$appro2['id']]) === 'valide' && (int) scalar('SELECT stock FROM produits WHERE id = ?', [$p4]) === 1);

/* =========================================================================
 * 8. RG10 — bénéfice net = Σ marges brutes − Σ dépenses
 * ====================================================================== */
section('RG10 — bénéfice net = marge brute − dépenses');

$periodeVideDebut = '2001-01-01';
$periodeVideFin = '2001-01-31';
$rv = Rapport::resume($periodeVideDebut, $periodeVideFin);
ok('RG10-1', 'période sans activité : CA, marge, dépenses et bénéfice à 0', $rv['ca'] === 0 && $rv['marge'] === 0 && $rv['depenses'] === 0 && $rv['benefice'] === 0 && $rv['nb_ventes'] === 0);

refuse('RG10-2', 'dépense avec catégorie inconnue refusée', fn () => Depense::creer('Test', 'Catégorie inventée', 1000, $today, $aAdmin), 'catégorie');
refuse('RG10-3', 'dépense avec montant nul ou négatif refusée', fn () => Depense::creer('Test', 'Loyer', 0, $today, $aAdmin), 'montant');

$depTest = Depense::creer('Loyer fictif de test RG10', 'Loyer', 5000, '2001-01-15', $aAdmin);
$rv = Rapport::resume($periodeVideDebut, $periodeVideFin);
ok('RG10-4', 'dépense de 5 000 sans vente : dépenses 5 000, bénéfice net −5 000', $rv['depenses'] === 5000 && $rv['marge'] === 0 && $rv['benefice'] === -5000);

Depense::modifier($depTest, 'Loyer fictif de test RG10 (corrigé)', 'Loyer', 3000, '2001-01-15');
$rv = Rapport::resume($periodeVideDebut, $periodeVideFin);
ok('RG10-5', 'dépense modifiée à 3 000 : bénéfice net −3 000', $rv['depenses'] === 3000 && $rv['benefice'] === -3000);

Depense::supprimer($depTest);
$rv = Rapport::resume($periodeVideDebut, $periodeVideFin);
ok('RG10-6', 'dépense supprimée (admin) : bénéfice net revient à 0', $rv['depenses'] === 0 && $rv['benefice'] === 0);
ok('RG10-7', 'création et suppression de dépense journalisées', (int) scalar("SELECT COUNT(*) FROM journal_actions WHERE entite = 'depenses' AND entite_id = ? AND action IN ('depense','suppression')", [$depTest]) >= 2);

$r1Jour = Rapport::resume($today, $today);
$depJour = Depense::creer('Transport test RG10', 'Transport', 1000, $today, $aGerant);
$r2Jour = Rapport::resume($today, $today);
ok('RG10-8', 'dépense du jour (1 000) : dépenses +1 000 et bénéfice net −1 000 exactement', $r2Jour['depenses'] - $r1Jour['depenses'] === 1000 && $r2Jour['benefice'] === $r1Jour['benefice'] - 1000 && $r2Jour['marge'] === $r1Jour['marge']);
Depense::supprimer($depJour);

// RG10 sur 35 jours + cohérence avec les données brutes
$res = Rapport::resume($debut35, $today);
$margeSql = (int) scalar("SELECT COALESCE(SUM(lv.marge_ligne), 0) FROM lignes_vente lv JOIN ventes v ON v.id = lv.vente_id WHERE v.statut <> 'annulee' AND DATE(v.date_vente) BETWEEN ? AND ?", [$debut35, $today]);
$depSql = (int) scalar('SELECT COALESCE(SUM(montant), 0) FROM depenses WHERE DATE(date_depense) BETWEEN ? AND ?', [$debut35, $today]);
ok('RG10-9', 'période de 35 jours : marge brute = Σ marge_ligne des ventes non annulées', $res['marge'] === $margeSql, $res['marge'] . ' vs ' . $margeSql);
ok('RG10-10', 'période de 35 jours : dépenses = Σ depenses de la période', $res['depenses'] === $depSql, $res['depenses'] . ' vs ' . $depSql);
ok('RG10-11', 'période de 35 jours : bénéfice net = marge brute − dépenses', $res['benefice'] === $res['marge'] - $res['depenses'] && $res['benefice'] === $margeSql - $depSql);
ok('RG10-12', 'période de 35 jours : CA = Σ montant_total des ventes non annulées', $res['ca'] === (int) scalar("SELECT COALESCE(SUM(montant_total), 0) FROM ventes WHERE statut <> 'annulee' AND DATE(date_vente) BETWEEN ? AND ?", [$debut35, $today]));
ok('RG10-13', 'nb ventes = nb comptant + nb crédit', $res['nb_ventes'] === $res['nb_comptant'] + $res['nb_credit'] && $res['nb_ventes'] > 0);

// Série, top produits, modes, clients endettés (module 9)
$debut20 = date('Y-m-d', strtotime('-19 day'));
$res20 = Rapport::resume($debut20, $today);
$serie = Rapport::serie($debut20, $today);
$serieCa = array_sum(array_column($serie, 'ca'));
$serieMarge = array_sum(array_column($serie, 'marge'));
ok('RG10-14', 'série journalière (20 jours ≤ 31) : 20 points, Σ CA et Σ marge égaux au résumé', count($serie) === 20 && $serieCa === $res20['ca'] && $serieMarge === $res20['marge'], 'points=' . count($serie) . " ca={$serieCa}/{$res20['ca']} marge={$serieMarge}/{$res20['marge']}");
$serie35 = Rapport::serie($debut35, $today);
$moisAttendus = 0;
$curMois = strtotime(date('Y-m-01', strtotime($debut35)));
while ($curMois <= strtotime(date('Y-m-01', strtotime($today)))) {
    $moisAttendus++;
    $curMois = strtotime('+1 month', $curMois);
}
ok('RG10-15', 'période > 31 jours : série regroupée par mois, Σ CA et Σ marge égaux au résumé', count($serie35) === $moisAttendus && $moisAttendus >= 2 && array_sum(array_column($serie35, 'ca')) === $res['ca'] && array_sum(array_column($serie35, 'marge')) === $res['marge'], 'points=' . count($serie35) . " attendus={$moisAttendus}");
$top = Rapport::topProduits($debut35, $today, 5);
ok('RG10-16', 'top 5 produits : 5 lignes triées par quantité décroissante', count($top) === 5 && (int) $top[0]['qte'] >= (int) $top[4]['qte']);
$modes = Rapport::ventesParMode($debut35, $today);
ok('RG10-17', 'ventes par mode : Σ CA des modes = CA du résumé', array_sum(array_map('intval', array_column($modes, 'ca'))) === $res['ca']);
$endettes = Client::plusEndettes(5);
$dettes = array_map('intval', array_column($endettes, 'dette'));
$dettesTri = $dettes;
rsort($dettesTri);
ok('RG10-18', 'clients les plus endettés : triés par dette décroissante, tous débiteurs', $dettes === $dettesTri && count(array_filter($dettes, fn ($d) => $d <= 0)) === 0);

/* =========================================================================
 * 9. Bonus : rappels WhatsApp / SMS, journal, paramètres
 * ====================================================================== */
section('Bonus — rappels de dette (WhatsApp / SMS), journal, paramètres');

$cli = ['nom' => 'M. Exemple', 'dette' => 12500, 'telephone' => '+242 06 412 01 01'];
$msg = message_rappel($cli);
ok('BONUS-1', 'message de rappel : nom du client, solde en FCFA et nom de la boutique', str_contains($msg, 'M. Exemple') && str_contains($msg, '12 500 FCFA') && str_contains($msg, (string) Config::boutique('nom', 'Mboté')));
ok('BONUS-2', 'lien WhatsApp wa.me : numéro sans espaces et message encodé', wa_link($cli['telephone'], $msg) === 'https://wa.me/242064120101?text=' . rawurlencode($msg));
ok('BONUS-3', 'lien SMS : sms:+numéro et corps encodé', sms_link($cli['telephone'], $msg) === 'sms:+242064120101?body=' . rawurlencode($msg));
ok('BONUS-4', 'numéro absent : aucun lien généré (null)', wa_link('', 'test') === null && sms_link(null, 'test') === null);
ok('BONUS-5', 'journal : chaque entrée a une action, une entité et une date', (int) scalar("SELECT COUNT(*) FROM journal_actions WHERE action = '' OR entite = '' OR date_action IS NULL") === 0);
ok('BONUS-6', 'journal : trace des connexions, ventes, remboursements, appros, annulations', count($pdo->query("SELECT DISTINCT action FROM journal_actions")->fetchAll(PDO::FETCH_COLUMN)) >= 6);

/* =========================================================================
 * Bilan
 * ====================================================================== */
echo "\n" . str_repeat('─', 70) . "\n";
echo "Résultat : {$T['pass']} test(s) réussi(s), {$T['fail']} échec(s).\n";
if ($T['fail'] > 0) {
    echo "\nÉchecs :\n";
    foreach ($T['echecs'] as $e) {
        echo "  - {$e}\n";
    }
} else {
    echo "Toutes les règles de gestion (RG1 à RG11) et la cohérence du jeu de données sont vérifiées.\n";
}
echo "Rappel : ces tests modifient la base → réimportez database/seed.sql pour restaurer la démonstration.\n";
exit($T['fail'] > 0 ? 1 : 0);
