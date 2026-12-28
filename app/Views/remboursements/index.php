<?php
/**
 * Module 7 — Remboursements : encaissement partiel ou complet sur une vente à crédit,
 * historique filtrable, annulation (admin, RG11).
 * Variables : $credits, $selection, $remboursements, $pag, $filtres, $qCredit, $user.
 */
use App\Core\Csrf;

$isAdmin = ($user['role'] ?? '') === 'administrateur';
$paramsPager = array_filter(['q' => $filtres['q'], 'statut' => $filtres['statut'], 'date_debut' => $filtres['date_debut'], 'date_fin' => $filtres['date_fin']], static fn ($v) => $v !== '' && $v !== null);
$resteSel = $selection ? (int) $selection['reste'] : 0;
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Remboursements</h1>
      <p>Encaissez un remboursement partiel ou complet sur une vente à crédit. Le solde et le statut de la vente se mettent à jour automatiquement.</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('clients')) ?>"><?= icone('users') ?> Clients &amp; crédits</a>
    </div>
  </div>

  <div class="grid-side-main">
    <!-- ============ Encaissement ============ -->
    <div class="stack-col">
      <article class="card pay-panel">
        <div class="panel-title">
          <h3>Encaisser un remboursement</h3>
          <span class="badge badge-amber"><span class="dot"></span> <?= count($credits) ?> crédit<?= count($credits) > 1 ? 's' : '' ?> en cours</span>
        </div>
        <p class="panel-sub">Sélectionnez un crédit puis saisissez le montant reçu (espèces ou Mobile Money).</p>

        <?php if ($selection): ?>
          <div class="selected-sale">
            <span class="avatar <?= e(avatar_class($selection['client_id'])) ?>"><?= e(initiales((string) $selection['client_nom'])) ?></span>
            <div>
              <b><?= e($selection['client_nom']) ?></b>
              <span><?= e($selection['numero']) ?> · <?= e(date_fr($selection['date_vente'], true)) ?></span>
            </div>
            <div class="due">
              <span>Reste dû</span>
              <b><?= e(fcfa($resteSel)) ?></b>
            </div>
          </div>

          <div class="sale-credit-info">
            <span>Total : <b><?= e(fcfa($selection['montant_total'])) ?></b></span>
            <span>Acompte : <b><?= e(fcfa($selection['acompte'])) ?></b></span>
            <span>Déjà remboursé : <b><?= e(fcfa($selection['total_rembourse'])) ?></b></span>
            <?php if (!empty($selection['client_telephone'])): ?><span><?= icone('phone', 'icon-sm') ?> <?= e($selection['client_telephone']) ?></span><?php endif; ?>
          </div>

          <form method="post" action="<?= e(url('remboursements', 'store')) ?>" id="rembForm" data-max="<?= $resteSel ?>" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="vente_id" value="<?= (int) $selection['id'] ?>">
            <input type="hidden" name="mode" id="rembMode" value="especes">

            <div class="form-group">
              <label for="rembMontant">Montant reçu <span class="req">*</span></label>
              <div class="input-group-money">
                <input class="field-box fcfa-input" id="rembMontant" name="montant" type="text" inputmode="numeric" placeholder="0" required autocomplete="off">
                <span class="suffix">FCFA</span>
              </div>
              <div class="form-hint"><?= icone('info') ?> Montant entier strictement positif, inférieur ou égal au reste dû (RG8).</div>
            </div>

            <div class="pills mb-12">
              <button class="pill" type="button" data-remb-fill="<?= $resteSel ?>">Solder le crédit (<?= e(num($resteSel)) ?> FCFA)</button>
              <button class="pill" type="button" data-remb-fill="<?= (int) floor($resteSel / 2) ?>">Moitié (<?= e(num((int) floor($resteSel / 2))) ?> FCFA)</button>
              <button class="pill" type="button" data-remb-fill="10000">10 000 FCFA</button>
              <button class="pill" type="button" data-remb-fill="5000">5 000 FCFA</button>
            </div>

            <div class="form-group">
              <label>Mode de remboursement</label>
              <div class="radio-pills" id="rembModes">
                <button class="radio-pill on" type="button" data-remb-mode="especes"><?= icone('banknote') ?> Espèces</button>
                <button class="radio-pill" type="button" data-remb-mode="mobile"><?= icone('phone') ?> Mobile Money</button>
              </div>
            </div>

            <div class="receipt-preview" id="rembPreview">
              <div class="receipt-line"><span>Reste dû actuel</span><b><?= e(fcfa($resteSel)) ?></b></div>
              <div class="receipt-line"><span>Montant encaissé</span><b id="rembPrevMontant">0 FCFA</b></div>
              <div class="receipt-line total"><span>Nouveau reste</span><b id="rembPrevReste"><?= e(fcfa($resteSel)) ?></b></div>
              <div class="form-hint" id="rembSoldeHint" hidden style="margin-top:7px;color:#0B3F98"><?= icone('circle-check') ?> Ce remboursement solde la vente : son statut passera automatiquement à « Soldée ».</div>
            </div>

            <button class="btn btn-primary btn-lg btn-block mt-12" type="submit" id="rembSubmit"><?= icone('refund') ?> Encaisser le remboursement</button>
          </form>
        <?php else: ?>
          <div class="empty-state">
            <?= icone('circle-check') ?>
            <b>Aucun crédit en cours</b>
            Toutes les ventes à crédit sont soldées ou annulées. Aucun remboursement n'est à encaisser.
            <div><a class="btn btn-ghost btn-sm" href="<?= e(url('ventes', 'historique', ['statut' => 'credit_en_cours'])) ?>"><?= icone('clock') ?> Voir l'historique des crédits</a></div>
          </div>
        <?php endif; ?>
      </article>

      <article class="card card-pad">
        <div class="card-head" style="margin-bottom:10px">
          <div>
            <div class="card-title">Crédits en cours</div>
            <div class="card-sub">Cliquez sur un crédit pour l'encaisser</div>
          </div>
        </div>
        <form method="get" action="<?= e(base_url() . '/index.php') ?>" class="mb-12">
          <input type="hidden" name="page" value="remboursements">
          <input type="hidden" name="action" value="index">
          <div class="search-box" style="max-width:none;background:#F8FAFD">
            <?= icone('search') ?>
            <input type="text" name="q_credit" value="<?= e($qCredit) ?>" placeholder="Filtrer par client, téléphone ou n° de vente…" aria-label="Filtrer les crédits en cours">
            <button class="btn btn-soft btn-sm" type="submit">Filtrer</button>
          </div>
        </form>
        <?php if ($credits): ?>
          <div class="credit-list">
            <?php foreach ($credits as $c): $on = $selection && (int) $selection['id'] === (int) $c['id']; ?>
              <a class="credit-row <?= $on ? 'on' : '' ?>" href="<?= e(url('remboursements', 'index', array_filter(['vente_id' => $c['id'], 'q_credit' => $qCredit]))) ?>">
                <span class="avatar <?= e(avatar_class($c['client_id'])) ?>"><?= e(initiales((string) $c['client_nom'])) ?></span>
                <div class="cr-body">
                  <b><?= e($c['client_nom']) ?></b>
                  <span><?= e($c['numero']) ?> · <?= e(date_fr($c['date_vente'])) ?> · <?= (int) $c['nb_remboursements'] ?> remb.</span>
                </div>
                <div class="cr-due">
                  <b><?= e(fcfa($c['reste'])) ?></b>
                  <span>reste dû</span>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
          <?php if (!$qCredit): ?>
            <div class="form-hint" style="margin-top:8px"><?= icone('info') ?> Les 12 crédits les plus récents sont affichés. Utilisez le filtre ou la fiche client pour retrouver un crédit plus ancien.</div>
          <?php endif; ?>
        <?php else: ?>
          <div class="empty-state" style="padding:18px 8px">
            <?= icone('search') ?>
            <b><?= $qCredit ? 'Aucun crédit ne correspond à « ' . e($qCredit) . ' »' : 'Aucun crédit en cours' ?></b>
            <?= $qCredit ? 'Modifiez ou effacez le filtre.' : 'Les ventes à crédit non soldées apparaîtront ici.' ?>
            <?php if ($qCredit): ?><div><a class="btn btn-ghost btn-sm" href="<?= e(url('remboursements')) ?>"><?= icone('x') ?> Effacer le filtre</a></div><?php endif; ?>
          </div>
        <?php endif; ?>
      </article>
    </div>

    <!-- ============ Historique des remboursements ============ -->
    <div class="stack-col">
      <form class="card card-filter" method="get" action="<?= e(base_url() . '/index.php') ?>">
        <input type="hidden" name="page" value="remboursements">
        <input type="hidden" name="action" value="index">
        <?php if ($qCredit !== ''): ?><input type="hidden" name="q_credit" value="<?= e($qCredit) ?>"><?php endif; ?>
        <div class="filters">
          <div class="form-group f-search">
            <label for="rq">Recherche</label>
            <input class="field-box" id="rq" type="text" name="q" value="<?= e($filtres['q']) ?>" placeholder="N° reçu, vente ou client…">
          </div>
          <div class="form-group">
            <label for="rs">Statut</label>
            <select class="field-box" id="rs" name="statut">
              <option value="">Tous</option>
              <option value="valide" <?= $filtres['statut'] === 'valide' ? 'selected' : '' ?>>Validés</option>
              <option value="annule" <?= $filtres['statut'] === 'annule' ? 'selected' : '' ?>>Annulés</option>
            </select>
          </div>
          <div class="form-group f-date">
            <label for="rd1">Du</label>
            <input class="field-box" id="rd1" type="date" name="date_debut" value="<?= e($filtres['date_debut']) ?>">
          </div>
          <div class="form-group f-date">
            <label for="rd2">Au</label>
            <input class="field-box" id="rd2" type="date" name="date_fin" value="<?= e($filtres['date_fin']) ?>">
          </div>
          <div class="f-actions">
            <button class="btn btn-primary" type="submit"><?= icone('filter') ?> Filtrer</button>
            <a class="btn btn-ghost" href="<?= e(url('remboursements')) ?>" title="Réinitialiser"><?= icone('x') ?></a>
          </div>
        </div>
      </form>

      <article class="card card-pad">
        <div class="card-head">
          <div>
            <div class="card-title">Historique des remboursements (<?= (int) $pag->total ?>)</div>
            <div class="card-sub"><?= $pag->total > 0 ? 'Affichage de ' . $pag->from() . ' à ' . $pag->to() . ' sur ' . $pag->total : 'Aucun remboursement enregistré pour ces critères' ?></div>
          </div>
        </div>

        <?php if ($remboursements): ?>
          <div class="tbl-wrap">
            <table class="tbl compact">
              <thead>
                <tr>
                  <th>Reçu</th>
                  <th>Vente / client</th>
                  <th>Mode</th>
                  <th>Agent</th>
                  <th class="num">Montant</th>
                  <th>Statut</th>
                  <th class="col-actions">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($remboursements as $r): ?>
                  <tr class="<?= $r['statut'] === 'annule' ? 'row-cancelled' : '' ?>">
                    <td>
                      <div class="cell-title"><?= e($r['numero']) ?></div>
                      <div class="cell-sub"><?= e(date_fr($r['date_remb'], true)) ?></div>
                    </td>
                    <td>
                      <div class="cell-title"><a class="link" href="<?= e(url('ventes', 'show', ['id' => $r['vente_id']])) ?>"><?= e($r['vente_numero']) ?></a></div>
                      <div class="cell-sub"><?= e($r['client_nom'] ?? '—') ?></div>
                    </td>
                    <td><span class="badge <?= e(mode_badge((string) $r['mode'])) ?>"><?= e(mode_label((string) $r['mode'])) ?></span></td>
                    <td><?= e($r['utilisateur_nom']) ?></td>
                    <td class="num"><?= e(fcfa($r['montant'])) ?></td>
                    <td>
                      <?= statut_remb_badge((string) $r['statut']) ?>
                      <?php if ($r['statut'] === 'annule'): ?>
                        <div class="cell-sub wrap"><?= e($r['motif_annulation'] ?? '') ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="col-actions">
                      <div class="row-actions">
                        <a class="act-btn" href="<?= e(url('remboursements', 'recu', ['id' => $r['id']])) ?>" target="_blank" rel="noopener" title="Imprimer le reçu"><?= icone('printer') ?></a>
                        <?php if ($isAdmin && $r['statut'] === 'valide'): ?>
                          <details class="row-details">
                            <summary class="act-btn act-danger" title="Annuler ce remboursement"><?= icone('x') ?></summary>
                            <form class="row-details-form" method="post" action="<?= e(url('remboursements', 'annuler')) ?>" data-confirm="Annuler le remboursement <?= e($r['numero']) ?> ? La créance redeviendra due.">
                              <?= Csrf::field() ?>
                              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                              <input type="hidden" name="vente_id" value="<?= (int) $r['vente_id'] ?>">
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
          <?= pagination($pag, 'remboursements', 'index', array_filter($paramsPager + ['q_credit' => $qCredit], static fn ($v) => $v !== '' && $v !== null)) ?>
        <?php else: ?>
          <div class="empty-state">
            <?= icone('refund') ?>
            <b>Aucun remboursement trouvé</b>
            Encaissez un remboursement sur un crédit en cours : le reçu sera disponible ici.
          </div>
        <?php endif; ?>
      </article>
    </div>
  </div>
</section>
