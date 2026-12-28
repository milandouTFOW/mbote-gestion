<?php
/**
 * Layout principal de l'application : barre latérale, barre supérieure, contenu.
 * Variables attendues : $title, $active, $user (fournies par les contrôleurs via View::render).
 */
use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Flash;
use App\Models\Produit;
use App\Models\Rapport;

$u = (isset($user) && is_array($user)) ? $user : (Auth::user() ?? []);
$role = (string) ($u['role'] ?? '');
$isAdmin = $role === 'administrateur';
$isGerant = $role === 'gerant';
$isVendeur = $role === 'vendeur';
$canManage = $isAdmin || $isGerant;

$active = (string) ($active ?? '');
$title = (string) ($title ?? 'Mboté Gestion');
$currentAction = (isset($_GET['action']) && is_string($_GET['action'])) ? $_GET['action'] : 'index';
$flash = Flash::pull();
$boutique = Config::boutique();

// Indicateurs de la barre latérale (tolérants : la page doit s'afficher même si la base est indisponible)
$nbAlertes = 0;
$nbCredits = 0;
$caMois = 0;
try {
    $nbAlertes = (int) Produit::stats()['alerte'];
    $nbCredits = (int) Rapport::creditsEnCours()['nb'];
    $caMois = Rapport::ca(date('Y-m-01'), date('Y-m-d'));
} catch (\Throwable $e) {
    // silencieux : les compteurs restent à zéro
}
$objectif = max(0, (int) ($boutique['objectif_mensuel'] ?? 0));
$progression = $objectif > 0 ? min(100, (int) round($caMois / $objectif * 100)) : 0;

$nomComplet = (string) ($u['nom'] ?? '');
$prenom = explode(' ', trim($nomComplet))[0] ?? '';

/** Affiche un élément de menu. */
$navItem = static function (string $href, string $label, string $icon, bool $on, ?string $badge = null, string $badgeCls = ''): void {
    echo '<a class="nav-item' . ($on ? ' active' : '') . '" href="' . e($href) . '">' . icone($icon) . '<span>' . e($label) . '</span>';
    if ($badge !== null && $badge !== '' && $badge !== '0') {
        echo '<span class="nav-badge ' . e($badgeCls) . '">' . e($badge) . '</span>';
    }
    echo '</a>';
};

$venteCaisseOn = $active === 'ventes' && in_array($currentAction, ['index', 'store'], true);
$venteHistoOn = $active === 'ventes' && !$venteCaisseOn;
$flashIcons = ['success' => 'circle-check', 'error' => 'alert', 'info' => 'info'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
  <title><?= e($title) ?> · Mboté Gestion</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app-ext.css')) ?>">
</head>
<body class="app-body">
<?php require APP_PATH . '/Views/partials/icons.php'; ?>

<div class="app">
  <!-- ================= Barre latérale ================= -->
  <aside class="sidebar" id="sidebar" aria-label="Navigation principale">
    <a class="brand" href="<?= e(url($isVendeur ? 'ventes' : 'dashboard')) ?>" aria-label="Mboté Gestion">
      <img class="brand-logo" src="<?= e(asset('assets/logo/logotype-sombre.svg')) ?>" alt="Mboté Gestion">
    </a>

    <div class="boutique">
      <span class="boutique-ico"><?= icone('store') ?></span>
      <div>
        <b><?= e($boutique['nom'] ?? 'Ma boutique') ?></b>
        <span><?= e($boutique['adresse'] ?? '') ?></span>
      </div>
    </div>

    <nav class="side-nav">
      <div class="nav-label">Pilotage</div>
      <?php if (!$isVendeur): ?>
        <?php $navItem(url('dashboard'), 'Tableau de bord', 'grid', $active === 'dashboard'); ?>
      <?php endif; ?>
      <?php $navItem(url('ventes'), 'Ventes · Caisse', 'cart', $venteCaisseOn); ?>
      <?php $navItem(url('ventes', 'historique'), $isVendeur ? 'Mes ventes' : 'Historique des ventes', 'clock', $venteHistoOn); ?>
      <?php $navItem(url('clients'), 'Clients & crédits', 'users', $active === 'clients', $nbCredits > 0 ? (string) $nbCredits : null, 'amber'); ?>
      <?php $navItem(url('remboursements'), 'Remboursements', 'refund', $active === 'remboursements'); ?>

      <div class="nav-label">Catalogue</div>
      <?php $navItem(url('produits'), 'Produits', 'box', $active === 'produits'); ?>
      <?php if ($canManage): ?>
        <?php $navItem(url('categories'), 'Catégories', 'tag', $active === 'categories'); ?>
      <?php endif; ?>
      <?php $navItem(url('stock'), 'Mouvements de stock', 'arrows', $active === 'stock', $nbAlertes > 0 ? (string) $nbAlertes : null, 'red'); ?>

      <?php if ($canManage): ?>
        <div class="nav-label">Achats & gestion</div>
        <?php $navItem(url('fournisseurs'), 'Fournisseurs', 'truck', $active === 'fournisseurs'); ?>
        <?php $navItem(url('approvisionnements'), 'Approvisionnements', 'clipboard', $active === 'approvisionnements'); ?>
        <?php $navItem(url('depenses'), 'Dépenses', 'receipt', $active === 'depenses'); ?>
        <?php $navItem(url('rapports'), 'Rapports', 'chart', $active === 'rapports'); ?>
        <?php if ($isAdmin): ?>
          <?php $navItem(url('journal'), 'Journal des actions', 'book', $active === 'journal'); ?>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ($isAdmin): ?>
        <div class="nav-label">Administration</div>
        <?php $navItem(url('utilisateurs'), 'Utilisateurs & rôles', 'shield', $active === 'utilisateurs'); ?>
        <?php $navItem(url('parametres'), 'Paramètres boutique', 'settings', $active === 'parametres'); ?>
      <?php endif; ?>
    </nav>

    <div class="sidebar-foot">
      <?php if (!$isVendeur): ?>
        <div class="goal-card">
          <div class="goal-top"><?= icone('zap') ?> Objectif du mois</div>
          <div class="goal-amount"><?= e(num($caMois)) ?> <small>/ <?= e(num($objectif)) ?> FCFA</small></div>
          <div class="goal-bar"><span style="width: <?= $progression ?>%"></span></div>
          <div class="goal-foot"><span><b><?= $progression ?> %</b> atteint</span><span>Reste <?= e(num(max(0, $objectif - $caMois))) ?> FCFA</span></div>
        </div>
      <?php endif; ?>
      <div class="user-card">
        <span class="avatar round"><?= e(initiales($nomComplet)) ?></span>
        <div class="user-meta">
          <b><?= e($nomComplet) ?></b>
          <span><?= e(role_label($role)) ?></span>
        </div>
        <form method="post" action="<?= e(url('auth', 'logout')) ?>" class="logout-form">
          <?= Csrf::field() ?>
          <button class="user-out" type="submit" title="Se déconnecter" aria-label="Se déconnecter"><?= icone('logout') ?></button>
        </form>
      </div>
    </div>
  </aside>
  <div class="nav-overlay" id="navOverlay" hidden></div>

  <!-- ================= Zone principale ================= -->
  <div class="main">
    <header class="topbar">
      <div class="topbar-left">
        <button class="icon-btn nav-toggle" id="navToggle" type="button" aria-label="Ouvrir le menu" aria-controls="sidebar" aria-expanded="false">
          <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <div class="crumb">
          <?= icone('grid') ?> <span class="crumb-root">Espace de gestion</span>
          <?= icone('chev-right') ?>
          <b><?= e($title) ?></b>
        </div>
      </div>
      <div class="topbar-right">
        <form class="top-search" method="get" action="<?= e(base_url() . '/index.php') ?>" role="search">
          <input type="hidden" name="page" value="produits">
          <input type="hidden" name="action" value="index">
          <?= icone('search') ?>
          <input type="text" name="q" placeholder="Rechercher un produit, un code…" aria-label="Rechercher un produit" value="">
          <kbd>Entrée</kbd>
        </form>
        <a class="icon-btn" href="<?= e(url('stock')) ?>" title="<?= $nbAlertes > 0 ? $nbAlertes . ' produit(s) en alerte de stock' : 'Aucune alerte de stock' ?>" aria-label="Alertes de stock">
          <?= icone('bell') ?><?php if ($nbAlertes > 0): ?><span class="dot"></span><?php endif; ?>
        </a>
        <div class="date-chip"><?= icone('calendar') ?> <span class="date-full"><?= e(date_long_fr()) ?></span></div>
      </div>
    </header>

    <main class="content" id="content">
      <?php if ($flash): ?>
        <div class="flash-stack" role="status" aria-live="polite">
          <?php foreach ($flash as $f):
              $ft = (string) ($f['type'] ?? 'info');
              if (!isset($flashIcons[$ft])) { $ft = 'info'; }
          ?>
            <div class="flash-item flash-<?= e($ft) ?>" data-flash>
              <?= icone($flashIcons[$ft]) ?>
              <span class="flash-text"><?= e($f['message'] ?? '') ?></span>
              <button type="button" class="flash-close" data-flash-close aria-label="Fermer"><?= icone('x', 'icon-sm') ?></button>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?= $content ?>
    </main>
  </div>
</div>

<script src="<?= e(asset('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
