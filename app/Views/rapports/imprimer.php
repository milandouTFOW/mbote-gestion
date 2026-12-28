<?php
/**
 * Module 9 — Rapport de gestion imprimable (format A4, export PDF via l'impression du navigateur).
 * Variables : $debut, $fin, $resume, $serie, $topProduits, $endettes, $modes, $depensesCat.
 * Layout « print » : la vue définit $printMode = 'a4' pour le format A4.
 */
use App\Core\Config;

$printMode = 'a4';

$boutique = Config::boutique();
$ca = (int) $resume['ca'];
$marge = (int) $resume['marge'];
$depenses = (int) $resume['depenses'];
$benefice = (int) $resume['benefice'];
$nbVentes = (int) $resume['nb_ventes'];
$margePct = $ca > 0 ? (int) round($marge / $ca * 100) : 0;
$depPct = $ca > 0 ? (int) round($depenses / $ca * 100) : 0;
$panierMoyen = $nbVentes > 0 ? (int) round($ca / $nbVentes) : 0;
$nbJours = (int) floor((strtotime($fin) - strtotime($debut)) / 86400) + 1;

// Échelle et hauteurs des barres du graphique (CA et marge)
$maxSerie = 1;
foreach ($serie as $pt) {
    $maxSerie = max($maxSerie, (int) $pt['ca'], (int) $pt['marge']);
}
$nbPoints = count($serie);
$pasLabel = $nbPoints > 25 ? 3 : ($nbPoints > 15 ? 2 : 1);
$totalModes = array_sum(array_map(static fn ($m) => (int) $m['ca'], $modes));
$totalDepCat = array_sum(array_map(static fn ($d) => (int) $d['total'], $depensesCat));
$totalEndettes = array_sum(array_map(static fn ($c) => (int) $c['dette'], $endettes));
$topCa = array_sum(array_map(static fn ($p) => (int) $p['ca'], $topProduits));
$topPart = $ca > 0 ? (int) round($topCa / $ca * 100) : 0;
$edition = now_sql();
?>
<div class="print-toolbar no-print">
  <button class="pt-primary" type="button" onclick="window.print()">
    <svg viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
    Imprimer / Enregistrer en PDF
  </button>
  <a href="<?= e(url('rapports', 'index', ['debut' => $debut, 'fin' => $fin])) ?>">
    <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
    Retour aux rapports
  </a>
  <span class="pt-hint">Format A4 · dans la boîte d'impression, choisissez « Enregistrer au format PDF » pour exporter le rapport.</span>
</div>

<div class="sheet">
  <!-- En-tête -->
  <div class="sheet-head">
    <div class="sheet-shop">
      <img src="<?= e(asset('assets/logo/logotype-sombre.svg')) ?>" alt="Mboté Gestion">
      <b><?= e($boutique['nom'] ?? '') ?></b>
      <span><?= e($boutique['adresse'] ?? '') ?><?= !empty($boutique['telephone']) ? ' · Tél. : ' . e($boutique['telephone']) : '' ?></span>
    </div>
    <div class="sheet-head-right">
      <b>Rapport de gestion</b>
      <span>Édité le <?= e(date_fr($edition, true)) ?></span><br>
      <span>Période : <?= e(date('d/m/Y', strtotime($debut))) ?> → <?= e(date('d/m/Y', strtotime($fin))) ?></span><br>
      <span><?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?></span>
    </div>
  </div>

  <h1 class="sheet-title">Chiffre d'affaires, marges et bénéfice net</h1>
  <p class="sheet-sub">Rapport <?= $nbJours <= 31 ? 'journalier' : 'mensuel' ?> · du <?= e(date_fr($debut)) ?> au <?= e(date_fr($fin)) ?> · ventes annulées exclues</p>

  <!-- Indicateurs clés -->
  <div class="sheet-kpis">
    <div class="sheet-kpi"><span>Chiffre d'affaires</span><b><?= e(fcfa($ca)) ?></b></div>
    <div class="sheet-kpi"><span>Marge brute (<?= $margePct ?> %)</span><b><?= e(fcfa($marge)) ?></b></div>
    <div class="sheet-kpi"><span>Dépenses (<?= $depPct ?> %)</span><b><?= e(fcfa($depenses)) ?></b></div>
    <div class="sheet-kpi <?= $benefice < 0 ? 'neg' : '' ?>"><span>Bénéfice net (RG10)</span><b><?= e(fcfa($benefice)) ?></b></div>
  </div>

  <div class="sheet-kpis" style="grid-template-columns:repeat(5,1fr)">
    <div class="sheet-kpi"><span>Ventes</span><b><?= $nbVentes ?></b></div>
    <div class="sheet-kpi"><span>Dont comptant</span><b><?= (int) $resume['nb_comptant'] ?></b></div>
    <div class="sheet-kpi"><span>Dont crédit</span><b><?= (int) $resume['nb_credit'] ?></b></div>
    <div class="sheet-kpi"><span>Articles vendus</span><b><?= (int) $resume['articles'] ?></b></div>
    <div class="sheet-kpi"><span>Panier moyen</span><b><?= e(fcfa($panierMoyen)) ?></b></div>
  </div>

  <!-- Graphique en barres : CA et marge brute par jour / mois -->
  <h2>Évolution du chiffre d'affaires et de la marge brute</h2>
  <?php if ($nbPoints > 0 && ($ca > 0 || $marge !== 0)): ?>
    <div class="sheet-chart">
      <?php foreach ($serie as $pt):
          $hCa = max(0, min(100, (int) round((int) $pt['ca'] / $maxSerie * 100)));
          $hMarge = max(0, min(100, (int) round((int) $pt['marge'] / $maxSerie * 100)));
      ?>
        <div class="sc-col">
          <div class="sc-bar sc-ca" style="height:<?= max(0, $hCa) ?>%" title="CA : <?= e(fcfa($pt['ca'])) ?>"></div>
          <div class="sc-bar sc-marge" style="height:<?= max(0, $hMarge) ?>%" title="Marge : <?= e(fcfa($pt['marge'])) ?>"></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="sheet-chart-labels">
      <?php foreach ($serie as $i => $pt): ?>
        <span><?= ($i % $pasLabel === 0) ? e($pt['label']) : '' ?></span>
      <?php endforeach; ?>
    </div>
    <div class="sheet-legend">
      <span><i style="background:#0E4EB2"></i>Chiffre d'affaires</span>
      <span><i style="background:#8FC2FF"></i>Marge brute</span>
      <span style="margin-left:auto">Maximum de l'échelle : <b><?= e(fcfa($maxSerie)) ?></b> · Total CA : <b><?= e(fcfa($ca)) ?></b> · Total marge : <b><?= e(fcfa($marge)) ?></b></span>
    </div>
  <?php else: ?>
    <p class="note">Aucune vente enregistrée sur cette période.</p>
  <?php endif; ?>

  <div class="sheet-cols">
    <!-- Top produits -->
    <div>
      <h2>Top produits vendus</h2>
      <?php if ($topProduits): ?>
        <table>
          <thead>
            <tr><th>Produit</th><th class="num">Qté</th><th class="num">CA</th><th class="num">Marge</th></tr>
          </thead>
          <tbody>
            <?php foreach ($topProduits as $p): ?>
              <tr>
                <td><?= e($p['designation']) ?><br><span style="color:#666;font-size:9px"><?= e($p['code']) ?></span></td>
                <td class="num"><?= (int) $p['qte'] ?></td>
                <td class="num"><?= e(num($p['ca'])) ?></td>
                <td class="num"><?= e(num($p['marge'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td>Total top <?= count($topProduits) ?> (<?= $topPart ?> % du CA)</td><td class="num">—</td><td class="num"><?= e(num($topCa)) ?></td><td class="num"><?= e(num(array_sum(array_map(static fn ($p) => (int) $p['marge'], $topProduits)))) ?></td></tr>
          </tfoot>
        </table>
      <?php else: ?>
        <p class="note">Aucun produit vendu sur la période.</p>
      <?php endif; ?>
    </div>

    <!-- Modes de règlement -->
    <div>
      <h2>Règlements par mode</h2>
      <?php if ($modes): ?>
        <table>
          <thead>
            <tr><th>Mode</th><th class="num">Ventes</th><th class="num">Montant</th><th class="num">Part</th></tr>
          </thead>
          <tbody>
            <?php foreach ($modes as $m): $part = $totalModes > 0 ? (int) round((int) $m['ca'] / $totalModes * 100) : 0; ?>
              <tr>
                <td><?= e(mode_label((string) $m['mode'])) ?></td>
                <td class="num"><?= (int) $m['nb'] ?></td>
                <td class="num"><?= e(num($m['ca'])) ?></td>
                <td class="num"><?= $part ?> %</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td>Total</td><td class="num"><?= $nbVentes ?></td><td class="num"><?= e(num($totalModes)) ?></td><td class="num">100 %</td></tr>
          </tfoot>
        </table>
        <p class="note">Remboursements encaissés sur la période (hors chiffre d'affaires) : <?= e(fcfa($resume['remboursements'])) ?>.</p>
      <?php else: ?>
        <p class="note">Aucun règlement sur la période.</p>
      <?php endif; ?>

      <h2 style="margin-top:14px">Dépenses par catégorie</h2>
      <?php if ($depensesCat): ?>
        <table>
          <thead>
            <tr><th>Catégorie</th><th class="num">Nb</th><th class="num">Montant</th></tr>
          </thead>
          <tbody>
            <?php foreach ($depensesCat as $d): ?>
              <tr>
                <td><?= e($d['categorie']) ?></td>
                <td class="num"><?= (int) $d['nb'] ?></td>
                <td class="num"><?= e(num($d['total'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td>Total des dépenses</td><td class="num">—</td><td class="num"><?= e(num($totalDepCat)) ?></td></tr>
          </tfoot>
        </table>
      <?php else: ?>
        <p class="note">Aucune dépense enregistrée sur la période : le bénéfice net est égal à la marge brute.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Bénéfice net (RG10) -->
  <h2>Calcul du bénéfice net (RG10)</h2>
  <table>
    <tbody>
      <tr><td>Chiffre d'affaires de la période (ventes non annulées)</td><td class="num"><?= e(fcfa($ca)) ?></td></tr>
      <tr><td>Marge brute = Σ (prix de vente − prix d'achat figé) × quantité — RG9</td><td class="num"><?= e(fcfa($marge)) ?></td></tr>
      <tr><td>Dépenses d'exploitation de la période</td><td class="num">− <?= e(fcfa($depenses)) ?></td></tr>
    </tbody>
    <tfoot>
      <tr><td>Bénéfice net = marge brute − dépenses</td><td class="num"><?= e(fcfa($benefice)) ?></td></tr>
    </tfoot>
  </table>

  <!-- Créances clients -->
  <h2>Clients les plus endettés (encours total : <?= e(fcfa($totalEndettes)) ?>)</h2>
  <?php if ($endettes): ?>
    <table>
      <thead>
        <tr><th>Client</th><th>Quartier</th><th>Téléphone</th><th class="num">Plafond</th><th class="num">Dette</th></tr>
      </thead>
      <tbody>
        <?php foreach ($endettes as $c): ?>
          <tr>
            <td><?= e($c['nom']) ?></td>
            <td><?= e($c['quartier'] ?: '—') ?></td>
            <td><?= e($c['telephone'] ?: '—') ?></td>
            <td class="num"><?= e(num($c['plafond_credit'])) ?></td>
            <td class="num"><?= e(num($c['dette'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p class="note">Aucun client endetté : toutes les créances sont soldées.</p>
  <?php endif; ?>

  <p class="note">
    <b>Règles de gestion appliquées :</b> montants entiers en FCFA sans décimale (RG1) ; prix de vente ≥ prix d'achat (RG2) ;
    marge d'une ligne = (prix de vente − prix d'achat figé à la vente) × quantité (RG9) ; bénéfice net = Σ marges brutes − Σ dépenses (RG10) ;
    reste dû d'un crédit = total − acompte − Σ remboursements valides (RG7). Les ventes annulées, les remboursements annulés et les remboursements
    ne sont pas comptés dans le chiffre d'affaires ; les remboursements encaissés sont présentés séparément.
  </p>

  <div class="sheet-foot">
    <span><?= e($boutique['nom'] ?? '') ?> · Rapport généré par Mboté Gestion</span>
    <span>Document édité le <?= e(date_fr($edition, true)) ?> — à conserver avec les justificatifs de caisse.</span>
  </div>
</div>
