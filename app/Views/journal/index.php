<?php
/**
 * Journal des actions (Administrateur uniquement) — bonus historique des actions.
 * Variables : $actions (j.*, utilisateur_nom, role), $pag, $filtres (q, utilisateur_id, entite, date_debut, date_fin),
 *             $users (utilisateurs avec rôle), $entites (liste des entités distinctes).
 */
$paramsPager = array_filter([
    'q'              => $filtres['q'],
    'utilisateur_id' => $filtres['utilisateur_id'],
    'entite'         => $filtres['entite'],
    'date_debut'     => $filtres['date_debut'],
    'date_fin'       => $filtres['date_fin'],
], static fn ($v) => $v !== '' && $v !== 0 && $v !== null);
$aDesFiltres = (bool) $paramsPager;
$entitesConnues = ['ventes', 'remboursements', 'produits', 'categories', 'fournisseurs', 'approvisionnements', 'stock', 'depenses', 'clients', 'utilisateurs', 'parametres', 'auth'];
$entiteLabels = [
    'ventes' => 'Ventes', 'remboursements' => 'Remboursements', 'produits' => 'Produits', 'categories' => 'Catégories',
    'fournisseurs' => 'Fournisseurs', 'approvisionnements' => 'Approvisionnements', 'stock' => 'Stock', 'depenses' => 'Dépenses',
    'clients' => 'Clients', 'utilisateurs' => 'Utilisateurs', 'parametres' => 'Paramètres', 'auth' => 'Connexion',
];
$toutesEntites = array_values(array_unique(array_merge($entites, $entitesConnues)));
sort($toutesEntites);
$roleCls = static fn (string $role): string => match ($role) {
    'administrateur' => 'badge-violet',
    'gerant' => 'badge-blue',
    'vendeur' => 'badge-green',
    default => 'badge-gray',
};
$entiteIco = static fn (string $entite): string => match ($entite) {
    'ventes' => 'cart', 'remboursements' => 'refund', 'produits' => 'box', 'categories' => 'tag',
    'fournisseurs' => 'truck', 'approvisionnements' => 'clipboard', 'stock' => 'arrows', 'depenses' => 'receipt',
    'clients' => 'users', 'utilisateurs' => 'shield', 'parametres' => 'settings', 'auth' => 'lock',
    default => 'book',
};
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Journal des actions</h1>
      <p>Traçabilité de toutes les opérations sensibles : ventes, annulations, remboursements, approvisionnements, dépenses, comptes et paramètres.</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('utilisateurs')) ?>"><?= icone('users') ?> Utilisateurs &amp; rôles</a>
    </div>
  </div>

  <form class="card card-filter" method="get" action="<?= e(base_url() . '/index.php') ?>">
    <input type="hidden" name="page" value="journal">
    <input type="hidden" name="action" value="index">
    <div class="filters">
      <div class="form-group f-search">
        <label for="jq">Recherche</label>
        <input class="field-box" id="jq" type="text" name="q" value="<?= e($filtres['q']) ?>" placeholder="Action, entité, détail ou utilisateur…">
      </div>
      <div class="form-group">
        <label for="ju">Utilisateur</label>
        <select class="field-box" id="ju" name="utilisateur_id">
          <option value="">Tous les utilisateurs</option>
          <?php foreach ($users as $usr): ?>
            <option value="<?= (int) $usr['id'] ?>" <?= (int) $filtres['utilisateur_id'] === (int) $usr['id'] ? 'selected' : '' ?>><?= e($usr['nom']) ?> · <?= e($usr['role']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="je">Entité</label>
        <select class="field-box" id="je" name="entite">
          <option value="">Toutes les entités</option>
          <?php foreach ($toutesEntites as $ent): ?>
            <option value="<?= e($ent) ?>" <?= $filtres['entite'] === $ent ? 'selected' : '' ?>><?= e($entiteLabels[$ent] ?? ucfirst($ent)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group f-date">
        <label for="jd1">Du</label>
        <input class="field-box" id="jd1" type="date" name="date_debut" value="<?= e($filtres['date_debut']) ?>">
      </div>
      <div class="form-group f-date">
        <label for="jd2">Au</label>
        <input class="field-box" id="jd2" type="date" name="date_fin" value="<?= e($filtres['date_fin']) ?>">
      </div>
      <div class="f-actions">
        <button class="btn btn-primary" type="submit"><?= icone('filter') ?> Filtrer</button>
        <?php if ($aDesFiltres): ?><a class="btn btn-ghost" href="<?= e(url('journal')) ?>" title="Réinitialiser"><?= icone('x') ?></a><?php endif; ?>
      </div>
    </div>
  </form>

  <article class="card card-pad">
    <div class="card-head">
      <div>
        <div class="card-title">Actions enregistrées (<?= (int) $pag->total ?>)</div>
        <div class="card-sub"><?= $pag->total > 0 ? 'Affichage de ' . $pag->from() . ' à ' . $pag->to() . ' sur ' . $pag->total . ' action' . ($pag->total > 1 ? 's' : '') . ' · de la plus récente à la plus ancienne' : 'Aucune action ne correspond aux critères' ?></div>
      </div>
      <span class="badge badge-gray"><?= icone('shield') ?> Lecture seule</span>
    </div>

    <?php if ($actions): ?>
      <div class="tbl-wrap">
        <table class="tbl compact">
          <thead>
            <tr>
              <th>Date</th>
              <th>Utilisateur</th>
              <th>Action</th>
              <th>Entité</th>
              <th>Détails</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($actions as $a):
                $role = (string) ($a['role'] ?? '');
                $entite = (string) $a['entite'];
            ?>
              <tr>
                <td class="nowrap">
                  <div class="cell-title"><?= e(date_fr($a['date_action'], true)) ?></div>
                  <div class="cell-sub">#<?= (int) $a['id'] ?></div>
                </td>
                <td>
                  <?php if (!empty($a['utilisateur_nom'])): ?>
                    <div class="cell-main">
                      <span class="avatar <?= e(avatar_class($a['utilisateur_id'])) ?>" style="width:30px;height:30px;border-radius:9px;font-size:10px"><?= e(initiales((string) $a['utilisateur_nom'])) ?></span>
                      <div>
                        <div class="cell-title"><?= e($a['utilisateur_nom']) ?></div>
                        <div class="cell-sub"><?= e($role !== '' ? role_label($role) : '—') ?></div>
                      </div>
                    </div>
                  <?php else: ?>
                    <span class="muted">Système / compte supprimé</span>
                  <?php endif; ?>
                </td>
                <td><?= action_badge((string) $a['action']) ?></td>
                <td>
                  <span class="cat-chip">
                    <span class="cat-dot" style="width:26px;height:26px;border-radius:8px;background:var(--brand-100);color:var(--brand-700)"><?= icone($entiteIco($entite)) ?></span>
                    <?= e($entiteLabels[$entite] ?? ucfirst($entite)) ?>
                  </span>
                  <?php if ($a['entite_id'] !== null): ?><div class="cell-sub">Réf. #<?= (int) $a['entite_id'] ?></div><?php endif; ?>
                </td>
                <td>
                  <div class="journal-details">
                    <div class="log-detail-row">
                      <?= icone('info') ?>
                      <span><?= e($a['details'] ?: '—') ?></span>
                    </div>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= pagination($pag, 'journal', 'index', $paramsPager) ?>
    <?php else: ?>
      <div class="empty-state">
        <?= icone('book') ?>
        <b>Aucune action trouvée</b>
        <?= $aDesFiltres ? 'Modifiez la période, l\'utilisateur, l\'entité ou la recherche pour élargir les résultats.' : 'Les opérations sensibles apparaîtront ici dès la première action.' ?>
        <?php if ($aDesFiltres): ?><div><a class="btn btn-ghost btn-sm" href="<?= e(url('journal')) ?>"><?= icone('x') ?> Réinitialiser</a></div><?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="table-foot">
      <span><?= icone('shield') ?> Le journal est en lecture seule : aucune action ne peut être modifiée ni supprimée, même par l'administrateur.</span>
      <span>Conservé pour la traçabilité (RG11).</span>
    </div>
  </article>
</section>
