<?php
/**
 * Module 5 — Historique des ventes (filtres date, vendeur, client, mode, statut + pagination + export CSV).
 * Variables : $ventes, $pag, $filtres, $vendeurs, $clients, $forceOwn, $user.
 */
$actifs = array_filter($filtres, static fn ($v) => $v !== '' && $v !== 0 && $v !== null);
$paramsPager = $actifs;
unset($paramsPager['p']);
$exportUrl = url('ventes', 'export', $actifs);
$peutExporter = in_array($user['role'] ?? '', ['administrateur', 'gerant'], true);
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Historique des ventes</h1>
      <p><?= $forceOwn ? 'Retrouvez les ventes que vous avez enregistrées.' : 'Toutes les ventes de la boutique, filtrables par date, vendeur, client, mode et statut.' ?></p>
    </div>
    <div class="head-actions">
      <?php if ($peutExporter): ?>
        <a class="btn btn-ghost" href="<?= e($exportUrl) ?>"><?= icone('download') ?> Exporter en CSV (Excel)</a>
      <?php endif; ?>
      <a class="btn btn-primary" href="<?= e(url('ventes')) ?>"><?= icone('plus') ?> Nouvelle vente</a>
    </div>
  </div>

  <!-- Filtres -->
  <form class="card card-filter" method="get" action="<?= e(base_url() . '/index.php') ?>">
    <input type="hidden" name="page" value="ventes">
    <input type="hidden" name="action" value="historique">
    <div class="filters">
      <div class="form-group f-search">
        <label for="fq">Recherche</label>
        <input class="field-box" id="fq" type="text" name="q" value="<?= e($filtres['q']) ?>" placeholder="N° de vente ou nom du client…">
      </div>
      <div class="form-group f-date">
        <label for="fd1">Du</label>
        <input class="field-box" id="fd1" type="date" name="date_debut" value="<?= e($filtres['date_debut']) ?>">
      </div>
      <div class="form-group f-date">
        <label for="fd2">Au</label>
        <input class="field-box" id="fd2" type="date" name="date_fin" value="<?= e($filtres['date_fin']) ?>">
      </div>
      <?php if (!$forceOwn): ?>
        <div class="form-group">
          <label for="fv">Vendeur</label>
          <select class="field-box" id="fv" name="vendeur_id">
            <option value="">Tous les vendeurs</option>
            <?php foreach ($vendeurs as $v): ?>
              <option value="<?= (int) $v['id'] ?>" <?= (int) $filtres['vendeur_id'] === (int) $v['id'] ? 'selected' : '' ?>><?= e($v['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>
      <div class="form-group">
        <label for="fc">Client</label>
        <select class="field-box" id="fc" name="client_id">
          <option value="">Tous les clients</option>
          <?php foreach ($clients as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) $filtres['client_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="fm">Mode</label>
        <select class="field-box" id="fm" name="mode">
          <option value="">Tous les modes</option>
          <?php foreach (['especes' => 'Espèces', 'mobile' => 'Mobile Money', 'credit' => 'Crédit client'] as $k => $lib): ?>
            <option value="<?= e($k) ?>" <?= $filtres['mode'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="fs">Statut</label>
        <select class="field-box" id="fs" name="statut">
          <option value="">Tous les statuts</option>
          <?php foreach (['credit_en_cours' => 'Crédit en cours', 'validee' => 'Validée', 'soldee' => 'Soldée', 'annulee' => 'Annulée'] as $k => $lib): ?>
            <option value="<?= e($k) ?>" <?= $filtres['statut'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="f-actions">
        <button class="btn btn-primary" type="submit"><?= icone('filter') ?> Filtrer</button>
        <a class="btn btn-ghost" href="<?= e(url('ventes', 'historique')) ?>" title="Réinitialiser les filtres"><?= icone('x') ?></a>
      </div>
    </div>
  </form>

  <div class="card card-pad">
    <div class="card-head">
      <div>
        <div class="card-title">Ventes (<?= (int) $pag->total ?>)</div>
        <div class="card-sub"><?= $pag->total > 0 ? 'Affichage de ' . $pag->from() . ' à ' . $pag->to() . ' sur ' . $pag->total : 'Aucune vente ne correspond aux critères' ?></div>
      </div>
    </div>

    <?php if ($ventes): ?>
      <div class="tbl-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th>Vente</th>
              <th>Client</th>
              <th>Vendeur</th>
              <th class="num">Articles</th>
              <th>Mode</th>
              <th class="num">Montant</th>
              <th class="num">Reste dû</th>
              <th>Statut</th>
              <th class="col-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($ventes as $v):
                $reste = 0;
                if ($v['mode'] === 'credit' && $v['statut'] !== 'annulee') {
                    $reste = max(0, (int) $v['montant_total'] - (int) $v['acompte'] - (int) $v['total_rembourse']);
                }
            ?>
              <tr class="<?= $v['statut'] === 'annulee' ? 'row-cancelled' : '' ?>">
                <td>
                  <div class="cell-title"><?= e($v['numero']) ?></div>
                  <div class="cell-sub"><?= e(date_fr($v['date_vente'], true)) ?></div>
                </td>
                <td><?= e($v['client_nom'] ?? 'Client comptant') ?></td>
                <td><?= e($v['vendeur_nom']) ?></td>
                <td class="num"><?= (int) $v['nb_articles'] ?></td>
                <td><span class="badge <?= e(mode_badge((string) $v['mode'])) ?>"><?= e(mode_label((string) $v['mode'])) ?></span></td>
                <td class="num"><?= e(fcfa($v['montant_total'])) ?></td>
                <td class="num"><?= $reste > 0 ? '<span class="text-amber">' . e(fcfa($reste)) . '</span>' : '<span class="soft">—</span>' ?></td>
                <td><?= statut_vente_badge((string) $v['statut'], (string) $v['mode']) ?></td>
                <td class="col-actions">
                  <div class="row-actions">
                    <a class="act-btn" href="<?= e(url('ventes', 'show', ['id' => $v['id']])) ?>" title="Voir le détail"><?= icone('eye') ?></a>
                    <a class="act-btn" href="<?= e(url('ventes', 'recu', ['id' => $v['id']])) ?>" target="_blank" rel="noopener" title="Imprimer le reçu"><?= icone('printer') ?></a>
                    <?php if ($v['mode'] === 'credit' && $reste > 0): ?>
                      <a class="act-btn" href="<?= e(url('remboursements', 'index', ['vente_id' => $v['id']])) ?>" title="Encaisser un remboursement"><?= icone('refund') ?></a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= pagination($pag, 'ventes', 'historique', $paramsPager) ?>
    <?php else: ?>
      <div class="empty-state">
        <?= icone('cart') ?>
        <b>Aucune vente trouvée</b>
        <?= $actifs ? 'Modifiez ou réinitialisez les filtres pour élargir la recherche.' : 'Enregistrez votre première vente depuis la caisse.' ?>
        <div><a class="btn btn-primary btn-sm" href="<?= e($actifs ? url('ventes', 'historique') : url('ventes')) ?>"><?= $actifs ? icone('x') . ' Réinitialiser' : icone('plus') . ' Ouvrir la caisse' ?></a></div>
      </div>
    <?php endif; ?>
  </div>
</section>
