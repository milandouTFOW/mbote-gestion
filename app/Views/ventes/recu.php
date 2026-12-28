<?php
/**
 * Module 5 — Reçu / facture de vente imprimable (ticket 80 mm).
 * Variables : $vente, $lignes. Layout « print ».
 */
use App\Core\Config;

$boutique = Config::boutique();
$estCredit = $vente['mode'] === 'credit';
$annulee = $vente['statut'] === 'annulee';
$reste = (int) $vente['reste'];
?>
<div class="print-toolbar no-print">
  <button class="pt-primary" type="button" onclick="window.print()">
    <svg viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
    Imprimer le reçu
  </button>
  <a href="<?= e(url('ventes', 'show', ['id' => $vente['id']])) ?>">
    <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
    Retour à la vente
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
  <div class="ticket-title">REÇU DE VENTE</div>
  <div class="ticket-num"><?= e($vente['numero']) ?></div>
  <hr class="ticket-sep">

  <div class="ticket-meta"><span>Date</span><b><?= e(date_fr($vente['date_vente'], true)) ?></b></div>
  <div class="ticket-meta"><span>Vendeur</span><b><?= e($vente['vendeur_nom']) ?></b></div>
  <div class="ticket-meta"><span>Client</span><b><?= e($vente['client_nom'] ?? 'Client comptant') ?></b></div>
  <div class="ticket-meta"><span>Mode de règlement</span><b><?= e(mode_label((string) $vente['mode'])) ?></b></div>
  <div class="ticket-meta"><span>Statut</span><b><?= e($annulee ? 'ANNULÉE' : ($vente['statut'] === 'soldee' ? 'SOLDÉE' : ($estCredit ? 'CRÉDIT EN COURS' : 'ENCAISSÉE'))) ?></b></div>

  <hr class="ticket-sep">

  <table class="ticket-table">
    <thead>
      <tr><th>Désignation</th><th>Qté</th><th>Montant</th></tr>
    </thead>
    <tbody>
      <?php foreach ($lignes as $l): ?>
        <tr>
          <td>
            <?= e($l['designation']) ?>
            <small><?= (int) $l['quantite'] ?> <?= e($l['unite']) ?> × <?= e(fcfa($l['prix_vente'])) ?></small>
          </td>
          <td><?= (int) $l['quantite'] ?></td>
          <td><?= e(num((int) $l['quantite'] * (int) $l['prix_vente'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <hr class="ticket-sep">
  <div class="ticket-line"><span>Nombre d'articles</span><span><?= array_sum(array_map(static fn ($l) => (int) $l['quantite'], $lignes)) ?></span></div>
  <div class="ticket-total"><span>TOTAL</span><span><?= e(fcfa($vente['montant_total'])) ?></span></div>

  <?php if ($estCredit): ?>
    <hr class="ticket-sep">
    <div class="ticket-line"><span>Total de la vente</span><b><?= e(fcfa($vente['montant_total'])) ?></b></div>
    <div class="ticket-line"><span>Acompte versé</span><b><?= e(fcfa($vente['acompte'])) ?></b></div>
    <?php if ((int) $vente['total_rembourse'] > 0): ?>
      <div class="ticket-line"><span>Remboursements reçus</span><b><?= e(fcfa($vente['total_rembourse'])) ?></b></div>
    <?php endif; ?>
    <div class="ticket-line due"><span>RESTE DÛ</span><span><?= e(fcfa($reste)) ?></span></div>
    <?php if (!$annulee): ?>
      <div class="ticket-muted" style="margin-top:6px">Crédit rattaché à <?= e($vente['client_nom']) ?><?= !empty($vente['client_telephone']) ? ' · ' . e($vente['client_telephone']) : '' ?>. Reste = total − acompte − remboursements.</div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($annulee): ?>
    <div class="ticket-stamp">VENTE ANNULÉE</div>
    <div class="ticket-muted" style="text-align:center">Motif : <?= e($vente['motif_annulation'] ?? '') ?><br>Annulée le <?= e(date_fr($vente['date_annulation'], true)) ?></div>
  <?php endif; ?>

  <hr class="ticket-sep">
  <div class="ticket-msg"><?= e($boutique['message_recu'] ?? 'Merci de votre visite !') ?></div>
  <div class="ticket-foot">
    <?= e($boutique['nom'] ?? '') ?> · Géré avec Mboté Gestion<br>
    Ce reçu fait foi du paiement des articles listés ci-dessus.
  </div>
</div>
