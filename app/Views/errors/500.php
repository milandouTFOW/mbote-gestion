<?php
/**
 * Page d'erreur 500 (ou 503 si la base de données est indisponible).
 * Vue autonome (sans layout) : ne doit dépendre que des helpers de base.
 * Variables éventuelles : $errorMessage (string), $trace (string, vide hors débogage).
 */
$accueil = url('auth', 'login');
$message = isset($errorMessage) && is_string($errorMessage) && $errorMessage !== ''
    ? $errorMessage
    : "Une erreur interne est survenue. Veuillez réessayer ou contacter l'administrateur.";
$trace = isset($trace) && is_string($trace) ? $trace : '';
$isDb = str_contains($message, 'Connexion à la base');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title><?= $isDb ? 'Service momentanément indisponible' : 'Erreur interne' ?> · Mboté Gestion</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app-ext.css')) ?>">
</head>
<body>
<?php require APP_PATH . '/Views/partials/icons.php'; ?>
<main class="error-page">
  <div class="card error-card">
    <div class="error-code"><?= $isDb ? '503' : '500' ?></div>
    <h1><?= $isDb ? 'Base de données indisponible' : 'Oups, une erreur est survenue' ?></h1>
    <p><?= e($message) ?></p>

    <?php if ($isDb): ?>
      <div class="flash-item flash-error mb-18" style="box-shadow:none;text-align:left">
        <?= icone('info') ?>
        <span class="flash-text"><b>Démarrage de la base de données.</b> Ouvrez le <b>XAMPP Control Panel</b> puis cliquez sur <b>Start</b> en face de <b>MySQL</b>. Vérifiez ensuite que la base <code>mbote_gestion</code> est importée (phpMyAdmin → Importer → <code>database/schema.sql</code> puis <code>database/seed.sql</code>).</span>
      </div>
    <?php endif; ?>

    <?php if ($trace !== ''): ?>
      <pre style="max-height:220px;overflow:auto"><?= e($trace) ?></pre>
    <?php endif; ?>

    <div class="d-flex flex-wrap gap-2 justify-content-center">
      <a class="btn btn-primary" href="<?= e($accueil) ?>"><?= icone('arrow-left') ?> Retour à l'accueil</a>
      <button class="btn btn-ghost" type="button" onclick="location.reload()"><?= icone('arrow-ur') ?> Réessayer</button>
    </div>
    <p class="mt-3 mb-0" style="font-size:11.5px">Mboté Gestion · Si le problème persiste, transmettez ce message à l'administrateur.</p>
  </div>
</main>
</body>
</html>
