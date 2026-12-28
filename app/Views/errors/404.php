<?php
/**
 * Page d'erreur 404 — ressource introuvable.
 * Vue autonome (sans layout) : ne doit dépendre que des helpers de base.
 */
$accueil = url('auth', 'login');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Page introuvable · Mboté Gestion</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app-ext.css')) ?>">
</head>
<body>
<?php require APP_PATH . '/Views/partials/icons.php'; ?>
<main class="error-page">
  <div class="card error-card">
    <div class="error-code">404</div>
    <h1>Cette page est introuvable</h1>
    <p>
      L'adresse demandée n'existe pas ou a été déplacée. Vérifiez le lien ou revenez à l'accueil
      de l'application pour continuer.
    </p>
    <div class="d-flex flex-wrap gap-2 justify-content-center">
      <a class="btn btn-primary" href="<?= e($accueil) ?>"><?= icone('arrow-left') ?> Retour à l'accueil</a>
      <button class="btn btn-ghost" type="button" onclick="history.back()"><?= icone('arrow-left') ?> Page précédente</button>
    </div>
    <p class="mt-3 mb-0" style="font-size:11.5px">Mboté Gestion · Gestion de boutique — Brazzaville</p>
  </div>
</main>
</body>
</html>
