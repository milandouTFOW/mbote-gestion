<?php
/**
 * Module 3 — Nouvel approvisionnement : lignes dynamiques (produit, quantité, prix d'achat unitaire).
 * Variables : $fournisseurs, $produits.
 * Le JS (app.js → [data-appro-form]) ajoute/supprime des lignes et calcule les sous-totaux.
 */
use App\Core\Csrf;

$base = url('approvisionnements', 'store');
$optionsProduits = '';
foreach ($produits as $p) {
    $optionsProduits .= '<option value="' . (int) $p['id'] . '" data-pa="' . (int) $p['prix_achat'] . '" data-pv="' . (int) $p['prix_vente'] . '" data-stock="' . (int) $p['stock'] . '" data-unite="' . e($p['unite']) . '">'
        . e($p['designation']) . ' (' . e($p['code']) . ') — stock ' . (int) $p['stock'] . '</option>';
}
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Nouvel approvisionnement</h1>
      <p>Choisissez le fournisseur, ajoutez les produits reçus puis validez : le stock entre et les prix d'achat sont mis à jour.</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('approvisionnements')) ?>"><?= icone('arrow-left') ?> Annuler</a>
    </div>
  </div>

  <?php if (!$fournisseurs): ?>
    <div class="flash-item flash-error mb-18" style="box-shadow:none">
      <?= icone('alert') ?>
      <span class="flash-text"><b>Aucun fournisseur enregistré.</b> Créez d'abord un fournisseur pour pouvoir enregistrer un approvisionnement. <a class="link" href="<?= e(url('fournisseurs')) ?>">Ajouter un fournisseur <?= icone('chev-right') ?></a></span>
    </div>
  <?php endif; ?>

  <?php if (!$produits): ?>
    <div class="flash-item flash-error mb-18" style="box-shadow:none">
      <?= icone('alert') ?>
      <span class="flash-text"><b>Aucun produit actif dans le catalogue.</b> <a class="link" href="<?= e(url('produits', 'create')) ?>">Créer un produit <?= icone('chev-right') ?></a></span>
    </div>
  <?php endif; ?>

  <form class="card card-pad" method="post" action="<?= e($base) ?>" data-appro-form novalidate>
    <?= Csrf::field() ?>

    <div class="form-card-head">
      <span class="kpi-ico tone-blue"><?= icone('truck') ?></span>
      <div>
        <h3>Informations de l'approvisionnement</h3>
        <p>Le numéro (A-0001, A-0002…) est généré automatiquement à la validation.</p>
      </div>
    </div>

    <div class="form-grid" style="max-width:640px">
      <div class="form-group span-2">
        <label for="fournisseur_id">Fournisseur <span class="req">*</span></label>
        <select class="field-box" id="fournisseur_id" name="fournisseur_id" required>
          <option value="">— Choisir un fournisseur —</option>
          <?php foreach ($fournisseurs as $f): ?>
            <option value="<?= (int) $f['id'] ?>"><?= e($f['nom']) ?><?= !empty($f['adresse']) ? ' · ' . e($f['adresse']) : '' ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="sub-card-title" style="margin-top:8px">Produits reçus <span id="approCount">1 ligne</span></div>
    <div class="appro-lines-wrap">
      <table class="appro-table" style="width:100%;border-collapse:collapse" id="approLines">
        <thead>
          <tr>
            <th style="text-align:left;padding:0 6px 8px;font-size:10px;letter-spacing:.1em;text-transform:uppercase;color:#8794AD">Produit</th>
            <th style="text-align:left;padding:0 6px 8px;font-size:10px;letter-spacing:.1em;text-transform:uppercase;color:#8794AD;width:110px">Quantité</th>
            <th style="text-align:left;padding:0 6px 8px;font-size:10px;letter-spacing:.1em;text-transform:uppercase;color:#8794AD;width:170px">Prix d'achat unitaire</th>
            <th style="text-align:right;padding:0 6px 8px;font-size:10px;letter-spacing:.1em;text-transform:uppercase;color:#8794AD;width:130px">Sous-total</th>
            <th style="width:42px"></th>
          </tr>
        </thead>
        <tbody id="approBody">
          <tr class="appro-line" data-appro-line>
            <td data-label="Produit" style="padding:5px 6px">
              <select class="field-box" name="produit_id[]" data-appro-produit required>
                <option value="">— Choisir un produit —</option>
                <?= $optionsProduits ?>
              </select>
              <div class="form-hint" data-appro-info></div>
            </td>
            <td data-label="Quantité" style="padding:5px 6px">
              <input class="field-box" type="text" inputmode="numeric" name="quantite[]" data-appro-qte placeholder="0" value="1" required autocomplete="off" aria-label="Quantité">
            </td>
            <td data-label="Prix d'achat unitaire" style="padding:5px 6px">
              <div class="input-group-money">
                <input class="field-box fcfa-input" type="text" inputmode="numeric" name="prix_achat_unitaire[]" data-appro-pu placeholder="0" required autocomplete="off" aria-label="Prix d'achat unitaire">
                <span class="suffix">FCFA</span>
              </div>
            </td>
            <td data-label="Sous-total" style="padding:5px 6px;text-align:right">
              <span class="line-sub" data-appro-subtotal>0 FCFA</span>
            </td>
            <td style="padding:5px 6px;text-align:right">
              <button class="act-btn act-danger" type="button" data-appro-remove title="Retirer cette ligne" aria-label="Retirer cette ligne"><?= icone('trash') ?></button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="flex items-center justify-between flex-wrap gap-8 mt-12">
      <button class="btn btn-soft btn-sm" type="button" data-appro-add><?= icone('plus') ?> Ajouter un produit</button>
      <span class="form-hint" style="margin:0"><?= icone('info') ?> RG2 : le prix d'achat ne peut pas dépasser le prix de vente actuel du produit.</span>
    </div>

    <div class="appro-total">
      <span>Total de l'approvisionnement</span>
      <b id="approTotal">0 FCFA</b>
    </div>

    <div class="form-actions" style="margin-top:16px">
      <a class="btn btn-ghost" href="<?= e(url('approvisionnements')) ?>">Annuler</a>
      <span class="spacer"></span>
      <button class="btn btn-primary btn-lg" type="submit" <?= (!$fournisseurs || !$produits) ? 'disabled' : '' ?>><?= icone('save') ?> Valider l'approvisionnement</button>
    </div>
  </form>

  <!-- Modèle de ligne (cloné par app.js) -->
  <template id="approLineTpl">
    <tr class="appro-line" data-appro-line>
      <td data-label="Produit" style="padding:5px 6px">
        <select class="field-box" name="produit_id[]" data-appro-produit required>
          <option value="">— Choisir un produit —</option>
          <?= $optionsProduits ?>
        </select>
        <div class="form-hint" data-appro-info></div>
      </td>
      <td data-label="Quantité" style="padding:5px 6px">
        <input class="field-box" type="text" inputmode="numeric" name="quantite[]" data-appro-qte placeholder="0" value="1" required autocomplete="off" aria-label="Quantité">
      </td>
      <td data-label="Prix d'achat unitaire" style="padding:5px 6px">
        <div class="input-group-money">
          <input class="field-box fcfa-input" type="text" inputmode="numeric" name="prix_achat_unitaire[]" data-appro-pu placeholder="0" required autocomplete="off" aria-label="Prix d'achat unitaire">
          <span class="suffix">FCFA</span>
        </div>
      </td>
      <td data-label="Sous-total" style="padding:5px 6px;text-align:right">
        <span class="line-sub" data-appro-subtotal>0 FCFA</span>
      </td>
      <td style="padding:5px 6px;text-align:right">
        <button class="act-btn act-danger" type="button" data-appro-remove title="Retirer cette ligne" aria-label="Retirer cette ligne"><?= icone('trash') ?></button>
      </td>
    </tr>
  </template>
</section>
