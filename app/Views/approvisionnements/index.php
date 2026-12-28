<?php
/**
 * Module 3 — Approvisionnements : historique filtrable et paginé.
 * Variables : $appros (a.*, fournisseur_nom, utilisateur_nom, nb_lignes), $pag,
 *             $filtres (q, fournisseur_id, statut, date_debut, date_fin), $fournisseurs.
 */
$paramsPager = array_filter([
    'q'              => $filtres['q'],
    'fournisseur_id' => $filtres['fournisseur_id'],
    'statut'         => $filtres['statut'],
    'date_debut'     => $filtres['date_debut'],
    'date_fin'       => $filtres['date_fin'],
], static fn ($v) => $v !== '' && $v !== 0 && $v !== null);
$aDesFiltres = (bool) $paramsPager;
$base = base_url() . '/index.php';
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Approvisionnements</h1>
      <p>Entrées de stock multi-produits chez les fournisseurs. Chaque validation augmente le stock et met à jour le prix d'achat.</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('fournisseurs')) ?>"><?= icone('truck') ?> Fournisseurs</a>
      <a class="btn btn-primary" href="<?= e(url('approvisionnements', 'create')) ?>"><?= icone('plus') ?> Nouvel approvisionnement</a>
    </div>
  </div>

  <!-- Filtres -->
  <form class="card card-filter" method="get" action="<?= e($base) ?>">
    <input type="hidden" name="page" value="approvisionnements">
    <input type="hidden" name="action" value="index">
    <div class="filters">
      <div class="form-group f-search">
        <label for="aq">Recherche</label>
        <input class="field-box" id="aq" type="text" name="q" value="<?= e($filtres['q']) ?>" placeholder="N° d'appro (A-0001) ou fournisseur…">
      </div>
      <div class="form-group">
        <label for="af">Fournisseur</label>
        <select class="field-box" id="af" name="fournisseur_id">
          <option value="">Tous les fournisseurs</option>
          <?php foreach ($fournisseurs as $f): ?>
            <option value="<?= (int) $f['id'] ?>" <?= (int) $filtres['fournisseur_id'] === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="as">Statut</label>
        <select class="field-box" id="as" name="statut">
          <option value="">Tous</option>
          <option value="valide" <?= $filtres['statut'] === 'valide' ? 'selected' : '' ?>>Validés</option>
          <option value="annule" <?= $filtres['statut'] === 'annule' ? 'selected' : '' ?>>Annulés</option>
        </select>
      </div>
      <div class="form-group f-date">
        <label for="ad1">Du</label>
        <input class="field-box" id="ad1" type="date" name="date_debut" value="<?= e($filtres['date_debut']) ?>">
      </div>
      <div class="form-group f-date">
        <label for="ad2">Au</label>
        <input class="field-box" id="ad2" type="date" name="date_fin" value="<?= e($filtres['date_fin']) ?>">
      </div>
      <div class="f-actions">
        <button class="btn btn-primary" type="submit"><?= icone('filter') ?> Filtrer</button>
        <?php if ($aDesFiltres): ?><a class="btn btn-ghost" href="<?= e(url('approvisionnements')) ?>" title="Réinitialiser"><?= icone('x') ?></a><?php endif; ?>
      </div>
    </div>
  </form>

  <div class="card card-pad">
    <div class="card-head">
      <div>
        <div class="card-title">Approvisionnements (<?= (int) $pag->total ?>)</div>
        <div class="card-sub"><?= $pag->total > 0 ? 'Affichage de ' . $pag->from() . ' à ' . $pag->to() . ' sur ' . $pag->total : 'Aucun approvisionnement ne correspond aux critères' ?></div>
      </div>
      <a class="link" href="<?= e(url('approvisionnements', 'create')) ?>"><?= icone('plus') ?> Enregistrer un appro</a>
    </div>

    <?php if ($appros): ?>
      <div class="tbl-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th>N° / Date</th>
              <th>Fournisseur</th>
              <th class="num">Lignes</th>
              <th class="num">Montant total</th>
              <th>Enregistré par</th>
              <th>Statut</th>
              <th class="col-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($appros as $a): $annule = $a['statut'] === 'annule'; ?>
              <tr class="<?= $annule ? 'row-cancelled' : '' ?>">
                <td>
                  <div class="cell-title"><?= e($a['numero']) ?></div>
                  <div class="cell-sub"><?= e(date_fr($a['date_appro'], true)) ?></div>
                </td>
                <td><?= e($a['fournisseur_nom']) ?></td>
                <td class="num"><?= (int) $a['nb_lignes'] ?></td>
                <td class="num"><?= e(fcfa($a['montant_total'])) ?></td>
                <td><?= e($a['utilisateur_nom']) ?></td>
                <td>
                  <?php if ($annule): ?>
                    <span class="badge badge-red"><span class="dot"></span> Annulé</span>
                    <div class="cell-sub wrap"><?= e($a['motif_annulation'] ?? '') ?></div>
                  <?php else: ?>
                    <span class="badge badge-green"><span class="dot"></span> Validé</span>
                  <?php endif; ?>
                </td>
                <td class="col-actions">
                  <div class="row-actions">
                    <a class="btn btn-soft btn-sm" href="<?= e(url('approvisionnements', 'show', ['id' => $a['id']])) ?>"><?= icone('eye') ?> Détail</a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= pagination($pag, 'approvisionnements', 'index', $paramsPager) ?>
    <?php else: ?>
      <div class="empty-state">
        <?= icone('clipboard') ?>
        <b>Aucun approvisionnement trouvé</b>
        <?= $aDesFiltres ? 'Modifiez ou réinitialisez les filtres pour élargir la recherche.' : 'Enregistrez un premier approvisionnement pour réapprovisionner votre stock.' ?>
        <div>
          <?php if ($aDesFiltres): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('approvisionnements')) ?>"><?= icone('x') ?> Réinitialiser</a><?php endif; ?>
          <a class="btn btn-primary btn-sm" href="<?= e(url('approvisionnements', 'create')) ?>"><?= icone('plus') ?> Nouvel approvisionnement</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
