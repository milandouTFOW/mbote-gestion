<?php
/**
 * Module 2 — Catalogue produits : recherche, filtres, tri, pagination, photos, activation.
 * Variables : $produits, $pag, $filtres (q, categorie_id, actif, alerte, tri), $stats, $categories, $user.
 */
use App\Core\Csrf;

$canManage = in_array($user['role'] ?? '', ['administrateur', 'gerant'], true);
$paramsPager = array_filter([
    'q'            => $filtres['q'],
    'categorie_id' => $filtres['categorie_id'],
    'actif'        => $filtres['actif'],
    'alerte'       => $filtres['alerte'],
    'tri'          => $filtres['tri'],
], static fn ($v) => $v !== '' && $v !== 0 && $v !== null);
$aDesFiltres = (bool) array_diff_key($paramsPager, ['tri' => true]);
$base = base_url() . '/index.php';
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Produits &amp; catégories</h1>
      <p>Catalogue, prix et niveaux de stock de la boutique.</p>
    </div>
    <div class="head-actions">
      <?php if ($canManage): ?>
        <a class="btn btn-ghost" href="<?= e(url('categories')) ?>"><?= icone('tag') ?> Gérer les catégories</a>
        <a class="btn btn-ghost" href="<?= e(url('approvisionnements', 'create')) ?>"><?= icone('truck') ?> Approvisionner</a>
        <a class="btn btn-primary" href="<?= e(url('produits', 'create')) ?>"><?= icone('plus') ?> Nouveau produit</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Indicateurs -->
  <div class="stat-row">
    <div class="card stat tone-green">
      <span class="kpi-ico"><?= icone('box') ?></span>
      <div>
        <div class="stat-label">Produits au catalogue</div>
        <div class="stat-value"><?= (int) $stats['total'] ?> <small>références</small></div>
        <div class="stat-sub"><?= (int) $stats['actifs'] ?> actif<?= (int) $stats['actifs'] > 1 ? 's' : '' ?> · <?= (int) $stats['categories'] ?> catégorie<?= (int) $stats['categories'] > 1 ? 's' : '' ?></div>
      </div>
    </div>
    <div class="card stat tone-blue">
      <span class="kpi-ico"><?= icone('wallet') ?></span>
      <div>
        <div class="stat-label">Valeur du stock</div>
        <div class="stat-value"><?= e(num($stats['valeur_achat'])) ?> <small>FCFA</small></div>
        <div class="stat-sub">Au prix d'achat · <?= e(num($stats['valeur_vente'])) ?> FCFA au prix de vente</div>
      </div>
    </div>
    <div class="card stat tone-amber">
      <span class="kpi-ico"><?= icone('alert') ?></span>
      <div>
        <div class="stat-label">Produits en alerte</div>
        <div class="stat-value"><?= (int) $stats['alerte'] ?> <small>produit<?= (int) $stats['alerte'] > 1 ? 's' : '' ?></small></div>
        <div class="stat-sub">Stock ≤ seuil d'alerte</div>
      </div>
    </div>
    <div class="card stat tone-red">
      <span class="kpi-ico"><?= icone('circle-check') ?></span>
      <div>
        <div class="stat-label">Ruptures de stock</div>
        <div class="stat-value"><?= (int) $stats['rupture'] ?></div>
        <div class="stat-sub"><?= (int) $stats['rupture'] === 0 ? 'Tous les produits sont disponibles' : 'Produits à réapprovisionner en priorité' ?></div>
      </div>
    </div>
  </div>

  <!-- Filtres -->
  <form class="card card-filter" method="get" action="<?= e($base) ?>">
    <input type="hidden" name="page" value="produits">
    <input type="hidden" name="action" value="index">
    <div class="filters">
      <div class="form-group f-search">
        <label for="pq">Recherche</label>
        <input class="field-box" id="pq" type="text" name="q" value="<?= e($filtres['q']) ?>" placeholder="Nom, code-barres ou code produit…">
      </div>
      <div class="form-group">
        <label for="pcat">Catégorie</label>
        <select class="field-box" id="pcat" name="categorie_id">
          <option value="">Toutes les catégories</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) $filtres['categorie_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?> (<?= (int) $c['nb_produits'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="pact">Statut</label>
        <select class="field-box" id="pact" name="actif">
          <option value="">Tous</option>
          <option value="1" <?= $filtres['actif'] === '1' ? 'selected' : '' ?>>Actifs</option>
          <option value="0" <?= $filtres['actif'] === '0' ? 'selected' : '' ?>>Désactivés</option>
        </select>
      </div>
      <div class="form-group">
        <label for="palerte">Alerte de stock</label>
        <select class="field-box" id="palerte" name="alerte">
          <option value="0">Tous les niveaux</option>
          <option value="1" <?= (int) $filtres['alerte'] === 1 ? 'selected' : '' ?>>Seulement en alerte</option>
        </select>
      </div>
      <div class="form-group">
        <label for="ptri">Trier par</label>
        <select class="field-box" id="ptri" name="tri">
          <?php foreach (['nom' => 'Nom (A → Z)', 'stock_asc' => 'Stock croissant', 'stock_desc' => 'Stock décroissant', 'valeur' => 'Valeur du stock', 'recent' => 'Plus récents'] as $k => $lib): ?>
            <option value="<?= e($k) ?>" <?= $filtres['tri'] === $k ? 'selected' : '' ?>><?= e($lib) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="f-actions">
        <button class="btn btn-primary" type="submit"><?= icone('filter') ?> Filtrer</button>
        <?php if ($aDesFiltres): ?><a class="btn btn-ghost" href="<?= e(url('produits')) ?>" title="Réinitialiser les filtres"><?= icone('x') ?></a><?php endif; ?>
      </div>
    </div>
  </form>

  <article class="card card-pad" style="padding-bottom:12px">
    <div class="card-head">
      <div>
        <div class="card-title">Catalogue (<?= (int) $pag->total ?>)</div>
        <div class="card-sub"><?= $pag->total > 0 ? 'Affichage de ' . $pag->from() . ' à ' . $pag->to() . ' sur ' . $pag->total . ' produit' . ($pag->total > 1 ? 's' : '') : 'Aucun produit ne correspond aux critères' ?></div>
      </div>
    </div>

    <?php if ($produits): ?>
      <div class="tbl-wrap">
        <table class="tbl compact">
          <thead>
            <tr>
              <th>Produit</th>
              <th>Catégorie</th>
              <th class="num">Prix d'achat</th>
              <th class="num">Prix de vente</th>
              <th class="num">Marge</th>
              <th>Stock</th>
              <th>Statut</th>
              <th class="col-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($produits as $p):
                $pa = (int) $p['prix_achat'];
                $pv = (int) $p['prix_vente'];
                $marge = $pv - $pa;
                $pct = $pa > 0 ? (int) round($marge / $pa * 100) : 0;
                $stock = (int) $p['stock'];
                $seuil = max(1, (int) $p['seuil_alerte']);
                $ratio = min(100, (int) round($stock / $seuil * 100));
                $actif = (int) $p['actif'] === 1;
                if (!$actif) {
                    $progCls = '';
                } elseif ($stock === 0) {
                    $progCls = 'danger';
                } elseif ($stock <= $seuil) {
                    $progCls = $stock <= (int) ceil($seuil / 2) ? 'danger' : 'warn';
                } else {
                    $progCls = '';
                }
            ?>
              <tr class="<?= $actif ? '' : 'row-cancelled' ?>">
                <td>
                  <div class="cell-main">
                    <?= produit_thumb($p['image'], (string) $p['designation']) ?>
                    <div>
                      <div class="cell-title"><?= e($p['designation']) ?></div>
                      <div class="cell-sub"><?= e($p['code']) ?> · <?= e($p['unite']) ?></div>
                    </div>
                  </div>
                </td>
                <td><span class="badge badge-gray"><?= e($p['categorie_nom']) ?></span></td>
                <td class="num muted" style="font-weight:600"><?= e(fcfa($pa)) ?></td>
                <td class="num"><?= e(fcfa($pv)) ?></td>
                <td class="num">
                  <span style="color:#0B3F98">+<?= $pct ?> %</span>
                  <div class="cell-sub" style="font-weight:600">+<?= e(fcfa($marge)) ?></div>
                </td>
                <td>
                  <div class="debt-cell" style="min-width:104px">
                    <div class="debt-top"><b><?= $stock ?></b><span>/ seuil <?= (int) $p['seuil_alerte'] ?></span></div>
                    <div class="progress <?= e($progCls) ?>"><span style="width: <?= $actif ? $ratio : 0 ?>%"></span></div>
                  </div>
                </td>
                <td>
                  <?php if (!$actif): ?>
                    <span class="badge badge-gray"><span class="dot"></span> Désactivé</span>
                  <?php elseif ($stock === 0): ?>
                    <span class="badge badge-red"><span class="dot"></span> Rupture</span>
                  <?php elseif ($stock <= $seuil): ?>
                    <span class="badge badge-amber"><span class="dot"></span> <?= $stock <= (int) ceil($seuil / 2) ? 'Critique' : 'Bas' ?></span>
                  <?php else: ?>
                    <span class="badge badge-green"><span class="dot"></span> En stock</span>
                  <?php endif; ?>
                </td>
                <td class="col-actions">
                  <div class="row-actions">
                    <?php if ($canManage): ?>
                      <a class="act-btn" href="<?= e(url('produits', 'edit', ['id' => $p['id']])) ?>" title="Modifier le produit"><?= icone('edit') ?></a>
                      <form method="post" action="<?= e(url('produits', 'toggle')) ?>" data-confirm="<?= $actif ? 'Désactiver « ' . e($p['designation']) . ' » ? Il ne sera plus proposé en caisse mais restera dans l\'historique.' : 'Réactiver « ' . e($p['designation']) . ' » ?' ?>" style="display:inline">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <input type="hidden" name="_retour" value="<?= e($_SERVER['REQUEST_URI'] ?? url('produits')) ?>">
                        <button class="act-btn <?= $actif ? 'act-danger' : 'act-green' ?>" type="submit" title="<?= $actif ? 'Désactiver' : 'Réactiver' ?>"><?= icone($actif ? 'x' : 'circle-check') ?></button>
                      </form>
                    <?php endif; ?>
                    <a class="act-btn" href="<?= e(url('stock', 'index', ['produit_id' => $p['id']])) ?>" title="Mouvements de stock"><?= icone('arrows') ?></a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= pagination($pag, 'produits', 'index', $paramsPager) ?>
    <?php else: ?>
      <div class="empty-state">
        <?= icone('box') ?>
        <b>Aucun produit trouvé</b>
        <?= $aDesFiltres || $filtres['q'] !== '' ? 'Modifiez la recherche ou réinitialisez les filtres pour élargir les résultats.' : 'Ajoutez votre premier produit pour commencer à vendre.' ?>
        <div>
          <?php if ($aDesFiltres || $filtres['q'] !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('produits')) ?>"><?= icone('x') ?> Réinitialiser</a><?php endif; ?>
          <?php if ($canManage): ?><a class="btn btn-primary btn-sm" href="<?= e(url('produits', 'create')) ?>"><?= icone('plus') ?> Nouveau produit</a><?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </article>
</section>
