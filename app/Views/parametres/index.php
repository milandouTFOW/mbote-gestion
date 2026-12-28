<?php
/**
 * Paramètres de la boutique (Administrateur uniquement).
 * Variables : $boutique (nom, adresse, telephone, message_recu, objectif_mensuel).
 * Les valeurs sont stockées dans config/boutique.json et s'appliquent immédiatement
 * aux reçus, à la barre latérale et au tableau de bord.
 */
use App\Core\Csrf;

$nom = (string) ($boutique['nom'] ?? '');
$adresse = (string) ($boutique['adresse'] ?? '');
$telephone = (string) ($boutique['telephone'] ?? '');
$messageRecu = (string) ($boutique['message_recu'] ?? '');
$objectif = (int) ($boutique['objectif_mensuel'] ?? 0);
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Paramètres de la boutique</h1>
      <p>Nom, coordonnées, message des reçus et objectif mensuel : ces informations apparaissent sur les tickets et le tableau de bord.</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('utilisateurs')) ?>"><?= icone('shield') ?> Utilisateurs &amp; rôles</a>
    </div>
  </div>

  <div class="grid-main-side">
    <!-- ============ Formulaire ============ -->
    <form class="card card-pad" method="post" action="<?= e(url('parametres', 'update')) ?>" novalidate>
      <?= Csrf::field() ?>

      <div class="form-card-head">
        <span class="kpi-ico tone-blue"><?= icone('store') ?></span>
        <div>
          <h3>Identité de la boutique</h3>
          <p>Ces informations figurent en en-tête des reçus de vente et de remboursement ainsi que sur les rapports imprimés.</p>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group span-2">
          <label for="bNom">Nom de la boutique <span class="req">*</span></label>
          <input class="field-box" id="bNom" name="nom" type="text" value="<?= e($nom) ?>" placeholder="Ex. Boutique Mboté" required minlength="2" maxlength="80" autofocus>
        </div>
        <div class="form-group">
          <label for="bAdresse">Adresse / quartier</label>
          <input class="field-box" id="bAdresse" name="adresse" type="text" value="<?= e($adresse) ?>" placeholder="Ex. Av. de la Paix, Poto-Poto — Brazzaville" maxlength="120">
        </div>
        <div class="form-group">
          <label for="bTel">Téléphone</label>
          <input class="field-box" id="bTel" name="telephone" type="tel" value="<?= e($telephone) ?>" placeholder="Ex. +242 06 000 00 00" maxlength="40">
          <div class="form-hint"><?= icone('message') ?> Utilisé dans les rappels de dette WhatsApp / SMS.</div>
        </div>
        <div class="form-group span-2">
          <label for="bMessage">Message affiché sur les reçus</label>
          <input class="field-box" id="bMessage" name="message_recu" type="text" value="<?= e($messageRecu) ?>" placeholder="Ex. Merci de votre visite et à bientôt !" maxlength="200">
          <div class="form-hint"><?= icone('receipt') ?> 200 caractères maximum. Laissez vide pour afficher le message par défaut.</div>
        </div>
        <div class="form-group span-2">
          <label for="bObjectif">Objectif mensuel de chiffre d'affaires</label>
          <div class="input-group-money">
            <input class="field-box fcfa-input" id="bObjectif" name="objectif_mensuel" type="text" inputmode="numeric" value="<?= e($objectif) ?>" placeholder="0" autocomplete="off">
            <span class="suffix">FCFA</span>
          </div>
          <div class="form-hint"><?= icone('zap') ?> Montant entier en FCFA (RG1). Sert à la carte « Objectif mensuel » du tableau de bord et à la barre latérale. 0 désactive l'objectif.</div>
        </div>
      </div>

      <div class="form-actions">
        <span class="spacer"></span>
        <button class="btn btn-primary" type="submit"><?= icone('save') ?> Enregistrer les paramètres</button>
      </div>
    </form>

    <!-- ============ Aperçu & conseils ============ -->
    <div class="stack-col">
      <article class="card card-pad mb-18">
        <div class="card-head" style="margin-bottom:10px">
          <div>
            <div class="card-title"><?= icone('eye') ?> Aperçu de l'en-tête d'un reçu</div>
            <div class="card-sub">Ce que verra le client sur le ticket 80 mm</div>
          </div>
        </div>
        <div class="receipt-preview" style="margin-top:0;text-align:center">
          <img src="<?= e(asset('assets/logo/logotype-sombre.svg')) ?>" alt="Mboté Gestion" style="height:22px;margin:0 auto 8px;display:block">
          <div style="font-family:var(--font-display);font-weight:800;font-size:16px;letter-spacing:-.02em"><?= e($nom !== '' ? $nom : 'Nom de la boutique') ?></div>
          <div class="muted text-small" style="margin-top:2px"><?= e($adresse !== '' ? $adresse : 'Adresse de la boutique') ?></div>
          <?php if ($telephone !== ''): ?><div class="muted text-small">Tél. : <?= e($telephone) ?></div><?php endif; ?>
          <div style="border-top:1px dashed var(--line);margin:10px 0 8px"></div>
          <div style="font-weight:800;letter-spacing:.14em;font-size:11px">REÇU DE VENTE</div>
          <div style="font-family:var(--font-display);font-weight:800;font-size:15px;margin-top:2px">V-0042</div>
          <div style="border-top:1px dashed var(--line);margin:8px 0"></div>
          <div class="receipt-line"><span>Primus 66 cl × 2</span><b>3 000 FCFA</b></div>
          <div class="receipt-line total"><span>Total</span><b>3 000 FCFA</b></div>
          <div style="border-top:1px dashed var(--line);margin:8px 0 6px"></div>
          <div style="font-weight:700;font-size:12px"><?= e($messageRecu !== '' ? $messageRecu : 'Merci de votre visite !') ?></div>
        </div>
      </article>

      <article class="card card-pad mb-18">
        <div class="card-title mb-12"><?= icone('zap') ?> Objectif mensuel</div>
        <div class="limit-row"><span>Objectif paramétré</span><b><?= e(fcfa($objectif)) ?></b></div>
        <div class="progress <?= $objectif > 0 ? '' : 'warn' ?>"><span style="width: <?= $objectif > 0 ? 100 : 0 ?>%"></span></div>
        <div class="form-hint" style="margin-top:8px"><?= icone('info') ?> Le tableau de bord compare automatiquement le chiffre d'affaires du mois en cours à cet objectif et affiche la progression.</div>
      </article>

      <article class="card card-pad">
        <div class="card-title mb-12"><?= icone('shield') ?> Bon à savoir</div>
        <ul class="perm-list">
          <li><?= icone('check') ?><span>Les paramètres sont enregistrés dans le fichier <code>config/boutique.json</code>, protégé contre l'accès web par <code>.htaccess</code>.</span></li>
          <li><?= icone('check') ?><span>Chaque modification est tracée dans le journal des actions avec l'auteur et l'horodatage.</span></li>
          <li><?= icone('check') ?><span>Les reçus déjà imprimés conservent les informations de l'époque ; les prochains reçus utilisent les nouvelles valeurs.</span></li>
        </ul>
      </article>
    </div>
  </div>
</section>
