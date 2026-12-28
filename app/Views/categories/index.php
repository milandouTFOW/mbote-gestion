<?php
/**
 * Module 2 — Catégories de produits : création, modification, suppression (si vide).
 * Variables : $categories (c.* + nb_produits), $edit (catégorie en cours d'édition ou null).
 */
use App\Core\Csrf;

$isEdit = $edit !== null;
$totalProduits = array_sum(array_map(static fn ($c) => (int) $c['nb_produits'], $categories));
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Catégories de produits</h1>
      <p>Organisez le catalogue par familles : elles structurent la caisse et les rapports.</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('produits')) ?>"><?= icone('arrow-left') ?> Catalogue produits</a>
    </div>
  </div>

  <div class="stat-row" style="grid-template-columns:repeat(3,1fr)">
    <div class="card stat tone-green">
      <span class="kpi-ico"><?= icone('tag') ?></span>
      <div><div class="stat-label">Catégories</div><div class="stat-value"><?= count($categories) ?></div><div class="stat-sub">Familles de produits</div></div>
    </div>
    <div class="card stat tone-blue">
      <span class="kpi-ico"><?= icone('box') ?></span>
      <div><div class="stat-label">Produits classés</div><div class="stat-value"><?= $totalProduits ?> <small>référence<?= $totalProduits > 1 ? 's' : '' ?></small></div><div class="stat-sub">Tous les produits appartiennent à une catégorie</div></div>
    </div>
    <div class="card stat tone-amber">
      <span class="kpi-ico"><?= icone('shield') ?></span>
      <div><div class="stat-label">Suppression protégée</div><div class="stat-value" style="font-size:15px">Catégorie vide uniquement</div><div class="stat-sub">Une catégorie rattachée à des produits ne peut pas être supprimée</div></div>
    </div>
  </div>

  <div class="grid-side-main">
    <!-- Formulaire -->
    <form class="card card-pad" method="post" action="<?= e($isEdit ? url('categories', 'update') : url('categories', 'store')) ?>" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
      <div class="form-card-head">
        <span class="kpi-ico tone-blue"><?= icone($isEdit ? 'edit' : 'plus') ?></span>
        <div>
          <h3><?= $isEdit ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h3>
          <p><?= $isEdit ? 'Renommez ou décrivez la catégorie « ' . e($edit['nom']) . ' ».' : 'Ajoutez une famille pour classer vos produits.' ?></p>
        </div>
      </div>
      <div class="form-group">
        <label for="nom">Nom de la catégorie <span class="req">*</span></label>
        <input class="field-box" id="nom" name="nom" type="text" value="<?= e($edit['nom'] ?? '') ?>" placeholder="Ex. Boissons" required minlength="2" maxlength="60" <?= $isEdit ? '' : 'autofocus' ?>>
      </div>
      <div class="form-group">
        <label for="description">Description</label>
        <textarea class="field-box" id="description" name="description" rows="3" placeholder="Ex. Boissons fraîches, eaux, jus et bières…" maxlength="255"><?= e($edit['description'] ?? '') ?></textarea>
        <div class="form-hint"><?= icone('info') ?> Facultatif — 255 caractères maximum.</div>
      </div>
      <div class="form-actions">
        <?php if ($isEdit): ?>
          <a class="btn btn-ghost" href="<?= e(url('categories')) ?>">Annuler</a>
          <span class="spacer"></span>
        <?php else: ?>
          <span class="spacer"></span>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit"><?= icone('save') ?> <?= $isEdit ? 'Enregistrer' : 'Créer la catégorie' ?></button>
      </div>
    </form>

    <!-- Liste -->
    <article class="card card-pad">
      <div class="card-head">
        <div>
          <div class="card-title">Liste des catégories (<?= count($categories) ?>)</div>
          <div class="card-sub">Le nombre de produits rattachés conditionne la suppression</div>
        </div>
      </div>
      <?php if ($categories): ?>
        <div class="tbl-wrap">
          <table class="tbl compact">
            <thead>
              <tr><th>Catégorie</th><th>Description</th><th class="num">Produits</th><th class="col-actions">Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($categories as $c): $nb = (int) $c['nb_produits']; ?>
                <tr>
                  <td>
                    <div class="cell-main">
                      <span class="cat-dot" style="background:var(--brand-100);color:var(--brand-700)"><?= icone('tag') ?></span>
                      <div class="cell-title"><?= e($c['nom']) ?></div>
                    </div>
                  </td>
                  <td class="wrap muted"><?= e($c['description'] ?: '—') ?></td>
                  <td class="num">
                    <?php if ($nb > 0): ?>
                      <a class="link" href="<?= e(url('produits', 'index', ['categorie_id' => $c['id']])) ?>"><?= $nb ?> produit<?= $nb > 1 ? 's' : '' ?></a>
                    <?php else: ?>
                      <span class="soft">0</span>
                    <?php endif; ?>
                  </td>
                  <td class="col-actions">
                    <div class="row-actions">
                      <a class="act-btn" href="<?= e(url('categories', 'index', ['id' => $c['id']])) ?>#form-categorie" title="Modifier"><?= icone('edit') ?></a>
                      <?php if ($nb === 0): ?>
                        <form method="post" action="<?= e(url('categories', 'delete')) ?>" data-confirm="Supprimer définitivement la catégorie « <?= e($c['nom']) ?> » ?" style="display:inline">
                          <?= Csrf::field() ?>
                          <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                          <button class="act-btn act-danger" type="submit" title="Supprimer"><?= icone('trash') ?></button>
                        </form>
                      <?php else: ?>
                        <span class="act-btn" style="opacity:.35;cursor:not-allowed" title="Suppression impossible : <?= $nb ?> produit(s) rattaché(s)"><?= icone('lock') ?></span>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <?= icone('tag') ?>
          <b>Aucune catégorie</b>
          Créez une première catégorie pour pouvoir enregistrer des produits.
        </div>
      <?php endif; ?>
    </article>
  </div>
</section>
