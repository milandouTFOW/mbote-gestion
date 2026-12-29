<?php
/**
 * Module 5 — Caisse (point de vente).
 * Grille produits avec vraies photos, panier, modes de règlement (espèces, Mobile Money, crédit).
 * Variables : $produits, $categories, $clients (avec dette), $user.
 */
use App\Core\Csrf;

$clientsJson = [];
foreach ($clients as $c) {
    $clientsJson[(int) $c['id']] = [
        'id'         => (int) $c['id'],
        'nom'        => (string) $c['nom'],
        'telephone'  => (string) ($c['telephone'] ?? ''),
        'quartier'    => (string) ($c['quartier'] ?? ''),
        'plafond'    => (int) $c['plafond_credit'],
        'dette'      => (int) $c['dette'],
        'initiales'  => initiales((string) $c['nom']),
        'avatar'     => avatar_class($c['id']),
    ];
}
$nbProduits = count($produits);
?>
<section class="screen active">
  <div class="page-head">
    <div>
      <h1>Nouvelle vente</h1>
      <p>Sélectionnez les produits, choisissez le mode de règlement puis validez la vente.</p>
    </div>
    <div class="head-actions">
      <span class="live-pill"><i></i> Caisse ouverte · <?= $nbProduits ?> produit<?= $nbProduits > 1 ? 's' : '' ?> disponible<?= $nbProduits > 1 ? 's' : '' ?></span>
      <a class="btn btn-ghost" href="<?= e(url('ventes', 'historique')) ?>"><?= icone('clock') ?> Dernières ventes</a>
    </div>
  </div>

  <form class="pos" id="posForm" method="post" action="<?= e(url('ventes', 'store')) ?>" novalidate>
    <?= Csrf::field() ?>

    <!-- ============ Catalogue produits ============ -->
    <div class="card pos-left">
      <div class="pos-toolbar">
        <div class="search-box">
          <?= icone('search') ?>
          <input id="posSearch" type="text" placeholder="Rechercher un produit ou scanner un code-barres…" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-label="Rechercher un produit">
        </div>
        <button class="select-pill" id="posScanBtn" type="button" title="Saisir ou scanner un code-barres puis Entrée"><?= icone('barcode') ?> Scanner</button>
      </div>
      <div class="pos-cats" id="posCats">
        <button class="pill on" type="button" data-filter="Tous">Tous les produits</button>
        <?php foreach ($categories as $cat): ?>
          <button class="pill" type="button" data-filter="<?= e($cat) ?>"><?= e($cat) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="prod-grid" id="productGrid">
        <?php if (!$produits): ?>
          <div class="empty-state pos-empty-filter">
            <?= icone('box') ?>
            <b>Aucun produit disponible en caisse</b>
            Tous les produits sont inactifs ou en rupture de stock.
            <?php if (in_array($user['role'] ?? '', ['administrateur', 'gerant'], true)): ?>
              <div><a class="btn btn-primary btn-sm" href="<?= e(url('approvisionnements', 'create')) ?>"><?= icone('truck') ?> Enregistrer un approvisionnement</a></div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php foreach ($produits as $p):
            $src = produit_image($p['image']);
            $stock = (int) $p['stock'];
            $seuil = max(1, (int) $p['seuil_alerte']);
            $chip = $stock <= (int) ceil($seuil / 2) ? 'crit' : ($stock <= $seuil ? 'low' : '');
            $init = mb_strtoupper(mb_substr(trim((string) $p['designation']), 0, 1));
        ?>
          <article class="prod-card" tabindex="0" role="button"
                   data-id="<?= (int) $p['id'] ?>"
                   data-name="<?= e($p['designation']) ?>"
                   data-price="<?= (int) $p['prix_vente'] ?>"
                   data-stock="<?= $stock ?>"
                   data-code="<?= e($p['code']) ?>"
                   data-cat="<?= e($p['categorie_nom']) ?>"
                   data-unit="<?= e($p['unite']) ?>"
                   data-img="<?= $src !== null ? e($src) : '' ?>"
                   aria-label="Ajouter <?= e($p['designation']) ?> au panier">
            <div class="prod-photo">
              <?php if ($src !== null): ?>
                <img src="<?= e($src) ?>" alt="<?= e($p['designation']) ?>" loading="lazy">
              <?php else: ?>
                <div class="prod-fallback"><?= e($init) ?></div>
              <?php endif; ?>
            </div>
            <h4 title="<?= e($p['designation']) ?>"><?= e($p['designation']) ?></h4>
            <div class="prod-cat"><?= e($p['categorie_nom']) ?> · <?= e($p['code']) ?></div>
            <div class="prod-bottom">
              <div class="prod-pricing">
                <span class="prod-price"><?= e(num($p['prix_vente'])) ?><small>FCFA</small></span>
                <span class="prod-stock <?= e($chip) ?>"><?= $stock ?> en stock</span>
              </div>
              <span class="add-btn" aria-hidden="true"><?= icone('plus') ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="empty-state" id="posNoResult" hidden style="padding:22px 10px">
        <?= icone('search') ?>
        <b>Aucun produit ne correspond à votre recherche</b>
        Essayez un autre nom, une catégorie ou un code-barres.
      </div>
      <div class="pos-scan-hint" style="margin-top:12px"><?= icone('barcode') ?> Astuce : scannez un code-barres puis appuyez sur Entrée pour l'ajouter directement au panier.</div>
    </div>

    <!-- ============ Panier & règlement ============ -->
    <aside class="card cart" aria-label="Panier">
      <div class="cart-head">
        <h3>Panier <span class="count-pill" id="cartCount">0</span></h3>
        <button class="cart-clear" id="cartClear" type="button"><?= icone('trash') ?> Vider</button>
      </div>

      <div class="pay-modes" id="payModes" role="group" aria-label="Mode de règlement">
        <button class="pay-mode on" type="button" data-mode="especes"><?= icone('banknote') ?> Espèces</button>
        <button class="pay-mode" type="button" data-mode="mobile"><?= icone('phone') ?> Mobile Money</button>
        <button class="pay-mode" type="button" data-mode="credit"><?= icone('card') ?> Crédit</button>
      </div>

      <div class="credit-box" id="creditBox">
        <div class="credit-label"><span>Client · vente à crédit obligatoire</span><span id="creditType">Crédit</span></div>
        <div class="client-select">
          <span class="avatar c1" id="creditAvatar">?</span>
          <div class="cs-meta client-select-meta">
            <select id="creditClient" name="client_id" class="client-native" aria-label="Client pour la vente à crédit">
              <option value="">— Choisir un client —</option>
              <?php foreach ($clients as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= e($c['nom']) ?><?= (int) $c['dette'] > 0 ? ' · dette ' . e(num($c['dette'])) . ' FCFA' : '' ?></option>
              <?php endforeach; ?>
            </select>
            <span id="creditPhone">Sélectionnez un client pour vérifier son plafond de crédit (RG6).</span>
          </div>
          <?= icone('chev-down') ?>
        </div>
        <div class="credit-meter" id="creditMeter" hidden>
          <div class="meter-row">
            <span>Dette actuelle : <b id="creditDette">0 / 0 FCFA</b></span>
            <span>Disponible : <b id="creditDispo">0 FCFA</b></span>
          </div>
          <div class="meter"><span id="creditMeterBar" style="width:0%"></span></div>
        </div>
        <div class="credit-warn" id="creditWarn" hidden></div>
        <div class="credit-ok" id="creditOk" hidden></div>
        <?php if (!$clients): ?>
          <div class="form-hint" style="margin-top:8px"><?= icone('info') ?> Aucun client enregistré : créez d'abord une fiche client pour vendre à crédit.</div>
        <?php endif; ?>
      </div>

      <div class="cart-items" id="cartItems" aria-live="polite">
        <div class="cart-empty" id="cartEmpty">
          <?= icone('cart') ?>
          <b>Panier vide</b><br>Cliquez sur un produit pour l'ajouter.
        </div>
      </div>

      <div class="cart-summary">
        <div class="sum-row"><span>Nombre d'articles</span><b id="sumArticles">0</b></div>
        <div class="sum-row"><span>Total du panier</span><b id="sumSubtotal">0 FCFA</b></div>
        <div class="sum-total"><span>Total à payer</span><b id="cartTotal">0 <small>FCFA</small></b></div>
        <div class="acompte-grid" id="acompteGrid" hidden>
          <div class="mini-field">
            <label for="acompteInput">Acompte versé</label>
            <div class="val"><input id="acompteInput" name="acompte" type="text" inputmode="numeric" autocomplete="off" value="0" aria-label="Acompte versé"><span class="soft" style="font-size:10px">FCFA</span></div>
          </div>
          <div class="mini-field highlight">
            <label>Reste à crédit</label>
            <div class="val"><span id="resteCredit">0</span><span style="font-size:10px">FCFA</span></div>
          </div>
        </div>
        <button class="btn btn-primary btn-lg btn-block" id="checkoutBtn" type="submit" disabled>
          <?= icone('circle-check') ?> Valider la vente · <span id="cartTotalBtn">0 FCFA</span>
        </button>
        <div class="cart-note"><?= icone('lock') ?> Transaction sécurisée · stock mis à jour automatiquement</div>
      </div>

      <input type="hidden" name="mode" id="posMode" value="especes">
      <input type="hidden" name="items" id="posItems" value="[]">
    </aside>
  </form>

  <div class="toast" id="appToast" role="status" aria-live="polite"></div>
  <script type="application/json" id="dataClients"><?= json_encode($clientsJson, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</section>
