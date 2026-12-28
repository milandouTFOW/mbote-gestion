<?php
/**
 * Module 9 — Tableau de bord.
 * Variables : $user, $jour, $veille, $trend, $credits, $statsClients, $alerte, $statsProduits,
 *             $modesJour, $dernieres, $serie7, $totalSemaine, $objectif, $caMois, $progression,
 *             $beneficeJour, $nomBoutique, $endettes, $prenom.
 */
use App\Core\Config;

$boutique = Config::boutique();
$jourNoms = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
$n = count($serie7);
$chartSerie = [];
foreach ($serie7 as $i => $pt) {
    $ts = strtotime('-' . ($n - 1 - $i) . ' days');
    $chartSerie[] = [
        'label' => $i === $n - 1 ? 'Aujourd’hui' : ucfirst($jourNoms[(int) date('w', $ts)]),
        'v'     => (int) $pt['ca'],
        'today' => $i === $n - 1,
    ];
}
$modeColors = ['especes' => '#0E4EB2', 'mobile' => '#2078CF', 'credit' => '#B45309'];
$modeBg = ['especes' => ['var(--brand-100)', 'var(--brand-700)'], 'mobile' => ['var(--blue-bg)', 'var(--blue-ink)'], 'credit' => ['var(--violet-bg)', 'var(--violet-ink)']];
$totalJour = (int) $jour['ca'];
$estAdmin = ($user['role'] ?? '') === 'administrateur';
$estGerant = ($user['role'] ?? '') === 'gerant';
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Mboté, <?= e($prenom ?? '') ?> <span class="wave">👋</span> <span class="live-pill"><i></i> Boutique ouverte</span></h1>
      <p><?= e(date_long_fr()) ?> · <?= e($nomBoutique) ?> — voici ce qui se passe aujourd'hui.</p>
    </div>
    <div class="head-actions">
      <?php if ($estAdmin || $estGerant): ?>
        <a class="btn btn-ghost" href="<?= e(url('rapports')) ?>"><?= icone('chart') ?> Voir les rapports</a>
      <?php endif; ?>
      <a class="btn btn-primary" href="<?= e(url('ventes')) ?>"><?= icone('plus') ?> Nouvelle vente</a>
    </div>
  </div>

  <!-- ============ Indicateurs clés ============ -->
  <div class="kpi-grid">
    <article class="card kpi tone-green">
      <div class="kpi-top">
        <span class="kpi-label">Chiffre d'affaires du jour</span>
        <span class="kpi-ico"><?= icone('wallet') ?></span>
      </div>
      <div class="kpi-value"><?= e(num($jour['ca'])) ?> <small>FCFA</small></div>
      <div class="kpi-foot">
        <?php if ($trend === null): ?>
          <span class="trend flat"><?= icone('trending') ?> —</span> Pas de vente hier
        <?php elseif ($trend >= 0): ?>
          <span class="trend up"><?= icone('trending') ?> +<?= (int) $trend ?> %</span> vs hier · <?= e(num($veille['ca'])) ?> FCFA
        <?php else: ?>
          <span class="trend down"><?= icone('trend-down') ?> <?= (int) $trend ?> %</span> vs hier · <?= e(num($veille['ca'])) ?> FCFA
        <?php endif; ?>
      </div>
    </article>

    <article class="card kpi tone-blue">
      <div class="kpi-top">
        <span class="kpi-label">Ventes du jour</span>
        <span class="kpi-ico"><?= icone('cart') ?></span>
      </div>
      <div class="kpi-value"><?= (int) $jour['nb_ventes'] ?> <small>vente<?= (int) $jour['nb_ventes'] > 1 ? 's' : '' ?></small></div>
      <div class="kpi-foot">
        <span class="badge badge-blue"><span class="dot"></span> <?= (int) $jour['nb_comptant'] ?> comptant</span>
        <?= (int) $jour['nb_credit'] ?> à crédit · <?= (int) $jour['articles'] ?> article<?= (int) $jour['articles'] > 1 ? 's' : '' ?>
      </div>
    </article>

    <article class="card kpi tone-violet">
      <div class="kpi-top">
        <span class="kpi-label">Crédits en cours</span>
        <span class="kpi-ico"><?= icone('card') ?></span>
      </div>
      <div class="kpi-value"><?= e(num($credits['total'])) ?> <small>FCFA</small></div>
      <div class="kpi-foot">
        <span class="badge badge-amber"><span class="dot"></span> <?= (int) $statsClients['debiteurs'] ?> client<?= (int) $statsClients['debiteurs'] > 1 ? 's' : '' ?> débiteur<?= (int) $statsClients['debiteurs'] > 1 ? 's' : '' ?></span>
        <?= (int) $credits['nb'] ?> vente<?= (int) $credits['nb'] > 1 ? 's' : '' ?> non soldée<?= (int) $credits['nb'] > 1 ? 's' : '' ?>
      </div>
    </article>

    <article class="card kpi tone-amber">
      <div class="kpi-top">
        <span class="kpi-label">Produits en alerte</span>
        <span class="kpi-ico"><?= icone('alert') ?></span>
      </div>
      <div class="kpi-value"><?= (int) $statsProduits['alerte'] ?> <small>produit<?= (int) $statsProduits['alerte'] > 1 ? 's' : '' ?></small></div>
      <div class="kpi-foot">
        <?php if ((int) $statsProduits['alerte'] > 0): ?>
          <span class="badge badge-amber"><span class="dot"></span> Seuil atteint</span>
          <?php if ((int) $statsProduits['rupture'] > 0): ?><span class="muted"><?= (int) $statsProduits['rupture'] ?> en rupture</span><?php endif; ?>
          <a class="link" href="<?= e(url('stock')) ?>">Voir le stock <?= icone('chev-right') ?></a>
        <?php else: ?>
          <span class="badge badge-green"><span class="dot"></span> Stocks suffisants</span>
        <?php endif; ?>
      </div>
    </article>
  </div>

  <!-- ============ Graphique CA + modes de règlement ============ -->
  <div class="dash-row">
    <article class="card chart-card">
      <div class="card-head" style="margin-bottom:6px">
        <div>
          <div class="card-title">Évolution du chiffre d'affaires</div>
          <div class="card-sub">7 derniers jours · <?= e(num($totalSemaine)) ?> FCFA encaissés</div>
        </div>
        <div class="chart-legend">
          <span><i class="legend-dot" style="background:#0E4EB2"></i>Chiffre d'affaires</span>
        </div>
      </div>
      <div class="chart-box">
        <svg id="chartRevenue" viewBox="0 0 720 200" role="img" aria-label="Évolution du chiffre d'affaires sur 7 jours"></svg>
      </div>
      <script type="application/json" id="dataSerie7"><?= json_encode($chartSerie, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    </article>

    <article class="card card-pad">
      <div class="card-head" style="margin-bottom:8px">
        <div>
          <div class="card-title">Modes de règlement</div>
          <div class="card-sub">Répartition du chiffre d'affaires du jour</div>
        </div>
        <span class="badge badge-gray"><?= (int) $jour['nb_ventes'] ?> vente<?= (int) $jour['nb_ventes'] > 1 ? 's' : '' ?></span>
      </div>
      <?php if ($modesJour): ?>
        <div class="donut-wrap">
          <div class="donut-box">
            <svg id="chartModes" viewBox="0 0 160 160" role="img" aria-label="Répartition des modes de règlement"></svg>
            <div class="donut-center">
              <b><?= e(num($totalJour)) ?></b><span>FCFA</span>
            </div>
          </div>
          <div class="legend-list">
            <?php foreach ($modesJour as $m):
                $mode = (string) $m['mode'];
                $part = $totalJour > 0 ? (int) round((int) $m['ca'] / $totalJour * 100) : 0;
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
        <script type="application/json" id="dataModesJour"><?= json_encode(array_map(static fn ($m) => ['v' => (int) $m['ca'], 'color' => $modeColors[$m['mode']] ?? '#64748B'], $modesJour), JSON_UNESCAPED_UNICODE) ?></script>
      <?php else: ?>
        <div class="empty-state">
          <?= icone('banknote') ?>
          <b>Aucune vente aujourd'hui</b>
          Les règlements de la journée s'afficheront ici dès la première vente.
          <div><a class="btn btn-primary btn-sm" href="<?= e(url('ventes')) ?>"><?= icone('plus') ?> Enregistrer une vente</a></div>
        </div>
      <?php endif; ?>
    </article>
  </div>

  <!-- ============ Dernières ventes + colonne latérale ============ -->
  <div class="dash-row">
    <article class="card card-pad">
      <div class="card-head">
        <div>
          <div class="card-title">Dernières ventes</div>
          <div class="card-sub">Les 5 opérations les plus récentes</div>
        </div>
        <a class="link" href="<?= e(url('ventes', 'historique')) ?>">Tout l'historique <?= icone('chev-right') ?></a>
      </div>
      <?php if ($dernieres): ?>
        <div class="tbl-wrap">
          <table class="tbl compact">
            <thead>
              <tr><th>Vente</th><th>Client</th><th>Mode</th><th class="num">Montant</th><th>Statut</th><th></th></tr>
            </thead>
            <tbody>
              <?php foreach ($dernieres as $v): ?>
                <tr>
                  <td>
                    <div class="cell-title"><?= e($v['numero']) ?></div>
                    <div class="cell-sub"><?= e(date_fr($v['date_vente'], true)) ?> · <?= (int) $v['nb_articles'] ?> article<?= (int) $v['nb_articles'] > 1 ? 's' : '' ?></div>
                  </td>
                  <td><?= e($v['client_nom'] ?? 'Client comptant') ?></td>
                  <td><span class="badge <?= e(mode_badge((string) $v['mode'])) ?>"><?= e(mode_label((string) $v['mode'])) ?></span></td>
                  <td class="num"><?= e(fcfa($v['montant_total'])) ?></td>
                  <td><?= statut_vente_badge((string) $v['statut'], (string) $v['mode']) ?></td>
                  <td class="col-actions">
                    <a class="act-btn" href="<?= e(url('ventes', 'show', ['id' => $v['id']])) ?>" title="Voir la vente"><?= icone('eye') ?></a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <?= icone('cart') ?>
          <b>Pas encore de vente</b>
          Lancez la caisse pour enregistrer la première vente de la boutique.
          <div><a class="btn btn-primary btn-sm" href="<?= e(url('ventes')) ?>"><?= icone('plus') ?> Ouvrir la caisse</a></div>
        </div>
      <?php endif; ?>
    </article>

    <div class="stack-col">
      <!-- Objectif mensuel -->
      <article class="card card-pad">
        <div class="card-head" style="margin-bottom:10px">
          <div>
            <div class="card-title">Objectif mensuel</div>
            <?php $moisFr = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre']; ?>
            <div class="card-sub"><?= e($moisFr[(int) date('n') - 1] . ' ' . date('Y')) ?></div>
          </div>
          <span class="badge <?= $progression >= 100 ? 'badge-green' : 'badge-blue' ?>"><?= $progression ?> %</span>
        </div>
        <div class="sum-total" style="margin:0 0 8px">
          <span>CA du mois</span>
          <b><?= e(num($caMois)) ?> <small>FCFA</small></b>
        </div>
        <div class="progress <?= $progression >= 100 ? '' : ($progression < 35 ? 'warn' : '') ?>"><span style="width: <?= max(2, $progression) ?>%"></span></div>
        <div class="card-foot">
          <span>Objectif : <b><?= e(fcfa($objectif)) ?></b></span>
          <span><?= $caMois >= $objectif ? 'Objectif atteint 🎉' : 'Reste ' . e(fcfa($objectif - $caMois)) ?></span>
        </div>
        <div class="stat-row" style="grid-template-columns:1fr 1fr; gap:10px; margin:12px 0 0">
          <div class="fstat">
            <span>Marge brute du jour</span>
            <b><?= e(num($jour['marge'])) ?> <small>FCFA</small></b>
          </div>
          <div class="fstat <?= (int) $beneficeJour < 0 ? 'due' : '' ?>">
            <span>Bénéfice net du jour</span>
            <b><?= e(num($beneficeJour)) ?> <small>FCFA</small></b>
          </div>
        </div>
        <div class="form-hint" style="margin-top:8px"><?= icone('info') ?> Bénéfice net = marge brute − dépenses du jour (RG10).</div>
      </article>

      <!-- Produits en alerte -->
      <article class="card card-pad">
        <div class="card-head" style="margin-bottom:6px">
          <div>
            <div class="card-title">Produits à réapprovisionner</div>
            <div class="card-sub">Stock ≤ seuil d'alerte</div>
          </div>
          <span class="count-pill"><?= (int) $statsProduits['alerte'] ?></span>
        </div>
        <?php if ($alerte): ?>
          <div class="alert-list">
            <?php foreach ($alerte as $p):
                $seuil = max(1, (int) $p['seuil_alerte']);
                $ratio = min(100, (int) round((int) $p['stock'] / $seuil * 100));
                $crit = (int) $p['stock'] === 0 || $ratio <= 50;
            ?>
              <div class="alert-item">
                <?= produit_thumb($p['image'], $p['designation']) ?>
                <div class="alert-info">
                  <b><?= e($p['designation']) ?></b>
                  <span><?= (int) $p['stock'] ?> en stock · seuil <?= (int) $p['seuil_alerte'] ?></span>
                  <div class="stock-bar <?= $crit ? 'red' : 'amber' ?>"><span style="width: <?= max(4, $ratio) ?>%"></span></div>
                </div>
                <?php if ($estAdmin || $estGerant): ?>
                  <a class="btn btn-soft btn-sm" href="<?= e(url('approvisionnements', 'create')) ?>" title="Approvisionner"><?= icone('truck') ?></a>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state" style="padding:14px 8px"><?= icone('circle-check') ?><b>Tout est bien approvisionné</b>Aucun produit sous son seuil d'alerte.</div>
        <?php endif; ?>
      </article>

      <!-- Clients les plus endettés -->
      <article class="card card-pad">
        <div class="card-head" style="margin-bottom:6px">
          <div>
            <div class="card-title">Clients les plus endettés</div>
            <div class="card-sub">Créances à recouvrer en priorité</div>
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
          <div class="empty-state" style="padding:14px 8px"><?= icone('users') ?><b>Aucune dette en cours</b>Tous les clients sont à jour.</div>
        <?php endif; ?>
      </article>
    </div>
  </div>
</section>
