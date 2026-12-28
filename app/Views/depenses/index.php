<?php
/**
 * Module 8 — Dépenses : saisie, modification, suppression (admin), répartition par catégorie,
 * filtres période / catégorie / recherche et pagination.
 * Variables : $depenses, $pag, $filtres (q, categorie, date_debut, date_fin), $totalPeriode,
 *             $parCategorie, $categories, $edit.
 */
use App\Core\Auth;
use App\Core\Csrf;

$u = $user ?? Auth::user() ?? [];
$isAdmin = ($u['role'] ?? '') === 'administrateur';
$isEdit = $edit !== null;
$dateDefaut = $isEdit ? substr((string) $edit['date_depense'], 0, 10) : date('Y-m-d');
$paramsPager = array_filter([
    'q'          => $filtres['q'],
    'categorie'  => $filtres['categorie'],
    'date_debut' => $filtres['date_debut'],
    'date_fin'   => $filtres['date_fin'],
], static fn ($v) => $v !== '' && $v !== null);
$retour = $_SERVER['REQUEST_URI'] ?? url('depenses');

// Habillage visuel des catégories (couleur de fond, couleur du texte, icône du sprite)
$catStyle = [
    'Loyer'              => ['#DCEAFB', '#0B3F98', 'store'],
    'Salaires'           => ['#E6F1FC', '#0B4A8F', 'users'],
    'Transport'          => ['#E4ECF8', '#1D4E92', 'truck'],
    'Électricité & eau'  => ['#FDF3E1', '#8A4B06', 'zap'],
    'Fournitures'        => ['#FBEFE0', '#8A4B06', 'clipboard'],
    'Entretien'          => ['#DDECFA', '#0B4A8F', 'sparkles'],
    'Télécommunications' => ['#EDF1F6', '#475569', 'phone'],
    'Autres'             => ['#F0F3F8', '#4A5675', 'more'],
];
$styleCat = static fn (string $c): array => $catStyle[$c] ?? ['#F0F3F8', '#4A5675', 'receipt'];
$totalCat = array_sum(array_map(static fn ($c) => (int) $c['total'], $parCategorie));
$topCat = $parCategorie[0] ?? null;
$topPart = ($topCat && $totalPeriode > 0) ? (int) round((int) $topCat['total'] / $totalPeriode * 100) : 0;
$moisDebut = date('Y-m-01');
$estMoisCourant = $filtres['date_debut'] === $moisDebut && $filtres['date_fin'] === date('Y-m-d');
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Dépenses</h1>
      <p>Charges d'exploitation de la boutique. Le bénéfice net d'une période = marges brutes − dépenses (RG10).</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('rapports', 'index', ['debut' => $filtres['date_debut'], 'fin' => $filtres['date_fin']])) ?>"><?= icone('chart') ?> Voir les rapports</a>
      <a class="btn btn-primary" href="<?= e(url('depenses')) ?>#form-depense"><?= icone('plus') ?> Nouvelle dépense</a>
    </div>
  </div>

  <!-- Indicateurs de la période filtrée -->
  <div class="stat-row">
    <div class="card stat tone-amber">
      <span class="kpi-ico"><?= icone('receipt') ?></span>
      <div>
        <div class="stat-label">Total des dépenses de la période</div>
        <div class="stat-value"><?= e(num($totalPeriode)) ?> <small>FCFA</small></div>
        <div class="stat-sub">Du <?= e(date_fr($filtres['date_debut'])) ?> au <?= e(date_fr($filtres['date_fin'])) ?><?= $estMoisCourant ? ' · mois en cours' : '' ?></div>
      </div>
    </div>
    <div class="card stat tone-blue">
      <span class="kpi-ico"><?= icone('clipboard') ?></span>
      <div>
        <div class="stat-label">Opérations enregistrées</div>
        <div class="stat-value"><?= (int) $pag->total ?> <small>dépense<?= (int) $pag->total > 1 ? 's' : '' ?></small></div>
        <div class="stat-sub"><?= count($parCategorie) ?> catégorie<?= count($parCategorie) > 1 ? 's' : '' ?> utilisée<?= count($parCategorie) > 1 ? 's' : '' ?> sur la période</div>
      </div>
    </div>
    <div class="card stat tone-violet">
      <span class="kpi-ico"><?= icone('trend-down') ?></span>
      <div>
        <div class="stat-label">Catégorie la plus lourde</div>
        <div class="stat-value" style="font-size:16px"><?= e($topCat['categorie'] ?? '—') ?></div>
        <div class="stat-sub"><?= $topCat ? e(fcfa($topCat['total'])) . ' · ' . $topPart . ' % du total' : 'Aucune dépense sur la période' ?></div>
      </div>
    </div>
    <div class="card stat tone-green">
      <span class="kpi-ico"><?= icone('percent') ?></span>
      <div>
        <div class="stat-label">Panier moyen par dépense</div>
        <div class="stat-value"><?= e(num((int) $pag->total > 0 ? (int) round($totalPeriode / (int) $pag->total) : 0)) ?> <small>FCFA</small></div>
        <div class="stat-sub">Total de la période ÷ nombre de dépenses</div>
      </div>
    </div>
  </div>

  <div class="grid-side-main">
    <!-- ============ Formulaire de saisie / modification ============ -->
    <div class="stack-col">
      <form class="card card-pad" id="form-depense" method="post" action="<?= e($isEdit ? url('depenses', 'update') : url('depenses', 'store')) ?>" novalidate>
        <?= Csrf::field() ?>
        <input type="hidden" name="_retour" value="<?= e($retour) ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>

        <div class="form-card-head">
          <span class="kpi-ico <?= $isEdit ? 'tone-amber' : 'tone-blue' ?>"><?= icone($isEdit ? 'edit' : 'plus') ?></span>
          <div>
            <h3><?= $isEdit ? 'Modifier la dépense' : 'Enregistrer une dépense' ?></h3>
            <p><?= $isEdit ? 'Corrigez le libellé, la catégorie, le montant ou la date de « ' . e($edit['libelle']) . ' ».' : 'Loyer, salaires, transport, électricité… chaque charge réduit le bénéfice net.' ?></p>
          </div>
        </div>

        <div class="form-group">
          <label for="depLibelle">Libellé <span class="req">*</span></label>
          <input class="field-box" id="depLibelle" name="libelle" type="text" value="<?= e($edit['libelle'] ?? '') ?>" placeholder="Ex. Loyer boutique — décembre" required minlength="2" maxlength="120" autocomplete="off" <?= $isEdit ? '' : 'autofocus' ?>>
        </div>
        <div class="form-group">
          <label for="depCategorie">Catégorie <span class="req">*</span></label>
          <select class="field-box" id="depCategorie" name="categorie" required>
            <?php foreach ($categories as $c): ?>
              <option value="<?= e($c) ?>" <?= ($edit['categorie'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="depMontant">Montant <span class="req">*</span></label>
            <div class="input-group-money">
              <input class="field-box fcfa-input" id="depMontant" name="montant" type="text" inputmode="numeric" value="<?= e($edit['montant'] ?? '') ?>" placeholder="0" required autocomplete="off">
              <span class="suffix">FCFA</span>
            </div>
          </div>
          <div class="form-group">
            <label for="depDate">Date <span class="req">*</span></label>
            <input class="field-box" id="depDate" name="date_depense" type="date" value="<?= e($dateDefaut) ?>" required>
          </div>
        </div>
        <div class="form-hint" style="margin-bottom:12px"><?= icone('info') ?> Montant entier strictement positif en FCFA, sans décimale (RG1).</div>

        <div class="form-actions">
          <?php if ($isEdit): ?><a class="btn btn-ghost" href="<?= e(url('depenses')) ?>">Annuler</a><?php endif; ?>
          <span class="spacer"></span>
          <button class="btn btn-primary" type="submit"><?= icone('save') ?> <?= $isEdit ? 'Enregistrer les modifications' : 'Enregistrer la dépense' ?></button>
        </div>
      </form>

      <!-- Répartition des dépenses de la période par catégorie -->
      <article class="card card-pad">
        <div class="card-head" style="margin-bottom:10px">
          <div>
            <div class="card-title"><?= icone('chart') ?> Répartition par catégorie</div>
            <div class="card-sub">Période du <?= e(date_fr($filtres['date_debut'])) ?> au <?= e(date_fr($filtres['date_fin'])) ?></div>
          </div>
          <span class="badge badge-amber"><?= e(fcfa($totalPeriode)) ?></span>
        </div>
        <?php if ($parCategorie && $totalPeriode > 0): ?>
          <div class="cat-breakdown">
            <?php foreach ($parCategorie as $c):
                $part = (int) round((int) $c['total'] / $totalPeriode * 100);
                [$bg, $fg, $ico] = $styleCat((string) $c['categorie']);
            ?>
              <div class="cat-line">
                <span class="cat-dot" style="background:<?= e($bg) ?>;color:<?= e($fg) ?>"><?= icone($ico) ?></span>
                <div class="cl-body">
                  <div class="cl-top">
                    <b><?= e($c['categorie']) ?></b>
                    <span><strong><?= e(num($c['total'])) ?> FCFA</strong> · <?= $part ?> %</span>
                  </div>
                  <div class="rank-bar"><span style="width: <?= max(2, $part) ?>%"></span></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="cart-note" style="justify-content:flex-start;margin-top:14px"><?= icone('info') ?> <b style="color:#2A3F66">RG10</b>&nbsp;: bénéfice net = marge brute cumulée − <?= e(fcfa($totalPeriode)) ?> de dépenses.</div>
        <?php else: ?>
          <div class="empty-state" style="padding:18px 8px">
            <?= icone('receipt') ?>
            <b>Aucune dépense sur la période</b>
            Enregistrez vos charges (loyer, salaires, transport…) pour obtenir un bénéfice net juste dans les rapports.
          </div>
        <?php endif; ?>
      </article>
    </div>

    <!-- ============ Filtres + tableau des dépenses ============ -->
    <div class="stack-col">
      <form class="card card-filter" method="get" action="<?= e(base_url() . '/index.php') ?>">
        <input type="hidden" name="page" value="depenses">
        <input type="hidden" name="action" value="index">
        <div class="filters">
          <div class="form-group f-search">
            <label for="dq">Recherche</label>
            <input class="field-box" id="dq" type="text" name="q" value="<?= e($filtres['q']) ?>" placeholder="Libellé de la dépense…">
          </div>
          <div class="form-group">
            <label for="dcat">Catégorie</label>
            <select class="field-box" id="dcat" name="categorie">
              <option value="">Toutes les catégories</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= e($c) ?>" <?= $filtres['categorie'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group f-date">
            <label for="dd1">Du</label>
            <input class="field-box" id="dd1" type="date" name="date_debut" value="<?= e($filtres['date_debut']) ?>">
          </div>
          <div class="form-group f-date">
            <label for="dd2">Au</label>
            <input class="field-box" id="dd2" type="date" name="date_fin" value="<?= e($filtres['date_fin']) ?>">
          </div>
          <div class="f-actions">
            <button class="btn btn-primary" type="submit"><?= icone('filter') ?> Filtrer</button>
            <?php if ($paramsPager): ?><a class="btn btn-ghost" href="<?= e(url('depenses')) ?>" title="Réinitialiser (mois en cours)"><?= icone('x') ?></a><?php endif; ?>
          </div>
        </div>
      </form>

      <article class="card card-pad">
        <div class="card-head">
          <div>
            <div class="card-title">Dépenses (<?= (int) $pag->total ?>)</div>
            <div class="card-sub"><?= $pag->total > 0 ? 'Affichage de ' . $pag->from() . ' à ' . $pag->to() . ' sur ' . $pag->total . ' dépense' . ($pag->total > 1 ? 's' : '') . ' · total filtré : ' . e(fcfa($totalPeriode)) : 'Aucune dépense ne correspond aux critères' ?></div>
          </div>
        </div>

        <?php if ($depenses): ?>
          <div class="tbl-wrap">
            <table class="tbl compact">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Libellé</th>
                  <th>Catégorie</th>
                  <th>Enregistrée par</th>
                  <th class="num">Montant</th>
                  <th class="col-actions">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($depenses as $d):
                    [$bg, $fg, $ico] = $styleCat((string) $d['categorie']);
                    $enEdition = $isEdit && (int) $edit['id'] === (int) $d['id'];
                ?>
                  <tr class="<?= $enEdition ? 'row-edit' : '' ?>" <?= $enEdition ? 'style="background:var(--brand-50)"' : '' ?>>
                    <td class="nowrap">
                      <div class="cell-title"><?= e(date_fr($d['date_depense'])) ?></div>
                      <div class="cell-sub"><?= e(date('H:i', strtotime((string) $d['date_depense']))) ?></div>
                    </td>
                    <td class="wrap">
                      <div class="cell-title" style="white-space:normal"><?= e($d['libelle']) ?></div>
                      <div class="cell-sub">#<?= (int) $d['id'] ?></div>
                    </td>
                    <td>
                      <span class="cat-chip">
                        <span class="cat-dot" style="background:<?= e($bg) ?>;color:<?= e($fg) ?>;width:26px;height:26px;border-radius:8px"><?= icone($ico) ?></span>
                        <?= e($d['categorie']) ?>
                      </span>
                    </td>
                    <td><?= e($d['utilisateur_nom']) ?></td>
                    <td class="num"><?= e(fcfa($d['montant'])) ?></td>
                    <td class="col-actions">
                      <div class="row-actions">
                        <a class="act-btn" href="<?= e(url('depenses', 'index', ['id' => $d['id'], 'date_debut' => $filtres['date_debut'], 'date_fin' => $filtres['date_fin']])) ?>#form-depense" title="Modifier la dépense"><?= icone('edit') ?></a>
                        <?php if ($isAdmin): ?>
                          <form method="post" action="<?= e(url('depenses', 'delete')) ?>" data-confirm="Supprimer définitivement la dépense « <?= e($d['libelle']) ?> » (<?= e(fcfa($d['montant'])) ?>) ? Elle sera retirée du calcul du bénéfice net." style="display:inline">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <input type="hidden" name="_retour" value="<?= e($retour) ?>">
                            <button class="act-btn act-danger" type="submit" title="Supprimer (administrateur)"><?= icone('trash') ?></button>
                          </form>
                        <?php else: ?>
                          <span class="act-btn" style="opacity:.35;cursor:not-allowed" title="Suppression réservée à l'administrateur"><?= icone('lock') ?></span>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?= pagination($pag, 'depenses', 'index', $paramsPager) ?>
        <?php else: ?>
          <div class="empty-state">
            <?= icone('receipt') ?>
            <b>Aucune dépense trouvée</b>
            <?= $paramsPager ? 'Modifiez la période, la catégorie ou la recherche pour élargir les résultats.' : 'Enregistrez votre première charge pour suivre le bénéfice net de la boutique.' ?>
            <div>
              <?php if ($paramsPager): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('depenses')) ?>"><?= icone('x') ?> Réinitialiser</a><?php endif; ?>
              <a class="btn btn-primary btn-sm" href="#form-depense"><?= icone('plus') ?> Nouvelle dépense</a>
            </div>
          </div>
        <?php endif; ?>

        <div class="table-foot">
          <span><?= icone('shield') ?> Seul l'administrateur peut supprimer une dépense ; l'opération est tracée dans le journal des actions.</span>
          <span>Total de la période : <b style="color:var(--ink)"><?= e(fcfa($totalPeriode)) ?></b></span>
        </div>
      </article>
    </div>
  </div>
</section>
