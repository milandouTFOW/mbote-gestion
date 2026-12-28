<?php
/**
 * Layout d'impression : reçus (ticket 80 mm) et rapports (A4).
 * La vue fournit $content et peut définir $printMode = 'ticket' | 'a4'.
 */
$title = (string) ($title ?? 'Impression');
$printMode = (isset($printMode) && $printMode === 'a4') ? 'a4' : 'ticket';
$lang = 'fr';
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> · Mboté Gestion</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/print.css')) ?>">
  <style>
    <?= $printMode === 'a4' ? '@page { size: A4 portrait; margin: 12mm; }' : '@page { size: 80mm auto; margin: 3mm; }' ?>
  </style>
</head>
<body class="print-body print-<?= e($printMode) ?>">
<?= $content ?>
</body>
</html>
