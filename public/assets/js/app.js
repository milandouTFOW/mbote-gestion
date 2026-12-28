/* ==========================================================================
   Mboté Gestion — Script applicatif (JavaScript vanilla ES6, sans dépendance)
   --------------------------------------------------------------------------
   Sommaire :
     1. Utilitaires (sélecteurs, formatage FCFA, échappement HTML, toast)
     2. Navigation mobile (tiroir latéral), messages flash, mot de passe, démo
     3. Confirmation avant action sensible ([data-confirm])
     4. Champs montants (.fcfa-input) et calcul de marge produit (RG2)
     5. Graphiques SVG : courbe du chiffre d'affaires + donuts
     6. Caisse / point de vente (panier, photos, plafond de crédit RG6)
     7. Remboursements (contrôle du reste dû RG8)
     8. Approvisionnements (lignes dynamiques, total, alerte RG2)
     9. Ajustement de stock (aperçu de l'écart, RG4)
    10. Petites interactions (fermeture des panneaux d'annulation)
   ========================================================================== */
(function () {
  'use strict';

  /* ======================================================================
     1. Utilitaires
     ====================================================================== */
  const $ = (sel, root = document) => (root ? root.querySelector(sel) : null);
  const $$ = (sel, root = document) => (root ? Array.from(root.querySelectorAll(sel)) : []);

  /** Nombre entier formaté à la française : 12500 → « 12 500 ». */
  const fmt = (n) => Math.round(Number(n) || 0).toLocaleString('fr-FR').replace(/[\u202f\u00a0]/g, ' ');

  /** Extrait un entier d'une chaîne (« 12 500 FCFA » → 12500). */
  const digits = (str) => parseInt(String(str == null ? '' : str).replace(/[^\d]/g, ''), 10) || 0;

  /** Échappe une chaîne destinée à être injectée dans du HTML. */
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));

  /** Icône du sprite SVG : icon('plus') → <svg class="icon"><use href="#i-plus"/></svg>. */
  const icon = (name, cls) => '<svg class="icon' + (cls ? ' ' + cls : '') + '" aria-hidden="true"><use href="#i-' + esc(name) + '"></use></svg>';

  /** Message éphémère en bas de l'écran (#appToast). */
  let toastTimer = null;
  function showToast(message, type) {
    const el = $('#appToast');
    if (!el) return;
    const ico = type === 'error' ? 'alert' : (type === 'success' ? 'circle-check' : 'info');
    el.innerHTML = icon(ico) + '<span>' + esc(message) + '</span>';
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 3600);
  }

  /* ======================================================================
     2. Navigation mobile, messages flash, mot de passe, comptes de démo
     ====================================================================== */
  function initNavigation() {
    const sidebar = $('#sidebar');
    const overlay = $('#navOverlay');
    const toggle = $('#navToggle');
    if (!sidebar || !toggle) return;

    const setOpen = (open) => {
      sidebar.classList.toggle('open', open);
      if (overlay) {
        overlay.hidden = !open;
        overlay.classList.toggle('open', open);
      }
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
      document.body.style.overflow = open ? 'hidden' : '';
    };

    toggle.addEventListener('click', () => setOpen(!sidebar.classList.contains('open')));
    if (overlay) overlay.addEventListener('click', () => setOpen(false));
    sidebar.addEventListener('click', (e) => {
      if (e.target.closest('a')) setOpen(false);
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && sidebar.classList.contains('open')) setOpen(false);
    });
    window.addEventListener('resize', () => {
      if (window.innerWidth > 1080 && sidebar.classList.contains('open')) setOpen(false);
    });
  }

  function initFlash() {
    const dismiss = (item) => {
      if (!item || item.dataset.closing === '1') return;
      item.dataset.closing = '1';
      item.classList.add('flash-out');
      setTimeout(() => {
        const stack = item.parentElement;
        item.remove();
        if (stack && stack.classList.contains('flash-stack') && !stack.children.length) stack.remove();
      }, 320);
    };
    $$('[data-flash]').forEach((item) => {
      const btn = $('[data-flash-close]', item);
      if (btn) btn.addEventListener('click', () => dismiss(item));
      setTimeout(() => dismiss(item), 7000);
    });
  }

  function initPasswordToggle() {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-toggle-password]');
      if (!btn) return;
      const input = $(btn.dataset.togglePassword);
      if (!input) return;
      const visible = input.type === 'text';
      input.type = visible ? 'password' : 'text';
      btn.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
      btn.style.color = visible ? '' : 'var(--brand-600)';
      input.focus();
    });
  }

  function initDemoAccounts() {
    $$('[data-demo-login]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = $('#loginId');
        const pass = $('#loginPass');
        if (!id || !pass) return;
        id.value = btn.dataset.demoLogin || '';
        pass.value = btn.dataset.demoPass || '';
        $$('.demo-acc').forEach((b) => b.classList.toggle('on', b === btn));
        const submit = btn.closest('form') ? btn.closest('form').querySelector('button[type="submit"]') : null;
        if (submit) submit.focus();
      });
    });
  }

  /* ======================================================================
     3. Confirmation avant une action sensible (data-confirm sur <form>)
     ====================================================================== */
  function initConfirm() {
    document.addEventListener('submit', (e) => {
      const form = e.target.closest ? e.target.closest('form[data-confirm]') : null;
      if (!form) return;
      if (!window.confirm(form.dataset.confirm || 'Confirmer cette action ?')) {
        e.preventDefault();
        e.stopPropagation();
      }
    }, true); // capture : s'exécute avant les autres écouteurs de soumission
  }

  /* ======================================================================
     4. Champs montants (.fcfa-input) et marge produit (RG2)
     ====================================================================== */
  function formatFcfa(input) {
    const raw = input.value;
    const d = raw.replace(/[^\d]/g, '');
    if (d === '') {
      if (raw !== '') input.value = '';
      return;
    }
    const formatted = fmt(parseInt(d, 10));
    if (raw !== formatted) input.value = formatted;
  }

  function initFcfaInputs() {
    $$('.fcfa-input').forEach((input) => {
      if (input.value !== '') formatFcfa(input);
      // Un champ déjà formaté (« 1 500 ») reste lisible lors de la saisie
      input.addEventListener('focus', () => {
        const v = digits(input.value);
        if (v === 0 && /^\D*$/.test(input.value)) input.value = '';
      });
    });
    document.addEventListener('input', (e) => {
      const input = e.target.closest ? e.target.closest('.fcfa-input') : null;
      if (input) formatFcfa(input);
    });
    // Champs de quantité numériques simples (approvisionnements)
    document.addEventListener('input', (e) => {
      const q = e.target.closest ? e.target.closest('[data-appro-qte]') : null;
      if (q) {
        const d = q.value.replace(/[^\d]/g, '');
        if (q.value !== d) q.value = d;
      }
    });
  }

  function initMargeProduit() {
    const pa = $('#prix_achat');
    const pv = $('#prix_vente');
    const hint = $('#margeHint');
    if (!pa || !pv || !hint) return;

    const update = () => {
      const a = digits(pa.value);
      const v = digits(pv.value);
      if (a === 0 && v === 0) {
        hint.innerHTML = icon('percent') + ' Marge : — (doit rester ≥ 0 — RG2).';
        return;
      }
      const marge = v - a;
      if (marge < 0) {
        hint.innerHTML = icon('alert') + ' <span style="color:var(--red-ink);font-weight:700">Marge négative (' + fmt(marge) + ' FCFA) : le prix de vente doit être supérieur ou égal au prix d\'achat (RG2).</span>';
      } else {
        const pct = a > 0 ? ' (' + Math.round((marge / a) * 100) + ' %)' : '';
        hint.innerHTML = icon('percent') + ' Marge : <b>' + fmt(marge) + ' FCFA</b>' + pct + ' — RG2 respectée.';
      }
    };
    pa.addEventListener('input', update);
    pv.addEventListener('input', update);
    update();
  }

  /* ======================================================================
     5. Graphiques SVG (aucune librairie externe)
     ====================================================================== */

  /** Courbe lissée (splines de Catmull-Rom converties en courbes de Bézier). */
  function smoothPath(pts) {
    let d = 'M' + pts[0][0].toFixed(1) + ',' + pts[0][1].toFixed(1);
    for (let i = 0; i < pts.length - 1; i++) {
      const p0 = pts[i - 1] || pts[i];
      const p1 = pts[i];
      const p2 = pts[i + 1];
      const p3 = pts[i + 2] || p2;
      const c1x = p1[0] + (p2[0] - p0[0]) / 6;
      const c1y = p1[1] + (p2[1] - p0[1]) / 6;
      const c2x = p2[0] - (p3[0] - p1[0]) / 6;
      const c2y = p2[1] - (p3[1] - p1[1]) / 6;
      d += ' C' + c1x.toFixed(1) + ',' + c1y.toFixed(1) + ' ' + c2x.toFixed(1) + ',' + c2y.toFixed(1) + ' ' + p2[0].toFixed(1) + ',' + p2[1].toFixed(1);
    }
    return d;
  }

  /** Borne supérieure « propre » pour l'axe Y (1, 2, 2,5, 5 × 10^n). */
  function niceMax(v) {
    if (!(v > 0)) return 100000;
    const mag = Math.pow(10, Math.floor(Math.log10(v)));
    const norm = v / mag;
    const step = norm <= 1 ? 1 : (norm <= 2 ? 2 : (norm <= 2.5 ? 2.5 : (norm <= 5 ? 5 : 10)));
    return step * mag;
  }

  /** Format court pour l'axe Y : 150000 → « 150 k », 2000000 → « 2 M ». */
  function court(n) {
    if (n >= 1000000) return String(Math.round((n / 100000) * 10) / 10).replace('.', ',') + ' M';
    if (n >= 1000) return String(Math.round((n / 100) * 10) / 10).replace('.', ',') + ' k';
    return String(Math.round(n));
  }

  function readJson(id) {
    const el = document.getElementById(id);
    if (!el) return null;
    try { return JSON.parse(el.textContent || 'null'); } catch (e) { return null; }
  }

  /** Courbe du chiffre d'affaires sur 7 jours (#chartRevenue + #dataSerie7). */
  function drawRevenueChart() {
    const svg = $('#chartRevenue');
    const data = readJson('dataSerie7');
    if (!svg || !Array.isArray(data) || !data.length) return;

    const W = 720, H = 200, left = 56, right = W - 20, top = 16, bottom = 146;
    const n = data.length;
    const max = niceMax(Math.max.apply(null, data.map((d) => Number(d.v) || 0)));
    const x = (i) => (n === 1 ? (left + right) / 2 : left + (i * (right - left)) / (n - 1));
    const y = (v) => bottom - (Math.max(0, Number(v) || 0) / max) * (bottom - top);
    const pts = data.map((d, i) => [x(i), y(d.v)]);

    let html = '<defs><linearGradient id="revGrad" x1="0" y1="0" x2="0" y2="1">' +
      '<stop offset="0%" stop-color="#2078CF" stop-opacity=".30"/>' +
      '<stop offset="100%" stop-color="#2078CF" stop-opacity="0"/>' +
      '</linearGradient></defs>';

    // Grille + graduations de l'axe Y (5 lignes)
    [0, 0.25, 0.5, 0.75, 1].forEach((k) => {
      const v = max * k;
      const yy = y(v);
      html += '<line x1="' + left + '" y1="' + yy.toFixed(1) + '" x2="' + right + '" y2="' + yy.toFixed(1) + '" stroke="#E9F0FA" stroke-width="1" stroke-dasharray="' + (k === 0 ? '0' : '4 5') + '"/>';
      html += '<text x="' + (left - 10) + '" y="' + (yy + 3.5).toFixed(1) + '" text-anchor="end" font-family="Plus Jakarta Sans, sans-serif" font-size="10" font-weight="600" fill="#8D96AD">' + (k === 0 ? '0' : esc(court(v))) + '</text>';
    });

    // Aire + courbe
    const line = smoothPath(pts);
    const area = line + ' L' + pts[n - 1][0].toFixed(1) + ',' + bottom + ' L' + pts[0][0].toFixed(1) + ',' + bottom + ' Z';
    html += '<path d="' + area + '" fill="url(#revGrad)"/>';
    html += '<path d="' + line + '" fill="none" stroke="#0E4EB2" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>';

    // Repère vertical du jour
    const last = pts[n - 1];
    html += '<line x1="' + last[0].toFixed(1) + '" y1="' + top + '" x2="' + last[0].toFixed(1) + '" y2="' + bottom + '" stroke="#B9D5F6" stroke-width="1.5" stroke-dasharray="4 4"/>';

    // Points + libellés des jours
    pts.forEach((p, i) => {
      const isToday = !!data[i].today;
      html += '<circle cx="' + p[0].toFixed(1) + '" cy="' + p[1].toFixed(1) + '" r="' + (isToday ? 6 : 4) + '" fill="#fff" stroke="' + (isToday ? '#0E4EB2' : '#345BB5') + '" stroke-width="' + (isToday ? 3 : 2) + '"/>';
      html += '<text x="' + ((isToday ? p[0] + 10 : p[0])).toFixed(1) + '" y="182" text-anchor="' + (isToday ? 'end' : 'middle') + '" font-family="Plus Jakarta Sans, sans-serif" font-size="10.5" font-weight="' + (isToday ? '800' : '600') + '" fill="' + (isToday ? '#0E4EB2' : '#7D8AA6') + '">' + esc(data[i].label || '') + '</text>';
    });

    // Infobulle du dernier point (aujourd'hui)
    const lastD = data[n - 1];
    const tipW = 146, tipH = 44;
    let tipX = last[0] - tipW - 12;
    if (tipX < left + 2) tipX = last[0] + 12;
    if (tipX + tipW > W - 2) tipX = W - 2 - tipW;
    let tipY = last[1] - tipH - 14;
    if (tipY < 2) tipY = last[1] + 14;
    if (tipY + tipH > H - 2) tipY = H - 2 - tipH;
    html += '<g>' +
      '<rect x="' + tipX.toFixed(1) + '" y="' + tipY.toFixed(1) + '" width="' + tipW + '" height="' + tipH + '" rx="11" fill="#04267A"/>' +
      '<text x="' + (tipX + 12).toFixed(1) + '" y="' + (tipY + 17).toFixed(1) + '" font-family="Plus Jakarta Sans, sans-serif" font-size="9.5" font-weight="700" fill="#B9D5F6" letter-spacing=".3">' + esc(lastD.today ? 'Aujourd’hui · en cours' : (lastD.label || '')) + '</text>' +
      '<text x="' + (tipX + 12).toFixed(1) + '" y="' + (tipY + 34).toFixed(1) + '" font-family="Sora, sans-serif" font-size="13" font-weight="700" fill="#FFFFFF">' + esc(fmt(lastD.v) + ' FCFA') + '</text>' +
      '</g>';

    svg.innerHTML = html;
  }

  /** Donut SVG : segments [{v, color}] dans un viewBox 0 0 160 160. */
  function drawDonut(svg, segments, opts) {
    if (!svg || !Array.isArray(segments)) return;
    opts = opts || {};
    const r = opts.r || 62, stroke = opts.stroke || 18, gap = opts.gap || 10;
    const C = 2 * Math.PI * r;
    const clean = segments.map((s) => ({ v: Math.max(0, Number(s.v) || 0), color: s.color || '#64748B' }));
    const total = clean.reduce((sum, s) => sum + s.v, 0);
    let html = '<circle cx="80" cy="80" r="' + r + '" fill="none" stroke="#EEF2F8" stroke-width="' + stroke + '"/>';
    if (total > 0) {
      let offset = 0;
      clean.forEach((s) => {
        if (s.v <= 0) return;
        const len = (s.v / total) * C;
        const dash = Math.max(len - gap, 1);
        html += '<circle cx="80" cy="80" r="' + r + '" fill="none" stroke="' + esc(s.color) + '" stroke-width="' + stroke + '" stroke-linecap="round" stroke-dasharray="' + dash.toFixed(2) + ' ' + (C - dash).toFixed(2) + '" stroke-dashoffset="' + (-offset).toFixed(2) + '" transform="rotate(-90 80 80)"><title>' + esc(fmt(s.v) + ' FCFA') + '</title></circle>';
        offset += len;
      });
    }
    svg.innerHTML = html;
  }

  function initCharts() {
    drawRevenueChart();
    const modesJour = readJson('dataModesJour');
    if (modesJour) drawDonut($('#chartModes'), modesJour, { gap: 9 });
    const modesRapport = readJson('dataReportModes');
    if (modesRapport) drawDonut($('#chartReportModes'), modesRapport, { gap: 9 });
  }

  /* ======================================================================
     6. Caisse / point de vente (POS)
     ====================================================================== */
  function initPos() {
    const form = $('#posForm');
    const grid = $('#productGrid');
    const cartItemsEl = $('#cartItems');
    if (!form || !grid || !cartItemsEl) return;

    /* --- Données --- */
    const products = {};
    $$('.prod-card', grid).forEach((card) => {
      products[card.dataset.id] = {
        id: card.dataset.id,
        name: card.dataset.name || '',
        price: parseInt(card.dataset.price, 10) || 0,
        stock: parseInt(card.dataset.stock, 10) || 0,
        code: card.dataset.code || '',
        cat: card.dataset.cat || '',
        unit: card.dataset.unit || '',
        img: card.dataset.img || ''
      };
    });
    const clients = readJson('dataClients') || {};

    /* --- Éléments --- */
    const searchInput = $('#posSearch');
    const noResult = $('#posNoResult');
    const countEl = $('#cartCount');
    const sumArticles = $('#sumArticles');
    const sumSubtotal = $('#sumSubtotal');
    const cartTotalEl = $('#cartTotal');
    const cartTotalBtn = $('#cartTotalBtn');
    const cartClear = $('#cartClear');
    const creditBox = $('#creditBox');
    const creditClient = $('#creditClient');
    const creditAvatar = $('#creditAvatar');
    const creditPhone = $('#creditPhone');
    const creditType = $('#creditType');
    const creditMeter = $('#creditMeter');
    const creditDette = $('#creditDette');
    const creditDispo = $('#creditDispo');
    const creditMeterBar = $('#creditMeterBar');
    const creditWarn = $('#creditWarn');
    const creditOk = $('#creditOk');
    const acompteGrid = $('#acompteGrid');
    const acompteInput = $('#acompteInput');
    const resteCredit = $('#resteCredit');
    const checkoutBtn = $('#checkoutBtn');
    const posMode = $('#posMode');
    const posItems = $('#posItems');
    const emptyHtml = cartItemsEl.innerHTML;

    /* --- État --- */
    let cart = [];               // [{ id, qty }]
    let payMode = 'especes';     // especes | mobile | credit

    const cartTotal = () => cart.reduce((sum, l) => sum + (products[l.id] ? products[l.id].price * l.qty : 0), 0);
    const getClient = () => (creditClient && creditClient.value && clients[creditClient.value]) ? clients[creditClient.value] : null;
    const acompteValue = () => {
      const total = cartTotal();
      return payMode === 'credit' ? Math.min(digits(acompteInput ? acompteInput.value : 0), total) : 0;
    };

    /** Contrôle du plafond de crédit (RG5 / RG6) — miroir côté client du contrôle serveur. */
    function creditState() {
      if (payMode !== 'credit') return { ok: true, client: null, dispo: 0, reste: 0 };
      const c = getClient();
      const total = cartTotal();
      const reste = total - acompteValue();
      if (!c) {
        return { ok: false, client: null, dispo: 0, reste, reason: 'Choisissez un client : une vente à crédit est obligatoirement rattachée à un client (RG5).' };
      }
      const dispo = Math.max(0, c.plafond - c.dette);
      if (reste > 0 && c.plafond <= 0) {
        return { ok: false, client: c, dispo, reste, reason: 'Ce client n\'a pas de plafond de crédit autorisé. Renseignez sa fiche client ou encaissez la vente au comptant.' };
      }
      if (reste > dispo) {
        return { ok: false, client: c, dispo, reste, reason: 'Plafond de crédit dépassé (RG6) : reste à crédit ' + fmt(reste) + ' FCFA pour un disponible de ' + fmt(dispo) + ' FCFA. Augmentez l\'acompte ou changez de mode de règlement.' };
      }
      return { ok: true, client: c, dispo, reste };
    }

    /** Met à jour totaux, panneau crédit et état du bouton de validation. */
    function renderTotals() {
      const total = cartTotal();
      const count = cart.reduce((s, l) => s + l.qty, 0);
      if (countEl) countEl.textContent = String(count);
      if (sumArticles) sumArticles.textContent = String(count);
      if (sumSubtotal) sumSubtotal.textContent = fmt(total) + ' FCFA';
      if (cartTotalEl) cartTotalEl.innerHTML = fmt(total) + ' <small>FCFA</small>';
      if (cartTotalBtn) cartTotalBtn.textContent = fmt(total) + ' FCFA';

      // Pastille sur les produits déjà présents dans le panier
      $$('.prod-card', grid).forEach((card) => {
        card.classList.toggle('added', cart.some((l) => l.id === card.dataset.id));
      });

      const isCredit = payMode === 'credit';
      if (creditBox) creditBox.classList.toggle('show', isCredit);
      if (acompteGrid) acompteGrid.hidden = !isCredit;
      const acompte = acompteValue();
      if (resteCredit) resteCredit.textContent = fmt(Math.max(0, total - acompte));

      // Fiche client du panneau crédit
      const c = getClient();
      if (creditAvatar) {
        creditAvatar.textContent = c ? c.initiales : '?';
        creditAvatar.className = 'avatar ' + (c ? c.avatar : 'c1');
      }
      if (creditPhone) {
        creditPhone.textContent = c
          ? ((c.telephone ? c.telephone : 'Téléphone non renseigné') + (c.quartier ? ' · ' + c.quartier : ''))
          : 'Sélectionnez un client pour vérifier son plafond de crédit (RG6).';
      }
      if (creditMeter) creditMeter.hidden = !c;
      if (c) {
        if (creditDette) creditDette.textContent = fmt(c.dette) + ' / ' + fmt(c.plafond) + ' FCFA';
        if (creditDispo) creditDispo.textContent = fmt(Math.max(0, c.plafond - c.dette)) + ' FCFA';
        if (creditMeterBar) {
          creditMeterBar.style.width = (c.plafond > 0 ? Math.min(100, Math.round((c.dette / c.plafond) * 100)) : 100) + '%';
        }
      }

      const state = creditState();
      if (creditWarn) {
        creditWarn.hidden = !(isCredit && !state.ok);
        creditWarn.textContent = isCredit && !state.ok ? state.reason : '';
      }
      if (creditOk) {
        creditOk.hidden = !(isCredit && state.ok && !!c);
        creditOk.textContent = (isCredit && state.ok && c)
          ? 'Crédit autorisé : reste ' + fmt(state.reste) + ' FCFA · disponible restant après la vente : ' + fmt(Math.max(0, state.dispo - state.reste)) + ' FCFA.'
          : '';
      }
      if (creditType) {
        creditType.textContent = (isCredit && c) ? ('Crédit · ' + fmt(c.plafond)) : 'Crédit';
      }

      if (checkoutBtn) checkoutBtn.disabled = cart.length === 0 || !state.ok;
    }

    /** (Re)construit la liste du panier puis met à jour les totaux. */
    function renderCart() {
      if (!cart.length) {
        cartItemsEl.innerHTML = emptyHtml;
      } else {
        cartItemsEl.innerHTML = cart.map((line) => {
          const p = products[line.id];
          if (!p) return '';
          const thumb = p.img
            ? '<img src="' + esc(p.img) + '" alt="' + esc(p.name) + '">'
            : '<span class="prod-thumb-fallback">' + esc(p.name.trim().charAt(0).toUpperCase() || 'P') + '</span>';
          const maxed = line.qty >= p.stock;
          return '<div class="cart-item" data-id="' + esc(p.id) + '">' +
            '<span class="ci-thumb">' + thumb + '</span>' +
            '<div class="ci-info">' +
              '<b title="' + esc(p.name) + '">' + esc(p.name) + '</b>' +
              '<span>' + fmt(p.price) + ' FCFA / ' + esc(p.unit || 'unité') + ' · stock ' + p.stock + '</span>' +
            '</div>' +
            '<div class="ci-side">' +
              '<div class="ci-total">' + fmt(p.price * line.qty) + ' FCFA</div>' +
              '<div style="display:flex;align-items:center;gap:6px">' +
                '<div class="qty">' +
                  '<button type="button" data-act="dec" aria-label="Diminuer la quantité">−</button>' +
                  '<b>' + line.qty + '</b>' +
                  '<button type="button" data-act="inc" aria-label="Augmenter la quantité"' + (maxed ? ' disabled' : '') + '>+</button>' +
                '</div>' +
                '<button type="button" class="ci-remove" data-act="remove" aria-label="Retirer du panier" title="Retirer du panier">' + icon('x') + '</button>' +
              '</div>' +
            '</div>' +
          '</div>';
        }).join('');
      }
      renderTotals();
    }

    /** Ajoute un produit au panier (quantité bornée au stock — RG3). */
    function addToCart(id) {
      const p = products[id];
      if (!p) return;
      if (p.stock <= 0) {
        showToast('Rupture de stock pour « ' + p.name + ' ».', 'error');
        return;
      }
      const line = cart.find((l) => l.id === id);
      if (line) {
        if (line.qty >= p.stock) {
          showToast('Stock maximum atteint pour « ' + p.name + ' » (' + p.stock + ' ' + (p.unit || 'unité') + ' disponible' + (p.stock > 1 ? 's' : '') + ').', 'error');
          return;
        }
        line.qty += 1;
      } else {
        cart.push({ id: id, qty: 1 });
      }
      renderCart();
    }

    /* --- Filtres catégories + recherche --- */
    function filterProducts() {
      const active = $('#posCats .pill.on');
      const cat = active ? active.dataset.filter : 'Tous';
      const q = (searchInput ? searchInput.value : '').toLowerCase().trim();
      let visibles = 0;
      let total = 0;
      $$('.prod-card', grid).forEach((card) => {
        total += 1;
        const okCat = cat === 'Tous' || card.dataset.cat === cat;
        const hay = ((card.dataset.name || '') + ' ' + (card.dataset.code || '') + ' ' + (card.dataset.cat || '')).toLowerCase();
        const okSearch = !q || hay.indexOf(q) !== -1;
        const show = okCat && okSearch;
        card.style.display = show ? '' : 'none';
        if (show) visibles += 1;
      });
      if (noResult) noResult.hidden = !(total > 0 && visibles === 0);
    }

    const posCats = $('#posCats');
    if (posCats) {
      posCats.addEventListener('click', (e) => {
        const pill = e.target.closest('.pill');
        if (!pill) return;
        $$('.pill', posCats).forEach((p) => p.classList.toggle('on', p === pill));
        filterProducts();
      });
    }
    if (searchInput) searchInput.addEventListener('input', filterProducts);

    /* --- Scan / code-barres : Entrée dans la recherche --- */
    function scanCurrent() {
      if (!searchInput) return;
      const q = searchInput.value.trim();
      if (!q) {
        // champ vide : on rend le focus au premier produit visible
        const first = $('.prod-card', grid);
        if (first) first.focus();
        return;
      }
      const ql = q.toLowerCase();
      const all = Object.keys(products).map((k) => products[k]);
      let match = all.find((p) => p.code.toLowerCase() === ql);
      if (!match) match = all.find((p) => p.name.toLowerCase() === ql);
      if (!match) {
        filterProducts();
        const visible = $$('.prod-card', grid).filter((c) => c.style.display !== 'none');
        if (visible.length === 1) match = products[visible[0].dataset.id];
      }
      if (match) {
        searchInput.value = '';
        filterProducts();
        addToCart(match.id);
        if (checkoutBtn) checkoutBtn.focus();
      } else {
        showToast('Aucun produit trouvé pour « ' + q + ' ». Vérifiez le code-barres ou le nom.', 'error');
      }
    }
    if (searchInput) {
      searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault(); // évite la soumission du formulaire de vente
          scanCurrent();
        }
      });
    }
    const scanBtn = $('#posScanBtn');
    if (scanBtn) {
      scanBtn.addEventListener('click', () => {
        if (searchInput && searchInput.value.trim() !== '') {
          scanCurrent();
        } else if (searchInput) {
          searchInput.focus();
          searchInput.select();
          showToast('Saisissez ou scannez un code-barres puis appuyez sur Entrée.');
        }
      });
    }

    /* --- Grille produits : clic et clavier --- */
    grid.addEventListener('click', (e) => {
      const card = e.target.closest('.prod-card');
      if (card) addToCart(card.dataset.id);
    });
    grid.addEventListener('keydown', (e) => {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      const card = e.target.closest('.prod-card');
      if (!card) return;
      e.preventDefault();
      addToCart(card.dataset.id);
    });

    /* --- Panier : quantités et retrait --- */
    cartItemsEl.addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-act]');
      if (!btn) return;
      const item = btn.closest('.cart-item');
      if (!item) return;
      const id = item.dataset.id;
      const line = cart.find((l) => l.id === id);
      const p = products[id];
      if (!line || !p) return;
      const act = btn.dataset.act;
      if (act === 'inc') {
        if (line.qty >= p.stock) {
          showToast('Stock maximum atteint pour « ' + p.name + ' ».', 'error');
          return;
        }
        line.qty += 1;
      } else if (act === 'dec') {
        line.qty -= 1;
        if (line.qty <= 0) cart = cart.filter((l) => l.id !== id);
      } else if (act === 'remove') {
        cart = cart.filter((l) => l.id !== id);
      }
      renderCart();
    });

    if (cartClear) {
      cartClear.addEventListener('click', () => {
        if (!cart.length) return;
        cart = [];
        if (acompteInput) acompteInput.value = '0';
        renderCart();
      });
    }

    /* --- Modes de règlement --- */
    const payModes = $('#payModes');
    if (payModes) {
      payModes.addEventListener('click', (e) => {
        const btn = e.target.closest('.pay-mode');
        if (!btn) return;
        payMode = btn.dataset.mode || 'especes';
        $$('.pay-mode', payModes).forEach((b) => b.classList.toggle('on', b === btn));
        if (payMode !== 'credit') {
          // pas de remise à zéro de l'acompte : l'utilisateur peut basculer entre les modes
          renderTotals();
        } else {
          renderTotals();
        }
      });
    }

    /* --- Acompte (vente à crédit) --- */
    if (acompteInput) {
      acompteInput.addEventListener('input', () => {
        const d = acompteInput.value.replace(/[^\d]/g, '');
        if (acompteInput.value !== d) acompteInput.value = d;
        renderTotals();
      });
      acompteInput.addEventListener('blur', () => {
        const total = cartTotal();
        const v = Math.min(digits(acompteInput.value), total);
        acompteInput.value = v > 0 ? fmt(v) : '0';
        renderTotals();
      });
      acompteInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') e.preventDefault();
      });
    }
    if (creditClient) creditClient.addEventListener('change', renderTotals);

    /* --- Validation de la vente --- */
    form.addEventListener('submit', (e) => {
      if (!cart.length) {
        e.preventDefault();
        showToast('Le panier est vide : ajoutez au moins un produit.', 'error');
        return;
      }
      const state = creditState();
      if (!state.ok) {
        e.preventDefault();
        showToast(state.reason, 'error');
        return;
      }
      const total = cartTotal();
      const acompte = payMode === 'credit' ? Math.min(digits(acompteInput ? acompteInput.value : 0), total) : 0;
      if (acompteInput) acompteInput.value = String(acompte);
      if (posMode) posMode.value = payMode;
      if (posItems) posItems.value = JSON.stringify(cart.map((l) => ({ produit_id: Number(l.id), quantite: l.qty })));
      // Anti double-clic : le bouton est réactivé si la page est restaurée (bfcache)
      if (checkoutBtn) checkoutBtn.disabled = true;
    });

    // Restauration depuis le cache d'historique (bouton Retour) : on réactive la caisse
    window.addEventListener('pageshow', (e) => {
      if (e.persisted) {
        cart = [];
        if (acompteInput) acompteInput.value = '0';
        renderCart();
      }
    });

    renderCart();
  }

  /* ======================================================================
     7. Remboursement : contrôle du reste dû (RG8) et aperçu du nouveau solde
     ====================================================================== */
  function initRemboursement() {
    const form = $('#rembForm');
    if (!form) return;
    const max = digits(form.dataset.max);
    const input = $('#rembMontant');
    const modeHidden = $('#rembMode');
    const modes = $('#rembModes');
    const prevMontant = $('#rembPrevMontant');
    const prevReste = $('#rembPrevReste');
    const soldeHint = $('#rembSoldeHint');
    const submit = $('#rembSubmit');

    const render = () => {
      const v = digits(input ? input.value : 0);
      const reste = max - v;
      if (prevMontant) prevMontant.textContent = fmt(v) + ' FCFA';
      if (prevReste) prevReste.textContent = reste >= 0 ? fmt(reste) + ' FCFA' : '—';
      const solde = v > 0 && v === max;
      if (soldeHint) soldeHint.hidden = !solde;
      const invalid = v <= 0 || v > max;
      if (submit) submit.disabled = invalid;
      if (input) {
        input.setAttribute('aria-invalid', v > max ? 'true' : 'false');
        input.style.borderColor = v > max ? 'var(--red-ink)' : '';
      }
    };

    $$('[data-remb-fill]', form).forEach((btn) => {
      btn.addEventListener('click', () => {
        const v = Math.min(digits(btn.dataset.rembFill), max);
        if (input) {
          input.value = fmt(v);
          input.focus();
        }
        render();
      });
    });

    if (modes) {
      modes.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-remb-mode]');
        if (!btn) return;
        $$('[data-remb-mode]', modes).forEach((b) => b.classList.toggle('on', b === btn));
        if (modeHidden) modeHidden.value = btn.dataset.rembMode || 'especes';
      });
    }

    if (input) {
      input.addEventListener('focus', () => {
        if (digits(input.value) === 0) input.value = '';
        render();
      });
      input.addEventListener('input', () => {
        const d = input.value.replace(/[^\d]/g, '');
        if (input.value !== d) input.value = d;
        render();
      });
      input.addEventListener('blur', () => {
        const v = digits(input.value);
        input.value = v > 0 ? fmt(v) : '';
        render();
      });
      input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') e.preventDefault();
      });
    }

    form.addEventListener('submit', (e) => {
      const v = digits(input ? input.value : 0);
      if (v <= 0) {
        e.preventDefault();
        showToast('Saisissez un montant de remboursement strictement positif (RG1).', 'error');
        return;
      }
      if (v > max) {
        e.preventDefault();
        showToast('Remboursement refusé : le montant dépasse le reste dû de ' + fmt(max) + ' FCFA (RG8).', 'error');
        return;
      }
      if (input) input.value = String(v); // valeur brute pour le serveur
      if (submit) submit.disabled = true;
    });

    window.addEventListener('pageshow', (e) => {
      if (e.persisted) render();
    });

    render();
  }

  /* ======================================================================
     8. Approvisionnements : lignes dynamiques, sous-totaux, total, RG2
     ====================================================================== */
  function initApprovisionnement() {
    const form = $('[data-appro-form]');
    if (!form) return;
    const body = $('#approBody', form) || $('#approBody');
    const tpl = $('#approLineTpl');
    const countEl = $('#approCount');
    const totalEl = $('#approTotal');
    if (!body || !tpl) return;

    const lines = () => $$('[data-appro-line]', body);

    /** Recalcule une ligne (sous-total + informations produit) et retourne son sous-total. */
    const updateLine = (line) => {
      const sel = $('[data-appro-produit]', line);
      const info = $('[data-appro-info]', line);
      const qteEl = $('[data-appro-qte]', line);
      const puEl = $('[data-appro-pu]', line);
      const subEl = $('[data-appro-subtotal]', line);
      if (!sel || !qteEl || !puEl) return 0;

      const opt = sel.value ? sel.options[sel.selectedIndex] : null;
      const pv = opt ? digits(opt.dataset.pv) : 0;
      const stock = opt ? digits(opt.dataset.stock) : 0;
      const unite = opt ? (opt.dataset.unite || '') : '';
      const qte = digits(qteEl.value);
      const pu = digits(puEl.value);
      const sub = qte * pu;

      if (subEl) subEl.textContent = fmt(sub) + ' FCFA';

      if (info) {
        if (!opt) {
          info.innerHTML = '';
          puEl.removeAttribute('aria-invalid');
        } else {
          let html = 'Stock actuel : <b>' + fmt(stock) + ' ' + esc(unite) + '</b> · Prix de vente actuel : <b>' + fmt(pv) + ' FCFA</b>';
          if (pu > 0 && pv > 0 && pu > pv) {
            html += '<br><span style="color:var(--red-ink);font-weight:700">' + icon('alert') + ' Prix d\'achat supérieur au prix de vente actuel : l\'approvisionnement sera refusé (RG2).</span>';
            puEl.setAttribute('aria-invalid', 'true');
          } else {
            puEl.removeAttribute('aria-invalid');
          }
          info.innerHTML = html;
        }
      }
      return sub;
    };

    const updateAll = () => {
      let total = 0;
      lines().forEach((line) => { total += updateLine(line); });
      if (totalEl) totalEl.textContent = fmt(total) + ' FCFA';
      if (countEl) {
        const n = lines().length;
        countEl.textContent = n + ' ligne' + (n > 1 ? 's' : '');
      }
    };

    const addLine = () => {
      const line = tpl.content.firstElementChild.cloneNode(true);
      body.appendChild(line);
      updateAll();
      const sel = $('[data-appro-produit]', line);
      if (sel) sel.focus();
    };

    const resetLine = (line) => {
      const sel = $('[data-appro-produit]', line);
      const qte = $('[data-appro-qte]', line);
      const pu = $('[data-appro-pu]', line);
      if (sel) sel.value = '';
      if (qte) qte.value = '1';
      if (pu) pu.value = '';
    };

    form.addEventListener('click', (e) => {
      if (e.target.closest('[data-appro-add]')) {
        e.preventDefault();
        addLine();
        return;
      }
      const rm = e.target.closest('[data-appro-remove]');
      if (!rm) return;
      e.preventDefault();
      const line = rm.closest('[data-appro-line]');
      if (!line) return;
      if (lines().length <= 1) {
        resetLine(line); // on conserve toujours au moins une ligne
        updateAll();
      } else {
        line.remove();
        updateAll();
      }
    });

    form.addEventListener('change', (e) => {
      const t = e.target;
      if (!t.matches || !t.matches('[data-appro-produit]')) return;
      const line = t.closest('[data-appro-line]');
      if (!line) return;
      const opt = t.value ? t.options[t.selectedIndex] : null;
      const puEl = $('[data-appro-pu]', line);
      if (puEl) {
        const pa = opt ? digits(opt.dataset.pa) : 0;
        // Pré-remplit le prix d'achat avec le prix d'achat actuel du produit
        puEl.value = (opt && pa > 0) ? fmt(pa) : '';
      }
      updateAll();
    });

    form.addEventListener('input', (e) => {
      const t = e.target;
      if (!t.matches) return;
      if (t.matches('[data-appro-produit]')) {
        updateAll();
      } else if (t.matches('[data-appro-qte]') || t.matches('[data-appro-pu]')) {
        const line = t.closest('[data-appro-line]');
        if (!line) return;
        // Sous-total de la ligne immédiat, puis total général
        let total = 0;
        lines().forEach((l) => { total += (l === line ? updateLine(l) : (digits($('[data-appro-qte]', l).value) * digits($('[data-appro-pu]', l).value))); });
        if (totalEl) totalEl.textContent = fmt(total) + ' FCFA';
      }
    });

    form.addEventListener('submit', (e) => {
      const fournisseur = $('#fournisseur_id', form);
      if (fournisseur && !fournisseur.value) {
        e.preventDefault();
        showToast('Choisissez un fournisseur pour cet approvisionnement.', 'error');
        fournisseur.focus();
        return;
      }
      let motif = '';
      lines().some((l) => {
        const sel = $('[data-appro-produit]', l);
        const qteEl = $('[data-appro-qte]', l);
        const puEl = $('[data-appro-pu]', l);
        const opt = sel && sel.value ? sel.options[sel.selectedIndex] : null;
        const qte = digits(qteEl ? qteEl.value : 0);
        const pu = digits(puEl ? puEl.value : 0);
        const pv = opt ? digits(opt.dataset.pv) : 0;
        if (!opt) { motif = 'Sélectionnez un produit sur chaque ligne.'; return true; }
        if (qte <= 0) { motif = 'La quantité de « ' + (opt.textContent || 'produit').split(' (')[0] + ' » doit être strictement positive.'; return true; }
        if (pu <= 0) { motif = 'Le prix d\'achat unitaire de « ' + (opt.textContent || 'produit').split(' (')[0] + ' » doit être strictement positif.'; return true; }
        if (pv > 0 && pu > pv) { motif = 'Prix d\'achat supérieur au prix de vente actuel pour « ' + (opt.textContent || 'produit').split(' (')[0] + ' » : approvisionnement refusé (RG2).'; return true; }
        return false;
      });
      if (motif) {
        e.preventDefault();
        showToast(motif, 'error');
      }
    });

    updateAll();
  }

  /* ======================================================================
     9. Ajustement de stock : aperçu stock actuel / nouveau / écart (RG4)
     ====================================================================== */
  function initStockAdjust() {
    const form = $('[data-stock-adjust]');
    if (!form) return;
    const sel = $('[data-stock-select]', form);
    const qte = $('[data-stock-qte]', form);
    const motifEl = $('#ajMotif');
    const actEl = $('[data-stock-actuel]', form);
    const newEl = $('[data-stock-nouveau]', form);
    const ecEl = $('[data-stock-ecart]', form);

    const update = () => {
      const opt = (sel && sel.value) ? sel.options[sel.selectedIndex] : null;
      const stock = opt ? digits(opt.dataset.stock) : null;
      const unite = opt ? (opt.dataset.unite || '') : '';
      if (actEl) actEl.textContent = stock === null ? '—' : (fmt(stock) + (unite ? ' ' + unite : ''));
      const raw = qte ? qte.value.replace(/[^\d]/g, '') : '';
      if (!opt || stock === null || raw === '') {
        if (newEl) newEl.textContent = '—';
        if (ecEl) { ecEl.textContent = '—'; ecEl.style.color = ''; }
        return;
      }
      const n = parseInt(raw, 10) || 0;
      const ecart = n - stock;
      if (newEl) newEl.textContent = fmt(n) + (unite ? ' ' + unite : '');
      if (ecEl) {
        ecEl.textContent = ecart === 0 ? '0' : ((ecart > 0 ? '+' : '−') + fmt(Math.abs(ecart)));
        ecEl.style.color = ecart > 0 ? '#0B3F98' : (ecart < 0 ? '#B45309' : 'var(--muted)');
      }
    };

    if (sel) sel.addEventListener('change', update);
    if (qte) {
      qte.addEventListener('input', update);
      qte.addEventListener('focus', () => {
        if (digits(qte.value) === 0 && /^\D*$/.test(qte.value)) qte.value = '';
        update();
      });
    }
    form.addEventListener('submit', (e) => {
      if (!sel || !sel.value) {
        e.preventDefault();
        showToast('Choisissez le produit à ajuster.', 'error');
        if (sel) sel.focus();
        return;
      }
      const raw = qte ? qte.value.replace(/[^\d]/g, '') : '';
      if (raw === '') {
        e.preventDefault();
        showToast('Saisissez la nouvelle quantité constatée en rayon (entier ≥ 0).', 'error');
        if (qte) qte.focus();
        return;
      }
      if (motifEl && motifEl.value.trim().length < 3) {
        e.preventDefault();
        showToast('Indiquez le motif de l\'ajustement (3 caractères minimum) — RG4.', 'error');
        motifEl.focus();
        return;
      }
      if (qte) qte.value = raw; // valeur brute pour le serveur
    });
    update();
  }

  /* ======================================================================
     10. Petites interactions
     ====================================================================== */
  function initRowDetails() {
    // Un seul panneau d'annulation ouvert à la fois dans un tableau
    document.addEventListener('toggle', (e) => {
      const d = e.target;
      if (!d || !d.matches || !d.matches('details.row-details') || !d.open) return;
      $$('details.row-details[open]').forEach((other) => {
        if (other !== d) other.open = false;
      });
    }, true);
  }

  function initFormsGuard() {
    // Empêche un double envoi accidentel des formulaires POST (hors POS et remboursement gérés finement)
    document.addEventListener('submit', (e) => {
      const form = e.target;
      if (!form || e.defaultPrevented) return;
      if (form.id === 'posForm' || form.id === 'rembForm' || form.hasAttribute('data-appro-form') || form.hasAttribute('data-stock-adjust')) return;
      if (form.dataset.submitting === '1') {
        e.preventDefault();
        return;
      }
      form.dataset.submitting = '1';
      setTimeout(() => { form.dataset.submitting = ''; }, 2500);
    });
    window.addEventListener('pageshow', () => {
      $$('form[data-submitting]').forEach((f) => { f.dataset.submitting = ''; });
    });
  }

  /* ======================================================================
     Démarrage
     ====================================================================== */
  function init() {
    initNavigation();
    initFlash();
    initPasswordToggle();
    initDemoAccounts();
    initConfirm();
    initFcfaInputs();
    initMargeProduit();
    initCharts();
    initPos();
    initRemboursement();
    initApprovisionnement();
    initStockAdjust();
    initRowDetails();
    initFormsGuard();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
