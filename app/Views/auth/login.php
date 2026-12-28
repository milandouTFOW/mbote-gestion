<?php
/**
 * Module 1 — Page de connexion (maquette deux colonnes).
 * @var string $login identifiant précédemment saisi
 */
use App\Core\Csrf;

$boutique = \App\Core\Config::boutique();
?>
<div class="login">
  <!-- Colonne gauche : présentation -->
  <section class="login-brand">
    <a class="brand" href="<?= e(url('auth', 'login')) ?>" aria-label="Mboté Gestion">
      <img class="brand-logo" src="<?= e(asset('assets/logo/logotype-sombre.svg')) ?>" alt="Mboté Gestion">
    </a>
    <div class="login-hero">
      <span class="eyebrow"><?= icone('sparkles') ?> Projet PW2 · IBanT 2026 – 2027</span>
      <h1>La gestion de votre boutique, enfin <em>simple</em>.</h1>
      <p>Vendez, suivez votre stock et recouvrez vos crédits clients depuis un seul espace pensé pour les commerces de quartier au Congo.</p>
      <div class="login-feats">
        <div class="login-feat">
          <span class="kpi-ico"><?= icone('cart') ?></span>
          <b>Ventes &amp; caisse</b>
          <span>Encaissez en espèces, Mobile Money ou à crédit en quelques secondes.</span>
        </div>
        <div class="login-feat">
          <span class="kpi-ico"><?= icone('box') ?></span>
          <b>Stock toujours juste</b>
          <span>Des alertes automatiques avant la rupture, à chaque vente.</span>
        </div>
        <div class="login-feat">
          <span class="kpi-ico"><?= icone('card') ?></span>
          <b>Crédits maîtrisés</b>
          <span>Chaque dette et chaque remboursement tracés, sans oubli.</span>
        </div>
      </div>
      <div class="login-stats">
        <div class="login-stat"><b>9 modules</b><span>Du produit au rapport</span></div>
        <div class="login-stat"><b>3 rôles</b><span>Admin · Gérant · Vendeur</span></div>
        <div class="login-stat"><b>100 % web</b><span>PC, tablette, mobile</span></div>
      </div>
    </div>
    <div class="login-brand-foot">
      <span>Mboté Gestion © <?= e(date('Y')) ?></span>
      <span>Institut Bantu de Technologie · Brazzaville</span>
    </div>
  </section>

  <!-- Colonne droite : formulaire -->
  <section class="login-panel">
    <form class="login-form" method="post" action="<?= e(url('auth', 'login')) ?>" autocomplete="on" novalidate>
      <?= Csrf::field() ?>
      <a class="brand mobile-brand" href="<?= e(url('auth', 'login')) ?>" aria-label="Mboté Gestion">
        <img class="brand-logo" src="<?= e(asset('assets/logo/logotype-clair.svg')) ?>" alt="Mboté Gestion">
      </a>
      <h2>Connexion à votre espace</h2>
      <p>Entrez vos identifiants pour accéder à la gestion de <?= e($boutique['nom'] ?? 'la boutique') ?>.</p>

      <div class="field">
        <label for="loginId">Identifiant</label>
        <div class="input-wrap">
          <?= icone('user') ?>
          <input id="loginId" name="login" type="text" value="<?= e($login) ?>" placeholder="ex. admin" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
        </div>
      </div>
      <div class="field">
        <label for="loginPass">Mot de passe</label>
        <div class="input-wrap">
          <?= icone('lock') ?>
          <input id="loginPass" name="mot_de_passe" type="password" placeholder="Votre mot de passe" autocomplete="current-password" required>
          <button class="eye" type="button" data-toggle-password="#loginPass" aria-label="Afficher le mot de passe"><?= icone('eye') ?></button>
        </div>
      </div>
      <div class="login-row">
        <span class="muted small-note"><?= icone('shield', 'icon-sm') ?> Session sécurisée · jeton CSRF</span>
        <span class="muted small-note">Mot de passe oublié ? Contactez l'administrateur.</span>
      </div>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Se connecter <?= icone('arrow-ur') ?></button>

      <div class="login-divider">ou essayer avec un compte de démonstration</div>
      <div class="demo-accounts">
        <button class="demo-acc" type="button" data-demo-login="admin" data-demo-pass="admin123">
          <b>Administrateur</b><span>admin · admin123</span>
        </button>
        <button class="demo-acc" type="button" data-demo-login="gerant" data-demo-pass="gerant123">
          <b>Gérant</b><span>gerant · gerant123</span>
        </button>
        <button class="demo-acc" type="button" data-demo-login="vendeur" data-demo-pass="vendeur123">
          <b>Vendeur / Caissier</b><span>vendeur · vendeur123</span>
        </button>
      </div>
      <div class="login-note">
        <?= icone('shield') ?>
        <span><b>Comptes de démonstration.</b> Cliquez sur un profil pour pré-remplir les identifiants puis validez. Les mots de passe sont stockés hachés (<code>password_hash</code>) et chaque action est contrôlée par rôle côté serveur.</span>
      </div>
    </form>
    <div class="login-copy">Mboté Gestion · <?= e($boutique['nom'] ?? '') ?> — Projet PW2</div>
  </section>
</div>
