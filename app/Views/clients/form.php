<?php
/**
 * Module 6 — Formulaire de création / modification d'un client.
 * Variables : $client (null en création, sinon ligne clients + dette).
 */
use App\Core\Csrf;

$isEdit = $client !== null;
$action = $isEdit ? url('clients', 'update') : url('clients', 'store');
$dette = $isEdit ? (int) ($client['dette'] ?? 0) : 0;
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1><?= $isEdit ? 'Modifier la fiche client' : 'Nouveau client' ?></h1>
      <p><?= $isEdit ? 'Mettez à jour les coordonnées ou le plafond de crédit de ' . e($client['nom']) . '.' : 'Renseignez l\'identité et le plafond de crédit accordé au client.' ?></p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e($isEdit ? url('clients', 'show', ['id' => $client['id']]) : url('clients')) ?>"><?= icone('arrow-left') ?> Annuler</a>
    </div>
  </div>

  <div class="grid-main-side">
    <form class="card card-pad" method="post" action="<?= e($action) ?>" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $client['id'] ?>"><?php endif; ?>

      <div class="form-card-head">
        <span class="kpi-ico tone-blue"><?= icone('users') ?></span>
        <div>
          <h3>Identité du client</h3>
          <p>Le nom est obligatoire ; téléphone et quartier facilitent les rappels de dette.</p>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group span-2">
          <label for="nom">Nom complet <span class="req">*</span></label>
          <input class="field-box" id="nom" name="nom" type="text" value="<?= e($client['nom'] ?? '') ?>" placeholder="Ex. Mme Sylvie Ondongo" required minlength="2" maxlength="100" autofocus>
          <div class="form-hint"><?= icone('info') ?> 2 à 100 caractères.</div>
        </div>
        <div class="form-group">
          <label for="telephone">Téléphone</label>
          <input class="field-box" id="telephone" name="telephone" type="tel" value="<?= e($client['telephone'] ?? '') ?>" placeholder="Ex. +242 06 612 34 56" maxlength="30">
          <div class="form-hint"><?= icone('message') ?> Utilisé pour les rappels WhatsApp / SMS.</div>
        </div>
        <div class="form-group">
          <label for="quartier">Quartier / ville</label>
          <input class="field-box" id="quartier" name="quartier" type="text" value="<?= e($client['quartier'] ?? '') ?>" placeholder="Ex. Bacongo" maxlength="100">
        </div>
        <div class="form-group span-2">
          <label for="plafond_credit">Plafond de crédit accordé <span class="req">*</span></label>
          <div class="input-group-money">
            <input class="field-box fcfa-input" id="plafond_credit" name="plafond_credit" type="text" inputmode="numeric" value="<?= e((string) ($client['plafond_credit'] ?? '50000')) ?>" placeholder="50000" required>
            <span class="suffix">FCFA</span>
          </div>
          <div class="form-hint"><?= icone('shield') ?> Montant entier en FCFA (RG1). Une vente à crédit est refusée dès que dette + nouveau crédit dépasse ce plafond (RG6).</div>
        </div>
      </div>

      <div class="form-actions">
        <a class="btn btn-ghost" href="<?= e($isEdit ? url('clients', 'show', ['id' => $client['id']]) : url('clients')) ?>">Annuler</a>
        <span class="spacer"></span>
        <button class="btn btn-primary" type="submit"><?= icone('save') ?> <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le client' ?></button>
      </div>
    </form>

    <aside class="stack-col">
      <article class="card card-pad">
        <div class="card-title mb-12"><?= icone('shield') ?> Règles de crédit</div>
        <ul class="perm-list">
          <li><?= icone('check') ?><span><b>RG5</b> — une vente à crédit est toujours rattachée à un client.</span></li>
          <li><?= icone('check') ?><span><b>RG6</b> — dette actuelle + nouveau crédit ≤ plafond de crédit.</span></li>
          <li><?= icone('check') ?><span><b>RG7</b> — reste dû = total − acompte − Σ remboursements valides.</span></li>
          <li><?= icone('check') ?><span><b>RG8</b> — un remboursement ne peut jamais dépasser le reste dû.</span></li>
        </ul>
      </article>
      <?php if ($isEdit && $dette > 0): ?>
        <article class="card calc-card">
          <div class="card-title mb-12"><?= icone('card') ?> Situation actuelle</div>
          <div class="calc-row"><span>Dette en cours</span><b><?= e(fcfa($dette)) ?></b></div>
          <div class="calc-row"><span>Plafond actuel</span><b><?= e(fcfa($client['plafond_credit'])) ?></b></div>
          <div class="calc-total"><span>Disponible</span><b><?= e(num(max(0, (int) $client['plafond_credit'] - $dette))) ?> <small>FCFA</small></b></div>
          <div class="form-hint" style="color:rgba(255,255,255,.6);margin-top:10px"><?= icone('info') ?> Le plafond ne peut pas être ramené en dessous de la dette actuelle.</div>
        </article>
      <?php endif; ?>
    </aside>
  </div>
</section>
