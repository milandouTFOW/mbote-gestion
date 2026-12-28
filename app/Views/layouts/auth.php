<?php
/**
 * Layout de la page de connexion (plein écran, sans barre latérale).
 */
use App\Core\Flash;

$title = (string) ($title ?? 'Connexion');
$flash = Flash::pull();
$flashIcons = ['success' => 'circle-check', 'error' => 'alert', 'info' => 'info'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> · Mboté Gestion</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/app-ext.css')) ?>">
</head>
<body class="auth-body">
<?php require APP_PATH . '/Views/partials/icons.php'; ?>

<?php if ($flash): ?>
  <div class="flash-stack flash-floating" role="status" aria-live="polite">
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

<script src="<?= e(asset('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
