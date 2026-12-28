<?php
/**
 * Module 9 — Rapports, marges et bénéfice net (RG10).
 * Variables : $debut, $fin, $resume (ca, marge, depenses, benefice, nb_ventes, nb_credit, nb_comptant,
 *             articles, remboursements), $serie (label, ca, marge, nb), $topProduits, $endettes,
 *             $modes (mode, nb, ca), $depensesCat (categorie, nb, total).
 */
use App\Core\Config;

$boutique = Config::boutique();
$aujourdhui = date('Y-m-d');
$r7 = date('Y-m-d', strtotime('-6 days'));
$r30 = date('Y-m-d', strtotime('-29 days'));
$moisDebut = date('Y-m-01');
$nbJours = (int) floor((strtotime($fin) - strtotime($debut)) / 86400) + 1;

$ca = (int) $resume['ca'];
$marge = (int) $resume['marge'];
$depenses = (int) $resume['depenses'];
$benefice = (int) $resume['benefice'];
$nbVentes = (int) $resume['nb_ventes'];
$margePct = $ca > 0 ? (int) round($marge / $ca * 100) : 0;
$depPct = $ca > 0 ? (int) round($depenses / $ca * 100) : 0;
$panierMoyen = $nbVentes > 0 ? (int) round($ca / $nbVentes) : 0;

// Échelle du graphique : le maximum entre CA et marge de la série
$maxSerie = 1;
foreach ($serie as $pt) {
    $maxSerie = max($maxSerie, (int) $pt['ca'], (int) $pt['marge']);
}
// Arrondi supérieur « propre » pour l'axe (1, 2, 2.5, 5 × 10^n)
$magnitude = 10 ** (int) floor(log10($maxSerie));
$normalise = $maxSerie / $magnitude;
$pas = $normalise <= 1 ? 1 : ($normalise <= 2 ? 2 : ($normalise <= 2.5 ? 2.5 : ($normalise <= 5 ? 5 : 10)));
$axeMax = (int) ceil($pas * $magnitude);
$court = static function (int $n): string {
    if ($n >= 1000000) {
        return rtrim(rtrim(number_format($n / 1000000, 1, ',', ' '), '0'), ',') . ' M';
    }
    if ($n >= 1000) {
        return rtrim(rtrim(number_format($n / 1000, 1, ',', ' '), '0'), ',') . ' k';
    }
    return (string) $n;
};
$ylabels = [$court($axeMax), $court((int) ($axeMax * 0.75)), $court((int) ($axeMax * 0.5)), $court((int) ($axeMax * 0.25)), '0'];
$largeurMin = max(100, count($serie) * 46);
$pasLabel = count($serie) > 20 ? 2 : 1; // un label sur deux quand la période est longue (30 jours)

$modeColors = ['especes' => '#0E4EB2', 'mobile' => '#2078CF', 'credit' => '#B45309'];
$modeBg = ['especes' => ['var(--brand-100)', 'var(--brand-700)'], 'mobile' => ['var(--blue-bg)', 'var(--blue-ink)'], 'credit' => ['var(--violet-bg)', 'var(--violet-ink)']];
$totalModes = array_sum(array_map(static fn ($m) => (int) $m['ca'], $modes));
$donutModes = array_map(static fn ($m) => ['v' => (int) $m['ca'], 'color' => $modeColors[$m['mode']] ?? '#64748B'], $modes);

$topCa = array_sum(array_map(static fn ($p) => (int) $p['ca'], $topProduits));
$topPart = $ca > 0 ? (int) round($topCa / $ca * 100) : 0;
$maxTopQte = max(1, ...array_map(static fn ($p) => (int) $p['qte'], $topProduits ?: [['qte' => 1]]));

$totalDepCat = array_sum(array_map(static fn ($d) => (int) $d['total'], $depensesCat));
$catColors = ['#0E4EB2', '#2078CF', '#B45309', '#D97706', '#C8373E', '#64748B', '#8FC2FF', '#93C5FD'];
$topDepCat = $depensesCat[0] ?? null;
$maxDepCat = $topDepCat ? max(1, (int) $topDepCat['total']) : 1;
$totalEndettes = array_sum(array_map(static fn ($c) => (int) $c['dette'], $endettes));
$imprimerUrl = url('rapports', 'imprimer', ['debut' => $debut, 'fin' => $fin]);
$estActif = static fn (string $d, string $f): bool => $debut === $d && $fin === $f;
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Rapports &amp; statistiques</h1>
      <p>Chiffre d'affaires, marges, dépenses et bénéfice net de la boutique sur la période choisie.</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e($imprimerUrl) ?>" target="_blank" rel="noopener"><?= icone('download') ?> Exporter en PDF</a>
      <a class="btn btn-primary" href="<?= e($imprimerUrl) ?>" target="_blank" rel="noopener"><?= icone('printer') ?> Imprimer le rapport</a>
    </div>
  </div>

  <!-- Période : filtres + raccourcis -->
  <form class="card card-filter" method="get" action="<?= e(base_url() . '/index.php') ?>">
    <input type="hidden" name="page" value="rapports">
    <input type="hidden" name="action" value="index">
    <div class="filters">
      <div class="form-group f-date">
        <label for="rpDebut">Du</label>
        <input class="field-box" id="rpDebut" type="date" name="debut" value="<?= e($debut) ?>" max="<?= e($aujourdhui) ?>">
      </div>
      <div class="form-group f-date">
        <label for="rpFin">Au</label>
        <input class="field-box" id="rpFin" type="date" name="fin" value="<?= e($fin) ?>" max="<?= e($aujourdhui) ?>">
      </div>
      <div class="f-actions">
        <button class="btn btn-primary" type="submit"><?= icone('filter') ?> Analyser la période</button>
      </div>
      <div class="quick-ranges" style="margin-left:auto">
        <a class="<?= $estActif($r7, $aujourdhui) ? 'on' : '' ?>" href="<?= e(url('rapports', 'index', ['debut' => $r7, 'fin' => $aujourdhui])) ?>">7 derniers jours</a>
        <a class="<?= $estActif($r30, $aujourdhui) ? 'on' : '' ?>" href="<?= e(url('rapports', 'index', ['debut' => $r30, 'fin' => $aujourdhui])) ?>">30 derniers jours</a>
        <a class="<?= $estActif($moisDebut, $aujourdhui) ? 'on' : '' ?>" href="<?= e(url('rapports', 'index', ['debut' => $moisDebut, 'fin' => $aujourdhui])) ?>">Mois en cours</a>
      </div>
    </div>
  </form>

  <div class="sub-card-title" style="margin-top:0">
    Période analysée
    <span><?= e(date_fr($debut)) ?> → <?= e(date_fr($fin)) ?> · <?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?> · <?= e($boutique['nom'] ?? '') ?></span>
  </div>

  <!-- ============ Indicateurs clés ============ -->
  <div class="kpi-grid">
    <article class="card kpi tone-green">
      <div class="kpi-top">
        <span class="kpi-label">Chiffre d'affaires</span>
        <span class="kpi-ico"><?= icone('wallet') ?></span>
      </div>
      <div class="kpi-value"><?= e(num($ca)) ?> <small>FCFA</small></div>
      <div class="kpi-foot">
        <span class="badge badge-green"><span class="dot"></span> <?= $nbVentes ?> vente<?= $nbVentes > 1 ? 's' : '' ?></span>
        <?= (int) $resume['nb_comptant'] ?> comptant · <?= (int) $resume['nb_credit'] ?> crédit
      </div>
    </article>

    <article class="card kpi tone-blue">
      <div class="kpi-top">
        <span class="kpi-label">Marge brute</span>
        <span class="kpi-ico"><?= icone('trend-up') ?></span>
      </div>
      <div class="kpi-value"><?= e(num($marge)) ?> <small>FCFA</small></div>
      <div class="kpi-foot">
        <span class="badge badge-blue"><span class="dot"></span> <?= $margePct ?> % du CA</span>
        <?= (int) $resume['articles'] ?> article<?= (int) $resume['articles'] > 1 ? 's' : '' ?> vendu<?= (int) $resume['articles'] > 1 ? 's' : '' ?>
      </div>
    </article>

    <article class="card kpi tone-amber">
      <div class="kpi-top">
        <span class="kpi-label">Dépenses</span>
        <span class="kpi-ico"><?= icone('receipt') ?></span>
      </div>
      <div class="kpi-value"><?= e(num($depenses)) ?> <small>FCFA</small></div>
      <div class="kpi-foot">
        <span class="badge badge-amber"><span class="dot"></span> <?= $depPct ?> % du CA</span>
        <a class="link" href="<?= e(url('depenses', 'index', ['date_debut' => $debut, 'date_fin' => $fin])) ?>">Détail <?= icone('chev-right') ?></a>
      </div>
    </article>

    <article class="card kpi tone-violet">
      <div class="kpi-top">
        <span class="kpi-label">Bénéfice net</span>
        <span class="kpi-ico"><?= icone('circle-check') ?></span>
      </div>
      <div class="kpi-value <?= $benefice < 0 ? 'benef-neg' : 'benef-pos' ?>"><?= e(num($benefice)) ?> <small>FCFA</small></div>
      <div class="kpi-foot">
        <?php if ($benefice >= 0): ?>
          <span class="trend up"><?= icone('trend-up') ?> Rentable</span>
        <?php else: ?>
          <span class="trend down"><?= icone('trend-down') ?> Déficitaire</span>
        <?php endif; ?>
        Marge brute − dépenses (RG10)
      </div>
    </article>
  </div>

  <!-- ============ Graphique CA & marge + top produits ============ -->
  <div class="grid-main-side" style="margin-bottom:18px">
    <article class="card bars-card">
      <div class="card-head" style="margin-bottom:0">
        <div>
          <div class="card-title">Chiffre d'affaires &amp; marge brute</div>
          <div class="card-sub"><?= $nbJours <= 31 ? 'Par jour' : 'Par mois' ?> · <?= e(date_fr($debut)) ?> → <?= e(date_fr($fin)) ?></div>
        </div>
        <div class="chart-legend">
          <span><i class="legend-dot" style="background:#0E4EB2"></i>Chiffre d'affaires</span>
          <span><i class="legend-dot" style="background:#8FC2FF"></i>Marge brute</span>
        </div>
      </div>

      <?php if ($ca > 0 || $marge !== 0): ?>
        <div class="bars-scroll">
          <div class="bars-inner" style="min-width:<?= $largeurMin ?>px">
            <div class="bars-wrap with-values">
              <div class="bars-ylabels">
                <?php foreach ($ylabels as $yl): ?><span><?= e($yl) ?></span><?php endforeach; ?>
              </div>
              <div class="bars-grid"><i></i><i></i><i></i><i></i><i></i></div>
              <?php foreach ($serie as $i => $pt):
                  $hCa = max(0, min(100, (int) round((int) $pt['ca'] / $axeMax * 100)));
                  $hMarge = max(0, min(100, (int) round((int) $pt['marge'] / $axeMax * 100)));
                  $afficheLabel = ($i % $pasLabel === 0) || $i === count($serie) - 1;
              ?>
                <div class="bar-group" title="<?= e($pt['label']) ?> : CA <?= e(fcfa($pt['ca'])) ?> · marge <?= e(fcfa($pt['marge'])) ?> · <?= (int) $pt['nb'] ?> vente<?= (int) $pt['nb'] > 1 ? 's' : '' ?>">
                  <div class="bar bar-ca" style="height:<?= $hCa ?>%"></div>
                  <div class="bar bar-marge" style="height:<?= $hMarge ?>%"></div>
                  <span class="bar-lab" style="<?= $afficheLabel ? '' : 'visibility:hidden' ?>"><?= e($pt['label']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <?= icone('chart') ?>
          <b>Aucune vente sur cette période</b>
          Choisissez une autre période ou enregistrez des ventes pour voir évoluer le chiffre d'affaires et la marge.
          <div><a class="btn btn-primary btn-sm" href="<?= e(url('ventes')) ?>"><?= icone('plus') ?> Ouvrir la caisse</a></div>
        </div>
      <?php endif; ?>

      <div class="card-foot" style="margin-top:4px">
        <span>Total chiffre d'affaires : <b style="color:var(--ink)"><?= e(fcfa($ca)) ?></b></span>
        <span>Marge brute : <b style="color:var(--ink)"><?= e(fcfa($marge)) ?></b></span>
      </div>
    </article>

    <article class="card card-pad" style="display:flex;flex-direction:column">
      <div class="card-head" style="margin-bottom:12px">
        <div>
          <div class="card-title">Top 5 des produits vendus</div>
          <div class="card-sub">Classement par quantité vendue</div>
        </div>
        <span class="badge badge-green"><span class="dot"></span> <?= e(date_fr($fin)) ?></span>
      </div>
      <?php if ($topProduits): ?>
        <div class="rank-list">
          <?php foreach ($topProduits as $i => $p):
              $part = (int) round((int) $p['qte'] / $maxTopQte * 100);
          ?>
            <div class="rank-item">
              <?= produit_thumb($p['image'] ?? null, (string) $p['designation']) ?>
              <div class="rank-body">
                <div class="rank-top">
                  <b><?= e($p['designation']) ?></b>
                  <span><?= (int) $p['qte'] ?> vendu<?= (int) $p['qte'] > 1 ? 's' : '' ?> · <strong><?= e(num($p['ca'])) ?> FCFA</strong></span>
                </div>
                <div class="rank-bar"><span style="width: <?= max(4, $part) ?>%"></span></div>
                <div class="cell-sub" style="margin-top:4px">Marge générée : <b style="color:#0B3F98"><?= e(fcfa($p['marge'])) ?></b> · <?= e($p['code']) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="card-foot" style="margin-top:auto">
          <span>Ces <?= count($topProduits) ?> produits représentent <b style="color:var(--ink)"><?= $topPart ?> %</b> du chiffre d'affaires.</span>
        </div>
      <?php else: ?>
        <div class="empty-state" style="padding:18px 8px">
          <?= icone('box') ?>
          <b>Aucun produit vendu sur la période</b>
          Le classement s'affichera dès la première vente.
        </div>
      <?php endif; ?>
    </article>
  </div>

  <!-- ============ Détail : modes, dépenses, endettés ============ -->
  <div class="grid-3" style="margin-bottom:18px">
    <article class="card card-pad">
      <div class="card-head" style="margin-bottom:10px">
        <div>
          <div class="card-title">Répartition des règlements</div>
          <div class="card-sub">Chiffre d'affaires de la période · <?= e(fcfa($totalModes)) ?></div>
        </div>
      </div>
      <?php if ($modes): ?>
        <div class="donut-wrap">
          <div class="donut-box sm">
            <svg id="chartReportModes" viewBox="0 0 160 160" role="img" aria-label="Répartition des modes de règlement"></svg>
          </div>
          <div class="legend-list tight">
            <?php foreach ($modes as $m):
                $mode = (string) $m['mode'];
                $part = $totalModes > 0 ? (int) round((int) $m['ca'] / $totalModes * 100) : 0;
                [$bg, $fg] = $modeBg[$mode] ?? ['#F0F3F8', '#4A5675'];
            ?>
              <div class="legend-row">
                <span class="lg-ico" style="background:<?= e($bg) ?>;color:<?= e($fg) ?>"><?= icone(mode_icon($mode)) ?></span>
                <div>
                  <div class="lg-name"><?= e(mode_label($mode)) ?></div>
                  <div class="lg-meta"><?= (int) $m['nb'] ?> vente<?= (int) $m['nb'] > 1 ? 's' : '' ?></div>
                </div>
                <div class="lg-val"><?= e(num($m['ca'])) ?> <small><?= $part ?> %</small></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="cart-note" style="justify-content:flex-start;margin-top:12px"><?= icone('info') ?> Les ventes à crédit sont comptées au montant total, acompte compris.</div>
        <script type="application/json" id="dataReportModes"><?= json_encode($donutModes, JSON_UNESCAPED_UNICODE) ?></script>
      <?php else: ?>
        <div class="empty-state" style="padding:18px 8px"><?= icone('banknote') ?><b>Aucun règlement</b>Aucune vente sur la période.</div>
      <?php endif; ?>
    </article>

    <article class="card card-pad">
      <div class="card-head" style="margin-bottom:10px">
        <div>
          <div class="card-title">Dépenses par catégorie</div>
          <div class="card-sub">Total : <?= e(fcfa($totalDepCat)) ?> · <?= $depPct ?> % du CA</div>
        </div>
        <a class="link" href="<?= e(url('depenses', 'index', ['date_debut' => $debut, 'date_fin' => $fin])) ?>">Gérer <?= icone('chev-right') ?></a>
      </div>
      <?php if ($depensesCat): ?>
        <div class="cat-breakdown">
          <?php foreach ($depensesCat as $i => $d):
              $part = $totalDepCat > 0 ? (int) round((int) $d['total'] / $totalDepCat * 100) : 0;
              $largeur = (int) round((int) $d['total'] / $maxDepCat * 100);
              $couleur = $catColors[$i % count($catColors)];
          ?>
            <div class="cat-line">
              <span class="cat-dot" style="background:#EEF3FB;color:<?= e($couleur) ?>"><?= icone('receipt') ?></span>
              <div class="cl-body">
                <div class="cl-top">
                  <b><?= e($d['categorie']) ?></b>
                  <span><strong><?= e(num($d['total'])) ?> FCFA</strong> · <?= $part ?> %</span>
                </div>
                <div class="rank-bar"><span style="width: <?= max(3, $largeur) ?>%;background:<?= e($couleur) ?>"></span></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state" style="padding:18px 8px"><?= icone('receipt') ?><b>Aucune dépense sur la période</b>Le bénéfice net est égal à la marge brute.</div>
      <?php endif; ?>
    </article>

    <article class="card card-pad">
      <div class="card-head" style="margin-bottom:6px">
        <div>
          <div class="card-title">Clients les plus endettés</div>
          <div class="card-sub">Encours total (tous crédits) : <?= e(fcfa($totalEndettes)) ?></div>
        </div>
        <a class="link" href="<?= e(url('clients')) ?>">Tous <?= icone('chev-right') ?></a>
      </div>
      <?php if ($endettes): ?>
        <div class="alert-list">
          <?php foreach ($endettes as $c):
              $wa = wa_link($c['telephone'] ?? '', message_rappel($c));
          ?>
            <div class="alert-item">
              <span class="avatar <?= e(avatar_class($c['id'])) ?>"><?= e(initiales((string) $c['nom'])) ?></span>
              <div class="alert-info">
                <b><?= e($c['nom']) ?></b>
                <span><?= e($c['quartier'] ?: 'Quartier non renseigné') ?> · plafond <?= e(num($c['plafond_credit'])) ?> FCFA</span>
              </div>
              <div class="right">
                <div class="cell-strong text-amber"><?= e(num($c['dette'])) ?> FCFA</div>
                <div class="row-actions">
                  <?php if ($wa): ?><a class="act-btn act-wa" href="<?= e($wa) ?>" target="_blank" rel="noopener" title="Rappel WhatsApp"><?= icone('message') ?></a><?php endif; ?>
                  <a class="act-btn" href="<?= e(url('clients', 'show', ['id' => $c['id']])) ?>" title="Fiche client"><?= icone('eye') ?></a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state" style="padding:18px 8px"><?= icone('users') ?><b>Aucune dette en cours</b>Tous les clients sont à jour.</div>
      <?php endif; ?>
    </article>
  </div>

  <!-- ============ Synthèse détaillée de la période ============ -->
  <div class="grid-2">
    <article class="card card-pad">
      <div class="card-head" style="margin-bottom:10px">
        <div>
          <div class="card-title"><?= icone('clipboard') ?> Synthèse de la période</div>
          <div class="card-sub">Du <?= e(date_fr($debut)) ?> au <?= e(date_fr($fin)) ?> · <?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?></div>
        </div>
      </div>
      <div class="tbl-wrap">
        <table class="tbl compact">
          <tbody>
            <tr><td>Nombre de ventes (hors annulées)</td><td class="num"><?= $nbVentes ?></td></tr>
            <tr><td>Ventes au comptant (espèces / Mobile Money)</td><td class="num"><?= (int) $resume['nb_comptant'] ?></td></tr>
            <tr><td>Ventes à crédit</td><td class="num"><?= (int) $resume['nb_credit'] ?></td></tr>
            <tr><td>Articles vendus</td><td class="num"><?= (int) $resume['articles'] ?></td></tr>
            <tr><td>Panier moyen</td><td class="num"><?= e(fcfa($panierMoyen)) ?></td></tr>
            <tr><td>Remboursements encaissés sur la période</td><td class="num"><?= e(fcfa($resume['remboursements'])) ?></td></tr>
          </tbody>
        </table>
      </div>
    </article>

    <article class="card calc-card">
      <div class="card-title mb-12"><?= icone('chart') ?> Du chiffre d'affaires au bénéfice net</div>
      <div class="calc-row"><span>Chiffre d'affaires</span><b><?= e(fcfa($ca)) ?></b></div>
      <div class="calc-row"><span>Marge brute (Σ marges des lignes — RG9)</span><b><?= e(fcfa($marge)) ?></b></div>
      <div class="calc-row"><span>− Dépenses d'exploitation</span><b>− <?= e(fcfa($depenses)) ?></b></div>
      <div class="calc-total"><span>= Bénéfice net (RG10)</span><b><?= e(num($benefice)) ?> <small>FCFA</small></b></div>
      <div class="form-hint" style="color:rgba(255,255,255,.55);margin-top:10px"><?= icone('info') ?> Bénéfice net = marge brute − dépenses. Les ventes annulées et les remboursements annulés sont exclus des calculs.</div>
    </article>
  </div>
</section>
