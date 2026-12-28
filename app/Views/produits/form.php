<?php
/**
 * Module 2 — Formulaire de création / modification d'un produit.
 * Variables : $produit (null en création, sinon ligne produits + categorie_nom), $categories, $codeAuto.
 */
use App\Core\Csrf;

$isEdit = $produit !== null;
$old = null;
if (!$isEdit && !empty($_SESSION['_old_produit']) && is_array($_SESSION['_old_produit'])) {
    $old = $_SESSION['_old_produit'];
    unset($_SESSION['_old_produit']);
}
$v = static function (string $key, string $defaut = '') use ($produit, $old): string {
    if ($old !== null && array_key_exists($key, $old)) {
        return (string) $old[$key];
    }
    if ($produit !== null && array_key_exists($key, $produit)) {
        return (string) $produit[$key];
    }
    return $defaut;
};
$action = $isEdit ? url('produits', 'update') : url('produits', 'store');
$src = $isEdit ? produit_image($produit['image'] ?? null) : null;
$actif = $v('actif', '1') === '1';
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1><?= $isEdit ? 'Modifier le produit' : 'Nouveau produit' ?></h1>
      <p><?= $isEdit ? 'Mettez à jour la fiche de « ' . e($produit['designation']) . ' ». Le stock ne se modifie que par mouvement motivé (RG4).' : 'Renseignez la fiche du produit : code, prix, seuil d\'alerte et stock initial.' ?></p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('produits')) ?>"><?= icone('arrow-left') ?> Catalogue</a>
      <?php if ($isEdit): ?>
        <a class="btn btn-ghost" href="<?= e(url('stock', 'index', ['produit_id' => $produit['id']])) ?>"><?= icone('arrows') ?> Mouvements de stock</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="grid-main-side">
    <form class="card card-pad" method="post" action="<?= e($action) ?>" enctype="multipart/form-data" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $produit['id'] ?>"><?php endif; ?>

      <div class="form-card-head">
        <span class="kpi-ico tone-blue"><?= icone('box') ?></span>
        <div>
          <h3>Fiche produit</h3>
          <p>Les montants sont des entiers en FCFA, sans décimale (RG1). Le prix de vente doit être supérieur ou égal au prix d'achat (RG2).</p>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label for="code">Code produit <span class="req">*</span></label>
          <input class="field-box" id="code" name="code" type="text" value="<?= e($v('code', (string) $codeAuto)) ?>" placeholder="Ex. PRD-042" required minlength="2" maxlength="30" pattern="[A-Za-z0-9._\-]{2,30}" autocomplete="off" spellcheck="false">
          <div class="form-hint"><?= icone('barcode') ?> Lettres majuscules, chiffres, tiret ou point. Sert aussi de code-barres en caisse.</div>
        </div>
        <div class="form-group">
          <label for="designation">Désignation <span class="req">*</span></label>
          <input class="field-box" id="designation" name="designation" type="text" value="<?= e($v('designation')) ?>" placeholder="Ex. Riz parfumé 5 kg" required minlength="2" maxlength="120" autofocus>
        </div>
        <div class="form-group">
          <label for="categorie_id">Catégorie <span class="req">*</span></label>
          <select class="field-box" id="categorie_id" name="categorie_id" required>
            <option value="">— Choisir une catégorie —</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= $v('categorie_id') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="unite">Unité de vente</label>
          <input class="field-box" id="unite" name="unite" type="text" value="<?= e($v('unite', 'pièce')) ?>" placeholder="pièce, sac, litre, carton…" maxlength="20" list="unitesList" autocomplete="off">
          <datalist id="unitesList">
            <option value="pièce"></option><option value="sachet"></option><option value="sac"></option><option value="carton"></option><option value="litre"></option><option value="kg"></option><option value="boîte"></option><option value="paquet"></option>
          </datalist>
        </div>
        <div class="form-group">
          <label for="prix_achat">Prix d'achat unitaire <span class="req">*</span></label>
          <div class="input-group-money">
            <input class="field-box fcfa-input" id="prix_achat" name="prix_achat" type="text" inputmode="numeric" value="<?= e($v('prix_achat')) ?>" placeholder="0" required autocomplete="off">
            <span class="suffix">FCFA</span>
          </div>
          <div class="form-hint"><?= icone('info') ?> Sert au calcul de la marge (RG9) et de la valeur du stock.</div>
        </div>
        <div class="form-group">
          <label for="prix_vente">Prix de vente unitaire <span class="req">*</span></label>
          <div class="input-group-money">
            <input class="field-box fcfa-input" id="prix_vente" name="prix_vente" type="text" inputmode="numeric" value="<?= e($v('prix_vente')) ?>" placeholder="0" required autocomplete="off">
            <span class="suffix">FCFA</span>
          </div>
          <div class="form-hint" id="margeHint"><?= icone('percent') ?> Marge : — (doit rester ≥ 0 — RG2).</div>
        </div>
        <div class="form-group">
          <label for="seuil_alerte">Seuil d'alerte de stock</label>
          <input class="field-box" id="seuil_alerte" name="seuil_alerte" type="text" inputmode="numeric" value="<?= e($v('seuil_alerte', '5')) ?>" placeholder="5" autocomplete="off">
          <div class="form-hint"><?= icone('bell') ?> Une alerte est déclenchée dès que le stock est inférieur ou égal à ce seuil.</div>
        </div>
        <div class="form-group">
          <label for="actif">Disponibilité</label>
          <select class="field-box" id="actif" name="actif">
            <option value="1" <?= $actif ? 'selected' : '' ?>>Actif — proposé en caisse</option>
            <option value="0" <?= !$actif ? 'selected' : '' ?>>Désactivé — masqué en caisse</option>
          </select>
          <div class="form-hint"><?= icone('shield') ?> Un produit n'est jamais supprimé : il est désactivé pour préserver l'historique des ventes.</div>
        </div>

        <?php if (!$isEdit): ?>
          <div class="form-group span-2">
            <label for="stock_initial">Stock initial</label>
            <input class="field-box" id="stock_initial" name="stock_initial" type="text" inputmode="numeric" value="<?= e($v('stock_initial', '0')) ?>" placeholder="0" autocomplete="off">
            <div class="form-hint"><?= icone('info') ?> Si supérieur à 0, une entrée « Stock initial à la création du produit » est tracée dans les mouvements (RG4). Le stock ne pourra ensuite évoluer que par vente, approvisionnement ou ajustement motivé.</div>
          </div>
        <?php endif; ?>

        <div class="form-group span-2">
          <label for="image">Photo du produit</label>
          <input class="field-box" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" style="height:auto;padding:9px 12px">
          <div class="form-hint"><?= icone('image') ?> JPG, PNG ou WebP · 2 Mo maximum. Sans photo, une vignette avec l'initiale du produit est affichée en caisse.</div>
        </div>
      </div>

      <div class="form-actions">
        <a class="btn btn-ghost" href="<?= e(url('produits')) ?>">Annuler</a>
        <span class="spacer"></span>
        <button class="btn btn-primary" type="submit"><?= icone('save') ?> <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le produit' ?></button>
      </div>
    </form>

    <aside class="stack-col">
      <article class="card card-pad mb-18">
        <div class="card-title mb-12"><?= icone('image') ?> Aperçu</div>
        <div style="display:flex;align-items:center;gap:12px">
          <?php if ($src !== null): ?>
            <span class="prod-thumb prod-thumb-lg"><img src="<?= e($src) ?>" alt="<?= e($produit['designation']) ?>"></span>
          <?php else: ?>
            <span class="prod-thumb prod-thumb-lg prod-thumb-fallback"><?= e(mb_strtoupper(mb_substr(trim($v('designation', 'P')), 0, 1))) ?></span>
          <?php endif; ?>
          <div style="min-width:0">
            <b style="display:block;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($v('designation', 'Nouveau produit')) ?></b>
            <span class="muted text-small"><?= e($v('code', (string) $codeAuto)) ?><?= $isEdit ? ' · stock actuel : ' . (int) $produit['stock'] : '' ?></span>
          </div>
        </div>
        <?php if ($isEdit): ?>
          <div class="fiche-stats" style="margin-top:14px;margin-bottom:0">
            <div class="fstat"><span>Stock actuel</span><b><?= (int) $produit['stock'] ?> <small><?= e($produit['unite']) ?></small></b></div>
            <div class="fstat"><span>Valeur du stock</span><b><?= e(num((int) $produit['stock'] * (int) $produit['prix_achat'])) ?> <small>FCFA</small></b></div>
          </div>
        <?php endif; ?>
      </article>

      <?php if ($isEdit): ?>
        <article class="card card-pad mb-18">
          <div class="card-title mb-12"><?= icone('clock') ?> Mouvement de stock rapide</div>
          <p class="muted text-small" style="margin-bottom:10px">Pour corriger le stock (casse, perte, inventaire), utilisez un <b>ajustement motivé</b> : il est tracé dans l'historique et le journal.</p>
          <a class="btn btn-soft btn-block" href="<?= e(url('stock', 'index', ['produit_id' => $produit['id']])) ?>"><?= icone('arrows') ?> Ajuster le stock</a>
        </article>
      <?php endif; ?>

      <article class="card card-pad">
        <div class="card-title mb-12"><?= icone('shield') ?> Règles appliquées</div>
        <ul class="perm-list">
          <li><?= icone('check') ?><span><b>RG1</b> — montants entiers en FCFA, sans décimale.</span></li>
          <li><?= icone('check') ?><span><b>RG2</b> — prix de vente ≥ prix d'achat (contrôlé côté serveur et par la base).</span></li>
          <li><?= icone('check') ?><span><b>RG4</b> — toute variation de stock est motivée et tracée.</span></li>
          <li><?= icone('check') ?><span><b>RG9</b> — les prix sont figés dans chaque ligne de vente.</span></li>
        </ul>
      </article>
    </aside>
  </div>
</section>
