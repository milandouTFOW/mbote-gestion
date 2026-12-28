<?php
/**
 * Module 1 — Utilisateurs & rôles (Administrateur uniquement).
 * Variables : $users (u.*, role, nb_ventes), $roles (id, libelle, description), $edit (utilisateur ou null).
 */
use App\Core\Auth;
use App\Core\Csrf;

$me = $user ?? Auth::user() ?? [];
$isEdit = $edit !== null;
$rolesParCle = [];
foreach ($roles as $r) {
    $rolesParCle[mb_strtolower((string) $r['libelle'])] = $r;
}
$roleVisuel = [
    'administrateur' => [
        'icone' => 'shield', 'ton' => 'tone-violet', 'classe' => '',
        'titre' => 'Administrateur',
        'perms' => ['Tous les modules', 'Utilisateurs & rôles', 'Paramètres boutique', 'Annulations & journal', 'Rapports & marges'],
    ],
    'gerant' => [
        'icone' => 'settings', 'ton' => 'tone-blue', 'classe' => 'highlight',
        'titre' => 'Gérant',
        'perms' => ['Produits & catégories', 'Fournisseurs & appros', 'Ventes & remboursements', 'Clients & dépenses', 'Rapports & marges'],
    ],
    'vendeur' => [
        'icone' => 'cart', 'ton' => 'tone-green', 'classe' => '',
        'titre' => 'Vendeur / Caissier',
        'perms' => ['Caisse (espèces, Mobile Money, crédit)', 'Remboursements', 'Clients & situation', 'Stock en consultation'],
    ],
];
$rolesConnus = ['administrateur', 'gerant', 'vendeur'];
$nbParRole = [];
foreach ($users as $u) {
    $cle = (string) $u['role'];
    $nbParRole[$cle] = ($nbParRole[$cle] ?? 0) + 1;
}
$valeur = static function (string $champ, string $defaut = '') use ($edit): string {
    if ($edit !== null && array_key_exists($champ, $edit)) {
        return (string) $edit[$champ];
    }
    return $defaut;
};
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Utilisateurs &amp; rôles</h1>
      <p>Créez les comptes de la boutique et attribuez à chacun un rôle. Les droits sont contrôlés côté serveur à chaque requête.</p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('journal')) ?>"><?= icone('book') ?> Journal des actions</a>
      <a class="btn btn-primary" href="#form-utilisateur"><?= icone('plus') ?> Nouvel utilisateur</a>
    </div>
  </div>

  <!-- ============ Les trois rôles ============ -->
  <div class="role-grid">
    <?php foreach ($rolesConnus as $cle):
        $rv = $roleVisuel[$cle];
        $roleDb = $rolesParCle[$cle] ?? null;
        $nb = $nbParRole[($roleDb['libelle'] ?? $rv['titre'])] ?? 0;
    ?>
      <article class="card role-card <?= e($rv['classe']) ?>">
        <div class="role-top">
          <span class="kpi-ico <?= e($rv['ton']) ?>"><?= icone($rv['icone']) ?></span>
          <h3><?= e($roleDb['libelle'] ?? $rv['titre']) ?></h3>
          <span class="badge badge-gray" style="margin-left:auto"><?= $nb ?> compte<?= $nb > 1 ? 's' : '' ?></span>
        </div>
        <p class="role-desc"><?= e($roleDb['description'] ?? '') ?></p>
        <div class="role-perms">
          <?php foreach ($rv['perms'] as $perm): ?>
            <span class="perm"><?= e($perm) ?></span>
          <?php endforeach; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <div class="grid-side-main">
    <!-- ============ Formulaire de création / modification ============ -->
    <form class="card card-pad" id="form-utilisateur" method="post" action="<?= e($isEdit ? url('utilisateurs', 'update') : url('utilisateurs', 'store')) ?>" autocomplete="off" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>

      <div class="form-card-head">
        <span class="kpi-ico <?= $isEdit ? 'tone-amber' : 'tone-blue' ?>"><?= icone($isEdit ? 'edit' : 'user') ?></span>
        <div>
          <h3><?= $isEdit ? 'Modifier l\'utilisateur' : 'Créer un utilisateur' ?></h3>
          <p><?= $isEdit ? 'Mettez à jour le compte de « ' . e($edit['nom']) . ' » (' . e($edit['login']) . ').' : 'Le nouvel utilisateur pourra se connecter avec l\'identifiant et le mot de passe définis ici.' ?></p>
        </div>
      </div>

      <div class="form-group">
        <label for="uNom">Nom complet <span class="req">*</span></label>
        <input class="field-box" id="uNom" name="nom" type="text" value="<?= e($valeur('nom')) ?>" placeholder="Ex. Mireille Bakala" required minlength="2" maxlength="80" autocomplete="off" <?= $isEdit ? '' : 'autofocus' ?>>
      </div>
      <div class="form-group">
        <label for="uLogin">Identifiant de connexion <span class="req">*</span></label>
        <input class="field-box" id="uLogin" name="login" type="text" value="<?= e($valeur('login')) ?>" placeholder="Ex. mireille" required minlength="3" maxlength="30" pattern="[a-z0-9._\-]{3,30}" autocapitalize="none" spellcheck="false" autocomplete="off">
        <div class="form-hint"><?= icone('info') ?> 3 à 30 caractères : lettres minuscules, chiffres, point, tiret ou underscore.</div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label for="uRole">Rôle <span class="req">*</span></label>
          <select class="field-box" id="uRole" name="role_id" required>
            <?php foreach ($roles as $r): ?>
              <option value="<?= (int) $r['id'] ?>" <?= (int) $valeur('role_id') === (int) $r['id'] ? 'selected' : '' ?>><?= e($r['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="uActif">Compte</label>
          <select class="field-box" id="uActif" name="actif">
            <option value="1" <?= $valeur('actif', '1') === '1' ? 'selected' : '' ?>>Actif — peut se connecter</option>
            <option value="0" <?= $valeur('actif', '1') === '0' ? 'selected' : '' ?>>Désactivé — accès bloqué</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label for="uPass"><?= $isEdit ? 'Nouveau mot de passe' : 'Mot de passe' ?> <?= $isEdit ? '' : '<span class="req">*</span>' ?></label>
        <input class="field-box" id="uPass" name="mot_de_passe" type="password" placeholder="<?= $isEdit ? 'Laisser vide pour conserver le mot de passe actuel' : '6 caractères minimum' ?>" <?= $isEdit ? '' : 'required' ?> minlength="6" maxlength="72" autocomplete="new-password">
        <div class="form-hint"><?= icone('lock') ?> Stocké haché avec <code>password_hash()</code> (bcrypt) — jamais en clair. <?= $isEdit ? 'Remplissez uniquement pour réinitialiser le mot de passe.' : '6 caractères minimum.' ?></div>
      </div>

      <div class="form-actions">
        <?php if ($isEdit): ?><a class="btn btn-ghost" href="<?= e(url('utilisateurs')) ?>">Annuler</a><?php endif; ?>
        <span class="spacer"></span>
        <button class="btn btn-primary" type="submit"><?= icone('save') ?> <?= $isEdit ? 'Enregistrer les modifications' : 'Créer l\'utilisateur' ?></button>
      </div>

      <div class="form-hint" style="margin-top:12px"><?= icone('shield') ?> Protections : impossible de désactiver son propre compte ou de retirer le dernier administrateur actif.</div>
    </form>

    <!-- ============ Liste des utilisateurs ============ -->
    <div class="stack-col">
      <article class="card card-pad">
        <div class="card-head">
          <div>
            <div class="card-title">Comptes utilisateurs (<?= count($users) ?>)</div>
            <div class="card-sub">Chaque action sensible est associée à l'utilisateur connecté et tracée dans le journal</div>
          </div>
        </div>
        <div class="tbl-wrap">
          <table class="tbl compact">
            <thead>
              <tr>
                <th>Utilisateur</th>
                <th>Rôle</th>
                <th class="num">Ventes</th>
                <th>Dernière connexion</th>
                <th>Statut</th>
                <th class="col-actions">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u):
                  $actif = (int) $u['actif'] === 1;
                  $estMoi = (int) $u['id'] === (int) ($me['id'] ?? 0);
                  $roleCls = match ((string) $u['role']) {
                      'administrateur' => 'badge-violet',
                      'gerant' => 'badge-blue',
                      default => 'badge-green',
                  };
              ?>
                <tr class="<?= $actif ? '' : 'row-cancelled' ?>" <?= ($isEdit && (int) $edit['id'] === (int) $u['id']) ? 'style="background:var(--brand-50)"' : '' ?>>
                  <td>
                    <div class="cell-main">
                      <span class="avatar <?= e(avatar_class($u['id'])) ?>"><?= e(initiales((string) $u['nom'])) ?></span>
                      <div>
                        <div class="cell-title"><?= e($u['nom']) ?><?php if ($estMoi): ?> <span class="badge badge-gray" style="font-size:9.5px;padding:1px 5px">vous</span><?php endif; ?></div>
                        <div class="cell-sub">@<?= e($u['login']) ?> · depuis le <?= e(date_fr($u['date_creation'])) ?></div>
                      </div>
                    </div>
                  </td>
                  <td><span class="badge <?= e($roleCls) ?>"><?= e((string) $u['role']) ?></span></td>
                  <td class="num"><?= (int) $u['nb_ventes'] ?></td>
                  <td class="nowrap muted" style="font-weight:600"><?= $u['derniere_connexion'] ? e(date_fr($u['derniere_connexion'], true)) : 'Jamais' ?></td>
                  <td>
                    <?php if ($actif): ?>
                      <span class="badge badge-green"><span class="dot"></span> Actif</span>
                    <?php else: ?>
                      <span class="badge badge-gray"><span class="dot"></span> Désactivé</span>
                    <?php endif; ?>
                  </td>
                  <td class="col-actions">
                    <div class="row-actions">
                      <a class="act-btn" href="<?= e(url('utilisateurs', 'index', ['id' => $u['id']])) ?>#form-utilisateur" title="Modifier l'utilisateur"><?= icone('edit') ?></a>
                      <?php if ($estMoi): ?>
                        <span class="act-btn" style="opacity:.35;cursor:not-allowed" title="Vous ne pouvez pas désactiver votre propre compte"><?= icone('lock') ?></span>
                      <?php else: ?>
                        <form method="post" action="<?= e(url('utilisateurs', 'toggle')) ?>" data-confirm="<?= $actif ? 'Désactiver le compte de ' . e($u['nom']) . ' ? Il ne pourra plus se connecter.' : 'Réactiver le compte de ' . e($u['nom']) . ' ?' ?>" style="display:inline">
                          <?= Csrf::field() ?>
                          <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                          <input type="hidden" name="_retour" value="<?= e($_SERVER['REQUEST_URI'] ?? url('utilisateurs')) ?>">
                          <button class="act-btn <?= $actif ? 'act-danger' : 'act-green' ?>" type="submit" title="<?= $actif ? 'Désactiver le compte' : 'Réactiver le compte' ?>"><?= icone($actif ? 'lock' : 'circle-check') ?></button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="table-foot">
          <span><?= icone('shield') ?> Mots de passe hachés (bcrypt) · sessions régénérées à la connexion · jeton CSRF sur chaque formulaire.</span>
          <span>Le vendeur n'a pas accès aux rapports, dépenses, fournisseurs ni à l'administration.</span>
        </div>
      </article>
    </div>
  </div>
</section>
