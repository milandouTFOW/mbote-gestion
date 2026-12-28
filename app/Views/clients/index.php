<?php
/**
 * Module 6 — Clients & crédits : liste paginée, tri par dette, filtres, rappels WhatsApp / SMS.
 * Variables : $clients, $pag, $filtres (q, filtre, tri), $stats, $user.
 */
$canManage = in_array($user['role'] ?? '', ['administrateur', 'gerant'], true);
$paramsPager = array_filter(['q' => $filtres['q'], 'filtre' => $filtres['filtre'], 'tri' => $filtres['tri']], static fn ($v) => $v !== '' && $v !== null);
$taux = $stats['plafonds'] > 0 ? (int) round($stats['creances'] / $stats['plafonds'] * 100) : 0;
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Clients &amp; crédits</h1>
      <p>Suivez les dettes, les plafonds et la fidélité de vos clients.</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('remboursements')) ?>"><?= icone('refund') ?> Remboursements</a>
      <?php if ($canManage): ?>
        <a class="btn btn-primary" href="<?= e(url('clients', 'create')) ?>"><?= icone('plus') ?> Nouveau client</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Indicateurs -->
  <div class="stat-row">
    <div class="card stat tone-violet">
      <span class="kpi-ico"><?= icone('card') ?></span>
      <div>
        <div class="stat-label">Créances en cours</div>
        <div class="stat-value"><?= e(num($stats['creances'])) ?> <small>FCFA</small></div>
        <div class="stat-sub"><?= (int) $stats['debiteurs'] ?> client<?= (int) $stats['debiteurs'] > 1 ? 's' : '' ?> débiteur<?= (int) $stats['debiteurs'] > 1 ? 's' : '' ?></div>
      </div>
    </div>
    <div class="card stat tone-blue">
      <span class="kpi-ico"><?= icone('users') ?></span>
      <div>
        <div class="stat-label">Clients enregistrés</div>
        <div class="stat-value"><?= (int) $stats['total'] ?></div>
        <div class="stat-sub">dont <?= (int) $stats['debiteurs'] ?> avec un crédit en cours</div>
      </div>
    </div>
    <div class="card stat tone-green">
      <span class="kpi-ico"><?= icone('wallet') ?></span>
      <div>
        <div class="stat-label">Plafonds de crédit accordés</div>
        <div class="stat-value"><?= e(num($stats['plafonds'])) ?> <small>FCFA</small></div>
        <div class="stat-sub">somme des plafonds de tous les clients</div>
      </div>
    </div>
    <div class="card stat tone-amber">
      <span class="kpi-ico"><?= icone('percent') ?></span>
      <div>
        <div class="stat-label">Utilisation des plafonds</div>
        <div class="stat-value"><?= $taux ?> <small>%</small></div>
        <div class="stat-sub">créances / plafonds accordés</div>
      </div>
    </div>
  </div>

  <!-- Filtres -->
  <form class="card card-filter" method="get" action="<?= e(base_url() . '/index.php') ?>">
    <input type="hidden" name="page" value="clients">
    <input type="hidden" name="action" value="index">
    <div class="filters">
      <div class="form-group f-search">
        <label for="cq">Recherche</label>
        <input class="field-box" id="cq" type="text" name="q" value="<?= e($filtres['q']) ?>" placeholder="Nom, téléphone ou quartier…">
      </div>
      <div class="form-group">
        <label for="cf">Situation</label>
        <select class="field-box" id="cf" name="filtre">
          <option value="tous" <?= $filtres['filtre'] === 'tous' ? 'selected' : '' ?>>Tous les clients</option>
          <option value="debiteurs" <?= $filtres['filtre'] === 'debiteurs' ? 'selected' : '' ?>>Clients débiteurs</option>
          <option value="sans_dette" <?= $filtres['filtre'] === 'sans_dette' ? 'selected' : '' ?>>Clients sans dette</option>
        </select>
      </div>
      <div class="form-group">
        <label for="ct">Trier par</label>
        <select class="field-box" id="ct" name="tri">
          <option value="dette" <?= $filtres['tri'] === 'dette' ? 'selected' : '' ?>>Montant dû (décroissant)</option>
          <option value="nom" <?= $filtres['tri'] === 'nom' ? 'selected' : '' ?>>Nom (A → Z)</option>
          <option value="plafond" <?= $filtres['tri'] === 'plafond' ? 'selected' : '' ?>>Plafond de crédit</option>
        </select>
      </div>
      <div class="f-actions">
        <button class="btn btn-primary" type="submit"><?= icone('filter') ?> Appliquer</button>
        <a class="btn btn-ghost" href="<?= e(url('clients')) ?>" title="Réinitialiser"><?= icone('x') ?></a>
      </div>
    </div>
  </form>

  <div class="card card-pad">
    <div class="card-head">
      <div>
        <div class="card-title"><?= $filtres['filtre'] === 'debiteurs' ? 'Clients débiteurs' : ($filtres['filtre'] === 'sans_dette' ? 'Clients sans dette' : 'Répertoire des clients') ?> (<?= (int) $pag->total ?>)</div>
        <div class="card-sub"><?= $filtres['tri'] === 'dette' ? 'Triés par montant dû · mis à jour en temps réel' : ($filtres['tri'] === 'nom' ? 'Triés par nom' : 'Triés par plafond de crédit') ?></div>
      </div>
      <?php if ($canManage): ?>
        <a class="link" href="<?= e(url('clients', 'create')) ?>"><?= icone('plus') ?> Ajouter un client</a>
      <?php endif; ?>
    </div>

    <?php if ($clients): ?>
      <div class="tbl-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th>Client</th>
              <th>Dette / plafond</th>
              <th class="num">Ventes</th>
              <th class="num">Total achats</th>
              <th>Statut</th>
              <th class="col-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($clients as $c):
                $dette = (int) $c['dette'];
                $plafond = (int) $c['plafond_credit'];
                $ratio = $plafond > 0 ? min(100, (int) round($dette / $plafond * 100)) : ($dette > 0 ? 100 : 0);
                $progCls = $ratio >= 100 ? 'danger' : ($ratio >= 80 ? 'warn' : '');
                $wa = $dette > 0 ? wa_link($c['telephone'] ?? '', message_rappel($c)) : null;
                $sms = $dette > 0 ? sms_link($c['telephone'] ?? '', message_rappel($c)) : null;
            ?>
              <tr>
                <td>
                  <div class="client-cell">
                    <span class="avatar <?= e(avatar_class($c['id'])) ?>"><?= e(initiales((string) $c['nom'])) ?></span>
                    <div class="cell-info">
                      <div class="cell-title"><?= e($c['nom']) ?></div>
                      <div class="cell-sub"><?= e($c['quartier'] ?: 'Quartier non renseigné') ?><?= !empty($c['telephone']) ? ' · ' . e($c['telephone']) : '' ?></div>
                    </div>
                  </div>
                </td>
                <td>
                  <div class="debt-cell">
                    <div class="debt-top">
                      <b class="<?= $dette > 0 ? 'text-amber' : '' ?>"><?= e(num($dette)) ?> FCFA</b>
                      <span>/ <?= e(num($plafond)) ?></span>
                    </div>
                    <div class="progress <?= e($progCls) ?>"><span style="width: <?= $ratio ?>%"></span></div>
                  </div>
                </td>
                <td class="num"><?= (int) $c['nb_ventes'] ?></td>
                <td class="num"><?= e(fcfa($c['total_achats'])) ?></td>
                <td>
                  <?php if ($dette <= 0): ?>
                    <span class="badge badge-green"><span class="dot"></span> À jour</span>
                  <?php elseif ($ratio >= 80): ?>
                    <span class="badge badge-amber"><span class="dot"></span> Plafond proche</span>
                  <?php else: ?>
                    <span class="badge badge-blue"><span class="dot"></span> Crédit en cours</span>
                  <?php endif; ?>
                </td>
                <td class="col-actions">
                  <div class="row-actions">
                    <?php if ($wa): ?><a class="act-btn act-wa" href="<?= e($wa) ?>" target="_blank" rel="noopener" title="Rappel de dette par WhatsApp"><?= icone('message') ?></a><?php endif; ?>
                    <?php if ($sms): ?><a class="act-btn" href="<?= e($sms) ?>" title="Rappel de dette par SMS"><?= icone('send') ?></a><?php endif; ?>
                    <?php if ($canManage): ?><a class="act-btn" href="<?= e(url('clients', 'edit', ['id' => $c['id']])) ?>" title="Modifier"><?= icone('edit') ?></a><?php endif; ?>
                    <a class="btn btn-soft btn-sm" href="<?= e(url('clients', 'show', ['id' => $c['id']])) ?>">Fiche</a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= pagination($pag, 'clients', 'index', $paramsPager) ?>
    <?php else: ?>
      <div class="empty-state">
        <?= icone('users') ?>
        <b>Aucun client trouvé</b>
        <?= $filtres['q'] !== '' || $filtres['filtre'] !== 'tous' ? 'Modifiez la recherche ou le filtre pour élargir les résultats.' : 'Créez une fiche client pour pouvoir enregistrer des ventes à crédit.' ?>
        <div>
          <?php if ($filtres['q'] !== '' || $filtres['filtre'] !== 'tous'): ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('clients')) ?>"><?= icone('x') ?> Réinitialiser</a>
          <?php endif; ?>
          <?php if ($canManage): ?>
            <a class="btn btn-primary btn-sm" href="<?= e(url('clients', 'create')) ?>"><?= icone('plus') ?> Nouveau client</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
