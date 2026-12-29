<?php
/**
 * Module 3 — Détail d'un approvisionnement : lignes, totaux, annulation (Administrateur, RG11).
 * Variables : $appro (a.*, fournisseur_nom, fournisseur_telephone, fournisseur_adresse, utilisateur_nom, annule_par_nom),
 *             $lignes (la.*, designation, code, unite, image, stock_actuel, prix_vente).
 */
use App\Core\Csrf;

$isAdmin = ($user['role'] ?? '') === 'administrateur';
$annule = $appro['statut'] === 'annule';
$totalArticles = array_sum(array_map(static fn ($l) => (int) $l['quantite'], $lignes));
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Approvisionnement <?= e($appro['numero']) ?> <?php if ($annule): ?><span class="badge badge-red"><span class="dot"></span> Annulé</span><?php else: ?><span class="badge badge-green"><span class="dot"></span> Validé</span><?php endif; ?></h1>
      <p><?= e(date_fr($appro['date_appro'], true)) ?> · fournisseur <?= e($appro['fournisseur_nom']) ?> · enregistré par <?= e($appro['utilisateur_nom']) ?></p>
    </div>
    <div class="head-actions">
      <a class="btn btn-ghost" href="<?= e(url('approvisionnements')) ?>"><?= icone('arrow-left') ?> Historique</a>
      <a class="btn btn-primary" href="<?= e(url('approvisionnements', 'create')) ?>"><?= icone('plus') ?> Nouvel appro</a>
    </div>
  </div>

  <?php if ($annule): ?>
    <div class="flash-item flash-error mb-18" style="box-shadow:none">
      <?= icone('alert') ?>
      <span class="flash-text">
        <b>Approvisionnement annulé</b> le <?= e(date_fr($appro['date_annulation'], true)) ?> par <?= e($appro['annule_par_nom'] ?? '—') ?>.
        Motif : « <?= e($appro['motif_annulation'] ?? '') ?> ». Les quantités ont été retirées du stock par un mouvement d'ajustement motivé ; l'approvisionnement est conservé (RG11).
      </span>
    </div>
  <?php endif; ?>

  <div class="grid-main-side">
    <div class="stack-col">
      <article class="card card-pad mb-18">
        <div class="card-head">
          <div>
            <div class="card-title">Lignes de l'approvisionnement</div>
            <div class="card-sub"><?= count($lignes) ?> produit<?= count($lignes) > 1 ? 's' : '' ?> · <?= $totalArticles ?> article<?= $totalArticles > 1 ? 's' : '' ?> reçu<?= $totalArticles > 1 ? 's' : '' ?></div>
          </div>
        </div>
        <div class="tbl-wrap">
          <table class="tbl compact">
            <thead>
              <tr>
                <th>Produit</th>
                <th class="num">Quantité reçue</th>
                <th class="num">Prix d'achat unitaire</th>
                <th class="num">Sous-total</th>
                <th class="num">Stock actuel</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($lignes as $l):
                  $sousTotal = (int) $l['quantite'] * (int) $l['prix_achat_unitaire'];
              ?>
                <tr>
                  <td>
                    <div class="cell-main">
                      <?= produit_thumb($l['image'] ?? null, (string) $l['designation']) ?>
                      <div>
                        <div class="cell-title"><a class="link" href="<?= e(url('produits', 'edit', ['id' => $l['produit_id']])) ?>" style="color:inherit"><?= e($l['designation']) ?></a></div>
                        <div class="cell-sub"><?= e($l['code']) ?> · <?= e($l['unite']) ?> · prix de vente actuel <span style="white-space:nowrap"><?= e(fcfa($l['prix_vente'])) ?></span></div>
                      </div>
                    </div>
                  </td>
                  <td class="num">+<?= (int) $l['quantite'] ?></td>
                  <td class="num"><?= e(fcfa($l['prix_achat_unitaire'])) ?></td>
                  <td class="num"><?= e(fcfa($sousTotal)) ?></td>
                  <td class="num">
                    <?= (int) $l['stock_actuel'] ?>
                    <?php if ((int) $l['stock_actuel'] <= 0): ?><div class="cell-sub text-danger">Rupture</div><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="appro-total">
          <span>Montant total de l'approvisionnement</span>
          <b><?= e(fcfa($appro['montant_total'])) ?></b>
        </div>
      </article>

      <?php if ($isAdmin && !$annule): ?>
        <article class="card card-pad">
          <div class="card-title mb-12"><?= icone('shield') ?> Annuler cet approvisionnement</div>
          <p class="muted text-small" style="margin-bottom:10px">Un approvisionnement n'est jamais supprimé (RG11). L'annulation retire du stock les quantités entrées, par un mouvement d'ajustement motivé, et trace l'opération dans le journal. Elle est refusée si le stock actuel est inférieur aux quantités entrées (produits déjà vendus).</p>
          <form method="post" action="<?= e(url('approvisionnements', 'annuler')) ?>" data-confirm="Annuler l'approvisionnement <?= e($appro['numero']) ?> ? Le stock sera diminué des quantités entrées.">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int) $appro['id'] ?>">
            <div class="form-grid">
              <div class="form-group span-2">
                <label for="motifAnnulation">Motif de l'annulation <span class="req">*</span></label>
                <textarea class="field-box" id="motifAnnulation" name="motif" rows="3" placeholder="Ex. erreur de saisie, marchandise retournée au fournisseur…" required minlength="3" maxlength="255"></textarea>
              </div>
            </div>
            <button class="btn btn-danger-soft" type="submit"><?= icone('x') ?> Annuler l'approvisionnement</button>
          </form>
        </article>
      <?php endif; ?>
    </div>

    <aside class="stack-col">
      <article class="card card-pad mb-18">
        <div class="card-title mb-12">Fournisseur</div>
        <div class="fiche-head">
          <span class="avatar <?= e(avatar_class($appro['fournisseur_id'])) ?>"><?= e(initiales((string) $appro['fournisseur_nom'])) ?></span>
          <div>
            <h3><?= e($appro['fournisseur_nom']) ?></h3>
            <p><?= icone('phone') ?> <?= e($appro['fournisseur_telephone'] ?: 'Téléphone non renseigné') ?></p>
            <p><?= icone('store') ?> <?= e($appro['fournisseur_adresse'] ?: 'Adresse non renseignée') ?></p>
          </div>
        </div>
        <div class="fiche-actions" style="grid-template-columns:1fr auto">
          <a class="btn btn-soft" href="<?= e(url('fournisseurs', 'index', ['id' => $appro['fournisseur_id']])) ?>"><?= icone('edit') ?> Fiche fournisseur</a>
          <a class="btn btn-ghost" href="<?= e(url('approvisionnements', 'index', ['fournisseur_id' => $appro['fournisseur_id']])) ?>" title="Ses approvisionnements"><?= icone('clipboard') ?></a>
        </div>
      </article>

      <article class="card calc-card">
        <div class="card-title mb-12"><?= icone('clipboard') ?> Récapitulatif</div>
        <div class="calc-row"><span>Nombre de lignes</span><b><?= count($lignes) ?></b></div>
        <div class="calc-row"><span>Articles reçus</span><b><?= $totalArticles ?></b></div>
        <div class="calc-row"><span>Statut</span><b><?= $annule ? 'Annulé' : 'Validé' ?></b></div>
        <div class="calc-total"><span>Montant total</span><b><?= e(num($appro['montant_total'])) ?> <small>FCFA</small></b></div>
        <div class="form-hint" style="color:rgba(255,255,255,.55);margin-top:10px"><?= icone('info') ?> À la validation : stock augmenté, prix d'achat mis à jour, mouvement « entrée » tracé (RG4).</div>
      </article>
    </aside>
  </div>
</section>
