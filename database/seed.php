<?php
/**
 * Mboté Gestion — Générateur du jeu de données de démonstration (database/seed.sql).
 *
 * Usage (CLI) :  php database/seed.php
 * Le script n'a pas besoin de la base pour générer le fichier SQL. Il simule de façon
 * déterministe l'activité de la boutique sur les 35 derniers jours (dates relatives à
 * aujourd'hui) : approvisionnements, ventes, remboursements, annulations, dépenses,
 * mouvements de stock et journal des actions, dans le respect des règles RG1 à RG11.
 *
 * Import :  mysql -u root < database/schema.sql
 *           mysql -u root < database/seed.sql
 *           (ou phpMyAdmin > Importer)
 */
declare(strict_types=1);

date_default_timezone_set('Africa/Brazzaville');

$root = dirname(__DIR__);
$outFile = __DIR__ . '/seed.sql';

/* =====================================================================
   Utilitaires
   ===================================================================== */
function s(?string $v): string
{
    if ($v === null) {
        return 'NULL';
    }
    return "'" . str_replace(["\\", "'", "\r", "\n"], ["\\\\", "''", "\\r", "\\n"], $v) . "'";
}

function fmt_date(DateTimeInterface $d): string
{
    return $d->format('Y-m-d H:i:s');
}

/** Minuit local du jour décalé de $offset jours (0 = aujourd'hui, positif = passé). */
function day_midnight(int $offset): DateTimeImmutable
{
    return (new DateTimeImmutable('today'))->modify("-{$offset} days");
}

function at(int $offset, string $hms): string
{
    return day_midnight($offset)->format('Y-m-d') . ' ' . $hms;
}

function h(int $hour, int $min = 0): string
{
    return sprintf('%02d:%02d:00', $hour, $min);
}

/** Montant FCFA formaté pour les libellés du journal (comme le helper fcfa()). */
function mf(int $n): string
{
    return number_format($n, 0, ',', ' ') . ' FCFA';
}

function mode_label(string $mode): string
{
    return match ($mode) {
        'especes' => 'Espèces',
        'mobile'  => 'Mobile Money',
        'credit'  => 'Crédit',
        default   => $mode,
    };
}

/**
 * Génère les horodatages des ventes d'une journée.
 * Aujourd'hui : les ventes sont réparties entre l'ouverture (ou minuit) et l'heure actuelle,
 * afin qu'aucune vente ne soit datée dans le futur.
 * @return int[] timestamps triés
 */
function sale_times(int $offset, int $n): array
{
    $times = [];
    if ($offset > 0) {
        $mid = day_midnight($offset)->getTimestamp();
        for ($i = 0; $i < $n; $i++) {
            $times[] = $mid + mt_rand(8 * 3600, 19 * 3600 + 1800);
        }
    } else {
        $mid = day_midnight(0)->getTimestamp();
        $now = time();
        $open = $mid + 8 * 3600;
        $start = $now >= $open + 1800 ? $open : $mid + 300;
        $end = $now - 90;
        if ($end <= $start) {
            $start = $mid;
            $end = max($start + 60, $now - 5);
        }
        $span = max(60, $end - $start);
        $seg = $span / $n;
        for ($i = 0; $i < $n; $i++) {
            $ts = (int) round($start + $seg * $i + mt_rand(0, max(0, (int) $seg - 5)));
            if ($ts > $end) {
                $ts = (int) $end;
            }
            $times[] = $ts;
        }
    }
    sort($times);
    return $times;
}

/* =====================================================================
   1. Référentiel : rôles, utilisateurs, catégories, fournisseurs, clients
   ===================================================================== */
$roles = [
    ['id' => 1, 'libelle' => 'administrateur', 'description' => 'Accès complet : utilisateurs, paramètres, rapports, annulations.'],
    ['id' => 2, 'libelle' => 'gerant', 'description' => 'Produits, fournisseurs, approvisionnements, clients, ventes, remboursements, dépenses et rapports.'],
    ['id' => 3, 'libelle' => 'vendeur', 'description' => 'Caisse : ventes comptant et à crédit, remboursements, consultation du stock et des clients.'],
];

// Utilisateurs de test : admin / admin123, gerant / gerant123, vendeur / vendeur123
$users = [
    ['id' => 1, 'nom' => 'Pavel Ndinga', 'login' => 'admin', 'password' => 'admin123', 'role_id' => 1, 'actif' => 1],
    ['id' => 2, 'nom' => 'Mireille Bakala', 'login' => 'gerant', 'password' => 'gerant123', 'role_id' => 2, 'actif' => 1],
    ['id' => 3, 'nom' => 'Prince Samba', 'login' => 'vendeur', 'password' => 'vendeur123', 'role_id' => 3, 'actif' => 1],
];

$categories = [
    ['id' => 1, 'nom' => 'Boissons', 'description' => 'Bières, sodas, eaux minérales et jus.'],
    ['id' => 2, 'nom' => 'Alimentation', 'description' => 'Produits de première nécessité et épicerie.'],
    ['id' => 3, 'nom' => 'Hygiène', 'description' => 'Soins du corps, hygiène bucco-dentaire et papier.'],
    ['id' => 4, 'nom' => 'Entretien', 'description' => 'Détergents, désinfectants et produits ménagers.'],
    ['id' => 5, 'nom' => 'Quincaillerie', 'description' => 'Matériaux de construction, éclairage et petites fournitures.'],
];

$fournisseurs = [
    ['id' => 1, 'nom' => 'La Congolaise de Distribution (LCD)', 'telephone' => '+242 06 555 01 01', 'adresse' => 'Avenue de la Paix, Bacongo'],
    ['id' => 2, 'nom' => 'Éts Mavoungou & Fils', 'telephone' => '+242 06 555 02 02', 'adresse' => 'Marché Total, Bacongo'],
    ['id' => 3, 'nom' => 'Brasseries du Congo (Bralico)', 'telephone' => '+242 06 555 03 03', 'adresse' => 'Route de l\'OUA, Brazzaville'],
    ['id' => 4, 'nom' => 'SOTEXCO Import', 'telephone' => '+242 06 555 04 04', 'adresse' => 'Zone portuaire, Brazzaville'],
    ['id' => 5, 'nom' => 'Quincaillerie du Marché', 'telephone' => '+242 06 555 05 05', 'adresse' => 'Avenue Matsoua, Moungali'],
];

$clients = [
    ['id' => 1, 'nom' => 'Mme Sylvie Ondongo', 'telephone' => '+242 06 412 01 01', 'quartier' => 'Bacongo', 'plafond_credit' => 50000],
    ['id' => 2, 'nom' => 'M. Jean-Claude Moukoko', 'telephone' => '+242 06 412 02 02', 'quartier' => 'Bacongo', 'plafond_credit' => 80000],
    ['id' => 3, 'nom' => 'Mme Antoinette Loubaki', 'telephone' => '+242 06 412 03 03', 'quartier' => 'Moungali', 'plafond_credit' => 40000],
    ['id' => 4, 'nom' => 'M. Destin Okemba', 'telephone' => '+242 06 412 04 04', 'quartier' => 'Poto-Poto', 'plafond_credit' => 60000],
    ['id' => 5, 'nom' => 'Mme Grâce Nkounkou', 'telephone' => '+242 06 412 05 05', 'quartier' => 'Makélékélé', 'plafond_credit' => 30000],
    ['id' => 6, 'nom' => 'M. Pascal Bantsimba', 'telephone' => '+242 06 412 06 06', 'quartier' => 'Bacongo', 'plafond_credit' => 100000],
    ['id' => 7, 'nom' => 'Mme Chantal Mavoungou', 'telephone' => '+242 06 412 07 07', 'quartier' => 'Moungali', 'plafond_credit' => 45000],
    ['id' => 8, 'nom' => 'M. Rodrigue Ibara', 'telephone' => '+242 06 412 08 08', 'quartier' => 'Talangaï', 'plafond_credit' => 35000],
    ['id' => 9, 'nom' => 'Mme Léonie Kimbembé', 'telephone' => '+242 06 412 09 09', 'quartier' => 'Poto-Poto', 'plafond_credit' => 25000],
    ['id' => 10, 'nom' => 'M. Franck Malonga', 'telephone' => '+242 06 412 10 10', 'quartier' => 'Ouenzé', 'plafond_credit' => 70000],
];

/* =====================================================================
   2. Catalogue : 41 produits avec les photos réelles (public/assets/img/produits)
   ===================================================================== */
// [slug image, désignation, catégorie, unité, prix achat, prix vente, seuil alerte, stock initial, poids ventes, stock protégé]
$catalogue = [
    // Boissons
    ['biere-mutzig-33cl', 'Bière Mutzig 33 cl', 1, 'pièce', 550, 700, 12, 90, 9, false],
    ['coca-cola-1l5', 'Coca-Cola 1,5 L', 1, 'pièce', 900, 1200, 8, 60, 8, false],
    ['fanta-orange-1l5', 'Fanta Orange 1,5 L', 1, 'pièce', 900, 1200, 8, 48, 6, false],
    ['jus-orange-1l', 'Jus d\'orange 1 L', 1, 'bouteille', 1100, 1500, 6, 36, 4, false],
    ['mayi-eau-1l5', 'Eau minérale Mayi 1,5 L', 1, 'pièce', 350, 500, 12, 96, 9, false],
    ['primus-66cl', 'Bière Primus 66 cl', 1, 'pièce', 650, 850, 12, 84, 9, false],
    ['boisson-energetique-250ml', 'Boisson énergétique 250 ml', 1, 'canette', 700, 1000, 8, 48, 4, false],
    // Alimentation
    ['biscuits-200g', 'Biscuits secs 200 g', 2, 'paquet', 500, 750, 8, 48, 5, false],
    ['cafe-soluble-50g', 'Café soluble 50 g', 2, 'pot', 1500, 2000, 6, 24, 3, false],
    ['farine-1kg', 'Farine de blé 1 kg', 2, 'paquet', 800, 1100, 8, 40, 4, false],
    ['haricots-rouges-1kg', 'Haricots rouges 1 kg', 2, 'paquet', 1300, 1800, 6, 30, 3, false],
    ['huile-palme-1l', 'Huile de palme 1 L', 2, 'bouteille', 1500, 2000, 8, 48, 5, false],
    ['huile-vegetale-1l', 'Huile végétale 1 L', 2, 'bouteille', 1700, 2200, 8, 48, 6, false],
    ['lait-candia-1l', 'Lait Candia 1 L', 2, 'brique', 800, 1050, 8, 48, 5, false],
    ['lait-poudre-400g', 'Lait en poudre 400 g', 2, 'boîte', 2500, 3200, 6, 24, 3, false],
    ['pain-de-mie', 'Pain de mie', 2, 'paquet', 900, 1300, 6, 30, 4, false],
    ['riz-local-1kg', 'Riz local 1 kg', 2, 'sac', 700, 1000, 12, 96, 9, false],
    ['riz-parfume-5kg', 'Riz parfumé 5 kg', 2, 'sac', 5500, 7000, 5, 32, 5, false],
    ['sardines-125g', 'Sardines 125 g', 2, 'boîte', 650, 900, 8, 48, 4, false],
    ['sel-1kg', 'Sel de cuisine 1 kg', 2, 'paquet', 250, 400, 10, 20, 5, true],
    ['spaghetti-500g', 'Spaghetti 500 g', 2, 'paquet', 450, 650, 10, 60, 5, false],
    ['sucre-1kg', 'Sucre en poudre 1 kg', 2, 'paquet', 750, 1000, 10, 72, 7, false],
    ['the-25-sachets', 'Thé 25 sachets', 2, 'boîte', 900, 1300, 8, 11, 4, true],
    ['tomate-concentree-70g', 'Tomate concentrée 70 g', 2, 'boîte', 200, 300, 12, 72, 6, false],
    // Hygiène
    ['creme-nivea-150ml', 'Crème Nivea 150 ml', 3, 'pot', 2500, 3300, 5, 24, 3, false],
    ['dentifrice-75ml', 'Dentifrice 75 ml', 3, 'tube', 900, 1300, 8, 42, 4, false],
    ['gel-douche-250ml', 'Gel douche 250 ml', 3, 'flacon', 1200, 1800, 6, 30, 4, false],
    ['papier-hygienique-x4', 'Papier hygiénique x4', 3, 'paquet', 1300, 1900, 6, 30, 4, false],
    ['savon-toilette-150g', 'Savon de toilette 150 g', 3, 'pièce', 400, 600, 12, 72, 6, false],
    ['shampoing-400ml', 'Shampoing 400 ml', 3, 'flacon', 2200, 3000, 5, 24, 3, false],
    // Entretien
    ['detergent-omo-500g', 'Détergent Omo 500 g', 4, 'paquet', 1300, 1800, 8, 42, 5, false],
    ['insecticide-400ml', 'Insecticide 400 ml', 4, 'bombe', 2000, 2800, 6, 30, 3, false],
    ['javel-1l', 'Eau de Javel 1 L', 4, 'bouteille', 500, 800, 10, 48, 4, false],
    ['liquide-vaisselle-500ml', 'Liquide vaisselle 500 ml', 4, 'flacon', 1000, 1500, 8, 36, 4, false],
    ['savon-menage', 'Savon de ménage', 4, 'pièce', 300, 500, 10, 18, 5, true],
    // Quincaillerie
    ['allumettes', 'Allumettes (paquet de 10 boîtes)', 5, 'paquet', 50, 100, 15, 26, 6, true],
    ['ampoule-led-9w', 'Ampoule LED 9 W', 5, 'pièce', 1000, 1500, 8, 12, 3, true],
    ['bougie', 'Bougie', 5, 'pièce', 150, 250, 12, 22, 4, true],
    ['ciment-50kg', 'Ciment 50 kg', 5, 'sac', 6500, 7500, 6, 40, 5, false],
    ['clous-5cm', 'Clous 5 cm (sachet)', 5, 'sachet', 300, 500, 10, 60, 4, false],
    ['piles-lr6', 'Piles LR6 (lot de 4)', 5, 'blister', 900, 1400, 6, 10, 3, true],
];

$produits = [];
$weighted = [];
$lowIds = [];
$creationDate = at(40, '08:00:00');
foreach ($catalogue as $i => $row) {
    $pid = $i + 1;
    $image = $row[0] . '.jpg';
    if (!is_file($root . '/public/assets/img/produits/' . $image)) {
        fwrite(STDERR, "Image manquante : {$image}\n");
        exit(1);
    }
    $produits[$pid] = [
        'id' => $pid, 'code' => sprintf('PRD-%03d', $pid), 'designation' => $row[1], 'categorie_id' => $row[2],
        'unite' => $row[3], 'prix_achat' => $row[4], 'prix_vente' => $row[5], 'seuil_alerte' => $row[6],
        'stock_initial' => $row[7], 'stock' => $row[7], 'image' => $image, 'actif' => 1,
        'poids' => $row[8], 'low' => $row[9],
    ];
    if ($row[9]) {
        $lowIds[$pid] = true;
    }
    for ($k = 0; $k < $row[8]; $k++) {
        $weighted[] = $pid;
    }
}

/* =====================================================================
   3. Structures de données simulées
   ===================================================================== */
$mouvements = [];      // [produit_id, type, quantite, motif, utilisateur_id, date_mouvement]
$ventes = [];          // ventes avec clés internes _offset, _lignes, _reste, _client_id
$remboursements = [];  // remboursements (id, numero, vente_id, utilisateur_id, date_remb, montant, mode, statut, ...)
$appros = [];          // appros (id, numero, fournisseur_id, utilisateur_id, date_appro, montant_total, lignes[])
$depenses = [];
$journal = [];         // [utilisateur_id, action, entite, entite_id, details, date_action]
$dette = [];           // dette courante par client pendant la simulation des ventes
foreach ($clients as $c) {
    $dette[$c['id']] = 0;
}

$addJournal = static function (int $userId, string $action, string $entite, ?int $entiteId, string $details, string $date) use (&$journal): void {
    $journal[] = [
        'utilisateur_id' => $userId, 'action' => $action, 'entite' => $entite, 'entite_id' => $entiteId,
        'details' => mb_substr($details, 0, 500), 'date_action' => $date,
    ];
};

/* --- 3.1 Stock initial & création des produits (RG4 : mouvement motivé) --- */
foreach ($produits as $p) {
    if ($p['stock_initial'] > 0) {
        $mouvements[] = [$p['id'], 'entree', $p['stock_initial'], 'Stock initial à la création du produit', 1, $creationDate];
    }
    $addJournal(1, 'creation', 'produits', $p['id'], "Produit {$p['code']} — {$p['designation']} créé (stock initial : {$p['stock_initial']}).", $creationDate);
}
foreach ($clients as $c) {
    $addJournal(1, 'creation', 'clients', $c['id'], "Client {$c['nom']} créé (plafond " . mf($c['plafond_credit']) . ').', at(40, '08:05:00'));
}
$addJournal(1, 'modification', 'parametres', null, 'Paramètres de la boutique mis à jour : objectif mensuel ' . mf(3000000) . '.', at(20, '09:10:00'));

/* =====================================================================
   4. Approvisionnements planifiés (entrées de stock)
   ===================================================================== */
// [décalage jours, fournisseur_id, utilisateur_id, [produit_id => quantité]]
$approPlan = [
    [32, 3, 2, [1 => 48, 6 => 48, 2 => 36, 3 => 30, 5 => 72, 4 => 24, 7 => 24]],
    [25, 1, 2, [17 => 60, 18 => 24, 12 => 36, 13 => 36, 22 => 48, 10 => 36, 14 => 36, 15 => 24, 21 => 48, 24 => 48, 19 => 36, 9 => 24, 8 => 36, 11 => 30, 16 => 24]],
    [18, 4, 1, [25 => 18, 26 => 36, 27 => 24, 28 => 24, 29 => 60, 30 => 18, 31 => 36, 32 => 24, 33 => 36, 34 => 30]],
    [11, 5, 2, [39 => 10, 40 => 36]],
    [4, 2, 2, [1 => 24, 6 => 24, 2 => 24, 5 => 48, 17 => 36, 22 => 36, 13 => 24, 29 => 36, 31 => 24, 14 => 24]],
];
$approsParJour = [];
$approId = 0;
foreach ($approPlan as [$off, $fid, $uid, $lines]) {
    $approId++;
    $numero = 'A-' . str_pad((string) $approId, 4, '0', STR_PAD_LEFT);
    $date = at($off, '07:30:00');
    $montant = 0;
    $lignes = [];
    foreach ($lines as $pid => $qte) {
        $pu = $produits[$pid]['prix_achat'];
        if ($pu > $produits[$pid]['prix_vente']) {
            fwrite(STDERR, "RG2 violée sur l'appro {$numero}\n");
            exit(1);
        }
        $lignes[] = ['produit_id' => $pid, 'quantite' => $qte, 'prix_achat_unitaire' => $pu];
        $montant += $pu * $qte;
        $produits[$pid]['stock'] += $qte;
        $mouvements[] = [$pid, 'entree', $qte, "Approvisionnement {$numero}", $uid, $date];
    }
    $appros[] = [
        'id' => $approId, 'numero' => $numero, 'fournisseur_id' => $fid, 'utilisateur_id' => $uid,
        'date_appro' => $date, 'montant_total' => $montant, 'lignes' => $lignes,
    ];
    $addJournal($uid, 'approvisionnement', 'approvisionnements', $approId, "Approvisionnement {$numero} enregistré (" . count($lignes) . ' ligne(s), total ' . mf($montant) . ').', $date);
    $approsParJour[$off][] = $approId;
}

/* --- Ajustements de stock motivés (RG4) --- */
$ajustementsPlan = [
    // [décalage, produit_id, écart signé, motif, utilisateur_id]
    [15, 1, -3, 'Casse constatée lors de l\'inventaire du matin', 2],
    [8, 17, 4, 'Écart d\'inventaire positif constaté en réserve', 2],
];
foreach ($ajustementsPlan as [$off, $pid, $ecart, $motif, $uid]) {
    $date = at($off, '07:45:00');
    $ancien = $produits[$pid]['stock'];
    $nouveau = $ancien + $ecart;
    if ($nouveau < 0) {
        fwrite(STDERR, "Ajustement impossible (stock négatif)\n");
        exit(1);
    }
    $produits[$pid]['stock'] = $nouveau;
    $mouvements[] = [$pid, 'ajustement', $ecart, $motif, $uid, $date];
    $signe = $ecart > 0 ? '+' : '';
    $addJournal($uid, 'ajustement', 'produits', $pid, "Ajustement stock {$produits[$pid]['code']} — {$produits[$pid]['designation']} : {$ancien} → {$nouveau} (écart {$signe}{$ecart}) — motif : {$motif}", $date);
}

/* =====================================================================
   5. Simulation des ventes sur 35 jours
   ===================================================================== */
const NB_JOURS = 34; // jours passés (0 = aujourd'hui) → 35 jours d'activité

/** Construit un panier (1 à 3 lignes) avec les stocks disponibles. */
function build_cart(array $produits, array $weighted): array
{
    $r = mt_rand(1, 100);
    $nLines = $r <= 30 ? 1 : ($r <= 75 ? 2 : 3);
    $cart = [];
    $used = [];
    $maxW = count($weighted) - 1;
    for ($k = 0; $k < $nLines; $k++) {
        for ($try = 0; $try < 14; $try++) {
            $pid = $weighted[mt_rand(0, $maxW)];
            if (isset($used[$pid])) {
                continue;
            }
            $p = $produits[$pid];
            $max = $p['stock'] - ($p['low'] ? 2 : 0); // les produits « low » gardent 2 unités pour rester en alerte
            if ($max < 1) {
                continue;
            }
            $pv = $p['prix_vente'];
            if ($pv < 600) {
                $qmax = 6;
            } elseif ($pv < 2000) {
                $qmax = 4;
            } else {
                $qmax = 2;
            }
            $qty = mt_rand(1, min($qmax, $max));
            $cart[$pid] = $qty;
            $used[$pid] = true;
            break;
        }
    }
    return $cart;
}

$venteId = 0;
$nbVentesJour = [];

for ($off = NB_JOURS; $off >= 0; $off--) {
    $i = NB_JOURS - $off;
    if ($off === 0) {
        $n = 8; // aujourd'hui : animation de la caisse
    } else {
        $n = 4 + (($i * 5 + 2) % 3); // 4, 5 ou 6 ventes par jour
    }
    $nbVentesJour[$off] = 0;

    foreach (sale_times($off, $n) as $ts) {
        $date = date('Y-m-d H:i:s', $ts);

        // Mode de règlement : 52 % espèces, 25 % Mobile Money, 23 % crédit
        $r = mt_rand(1, 100);
        $mode = $r <= 52 ? 'especes' : ($r <= 77 ? 'mobile' : 'credit');

        $cart = build_cart($produits, $weighted);
        if (!$cart) {
            continue;
        }

        // Calcul des lignes (prix figés à la vente, RG9)
        $lignes = [];
        $total = 0;
        $marge = 0;
        foreach ($cart as $pid => $qty) {
            $p = $produits[$pid];
            $mLigne = ($p['prix_vente'] - $p['prix_achat']) * $qty;
            $lignes[] = [
                'produit_id' => $pid, 'quantite' => $qty, 'prix_vente' => $p['prix_vente'],
                'prix_achat' => $p['prix_achat'], 'marge_ligne' => $mLigne,
            ];
            $total += $p['prix_vente'] * $qty;
            $marge += $mLigne;
        }

        $clientId = null;
        $acompte = 0;
        $reste = 0;
        $statut = 'validee';

        if ($mode === 'credit') {
            // RG5 / RG6 : client obligatoire avec plafond disponible
            $eligibles = [];
            foreach ($clients as $c) {
                $dispo = $c['plafond_credit'] - $dette[$c['id']];
                if ($dispo >= 1000) {
                    $eligibles[$c['id']] = $dispo;
                }
            }
            if (!$eligibles) {
                $mode = 'especes';
            } else {
                $keys = array_keys($eligibles);
                $clientId = $keys[mt_rand(0, count($keys) - 1)];
                $dispo = $eligibles[$clientId];
                // Le plafond est vérifié AVANT la vente : dette + reste ≤ plafond
                $dispoSur = $dispo;
                if ($dispoSur >= $total) {
                    // Le crédit tient dans le plafond : acompte libre (souvent nul ou partiel)
                    $choix = [
                        0, 0, 0,
                        (int) (round($total * 0.20 / 100) * 100),
                        (int) (round($total * 0.30 / 100) * 100),
                        (int) (round($total * 0.50 / 100) * 100),
                        $total,
                    ];
                    $acompte = (int) $choix[mt_rand(0, count($choix) - 1)];
                    if ($acompte > $total) {
                        $acompte = 0;
                    }
                } else {
                    // Le panier dépasse le disponible : l'acompte couvre l'excédent
                    $resteVise = (int) (floor($dispoSur / 100) * 100);
                    if ($resteVise < 500) {
                        continue; // disponible trop faible : on n'enregistre pas de crédit
                    }
                    $acompte = $total - min($resteVise, $total);
                }
                $reste = $total - $acompte;
                $statut = $reste > 0 ? 'validee' : 'soldee';
            }
        }

        // Enregistrement de la vente
        $venteId++;
        $numero = 'V-' . str_pad((string) $venteId, 4, '0', STR_PAD_LEFT);
        $ventes[] = [
            'id' => $venteId, 'numero' => $numero, 'client_id' => $clientId, 'utilisateur_id' => 3,
            'date_vente' => $date, 'mode' => $mode, 'montant_total' => $total, 'acompte' => $acompte,
            'statut' => $statut, 'motif_annulation' => null, 'annule_par' => null, 'date_annulation' => null,
            'lignes' => $lignes, 'reste_initial' => $reste, 'offset' => $off,
        ];
        $nbVentesJour[$off]++;

        foreach ($lignes as $l) {
            $produits[$l['produit_id']]['stock'] -= $l['quantite'];
            if ($produits[$l['produit_id']]['stock'] < 0) {
                fwrite(STDERR, "Stock négatif pour {$l['produit_id']} le {$date}\n");
                exit(1);
            }
            $mouvements[] = [$l['produit_id'], 'sortie', $l['quantite'], "Vente {$numero}", 3, $date];
        }
        if ($mode === 'credit' && $clientId !== null) {
            $dette[$clientId] += $reste;
        }

        $details = "Vente {$numero} · " . mode_label($mode) . ' · total ' . mf($total) . ' · ' . count($lignes) . ' ligne(s)';
        if ($mode === 'credit') {
            $details .= ' · acompte ' . mf($acompte) . ' · reste ' . mf($reste);
        }
        $addJournal(3, 'vente', 'ventes', $venteId, $details, $date);
    }
}

/* =====================================================================
   6. Remboursements des ventes à crédit (partiels ou complets)
   ===================================================================== */
$rembId = 0;
$todayStr = date('Y-m-d');
$nowTs = time();

/** Horodatage d'un remboursement $daysAgo jours avant aujourd'hui, à une heure ouvrable. */
function remb_date(int $daysAgo, bool $morning = false): string
{
    global $todayStr, $nowTs;
    if ($daysAgo > 0) {
        return day_midnight($daysAgo)->format('Y-m-d') . ' ' . h(mt_rand(9, 17), mt_rand(0, 55));
    }
    // Aujourd'hui : légèrement avant l'heure actuelle, sans basculer sur la veille
    $ts = $nowTs - mt_rand(120, 1500);
    if (date('Y-m-d', $ts) !== $todayStr) {
        $ts = $nowTs - 30;
    }
    return date('Y-m-d H:i:s', $ts);
}

foreach ($ventes as $vi => $v) {
    if ($v['mode'] !== 'credit' || $v['reste_initial'] <= 0 || $v['offset'] < 1) {
        continue;
    }
    $age = $v['offset'];
    if ($age >= 20) {
        $prob = 85;
    } elseif ($age >= 12) {
        $prob = 70;
    } elseif ($age >= 7) {
        $prob = 55;
    } elseif ($age >= 3) {
        $prob = 40;
    } else {
        $prob = 25;
    }
    if (mt_rand(1, 100) > $prob) {
        continue; // le crédit reste en cours
    }

    $reste = (int) $ventes[$vi]['reste_initial'];
    $nbPay = ($age >= 12 && $reste > 2500 && mt_rand(1, 100) <= 35) ? 2 : 1;
    $maxOff = $age - 1; // le remboursement a eu lieu au plus tôt la veille de... après la vente

    for ($pay = 1; $pay <= $nbPay && $reste > 0; $pay++) {
        $offPay = $pay === 1 ? mt_rand(0, $maxOff) : mt_rand(0, $maxOff);
        $date = remb_date($offPay);
        $dernier = ($pay === $nbPay);

        if ($dernier && ($nbPay === 1 ? mt_rand(1, 100) <= 48 : true)) {
            $montant = $reste; // solde complet
        } else {
            // Remboursement partiel : 25 à 65 % du reste, arrondi à la centaine
            $pct = mt_rand(25, 65);
            $montant = (int) (round(($reste * $pct / 100) / 100) * 100);
            if ($reste <= 1200) {
                $montant = $reste;
            } else {
                $montant = max(500, min($montant, $reste - 500));
            }
        }
        // RG8 : jamais plus que le reste dû
        $montant = min($montant, $reste);
        if ($montant <= 0) {
            break;
        }
        $reste -= $montant;
        // RG7 : la vente passe automatiquement en « soldée » quand le reste atteint 0
        if ($reste === 0) {
            $ventes[$vi]['statut'] = 'soldee';
        }
        $rembId++;
        $numero = 'R-' . str_pad((string) $rembId, 4, '0', STR_PAD_LEFT);
        $rmode = mt_rand(1, 100) <= 60 ? 'especes' : 'mobile';
        $remboursements[] = [
            'id' => $rembId, 'numero' => $numero, 'vente_id' => $v['id'], 'utilisateur_id' => 3,
            'date_remb' => $date, 'montant' => $montant, 'mode' => $rmode, 'statut' => 'valide',
            'motif_annulation' => null, 'annule_par' => null, 'date_annulation' => null,
        ];
        $soldee = $reste === 0;
        $addJournal(3, 'remboursement', 'remboursements', $rembId,
            "Remboursement {$numero} de " . mf($montant) . " ({$rmode}) sur la vente {$v['numero']} — reste après : " . mf($reste) . ($soldee ? ' — vente soldée' : ''), $date);
        if ($ventes[$vi]['client_id'] !== null) {
            $dette[$ventes[$vi]['client_id']] -= $montant;
        }
        $maxOff = $offPay; // un éventuel 2e versement est postérieur (ou le même jour)
    }
}

/* --- Un remboursement annulé par l'administrateur (RG11, sans effet sur le solde) --- */
$candidatAnnul = null;
foreach ($ventes as $vi => $v) {
    if ($v['mode'] === 'credit' && $v['offset'] >= 6 && $v['statut'] === 'validee') {
        $dejaRemb = 0;
        foreach ($remboursements as $r) {
            if ($r['vente_id'] === $v['id'] && $r['statut'] === 'valide') {
                $dejaRemb += $r['montant'];
            }
        }
        if ($v['montant_total'] - $v['acompte'] - $dejaRemb > 1500) {
            $candidatAnnul = [$vi, $v['montant_total'] - $v['acompte'] - $dejaRemb];
            break;
        }
    }
}
if ($candidatAnnul !== null) {
    [$vi, $resteCandidat] = $candidatAnnul;
    $v = $ventes[$vi];
    $rembId++;
    $numero = 'R-' . str_pad((string) $rembId, 4, '0', STR_PAD_LEFT);
    $dateR = at(min(3, max(1, $v['offset'] - 2)), '11:20:00');
    $dateA = date('Y-m-d H:i:s', strtotime($dateR) + 3600);
    if ($dateA > date('Y-m-d H:i:s', $nowTs)) {
        $dateA = date('Y-m-d H:i:s', $nowTs - 60);
    }
    $montantAnnul = min(1000, $resteCandidat);
    $remboursements[] = [
        'id' => $rembId, 'numero' => $numero, 'vente_id' => $v['id'], 'utilisateur_id' => 3,
        'date_remb' => $dateR, 'montant' => $montantAnnul, 'mode' => 'especes', 'statut' => 'annule',
        'motif_annulation' => 'Erreur de saisie du montant', 'annule_par' => 1, 'date_annulation' => $dateA,
    ];
    $addJournal(1, 'annulation', 'remboursements', $rembId,
        "Annulation du remboursement {$numero} ({$v['numero']}) — motif : Erreur de saisie du montant", $dateA);
}

/* =====================================================================
   7. Annulations de ventes par l'administrateur (RG11) avec restitution du stock
   ===================================================================== */
$candidats = [];
foreach ($ventes as $vi => $v) {
    if ($v['mode'] !== 'credit' && $v['offset'] >= 5 && $v['montant_total'] <= 25000) {
        $candidats[] = $vi;
    }
}
// Deux annulations réparties sur la période
$choisis = [];
if (count($candidats) >= 2) {
    $idx1 = (int) floor(count($candidats) * 0.25);
    $idx2 = (int) floor(count($candidats) * 0.70);
    $choisis = [$candidats[$idx1], $candidats[$idx2]];
} elseif ($candidats) {
    $choisis = [$candidats[0]];
}
$motifsAnnul = [
    'Erreur de saisie sur le mode de règlement',
    'Le client a annulé avant la remise du ticket',
    'Double saisie d\'une même vente',
];
foreach ($choisis as $k => $vi) {
    $v = $ventes[$vi];
    $motif = $motifsAnnul[$k % count($motifsAnnul)];
    $offAnn = max(0, $v['offset'] - 2);
    $dateAnn = $offAnn > 0 ? at($offAnn, '10:30:00') : date('Y-m-d H:i:s', max(strtotime($v['date_vente']) + 600, $nowTs - 300));
    if (strtotime($dateAnn) > $nowTs) {
        $dateAnn = date('Y-m-d H:i:s', $nowTs - 60);
    }
    $ventes[$vi]['statut'] = 'annulee';
    $ventes[$vi]['motif_annulation'] = $motif;
    $ventes[$vi]['annule_par'] = 1;
    $ventes[$vi]['date_annulation'] = $dateAnn;
    foreach ($v['lignes'] as $l) {
        $produits[$l['produit_id']]['stock'] += $l['quantite'];
        $mouvements[] = [$l['produit_id'], 'ajustement', $l['quantite'], "Annulation vente {$v['numero']} : {$motif}", 1, $dateAnn];
    }
    $addJournal(1, 'annulation', 'ventes', $v['id'], "Annulation de la vente {$v['numero']} — motif : {$motif}", $dateAnn);
}

/* =====================================================================
   8. Dépenses d'exploitation
   ===================================================================== */
// [décalage jours, catégorie, libellé, montant, utilisateur_id]
$depensePlan = [
    // Mois précédent (contexte)
    [33, 'Loyer', 'Loyer de la boutique — mois précédent', 70000, 1],
    [32, 'Salaires', 'Salaires du personnel — mois précédent', 150000, 1],
    [29, 'Électricité & eau', 'Facture d\'électricité et d\'eau — mois précédent', 24000, 2],
    [28, 'Transport', 'Transport de marchandises — mois précédent', 12000, 2],
    // Mois en cours
    [22, 'Loyer', 'Loyer de la boutique — mois en cours', 60000, 1],
    [21, 'Salaires', 'Avance sur salaire — caissier', 25000, 1],
    [20, 'Électricité & eau', 'Facture d\'électricité et d\'eau', 18000, 2],
    [18, 'Transport', 'Carburant pour livraison de marchandises', 8000, 2],
    [16, 'Fournitures', 'Cartons, sachets et rouleaux de caisse', 9000, 2],
    [14, 'Entretien', 'Produits d\'entretien pour la boutique', 6000, 2],
    [12, 'Télécommunications', 'Crédit de communication et forfait internet', 8000, 2],
    [10, 'Salaires', 'Avance sur salaire — gérant', 25000, 1],
    [9, 'Autres', 'Taxe municipale d\'occupation du local', 6000, 1],
    [7, 'Transport', 'Frais de déplacement fournisseur', 5000, 2],
    [5, 'Télécommunications', 'Rechargement forfait data', 5000, 2],
    [3, 'Fournitures', 'Fournitures de bureau (cahier de caisse)', 4000, 2],
    [1, 'Entretien', 'Réparation d\'une étagère', 4000, 2],
];
$depId = 0;
foreach ($depensePlan as [$off, $cat, $libelle, $montant, $uid]) {
    $depId++;
    $date = at($off, h(mt_rand(9, 16), mt_rand(0, 50)));
    $depenses[] = ['id' => $depId, 'libelle' => $libelle, 'categorie' => $cat, 'montant' => $montant, 'date_depense' => $date, 'utilisateur_id' => $uid];
    $addJournal($uid, 'depense', 'depenses', $depId, "Dépense « {$libelle} » ({$cat}) · " . mf($montant), $date);
}

/* =====================================================================
   9. Contrôles de cohérence avant génération du SQL
   ===================================================================== */
$erreurs = [];
$totalVentes = count($ventes);
$nbProduits = count($produits);
$nbClients = count($clients);
if ($nbProduits < 30) {
    $erreurs[] = "Produits insuffisants : {$nbProduits}";
}
if ($nbClients < 10) {
    $erreurs[] = "Clients insuffisants : {$nbClients}";
}
if ($totalVentes < 50) {
    $erreurs[] = "Ventes insuffisantes : {$totalVentes}";
}
// RG3 / stock : le stock final doit être ≥ 0 et égal à la somme des mouvements
$soldeMvt = [];
foreach ($mouvements as $m) {
    // Les sorties sont stockées en quantité positive (type = 'sortie'), comme dans Vente::creer
    $signed = $m[1] === 'sortie' ? -$m[2] : $m[2];
    $soldeMvt[$m[0]] = ($soldeMvt[$m[0]] ?? 0) + $signed;
}
foreach ($produits as $p) {
    if ($p['stock'] < 0) {
        $erreurs[] = "Stock négatif : {$p['designation']}";
    }
    if (($soldeMvt[$p['id']] ?? 0) !== $p['stock']) {
        $erreurs[] = "Mouvements incohérents pour {$p['designation']} : solde=" . ($soldeMvt[$p['id']] ?? 0) . " stock={$p['stock']}";
    }
    if ($p['prix_vente'] < $p['prix_achat']) {
        $erreurs[] = "RG2 violée : {$p['designation']}";
    }
}
// RG5, RG7, RG8 : contrôle des ventes à crédit et remboursements
$rembsParVente = [];
foreach ($remboursements as $r) {
    if ($r['montant'] <= 0) {
        $erreurs[] = "Remboursement nul : {$r['numero']}";
    }
    if ($r['statut'] === 'valide') {
        $rembsParVente[$r['vente_id']] = ($rembsParVente[$r['vente_id']] ?? 0) + $r['montant'];
    }
}
foreach ($ventes as $v) {
    if ($v['mode'] === 'credit' && $v['client_id'] === null) {
        $erreurs[] = "RG5 violée : vente {$v['numero']}";
    }
    $totalRemb = $rembsParVente[$v['id']] ?? 0;
    if ($totalRemb > $v['montant_total'] - $v['acompte']) {
        $erreurs[] = "RG8 violée : vente {$v['numero']}";
    }
    if ($v['mode'] === 'credit' && $v['statut'] !== 'annulee') {
        $reste = $v['montant_total'] - $v['acompte'] - $totalRemb;
        $attendu = $reste === 0 ? 'soldee' : 'validee';
        if ($v['statut'] !== $attendu) {
            $erreurs[] = "RG7 incohérente : vente {$v['numero']} statut {$v['statut']} reste {$reste}";
        }
    }
}
// RG6 : dette finale par client ≤ plafond
$detteFinale = [];
foreach ($ventes as $v) {
    if ($v['mode'] === 'credit' && $v['statut'] !== 'annulee') {
        $reste = $v['montant_total'] - $v['acompte'] - ($rembsParVente[$v['id']] ?? 0);
        if ($reste > 0) {
            $detteFinale[$v['client_id']] = ($detteFinale[$v['client_id']] ?? 0) + $reste;
        }
    }
}
foreach ($clients as $c) {
    $d = $detteFinale[$c['id']] ?? 0;
    if ($d > $c['plafond_credit']) {
        $erreurs[] = "RG6 violée : client {$c['nom']} dette {$d} > plafond {$c['plafond_credit']}";
    }
}
if ($erreurs) {
    fwrite(STDERR, "Erreurs de cohérence :\n - " . implode("\n - ", $erreurs) . "\n");
    exit(1);
}

/* =====================================================================
   10. Génération du fichier SQL
   ===================================================================== */
/**
 * Construit un INSERT multi-lignes.
 * @param array<int, array<int, mixed>> $rows
 */
function insert_sql(string $table, array $cols, array $rows): string
{
    if (!$rows) {
        return '';
    }
    $out = '';
    foreach (array_chunk($rows, 40) as $chunk) {
        $vals = [];
        foreach ($chunk as $row) {
            $cells = [];
            foreach ($row as $cell) {
                if ($cell === null) {
                    $cells[] = 'NULL';
                } elseif (is_int($cell) || is_float($cell)) {
                    $cells[] = (string) $cell;
                } else {
                    $cells[] = s((string) $cell);
                }
            }
            $vals[] = '(' . implode(', ', $cells) . ')';
        }
        $out .= "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES\n  " . implode(",\n  ", $vals) . ";\n";
    }
    return $out . "\n";
}

$sql = '';
$sql .= "-- =====================================================================\n";
$sql .= "--  Mboté Gestion — Jeu de données de démonstration (seed.sql)\n";
$sql .= "--  Généré par database/seed.php le " . date('Y-m-d H:i:s') . " (Africa/Brazzaville)\n";
$sql .= "--  Activité simulée sur 35 jours autour de cette date (dates relatives).\n";
$sql .= "--  Comptes : admin / admin123 · gerant / gerant123 · vendeur / vendeur123\n";
$sql .= "--  IMPORTANT : importer d'abord database/schema.sql, puis ce fichier.\n";
$sql .= "-- =====================================================================\n\n";
$sql .= "USE mbote_gestion;\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n";
foreach (['journal_actions', 'depenses', 'remboursements', 'mouvements_stock', 'lignes_vente', 'ventes', 'lignes_appro', 'approvisionnements', 'fournisseurs', 'clients', 'produits', 'categories', 'utilisateurs', 'roles'] as $t) {
    $sql .= "TRUNCATE TABLE {$t};\n";
}
$sql .= "SET FOREIGN_KEY_CHECKS = 1;\n\n";

// Rôles
$sql .= "-- 1. Rôles (" . count($roles) . ")\n";
$sql .= insert_sql('roles', ['id', 'libelle', 'description'], array_map(static fn ($r) => [$r['id'], $r['libelle'], $r['description']], $roles));

// Utilisateurs (mots de passe hachés avec password_hash — jamais en clair)
$sql .= "-- 2. Utilisateurs (" . count($users) . ") — mots de passe hachés (bcrypt)\n";
$userRows = [];
$userDates = [1 => at(40, '07:30:00'), 2 => at(40, '07:35:00'), 3 => at(40, '07:40:00')];
foreach ($users as $u) {
    $hash = password_hash($u['password'], PASSWORD_DEFAULT);
    $userRows[] = [$u['id'], $u['nom'], $u['login'], $hash, $u['role_id'], $u['actif'], at(1, '18:15:00'), $userDates[$u['id']]];
}
$sql .= insert_sql('utilisateurs', ['id', 'nom', 'login', 'mot_de_passe_hash', 'role_id', 'actif', 'derniere_connexion', 'date_creation'], $userRows);

// Catégories
$sql .= "-- 3. Catégories (" . count($categories) . ")\n";
$sql .= insert_sql('categories', ['id', 'nom', 'description'], array_map(static fn ($c) => [$c['id'], $c['nom'], $c['description']], $categories));

// Produits (stock final après simulation)
$sql .= "-- 4. Produits (" . count($produits) . ") — photos dans public/assets/img/produits/\n";
$prodRows = [];
foreach ($produits as $p) {
    $prodRows[] = [
        $p['id'], $p['code'], $p['designation'], $p['categorie_id'], $p['unite'], $p['prix_achat'], $p['prix_vente'],
        $p['seuil_alerte'], $p['stock'], $p['image'], $p['actif'], $creationDate, at(0, '00:00:05'),
    ];
}
$sql .= insert_sql('produits', ['id', 'code', 'designation', 'categorie_id', 'unite', 'prix_achat', 'prix_vente', 'seuil_alerte', 'stock', 'image', 'actif', 'date_creation', 'updated_at'], $prodRows);

// Fournisseurs
$sql .= "-- 5. Fournisseurs (" . count($fournisseurs) . ")\n";
$sql .= insert_sql('fournisseurs', ['id', 'nom', 'telephone', 'adresse'], array_map(static fn ($f) => [$f['id'], $f['nom'], $f['telephone'], $f['adresse']], $fournisseurs));

// Clients
$sql .= "-- 6. Clients (" . count($clients) . ")\n";
$sql .= insert_sql('clients', ['id', 'nom', 'telephone', 'quartier', 'plafond_credit', 'date_creation'], array_map(static fn ($c) => [$c['id'], $c['nom'], $c['telephone'], $c['quartier'], $c['plafond_credit'], $creationDate], $clients));

// Approvisionnements
$sql .= "-- 7. Approvisionnements (" . count($appros) . ")\n";
$sql .= insert_sql('approvisionnements', ['id', 'numero', 'fournisseur_id', 'utilisateur_id', 'date_appro', 'montant_total', 'statut'], array_map(static fn ($a) => [$a['id'], $a['numero'], $a['fournisseur_id'], $a['utilisateur_id'], $a['date_appro'], $a['montant_total'], 'valide'], $appros));

// Lignes d'approvisionnement
$lignesAppro = [];
foreach ($appros as $a) {
    foreach ($a['lignes'] as $l) {
        $lignesAppro[] = [$a['id'], $l['produit_id'], $l['quantite'], $l['prix_achat_unitaire']];
    }
}
$sql .= "-- 8. Lignes d'approvisionnement (" . count($lignesAppro) . ")\n";
$sql .= insert_sql('lignes_appro', ['appro_id', 'produit_id', 'quantite', 'prix_achat_unitaire'], $lignesAppro);

// Ventes
$sql .= "-- 9. Ventes (" . count($ventes) . ")\n";
$venteRows = [];
foreach ($ventes as $v) {
    $venteRows[] = [
        $v['id'], $v['numero'], $v['client_id'], $v['utilisateur_id'], $v['date_vente'], $v['mode'], $v['montant_total'],
        $v['acompte'], $v['statut'], $v['motif_annulation'], $v['annule_par'], $v['date_annulation'],
    ];
}
$sql .= insert_sql('ventes', ['id', 'numero', 'client_id', 'utilisateur_id', 'date_vente', 'mode', 'montant_total', 'acompte', 'statut', 'motif_annulation', 'annule_par', 'date_annulation'], $venteRows);

// Lignes de vente
$lignesVente = [];
foreach ($ventes as $v) {
    foreach ($v['lignes'] as $l) {
        $lignesVente[] = [$v['id'], $l['produit_id'], $l['quantite'], $l['prix_vente'], $l['prix_achat'], $l['marge_ligne']];
    }
}
$sql .= "-- 10. Lignes de vente (" . count($lignesVente) . ")\n";
$sql .= insert_sql('lignes_vente', ['vente_id', 'produit_id', 'quantite', 'prix_vente', 'prix_achat', 'marge_ligne'], $lignesVente);

// Mouvements de stock (ordre chronologique)
usort($mouvements, static fn ($a, $b) => [$a[5], $a[0], $a[1]] <=> [$b[5], $b[0], $b[1]]);
$sql .= "-- 11. Mouvements de stock (" . count($mouvements) . ") — RG4\n";
$sql .= insert_sql('mouvements_stock', ['produit_id', 'type', 'quantite', 'motif', 'utilisateur_id', 'date_mouvement'], $mouvements);

// Remboursements
$sql .= "-- 12. Remboursements (" . count($remboursements) . ") — RG7, RG8, RG11\n";
$rembRows = [];
foreach ($remboursements as $r) {
    $rembRows[] = [$r['id'], $r['numero'], $r['vente_id'], $r['utilisateur_id'], $r['date_remb'], $r['montant'], $r['mode'], $r['statut'], $r['motif_annulation'], $r['annule_par'], $r['date_annulation']];
}
$sql .= insert_sql('remboursements', ['id', 'numero', 'vente_id', 'utilisateur_id', 'date_remb', 'montant', 'mode', 'statut', 'motif_annulation', 'annule_par', 'date_annulation'], $rembRows);

// Dépenses
$sql .= "-- 13. Dépenses (" . count($depenses) . ")\n";
$sql .= insert_sql('depenses', ['id', 'libelle', 'categorie', 'montant', 'date_depense', 'utilisateur_id'], array_map(static fn ($d) => [$d['id'], $d['libelle'], $d['categorie'], $d['montant'], $d['date_depense'], $d['utilisateur_id']], $depenses));

// Journal des actions (tri chronologique)
usort($journal, static fn ($a, $b) => strcmp($a['date_action'], $b['date_action']));
$sql .= "-- 14. Journal des actions (" . count($journal) . ")\n";
$sql .= insert_sql('journal_actions', ['utilisateur_id', 'action', 'entite', 'entite_id', 'details', 'date_action'], array_map(static fn ($j) => [$j['utilisateur_id'], $j['action'], $j['entite'], $j['entite_id'], $j['details'], $j['date_action']], $journal));

$sql .= "-- Fin du jeu de données — " . date('Y-m-d H:i:s') . "\n";
file_put_contents($outFile, $sql);

/* =====================================================================
   11. Résumé pour la console
   ===================================================================== */
$parMode = ['especes' => 0, 'mobile' => 0, 'credit' => 0];
$parStatut = ['validee' => 0, 'soldee' => 0, 'annulee' => 0];
$monthStart = date('Y-m-01');
$today = date('Y-m-d');
$res = ['ca' => 0, 'marge' => 0, 'depenses' => 0, 'nb' => 0, 'ca_jour' => 0, 'nb_jour' => 0];
foreach ($ventes as $v) {
    $parMode[$v['mode']]++;
    $parStatut[$v['statut']]++;
    if ($v['statut'] === 'annulee') {
        continue;
    }
    $d = substr($v['date_vente'], 0, 10);
    if ($d === $today) {
        $res['ca_jour'] += $v['montant_total'];
        $res['nb_jour']++;
    }
    if ($d >= $monthStart && $d <= $today) {
        $res['ca'] += $v['montant_total'];
        $res['nb']++;
        foreach ($v['lignes'] as $l) {
            $res['marge'] += $l['marge_ligne'];
        }
    }
}
foreach ($depenses as $d) {
    $dd = substr($d['date_depense'], 0, 10);
    if ($dd >= $monthStart && $dd <= $today) {
        $res['depenses'] += $d['montant'];
    }
}
$totalRemb = 0;
$nbRembValides = 0;
foreach ($remboursements as $r) {
    if ($r['statut'] === 'valide') {
        $totalRemb += $r['montant'];
        $nbRembValides++;
    }
}
$enAlerte = [];
foreach ($produits as $p) {
    if ($p['stock'] <= $p['seuil_alerte']) {
        $enAlerte[] = $p['designation'] . " ({$p['stock']}/{$p['seuil_alerte']})";
    }
}

echo "seed.sql généré : {$outFile}\n";
echo "Période : " . day_midnight(NB_JOURS)->format('d/m/Y') . " → " . date('d/m/Y') . " (35 jours)\n";
echo "Produits : {$nbProduits} · Clients : {$nbClients} · Fournisseurs : " . count($fournisseurs) . " · Catégories : " . count($categories) . "\n";
echo "Ventes : {$totalVentes} (espèces {$parMode['especes']}, mobile {$parMode['mobile']}, crédit {$parMode['credit']}) — validées {$parStatut['validee']}, soldées {$parStatut['soldee']}, annulées {$parStatut['annulee']}\n";
echo "Remboursements : {$nbRembValides} valides (" . mf($totalRemb) . "), " . (count($remboursements) - $nbRembValides) . " annulé(s)\n";
echo "Approvisionnements : " . count($appros) . " · Mouvements de stock : " . count($mouvements) . " · Dépenses : " . count($depenses) . " · Journal : " . count($journal) . " actions\n";
echo "Aujourd'hui : {$res['nb_jour']} vente(s), CA " . mf($res['ca_jour']) . "\n";
echo "Mois en cours : {$res['nb']} vente(s), CA " . mf($res['ca']) . " · Marge brute " . mf($res['marge']) . " · Dépenses " . mf($res['depenses']) . " · Bénéfice net " . mf($res['marge'] - $res['depenses']) . "\n";
echo "Produits en alerte (" . count($enAlerte) . ") : " . implode(', ', $enAlerte) . "\n";
$detteTotale = array_sum($detteFinale);
echo "Créances clients restantes : " . mf($detteTotale) . " sur " . count(array_filter($detteFinale, static fn ($d) => $d > 0)) . " client(s) débiteur(s)\n";
