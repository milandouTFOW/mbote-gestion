<?php
/**
 * Module 7 — Reçu de remboursement imprimable (ticket 80 mm).
 * Variables : $r (remboursements.* + vente_numero, montant_total, acompte, vente_mode,
 *             client_nom, client_telephone, utilisateur_nom, annule_par_nom, total_rembourse, reste_apres).
 * Layout « print » (ticket).
 */
use App\Core\Config;

$boutique = Config::boutique();
$annule = $r['statut'] === 'annule';
$reste = (int) $r['reste_apres'];
?>
<div class="print-toolbar no-print">
  <button class="pt-primary" type="button" onclick="window.print()">
    <svg viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
    Imprimer le reçu
  </button>
  <a href="<?= e(url('ventes', 'show', ['id' => $r['vente_id']])) ?>">
    <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
    Voir la vente <?= e($r['vente_numero']) ?>
  </a>
  <a href="<?= e(url('remboursements')) ?>">
    <svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
    Remboursements
  </a>
  <span class="pt-hint">Ticket 80 mm · dans la boîte d'impression, choisissez « Enregistrer au format PDF » pour exporter.</span>
</div>

<div class="ticket">
  <div class="ticket-head">
    <img class="ticket-logo" src="<?= e(asset('assets/logo/logotype-sombre.svg')) ?>" alt="Mboté Gestion">
    <div class="ticket-shop"><?= e($boutique['nom'] ?? '') ?></div>
    <div class="ticket-muted">
      <?= e($boutique['adresse'] ?? '') ?><br>
      <?php if (!empty($boutique['telephone'])): ?>Tél. : <?= e($boutique['telephone']) ?><?php endif; ?>
    </div>
  </div>

  <hr class="ticket-sep double">
  <div class="ticket-title">REÇU DE REMBOURSEMENT</div>
  <div class="ticket-num"><?= e($r['numero']) ?></div>
  <hr class="ticket-sep">

  <div class="ticket-meta"><span>Date</span><b><?= e(date_fr($r['date_remb'], true)) ?></b></div>
  <div class="ticket-meta"><span>Client</span><b><?= e($r['client_nom'] ?? '—') ?></b></div>
  <?php if (!empty($r['client_telephone'])): ?>
    <div class="ticket-meta"><span>Téléphone</span><b><?= e($r['client_telephone']) ?></b></div>
  <?php endif; ?>
  <div class="ticket-meta"><span>Vente à crédit</span><b><?= e($r['vente_numero']) ?></b></div>
  <div class="ticket-meta"><span>Mode de règlement</span><b><?= e(mode_label((string) $r['mode'])) ?></b></div>
  <div class="ticket-meta"><span>Encaissé par</span><b><?= e($r['utilisateur_nom']) ?></b></div>
  <div class="ticket-meta"><span>Statut</span><b><?= $annule ? 'ANNULÉ' : ($reste === 0 ? 'VENTE SOLDÉE' : 'VALIDE') ?></b></div>

  <hr class="ticket-sep">

  <div class="ticket-line"><span>Total de la vente <?= e($r['vente_numero']) ?></span><span><?= e(num($r['montant_total'])) ?> FCFA</span></div>
  <div class="ticket-line"><span>Acompte versé à la vente</span><span><?= e(num($r['acompte'])) ?> FCFA</span></div>
  <div class="ticket-line"><span>Total des remboursements validés</span><span><?= e(num($r['total_rembourse'])) ?> FCFA</span></div>
  <hr class="ticket-sep">
  <div class="ticket-total"><span>MONTANT REÇU</span><span><?= e(fcfa($r['montant'])) ?></span></div>
  <div class="ticket-line due"><span>RESTE DÛ SUR LA VENTE</span><span><?= e(fcfa($reste)) ?></span></div>
  <div class="ticket-muted" style="margin-top:6px">
    Reste = total de la vente − acompte − remboursements valides (RG7). Un remboursement ne peut jamais dépasser le reste dû (RG8).
  </div>

  <?php if ($annule): ?>
    <div class="ticket-stamp">REMBOURSEMENT ANNULÉ</div>
    <div class="ticket-muted" style="text-align:center">
      Motif : <?= e($r['motif_annulation'] ?? '') ?><br>
      Annulé le <?= e(date_fr($r['date_annulation'], true)) ?><?= !empty($r['annule_par_nom']) ? ' par ' . e($r['annule_par_nom']) : '' ?><br>
      Ce reçu ne constitue plus une preuve de paiement.
    </div>
  <?php endif; ?>

  <hr class="ticket-sep">
  <div class="ticket-msg"><?= e($boutique['message_recu'] ?? 'Merci de votre visite !') ?></div>
  <div class="ticket-foot">
    <?= e($boutique['nom'] ?? '') ?> · Géré avec Mboté Gestion<br>
    Ce reçu fait foi du règlement partiel ou total de la vente à crédit mentionnée ci-dessus.
  </div>
</div>
