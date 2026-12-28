<?php
/**
 * Module 6 — Fiche client : situation complète (dette, plafond, crédits, remboursements, rappels).
 * Variables : $client, $credits, $remboursements, $user.
 */
$canManage = in_array($user['role'] ?? '', ['administrateur', 'gerant'], true);
$dette = (int) $client['dette'];
$plafond = (int) $client['plafond_credit'];
$dispo = max(0, $plafond - $dette);
$ratio = $plafond > 0 ? min(100, (int) round($dette / $plafond * 100)) : ($dette > 0 ? 100 : 0);
$progCls = $ratio >= 100 ? 'danger' : ($ratio >= 80 ? 'warn' : '');
$msg = message_rappel($client);
$wa = $dette > 0 ? wa_link($client['telephone'] ?? '', $msg) : null;
$sms = $dette > 0 ? sms_link($client['telephone'] ?? '', $msg) : null;
$creditsEnCours = array_values(array_filter($credits, static fn ($v) => (int) $v['reste'] > 0));
$totalRegle = (int) $client['total_acomptes'] + (int) $client['total_rembourse'];
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Fiche client</h1>
      <p>Situation complète de <?= e($client['nom']) ?> : crédits, plafond et remboursements.</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('clients')) ?>"><?= icone('arrow-left') ?> Tous les clients</a>
      <?php if ($canManage): ?>
        <a class="btn btn-primary" href="<?= e(url('clients', 'edit', ['id' => $client['id']])) ?>"><?= icone('edit') ?> Modifier la fiche</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="grid-side-main">
    <!-- ============ Fiche résumée ============ -->
    <aside class="card card-pad">
      <div class="fiche-head">
        <span class="avatar <?= e(avatar_class($client['id'])) ?>"><?= e(initiales((string) $client['nom'])) ?></span>
        <div>
          <h3><?= e($client['nom']) ?></h3>
          <p><?= icone('user') ?> <?= e($client['quartier'] ?: 'Quartier non renseigné') ?></p>
          <p><?= icone('phone') ?> <?= e($client['telephone'] ?: 'Téléphone non renseigné') ?></p>
        </div>
        <div class="fiche-tags">
          <?php if ($dette <= 0): ?>
            <span class="badge badge-green"><span class="dot"></span> À jour</span>
          <?php elseif ($ratio >= 80): ?>
            <span class="badge badge-amber"><span class="dot"></span> Plafond proche</span>
          <?php else: ?>
            <span class="badge badge-blue"><span class="dot"></span> Crédit en cours</span>
          <?php endif; ?>
        </div>
      </div>

      <div class="fiche-stats">
        <div class="fstat <?= $dette > 0 ? 'due' : '' ?>">
          <span>Dette actuelle</span>
          <b><?= e(num($dette)) ?> <small>FCFA</small></b>
        </div>
        <div class="fstat">
          <span>Plafond de crédit</span>
          <b><?= e(num($plafond)) ?> <small>FCFA</small></b>
        </div>
        <div class="fstat">
          <span>Total des achats</span>
          <b><?= e(num($client['total_achats'])) ?> <small>FCFA</small></b>
        </div>
        <div class="fstat">
          <span>Déjà réglé (acomptes + remb.)</span>
          <b><?= e(num($totalRegle)) ?> <small>FCFA</small></b>
        </div>
      </div>

      <div class="limit-box">
        <div class="limit-row"><span>Crédit utilisé</span><span><b><?= $ratio ?> %</b> · disponible <?= e(fcfa($dispo)) ?></span></div>
        <div class="progress <?= e($progCls) ?>"><span style="width: <?= $ratio ?>%"></span></div>
        <?php if ($dette > $plafond): ?>
          <div class="credit-warn">Plafond dépassé de <?= e(fcfa($dette - $plafond)) ?> : aucune nouvelle vente à crédit ne sera acceptée tant que la dette n'est pas réduite (RG6).</div>
        <?php elseif ($dette > 0): ?>
          <div class="form-hint" style="margin-top:7px"><?= icone('info') ?> Un nouveau crédit est accepté tant que dette + nouveau crédit ≤ plafond (RG6).</div>
        <?php endif; ?>
      </div>

      <div class="fiche-actions">
        <?php if ($wa): ?>
          <a class="btn btn-soft" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icone('message') ?> Rappel WhatsApp</a>
        <?php elseif ($sms): ?>
          <a class="btn btn-soft" href="<?= e($sms) ?>"><?= icone('send') ?> Rappel SMS</a>
        <?php else: ?>
          <span class="btn btn-ghost" style="cursor:default;opacity:.65"><?= icone('circle-check') ?> Aucun rappel nécessaire</span>
        <?php endif; ?>
        <a class="btn btn-ghost" href="<?= e(url('ventes', 'historique', ['client_id' => $client['id']])) ?>" title="Voir toutes ses ventes"><?= icone('clock') ?></a>
      </div>
      <?php if ($wa && $sms): ?>
        <div class="form-hint" style="margin-top:8px"><?= icone('send') ?> <span>Rappel par SMS : <a class="link" href="<?= e($sms) ?>">ouvrir l'application Messages</a> — message pré-rempli avec le solde actuel.</span></div>
      <?php endif; ?>

      <div class="sub-card-title">Crédits en cours <span><?= count($creditsEnCours) ?> vente<?= count($creditsEnCours) > 1 ? 's' : '' ?></span></div>
      <?php if ($creditsEnCours): ?>
        <?php foreach ($creditsEnCours as $v):
            $pct = (int) $v['montant_total'] > 0 ? (int) round(((int) $v['montant_total'] - (int) $v['reste']) / (int) $v['montant_total'] * 100) : 100;
        ?>
          <div class="credit-item">
            <div class="ci-line">
              <span><a class="link" href="<?= e(url('ventes', 'show', ['id' => $v['id']])) ?>"><?= e($v['numero']) ?></a> · <?= e(date_fr($v['date_vente'])) ?></span>
              <b class="text-amber"><?= e(fcfa($v['reste'])) ?></b>
            </div>
            <div class="progress violet"><span style="width: <?= max(2, min(100, $pct)) ?>%"></span></div>
            <div class="ci-meta">
              <span>Total <?= e(fcfa($v['montant_total'])) ?> · acompte <?= e(fcfa($v['acompte'])) ?> · remboursé <?= e(fcfa($v['total_rembourse'])) ?></span>
              <span><?= (int) round($pct) ?> % réglé</span>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state" style="padding:14px 8px">
          <?= icone('circle-check') ?>
          <b>Aucun crédit en cours</b>
          <?= e($client['nom']) ?> n'a aucune dette à ce jour.
        </div>
      <?php endif; ?>
    </aside>

    <!-- ============ Historique ============ -->
    <div class="stack-col">
      <article class="card card-pad mb-18">
        <div class="card-head">
          <div>
            <div class="card-title">Ventes à crédit</div>
            <div class="card-sub"><?= count($credits) ?> vente<?= count($credits) > 1 ? 's' : '' ?> à crédit · reste recalculé selon RG7</div>
          </div>
          <?php if ($dette > 0): ?>
            <a class="link" href="<?= e(url('remboursements', 'index', ['q_credit' => $client['nom']])) ?>"><?= icone('refund') ?> Encaisser un remboursement</a>
          <?php endif; ?>
        </div>
        <?php if ($credits): ?>
          <div class="tbl-wrap">
            <table class="tbl compact">
              <thead>
                <tr>
                  <th>Vente</th>
                  <th class="num">Total</th>
                  <th class="num">Acompte</th>
                  <th class="num">Remboursé</th>
                  <th class="num">Reste dû</th>
                  <th>Statut</th>
                  <th class="col-actions"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($credits as $v):
                    $reste = (int) $v['reste'];
                ?>
                  <tr>
                    <td>
                      <div class="cell-title"><?= e($v['numero']) ?></div>
                      <div class="cell-sub"><?= e(date_fr($v['date_vente'], true)) ?> · <?= e($v['vendeur_nom']) ?></div>
                    </td>
                    <td class="num"><?= e(fcfa($v['montant_total'])) ?></td>
                    <td class="num"><?= e(fcfa($v['acompte'])) ?></td>
                    <td class="num"><?= e(fcfa($v['total_rembourse'])) ?></td>
                    <td class="num"><?= $reste > 0 ? '<span class="text-amber">' . e(fcfa($reste)) . '</span>' : '<span class="soft">—</span>' ?></td>
                    <td><?= statut_vente_badge((string) $v['statut'], 'credit') ?></td>
                    <td class="col-actions">
                      <div class="row-actions">
                        <a class="act-btn" href="<?= e(url('ventes', 'show', ['id' => $v['id']])) ?>" title="Voir la vente"><?= icone('eye') ?></a>
                        <?php if ($reste > 0): ?><a class="act-btn" href="<?= e(url('remboursements', 'index', ['vente_id' => $v['id']])) ?>" title="Rembourser"><?= icone('refund') ?></a><?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="empty-state" style="padding:18px 8px"><?= icone('card') ?><b>Aucune vente à crédit</b>Les ventes à crédit de ce client apparaîtront ici.</div>
        <?php endif; ?>
      </article>

      <article class="card card-pad">
        <div class="card-head">
          <div>
            <div class="card-title">Remboursements reçus</div>
            <div class="card-sub">Total remboursé sur crédits : <?= e(fcfa($client['total_rembourse'])) ?></div>
          </div>
        </div>
        <?php if ($remboursements): ?>
          <div class="tbl-wrap">
            <table class="tbl compact">
              <thead>
                <tr><th>Reçu</th><th>Date</th><th>Vente</th><th>Mode</th><th>Agent</th><th class="num">Montant</th><th class="col-actions"></th></tr>
              </thead>
              <tbody>
                <?php foreach ($remboursements as $r): ?>
                  <tr>
                    <td><div class="cell-title"><?= e($r['numero']) ?></div></td>
                    <td><?= e(date_fr($r['date_remb'], true)) ?></td>
                    <td><a class="link" href="<?= e(url('ventes', 'show', ['id' => $r['vente_id']])) ?>"><?= e($r['vente_numero']) ?></a></td>
                    <td><span class="badge <?= e(mode_badge((string) $r['mode'])) ?>"><?= e(mode_label((string) $r['mode'])) ?></span></td>
                    <td><?= e($r['utilisateur_nom']) ?></td>
                    <td class="num"><?= e(fcfa($r['montant'])) ?></td>
                    <td class="col-actions">
                      <a class="act-btn" href="<?= e(url('remboursements', 'recu', ['id' => $r['id']])) ?>" target="_blank" rel="noopener" title="Imprimer le reçu"><?= icone('printer') ?></a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="empty-state" style="padding:18px 8px"><?= icone('refund') ?><b>Aucun remboursement reçu</b>Les encaissements de ce client apparaîtront ici.</div>
        <?php endif; ?>
      </article>
    </div>
  </div>
</section>
