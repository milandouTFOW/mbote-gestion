<?php
/**
 * Module 5 — Détail d'une vente : lignes, totaux, remboursements, reçu, annulation (admin).
 * Variables : $vente, $lignes, $remboursements, $nouveau, $user.
 */
use App\Core\Csrf;

$isAdmin = ($user['role'] ?? '') === 'administrateur';
$estCredit = $vente['mode'] === 'credit';
$annulee = $vente['statut'] === 'annulee';
$reste = (int) $vente['reste'];
$rembValides = 0;
foreach ($remboursements as $r) {
    if ($r['statut'] === 'valide') {
        $rembValides++;
    }
}
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Vente <?= e($vente['numero']) ?> <?= statut_vente_badge((string) $vente['statut'], (string) $vente['mode']) ?></h1>
      <p><?= e(date_fr($vente['date_vente'], true)) ?> · enregistrée par <?= e($vente['vendeur_nom']) ?> · <?= e(mode_label((string) $vente['mode'])) ?></p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('ventes', 'historique')) ?>"><?= icone('arrow-left') ?> Historique</a>
      <a class="btn btn-dark" href="<?= e(url('ventes', 'recu', ['id' => $vente['id']])) ?>" target="_blank" rel="noopener"><?= icone('printer') ?> Imprimer le reçu</a>
      <?php if ($estCredit && $reste > 0 && !$annulee): ?>
        <a class="btn btn-primary" href="<?= e(url('remboursements', 'index', ['vente_id' => $vente['id']])) ?>"><?= icone('refund') ?> Encaisser un remboursement</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($nouveau): ?>
    <div class="card card-pad mb-18" style="border-color:#C3DBF7;background:var(--brand-50)">
      <div class="form-card-head" style="margin-bottom:6px">
        <span class="kpi-ico tone-green"><?= icone('circle-check') ?></span>
        <div>
          <h3>Vente enregistrée avec succès</h3>
          <p>Le stock a été décrémenté et le mouvement tracé. Imprimez le reçu pour le client ou enregistrez une nouvelle vente.</p>
        </div>
        <div style="margin-left:auto;display:flex;gap:8px;flex-wrap:wrap">
          <a class="btn btn-ghost btn-sm" href="<?= e(url('ventes')) ?>"><?= icone('plus') ?> Nouvelle vente</a>
          <a class="btn btn-primary btn-sm" href="<?= e(url('ventes', 'recu', ['id' => $vente['id']])) ?>" target="_blank" rel="noopener"><?= icone('printer') ?> Reçu</a>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($annulee): ?>
    <div class="flash-item flash-error mb-18" style="box-shadow:none">
      <?= icone('alert') ?>
      <span class="flash-text">
        <b>Vente annulée</b> le <?= e(date_fr($vente['date_annulation'], true)) ?> par <?= e($vente['annule_par_nom'] ?? '—') ?>.
        Motif : « <?= e($vente['motif_annulation'] ?? '') ?> ». Le stock a été restitué et l'opération est conservée dans le journal (RG11).
      </span>
    </div>
  <?php endif; ?>

  <div class="grid-main-side">
    <!-- ============ Détail de la vente ============ -->
    <div class="stack-col">
      <article class="card card-pad mb-18">
        <div class="card-head">
          <div>
            <div class="card-title">Articles vendus</div>
            <div class="card-sub"><?= count($lignes) ?> ligne<?= count($lignes) > 1 ? 's' : '' ?> · les prix de vente et d'achat sont figés au moment de la vente (RG9)</div>
          </div>
          <span class="badge <?= e(mode_badge((string) $vente['mode'])) ?>"><?= e(mode_label((string) $vente['mode'])) ?></span>
        </div>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead>
              <tr>
                <th>Produit</th>
                <th class="num">Qté</th>
                <th class="num">Prix unitaire</th>
                <th class="num">Sous-total</th>
                <?php if ($isAdmin || ($user['role'] ?? '') === 'gerant'): ?><th class="num">Marge</th><?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($lignes as $l): ?>
                <tr>
                  <td>
                    <div class="cell-main">
                      <?= produit_thumb($l['image'] ?? null, (string) $l['designation']) ?>
                      <div>
                        <div class="cell-title"><?= e($l['designation']) ?></div>
                        <div class="cell-sub"><?= e($l['code']) ?> · <?= e($l['unite']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td class="num"><?= (int) $l['quantite'] ?></td>
                  <td class="num"><?= e(fcfa($l['prix_vente'])) ?></td>
                  <td class="num"><?= e(fcfa((int) $l['quantite'] * (int) $l['prix_vente'])) ?></td>
                  <?php if ($isAdmin || ($user['role'] ?? '') === 'gerant'): ?>
                    <td class="num"><?= e(fcfa($l['marge_ligne'])) ?></td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="cart-summary" style="margin-top:8px">
          <div class="sum-row"><span>Total de la vente</span><b><?= e(fcfa($vente['montant_total'])) ?></b></div>
          <?php if ($estCredit): ?>
            <div class="sum-row"><span>Acompte versé</span><b><?= e(fcfa($vente['acompte'])) ?></b></div>
            <div class="sum-row"><span>Total remboursé (<?= e(date_fr($vente['date_vente'])) ?> → aujourd'hui)</span><b><?= e(fcfa($vente['total_rembourse'])) ?></b></div>
          <?php endif; ?>
          <div class="sum-total">
            <span><?= $estCredit ? ($annulee ? 'Reste dû (vente annulée)' : 'Reste à crédit') : 'Montant encaissé' ?></span>
            <b><?= e(num($estCredit ? $reste : ($annulee ? 0 : $vente['montant_total']))) ?> <small>FCFA</small></b>
          </div>
        </div>
      </article>

      <?php if ($estCredit): ?>
        <article class="card card-pad">
          <div class="card-head">
            <div>
              <div class="card-title">Remboursements</div>
              <div class="card-sub"><?= count($remboursements) ?> opération<?= count($remboursements) > 1 ? 's' : '' ?> · <?= $rembValides ?> validée<?= $rembValides > 1 ? 's' : '' ?></div>
            </div>
            <?php if ($reste > 0 && !$annulee): ?>
              <a class="btn btn-soft btn-sm" href="<?= e(url('remboursements', 'index', ['vente_id' => $vente['id']])) ?>"><?= icone('plus') ?> Rembourser</a>
            <?php endif; ?>
          </div>
          <?php if ($remboursements): ?>
            <div class="tbl-wrap">
              <table class="tbl compact">
                <thead>
                  <tr><th>Reçu</th><th>Date</th><th>Mode</th><th>Agent</th><th class="num">Montant</th><th>Statut</th><th class="col-actions">Actions</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($remboursements as $r): ?>
                    <tr class="<?= $r['statut'] === 'annule' ? 'row-cancelled' : '' ?>">
                      <td><div class="cell-title"><?= e($r['numero']) ?></div></td>
                      <td><?= e(date_fr($r['date_remb'], true)) ?></td>
                      <td><span class="badge <?= e(mode_badge((string) $r['mode'])) ?>"><?= e(mode_label((string) $r['mode'])) ?></span></td>
                      <td><?= e($r['utilisateur_nom']) ?></td>
                      <td class="num"><?= e(fcfa($r['montant'])) ?></td>
                      <td>
                        <?= statut_remb_badge((string) $r['statut']) ?>
                        <?php if ($r['statut'] === 'annule'): ?>
                          <div class="cell-sub"><?= e($r['motif_annulation'] ?? '') ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="col-actions">
                        <div class="row-actions">
                          <a class="act-btn" href="<?= e(url('remboursements', 'recu', ['id' => $r['id']])) ?>" target="_blank" rel="noopener" title="Reçu de remboursement"><?= icone('printer') ?></a>
                          <?php if ($isAdmin && $r['statut'] === 'valide' && !$annulee): ?>
                            <details class="row-details">
                              <summary class="act-btn act-danger" title="Annuler ce remboursement"><?= icone('x') ?></summary>
                              <form class="row-details-form" method="post" action="<?= e(url('remboursements', 'annuler')) ?>" data-confirm="Confirmer l'annulation du remboursement <?= e($r['numero']) ?> ?">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="vente_id" value="<?= (int) $vente['id'] ?>">
                                <input class="field-box field-sm" type="text" name="motif" placeholder="Motif (obligatoire)" required minlength="3" maxlength="255">
                                <button class="btn btn-danger-soft btn-sm" type="submit">Confirmer l'annulation</button>
                              </form>
                            </details>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="empty-state" style="padding:18px 8px">
              <?= icone('refund') ?>
              <b>Aucun remboursement pour le moment</b>
              <?= $reste > 0 ? 'Encaissez un premier remboursement pour réduire la dette de ce client.' : '' ?>
            </div>
          <?php endif; ?>
        </article>
      <?php endif; ?>
    </div>

    <!-- ============ Colonne latérale ============ -->
    <aside class="stack-col">
      <article class="card card-pad mb-18">
        <div class="card-title mb-12">Client</div>
        <?php if ($vente['client_id']): ?>
          <div class="fiche-head">
            <span class="avatar <?= e(avatar_class($vente['client_id'])) ?>"><?= e(initiales((string) $vente['client_nom'])) ?></span>
            <div>
              <h3><?= e($vente['client_nom']) ?></h3>
              <p><?= icone('phone') ?> <?= e($vente['client_telephone'] ?: 'Téléphone non renseigné') ?></p>
            </div>
          </div>
          <div class="fiche-stats">
            <div class="fstat"><span>Quartier</span><b style="font-size:13px"><?= e($vente['client_quartier'] ?: '—') ?></b></div>
            <div class="fstat"><span>Plafond de crédit</span><b><?= e(num($vente['plafond_credit'])) ?> <small>FCFA</small></b></div>
          </div>
          <div class="fiche-actions" style="grid-template-columns:1fr auto">
            <a class="btn btn-soft" href="<?= e(url('clients', 'show', ['id' => $vente['client_id']])) ?>"><?= icone('user') ?> Fiche client</a>
            <a class="btn btn-ghost" href="<?= e(url('ventes', 'historique', ['client_id' => $vente['client_id']])) ?>" title="Toutes ses ventes"><?= icone('clock') ?></a>
          </div>
        <?php else: ?>
          <div class="selected-sale" style="margin-bottom:0;background:#F8FAFD;border-color:var(--line)">
            <span class="avatar c7"><?= icone('user') ?></span>
            <div>
              <b>Client comptant</b>
              <span>Vente réglée immédiatement, sans rattachement à un client.</span>
            </div>
          </div>
        <?php endif; ?>
      </article>

      <?php if ($estCredit && !$annulee): ?>
        <article class="card calc-card mb-18">
          <div class="card-title mb-12"><?= icone('card') ?> Situation du crédit</div>
          <div class="calc-row"><span>Montant total</span><b><?= e(fcfa($vente['montant_total'])) ?></b></div>
          <div class="calc-row"><span>Acompte versé</span><b>− <?= e(fcfa($vente['acompte'])) ?></b></div>
          <div class="calc-row"><span>Remboursements valides</span><b>− <?= e(fcfa($vente['total_rembourse'])) ?></b></div>
          <div class="calc-total"><span>Reste dû</span><b><?= e(num($reste)) ?> <small>FCFA</small></b></div>
          <div class="form-hint" style="color:rgba(255,255,255,.55);margin-top:10px"><?= icone('info') ?> Reste = total − acompte − Σ remboursements (RG7).</div>
        </article>
      <?php endif; ?>

      <?php if ($isAdmin && !$annulee): ?>
        <article class="card card-pad">
          <div class="card-title mb-12"><?= icone('shield') ?> Annuler la vente</div>
          <?php if ($rembValides > 0): ?>
            <p class="muted text-small" style="margin-bottom:10px">Cette vente à crédit comporte <?= $rembValides ?> remboursement<?= $rembValides > 1 ? 's' : '' ?> valide<?= $rembValides > 1 ? 's' : '' ?>. Annulez d'abord les remboursements concernés pour pouvoir annuler la vente.</p>
          <?php else: ?>
            <p class="muted text-small" style="margin-bottom:10px">Aucune vente n'est supprimée (RG11) : l'annulation conserve la vente, restitue le stock et trace l'opération dans le journal. Un motif est obligatoire.</p>
            <form method="post" action="<?= e(url('ventes', 'annuler')) ?>" data-confirm="Annuler définitivement la vente <?= e($vente['numero']) ?> ? Le stock sera restitué.">
              <?= Csrf::field() ?>
              <input type="hidden" name="id" value="<?= (int) $vente['id'] ?>">
              <div class="form-group">
                <label for="motifAnnulation">Motif de l'annulation <span class="req">*</span></label>
                <textarea class="field-box" id="motifAnnulation" name="motif" rows="3" placeholder="Ex. erreur de saisie, client changé d'avis, doublon…" required minlength="3" maxlength="255"></textarea>
              </div>
              <button class="btn btn-danger-soft btn-block" type="submit"><?= icone('x') ?> Annuler cette vente</button>
            </form>
          <?php endif; ?>
        </article>
      <?php endif; ?>
    </aside>
  </div>
</section>
