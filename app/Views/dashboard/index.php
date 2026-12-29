<?php
/**
 * Module 9 — Tableau de bord (version sobre).
 * 4 indicateurs clés, la courbe du chiffre d'affaires, les modes de règlement,
 * les dernières ventes et un panneau « À surveiller » (stock + créances).
 * L'objectif mensuel reste affiché en permanence dans la barre latérale.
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
// Palette sobre : un bleu principal, un bleu clair, un ambre pour le crédit.
$modeColors = ['especes' => '#1F4E9C', 'mobile' => '#7FA6DC', 'credit' => '#C2842A'];
$totalJour = (int) $jour['ca'];
$margeJour = (int) $jour['marge'];
$estAdmin = ($user['role'] ?? '') === 'administrateur';
$estGerant = ($user['role'] ?? '') === 'gerant';
$alertesListe = array_slice($alerte, 0, 4);
$endettesListe = array_slice($endettes, 0, 4);
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Mboté, <?= e($prenom ?? '') ?> <span class="live-pill"><i></i> Boutique ouverte</span></h1>
      <p><?= e(date_long_fr()) ?> · <?= e($nomBoutique) ?> — voici l'activité du jour.</p>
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
    <article class="card kpi">
      <div class="kpi-top"><span class="kpi-label">Chiffre d'affaires du jour</span></div>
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

    <article class="card kpi">
      <div class="kpi-top"><span class="kpi-label">Ventes du jour</span></div>
      <div class="kpi-value"><?= (int) $jour['nb_ventes'] ?> <small>vente<?= (int) $jour['nb_ventes'] > 1 ? 's' : '' ?></small></div>
      <div class="kpi-foot">
        <span><b><?= (int) $jour['nb_comptant'] ?></b> comptant</span> ·
        <span><?= (int) $jour['nb_credit'] ?> à crédit</span> ·
        <span><?= (int) $jour['articles'] ?> article<?= (int) $jour['articles'] > 1 ? 's' : '' ?></span>
      </div>
    </article>

    <article class="card kpi">
      <div class="kpi-top"><span class="kpi-label">Crédits en cours</span></div>
      <div class="kpi-value"><?= e(num($credits['total'])) ?> <small>FCFA</small></div>
      <div class="kpi-foot">
        <span><?= (int) $statsClients['debiteurs'] ?> client<?= (int) $statsClients['debiteurs'] > 1 ? 's' : '' ?> débiteur<?= (int) $statsClients['debiteurs'] > 1 ? 's' : '' ?></span> ·
        <span><?= (int) $credits['nb'] ?> vente<?= (int) $credits['nb'] > 1 ? 's' : '' ?> non soldée<?= (int) $credits['nb'] > 1 ? 's' : '' ?></span>
      </div>
    </article>

    <article class="card kpi">
      <div class="kpi-top"><span class="kpi-label">Produits en alerte</span></div>
      <div class="kpi-value"><?= (int) $statsProduits['alerte'] ?> <small>produit<?= (int) $statsProduits['alerte'] > 1 ? 's' : '' ?></small></div>
      <div class="kpi-foot">
        <?php if ((int) $statsProduits['alerte'] > 0): ?>
          <span class="trend warn">Seuil atteint</span>
          <?php if ((int) $statsProduits['rupture'] > 0): ?><span>· <?= (int) $statsProduits['rupture'] ?> en rupture</span><?php endif; ?>
          <a class="link" href="<?= e(url('stock')) ?>">Voir le stock <?= icone('chev-right') ?></a>
        <?php else: ?>
          <span class="trend up">Stocks suffisants</span>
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
      </div>
      <div class="chart-box">
        <svg id="chartRevenue" viewBox="0 0 720 200" role="img" aria-label="Évolution du chiffre d'affaires sur 7 jours"></svg>
      </div>
      <div class="chart-foot">
        <span>Marge brute du jour : <b><?= e(fcfa($margeJour)) ?></b></span>
        <span>Bénéfice net du jour : <b class="<?= (int) $beneficeJour < 0 ? 'text-danger' : '' ?>"><?= e(fcfa($beneficeJour)) ?></b></span>
        <span class="sep"></span>
        <span>Bénéfice net = marge brute − dépenses du jour (RG10)</span>
      </div>
      <script type="application/json" id="dataSerie7"><?= json_encode($chartSerie, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    </article>

    <article class="card card-pad">
      <div class="card-head" style="margin-bottom:8px">
        <div>
          <div class="card-title">Modes de règlement</div>
          <div class="card-sub">Répartition du chiffre d'affaires du jour</div>
        </div>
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
            ?>
              <div class="legend-row">
                <span class="lg-ico"><?= icone(mode_icon($mode)) ?></span>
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

  <!-- ============ Dernières ventes + panneau À surveiller ============ -->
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

    <article class="card card-pad">
      <div class="card-head" style="margin-bottom:6px">
        <div>
          <div class="card-title">À surveiller</div>
          <div class="card-sub">Stock sous seuil et créances clients</div>
        </div>
      </div>

      <!-- Produits à réapprovisionner -->
      <div class="watch-block">
        <div class="watch-head">
          <h4>Produits à réapprovisionner (<?= (int) $statsProduits['alerte'] ?>)</h4>
          <a class="link" href="<?= e(url('stock')) ?>">Voir le stock <?= icone('chev-right') ?></a>
        </div>
        <?php if ($alertesListe): ?>
          <div class="alert-list">
            <?php foreach ($alertesListe as $p):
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
                  <a class="act-btn" href="<?= e(url('approvisionnements', 'create')) ?>" title="Approvisionner"><?= icone('truck') ?></a>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state" style="padding:12px 8px 8px"><?= icone('circle-check') ?><b>Tout est bien approvisionné</b>Aucun produit sous son seuil d'alerte.</div>
        <?php endif; ?>
      </div>

      <!-- Clients les plus endettés -->
      <div class="watch-block">
        <div class="watch-head">
          <h4>Clients à recouvrer (<?= (int) $statsClients['debiteurs'] ?>)</h4>
          <a class="link" href="<?= e(url('clients')) ?>">Tous <?= icone('chev-right') ?></a>
        </div>
        <?php if ($endettesListe): ?>
          <div class="alert-list">
            <?php foreach ($endettesListe as $c):
                $wa = wa_link($c['telephone'] ?? '', message_rappel($c));
            ?>
              <div class="alert-item">
                <span class="avatar"><?= e(initiales((string) $c['nom'])) ?></span>
                <div class="alert-info">
                  <b><?= e($c['nom']) ?></b>
                  <span><?= e($c['quartier'] ?: 'Quartier non renseigné') ?> · plafond <?= e(num($c['plafond_credit'])) ?> FCFA</span>
                </div>
                <div class="right">
                  <div class="cell-strong"><?= e(num($c['dette'])) ?> FCFA</div>
                  <div class="row-actions">
                    <?php if ($wa): ?><a class="act-btn act-wa" href="<?= e($wa) ?>" target="_blank" rel="noopener" title="Rappel WhatsApp"><?= icone('message') ?></a><?php endif; ?>
                    <a class="act-btn" href="<?= e(url('clients', 'show', ['id' => $c['id']])) ?>" title="Fiche client"><?= icone('eye') ?></a>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state" style="padding:12px 8px 8px"><?= icone('users') ?><b>Aucune dette en cours</b>Tous les clients sont à jour.</div>
        <?php endif; ?>
      </div>
    </article>
  </div>
</section>
