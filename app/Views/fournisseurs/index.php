<?php
/**
 * Module 3 — Fournisseurs : répertoire, création, modification, suppression (si aucun approvisionnement).
 * Variables : $fournisseurs (f.* + nb_appro, total_achats), $edit (fournisseur en édition ou null).
 */
use App\Core\Csrf;

$isEdit = $edit !== null;
$totalAchats = array_sum(array_map(static fn ($f) => (int) $f['total_achats'], $fournisseurs));
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Fournisseurs</h1>
      <p>Répertoire des partenaires auprès desquels la boutique s'approvisionne.</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('approvisionnements')) ?>"><?= icone('clipboard') ?> Approvisionnements</a>
      <a class="btn btn-primary" href="<?= e(url('approvisionnements', 'create')) ?>"><?= icone('plus') ?> Nouvel approvisionnement</a>
    </div>
  </div>

  <div class="stat-row" style="grid-template-columns:repeat(3,1fr)">
    <div class="card stat tone-blue">
      <span class="kpi-ico"><?= icone('truck') ?></span>
      <div><div class="stat-label">Fournisseurs référencés</div><div class="stat-value"><?= count($fournisseurs) ?></div><div class="stat-sub">Partenaires d'achat de la boutique</div></div>
    </div>
    <div class="card stat tone-green">
      <span class="kpi-ico"><?= icone('wallet') ?></span>
      <div><div class="stat-label">Total des achats validés</div><div class="stat-value"><?= e(num($totalAchats)) ?> <small>FCFA</small></div><div class="stat-sub">Somme des approvisionnements validés</div></div>
    </div>
    <div class="card stat tone-amber">
      <span class="kpi-ico"><?= icone('shield') ?></span>
      <div><div class="stat-label">Suppression protégée</div><div class="stat-value" style="font-size:15px">Fournisseur sans achat</div><div class="stat-sub">Un fournisseur lié à un approvisionnement ne peut pas être supprimé</div></div>
    </div>
  </div>

  <div class="grid-side-main">
    <!-- Formulaire -->
    <form class="card card-pad" method="post" action="<?= e($isEdit ? url('fournisseurs', 'update') : url('fournisseurs', 'store')) ?>" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
      <div class="form-card-head">
        <span class="kpi-ico tone-blue"><?= icone($isEdit ? 'edit' : 'plus') ?></span>
        <div>
          <h3><?= $isEdit ? 'Modifier le fournisseur' : 'Nouveau fournisseur' ?></h3>
          <p><?= $isEdit ? 'Mettez à jour les coordonnées de « ' . e($edit['nom']) . ' ».' : 'Enregistrez un partenaire pour vos approvisionnements.' ?></p>
        </div>
      </div>
      <div class="form-group">
        <label for="nom">Nom / raison sociale <span class="req">*</span></label>
        <input class="field-box" id="nom" name="nom" type="text" value="<?= e($edit['nom'] ?? '') ?>" placeholder="Ex. Établ. Mbemba" required minlength="2" maxlength="100" <?= $isEdit ? '' : 'autofocus' ?>>
      </div>
      <div class="form-group">
        <label for="telephone">Téléphone</label>
        <input class="field-box" id="telephone" name="telephone" type="tel" value="<?= e($edit['telephone'] ?? '') ?>" placeholder="Ex. +242 06 510 22 84" maxlength="30">
      </div>
      <div class="form-group">
        <label for="adresse">Adresse / dépôt</label>
        <input class="field-box" id="adresse" name="adresse" type="text" value="<?= e($edit['adresse'] ?? '') ?>" placeholder="Ex. Dépôt Bacongo" maxlength="255">
      </div>
      <div class="form-actions">
        <?php if ($isEdit): ?><a class="btn btn-ghost" href="<?= e(url('fournisseurs')) ?>">Annuler</a><?php endif; ?>
        <span class="spacer"></span>
        <button class="btn btn-primary" type="submit"><?= icone('save') ?> <?= $isEdit ? 'Enregistrer' : 'Ajouter le fournisseur' ?></button>
      </div>
    </form>

    <!-- Liste -->
    <article class="card card-pad">
      <div class="card-head">
        <div>
          <div class="card-title">Répertoire des fournisseurs (<?= count($fournisseurs) ?>)</div>
          <div class="card-sub">Classés par ordre alphabétique</div>
        </div>
      </div>
      <?php if ($fournisseurs): ?>
        <div class="tbl-wrap">
          <table class="tbl compact suppliers-tbl">
            <thead>
              <tr><th>Fournisseur</th><th>Téléphone</th><th>Adresse</th><th class="num">Achats</th><th class="col-actions">Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($fournisseurs as $f): $nb = (int) $f['nb_appro']; ?>
                <tr>
                  <td>
                    <div class="cell-main">
                      <span class="avatar <?= e(avatar_class($f['id'])) ?>"><?= e(initiales((string) $f['nom'])) ?></span>
                      <div class="cell-title"><?= e($f['nom']) ?></div>
                    </div>
                  </td>
                  <td class="nowrap"><?= e($f['telephone'] ?: '—') ?></td>
                  <td class="wrap muted"><?= e($f['adresse'] ?: '—') ?></td>
                  <td class="num">
                    <div><?= e(fcfa($f['total_achats'])) ?></div>
                    <div class="cell-sub">
                      <?php if ($nb > 0): ?>
                        <a class="link" href="<?= e(url('approvisionnements', 'index', ['fournisseur_id' => $f['id']])) ?>" title="Voir les approvisionnements de ce fournisseur"><?= $nb ?> appro<?= $nb > 1 ? 's' : '' ?></a>
                      <?php else: ?>
                        aucun appro
                      <?php endif; ?>
                    </div>
                  </td>
                  <td class="col-actions">
                    <div class="row-actions">
                      <a class="act-btn" href="<?= e(url('fournisseurs', 'index', ['id' => $f['id']])) ?>" title="Modifier"><?= icone('edit') ?></a>
                      <?php if ($nb === 0): ?>
                        <form method="post" action="<?= e(url('fournisseurs', 'delete')) ?>" data-confirm="Supprimer définitivement le fournisseur « <?= e($f['nom']) ?> » ?" style="display:inline">
                          <?= Csrf::field() ?>
                          <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                          <button class="act-btn act-danger" type="submit" title="Supprimer"><?= icone('trash') ?></button>
                        </form>
                      <?php else: ?>
                        <span class="act-btn" style="opacity:.35;cursor:not-allowed" title="Suppression impossible : <?= $nb ?> approvisionnement(s) rattaché(s)"><?= icone('lock') ?></span>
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
          <?= icone('truck') ?>
          <b>Aucun fournisseur enregistré</b>
          Ajoutez un fournisseur pour pouvoir enregistrer des approvisionnements.
        </div>
      <?php endif; ?>
    </article>
  </div>
</section>
