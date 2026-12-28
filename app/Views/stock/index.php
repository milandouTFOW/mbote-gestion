<?php
/**
 * Module 4 — Mouvements de stock : historique filtrable, alertes de seuil, ajustement motivé (RG4).
 * Variables : $mouvements (m.*, designation, code, unite, stock_actuel, utilisateur_nom), $pag,
 *             $filtres (q, produit_id, type, date_debut, date_fin), $stats, $alerte, $produits, $user.
 */
use App\Core\Csrf;

$canAdjust = in_array($user['role'] ?? '', ['administrateur', 'gerant'], true);
$paramsPager = array_filter([
    'q'          => $filtres['q'],
    'produit_id' => $filtres['produit_id'],
    'type'       => $filtres['type'],
    'date_debut' => $filtres['date_debut'],
    'date_fin'   => $filtres['date_fin'],
], static fn ($v) => $v !== '' && $v !== 0 && $v !== null);
$aDesFiltres = (bool) $paramsPager;
$base = base_url() . '/index.php';
$typeBadge = static function (string $type): string {
    return match ($type) {
        'entree' => '<span class="type-chip type-in">' . icone('chev-down') . ' Entrée</span>',
        'sortie' => '<span class="type-chip type-out">' . icone('arrow-ur') . ' Sortie</span>',
        default  => '<span class="type-chip type-adj">' . icone('edit') . ' Ajustement</span>',
    };
};
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Mouvements de stock</h1>
      <p>Chaque entrée, sortie ou ajustement est tracé et justifié (RG4).</p>
    </div>
    <div class="head-actions">
      <?php if ($canAdjust): ?>
        <a class="btn btn-ghost" href="#ajustement"><?= icone('edit') ?> Ajuster le stock</a>
        <a class="btn btn-primary" href="<?= e(url('approvisionnements', 'create')) ?>"><?= icone('plus') ?> Nouvel approvisionnement</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Indicateurs -->
  <div class="stat-row">
    <div class="card stat tone-green">
      <span class="kpi-ico"><?= icone('box') ?></span>
      <div>
        <div class="stat-label">Valeur totale du stock</div>
        <div class="stat-value"><?= e(num($stats['valeur_achat'])) ?> <small>FCFA</small></div>
        <div class="stat-sub"><?= (int) $stats['actifs'] ?> produit<?= (int) $stats['actifs'] > 1 ? 's' : '' ?> actif<?= (int) $stats['actifs'] > 1 ? 's' : '' ?> · valorisé au prix d'achat</div>
      </div>
    </div>
    <div class="card stat tone-blue">
      <span class="kpi-ico"><?= icone('wallet') ?></span>
      <div>
        <div class="stat-label">Valeur de vente potentielle</div>
        <div class="stat-value"><?= e(num($stats['valeur_vente'])) ?> <small>FCFA</small></div>
        <div class="stat-sub">Marge potentielle : <?= e(fcfa(max(0, (int) $stats['valeur_vente'] - (int) $stats['valeur_achat']))) ?></div>
      </div>
    </div>
    <div class="card stat tone-amber">
      <span class="kpi-ico"><?= icone('alert') ?></span>
      <div>
        <div class="stat-label">Produits en alerte</div>
        <div class="stat-value"><?= (int) $stats['alerte'] ?> <small>produit<?= (int) $stats['alerte'] > 1 ? 's' : '' ?></small></div>
        <div class="stat-sub">Stock ≤ seuil d'alerte</div>
      </div>
    </div>
    <div class="card stat tone-red">
      <span class="kpi-ico"><?= icone('circle-check') ?></span>
      <div>
        <div class="stat-label">Ruptures de stock</div>
        <div class="stat-value"><?= (int) $stats['rupture'] ?></div>
        <div class="stat-sub"><?= (int) $stats['rupture'] === 0 ? 'Aucun produit en rupture' : 'À réapprovisionner en priorité' ?></div>
      </div>
    </div>
  </div>

  <!-- Filtres -->
  <form class="card card-filter" method="get" action="<?= e($base) ?>">
    <input type="hidden" name="page" value="stock">
    <input type="hidden" name="action" value="index">
    <div class="filters">
      <div class="form-group f-search">
        <label for="sq">Recherche</label>
        <input class="field-box" id="sq" type="text" name="q" value="<?= e($filtres['q']) ?>" placeholder="Produit, code ou motif…">
      </div>
      <div class="form-group">
        <label for="sp">Produit</label>
        <select class="field-box" id="sp" name="produit_id">
          <option value="">Tous les produits</option>
          <?php foreach ($produits as $p): ?>
            <option value="<?= (int) $p['id'] ?>" <?= (int) $filtres['produit_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['designation']) ?> (<?= e($p['code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="st">Type</label>
        <select class="field-box" id="st" name="type">
          <option value="">Tous les types</option>
          <option value="entree" <?= $filtres['type'] === 'entree' ? 'selected' : '' ?>>Entrées</option>
          <option value="sortie" <?= $filtres['type'] === 'sortie' ? 'selected' : '' ?>>Sorties</option>
          <option value="ajustement" <?= $filtres['type'] === 'ajustement' ? 'selected' : '' ?>>Ajustements</option>
        </select>
      </div>
      <div class="form-group f-date">
        <label for="sd1">Du</label>
        <input class="field-box" id="sd1" type="date" name="date_debut" value="<?= e($filtres['date_debut']) ?>">
      </div>
      <div class="form-group f-date">
        <label for="sd2">Au</label>
        <input class="field-box" id="sd2" type="date" name="date_fin" value="<?= e($filtres['date_fin']) ?>">
      </div>
      <div class="f-actions">
        <button class="btn btn-primary" type="submit"><?= icone('filter') ?> Filtrer</button>
        <?php if ($aDesFiltres): ?><a class="btn btn-ghost" href="<?= e(url('stock')) ?>" title="Réinitialiser"><?= icone('x') ?></a><?php endif; ?>
      </div>
    </div>
  </form>

  <div class="grid-main-side">
    <!-- ============ Historique des mouvements ============ -->
    <article class="card card-pad" style="padding-bottom:12px">
      <div class="card-head">
        <div>
          <div class="card-title">Mouvements (<?= (int) $pag->total ?>)</div>
          <div class="card-sub"><?= $pag->total > 0 ? 'Affichage de ' . $pag->from() . ' à ' . $pag->to() . ' sur ' . $pag->total . ' mouvement' . ($pag->total > 1 ? 's' : '') . ' · du plus récent au plus ancien' : 'Aucun mouvement ne correspond aux critères' ?></div>
        </div>
      </div>

      <?php if ($mouvements): ?>
        <div class="tbl-wrap">
          <table class="tbl compact stock-tbl">
            <thead>
              <tr><th>Produit</th><th>Type</th><th class="num">Quantité</th><th>Motif / référence</th><th class="num">Date</th></tr>
            </thead>
            <tbody>
              <?php foreach ($mouvements as $m):
                  $q = (int) $m['quantite'];
                  $type = (string) $m['type'];
                  $cls = $type === 'entree' ? 'qty-pos' : ($type === 'sortie' ? 'qty-neg' : 'qty-adj');
              ?>
                <tr>
                  <td>
                    <div class="cell-main">
                      <div>
                        <div class="cell-title"><?= e($m['designation']) ?></div>
                        <div class="cell-sub"><?= e($m['code']) ?> · <?= e($m['unite']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td><?= $typeBadge($type) ?></td>
                  <td class="num"><span class="<?= $cls ?>"><?= $q > 0 ? '+' . $q : $q ?></span></td>
                  <td class="wrap">
                    <div class="cell-title" style="font-weight:600;white-space:normal"><?= e($m['motif']) ?></div>
                    <div class="cell-sub"><?= e($m['utilisateur_nom']) ?></div>
                  </td>
                  <td class="num muted" style="font-weight:600"><?= e(date_fr($m['date_mouvement'], true)) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?= pagination($pag, 'stock', 'index', $paramsPager) ?>
      <?php else: ?>
        <div class="empty-state">
          <?= icone('arrows') ?>
          <b>Aucun mouvement de stock</b>
          <?= $aDesFiltres ? 'Modifiez ou réinitialisez les filtres pour élargir la recherche.' : 'Les entrées d\'approvisionnement, les ventes et les ajustements apparaîtront ici.' ?>
          <?php if ($aDesFiltres): ?><div><a class="btn btn-ghost btn-sm" href="<?= e(url('stock')) ?>"><?= icone('x') ?> Réinitialiser</a></div><?php endif; ?>
        </div>
      <?php endif; ?>
      <div class="cart-note" style="justify-content:flex-start;margin:8px 4px 6px"><?= icone('info') ?> <b style="color:#2A3F66">RG4</b>&nbsp;: toute vente diminue le stock, tout approvisionnement l'augmente et tout ajustement doit être motivé.</div>
    </article>

    <!-- ============ Colonne latérale ============ -->
    <div class="stack-col">
      <?php if ($canAdjust): ?>
        <article class="card card-pad" id="ajustement">
          <div class="card-title mb-12"><?= icone('edit') ?> Ajuster le stock</div>
          <p class="muted text-small" style="margin-bottom:12px">Corrigez une quantité constatée (casse, perte, inventaire). L'écart est calculé automatiquement et tracé comme mouvement d'<b>ajustement motivé</b>.</p>
          <form method="post" action="<?= e(url('stock', 'ajuster')) ?>" data-stock-adjust novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="_retour" value="<?= e($_SERVER['REQUEST_URI'] ?? url('stock')) ?>">
            <div class="form-group">
              <label for="ajProduit">Produit <span class="req">*</span></label>
              <select class="field-box" id="ajProduit" name="produit_id" required data-stock-select>
                <option value="">— Choisir un produit —</option>
                <?php foreach ($produits as $p): ?>
                  <option value="<?= (int) $p['id'] ?>" data-stock="<?= (int) $p['stock'] ?>" data-unite="<?= e($p['unite']) ?>"><?= e($p['designation']) ?> (<?= e($p['code']) ?>) — stock actuel : <?= (int) $p['stock'] ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="stock-edit-preview" data-stock-preview>
              <span>Stock actuel</span><b data-stock-actuel>—</b>
              <span>Nouveau stock</span><b data-stock-nouveau>—</b>
              <span>Écart</span><b data-stock-ecart>—</b>
            </div>
            <div class="form-group">
              <label for="ajQuantite">Nouvelle quantité constatée <span class="req">*</span></label>
              <input class="field-box fcfa-input" id="ajQuantite" name="nouvelle_quantite" type="text" inputmode="numeric" placeholder="0" required autocomplete="off" data-stock-qte>
              <div class="form-hint"><?= icone('info') ?> Saisissez la quantité réelle comptée en rayon (entier ≥ 0).</div>
            </div>
            <div class="form-group">
              <label for="ajMotif">Motif de l'ajustement <span class="req">*</span></label>
              <textarea class="field-box" id="ajMotif" name="motif" rows="2" placeholder="Ex. casse — emballages abîmés, inventaire mensuel…" required minlength="3" maxlength="255"></textarea>
            </div>
            <button class="btn btn-primary btn-block" type="submit"><?= icone('save') ?> Enregistrer l'ajustement</button>
          </form>
        </article>
      <?php endif; ?>

      <article class="card card-pad">
        <div class="card-head" style="margin-bottom:8px">
          <div>
            <div class="card-title"><?= icone('alert') ?> Alertes de seuil</div>
            <div class="card-sub"><?= count($alerte) ?> produit<?= count($alerte) > 1 ? 's' : '' ?> sous le seuil d'alerte</div>
          </div>
          <a class="link" href="<?= e(url('produits', 'index', ['alerte' => 1])) ?>">Tout voir <?= icone('chev-right') ?></a>
        </div>
        <?php if ($alerte): ?>
          <div class="alert-list">
            <?php foreach ($alerte as $p):
                $stock = (int) $p['stock'];
                $seuil = max(1, (int) $p['seuil_alerte']);
                $pct = min(100, (int) round($stock / $seuil * 100));
            ?>
              <div class="alert-item">
                <?= produit_thumb($p['image'] ?? null, (string) $p['designation']) ?>
                <div class="alert-info">
                  <b><?= e($p['designation']) ?></b>
                  <span><?= $stock ?> en stock · seuil <?= (int) $p['seuil_alerte'] ?> · <?= e($p['categorie_nom'] ?? '') ?></span>
                  <div class="stock-bar full <?= $stock === 0 || $stock <= (int) ceil($seuil / 2) ? 'red' : 'amber' ?>"><span style="width: <?= max(3, $pct) ?>%;background: <?= $stock === 0 || $stock <= (int) ceil($seuil / 2) ? '#D2484F' : 'var(--amber)' ?>"></span></div>
                </div>
                <?php if ($stock === 0): ?><span class="badge badge-red">Rupture</span><?php else: ?><span class="badge badge-amber"><?= $stock ?></span><?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state" style="padding:16px 8px">
            <?= icone('circle-check') ?>
            <b>Aucune alerte de stock</b>
            Tous les produits actifs sont au-dessus de leur seuil d'alerte.
          </div>
        <?php endif; ?>
      </article>
    </div>
  </div>
</section>
