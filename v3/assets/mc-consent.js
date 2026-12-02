/*
 * Moto's Cool : bandeau cookies (règles CNIL) + mesure Google Ads / Google Analytics, seulement avec l'accord du visiteur.
 *  - Avant l'accord : aucun outil Google n'est chargé, aucun cookie (mode « consentement » de Google, version de base).
 *  - « Tout refuser » est aussi simple que « Tout accepter » ; « Personnaliser » permet de choisir ; « Gestion des cookies »
 *    (bas de page) rouvre le choix. Choix gardé 6 mois dans le navigateur (stockage local), puis redemandé.
 *  - Mesures envoyées (accord donné) : clic sur un numéro de téléphone, clic WhatsApp, demande de rendez-vous envoyée.
 * Réglages (codes Google) : WordPress → Réglages → Moto's Cool RDV, transmis par les attributs data-* de ce script.
 */
(function () {
  'use strict';
  var me = document.currentScript;
  if (!me || window.mcConsent) return;
  var cfg = {
    aw: me.getAttribute('data-aw') || '', ga: me.getAttribute('data-ga') || '',
    lc: me.getAttribute('data-lc') || '', lw: me.getAttribute('data-lw') || '', lr: me.getAttribute('data-lr') || '',
    pol: me.getAttribute('data-pol') || '/confidentialite.html#cookies'
  };
  if (!/^AW-\d{6,14}$/.test(cfg.aw)) cfg.aw = '';
  if (!/^G-[A-Z0-9]{4,16}$/.test(cfg.ga)) cfg.ga = '';
  if (!cfg.aw && !cfg.ga) return;

  var KEY = 'mc-consent', MAX = 182 * 864e5; // 6 mois
  function read() {
    try { var c = JSON.parse(localStorage.getItem(KEY) || 'null'); if (c && c.v === 1 && Date.now() - c.t < MAX) return c; } catch (e) {}
    return null;
  }
  function save(ads) { try { localStorage.setItem(KEY, JSON.stringify({ v: 1, ads: !!ads, t: Date.now() })); } catch (e) {} }

  // ---------- Google (chargé seulement après accord) ----------
  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  var loaded = false, granted = false;
  gtag('consent', 'default', { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' });
  function grant() {
    granted = true;
    gtag('consent', 'update', { ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted', analytics_storage: 'granted' });
    if (loaded) return;
    loaded = true;
    var s = document.createElement('script');
    s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.aw || cfg.ga);
    document.head.appendChild(s);
    gtag('js', new Date());
    if (cfg.aw) gtag('config', cfg.aw);
    if (cfg.ga) gtag('config', cfg.ga);
  }
  function revoke() {
    granted = false;
    gtag('consent', 'update', { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' });
    // cookies Google déjà posés sur ce site : effacés
    document.cookie.split(';').forEach(function (c) {
      var n = c.split('=')[0].trim();
      if (/^(_ga|_gid|_gat|_gcl_|_gac_|_gat_)/.test(n)) {
        var host = location.hostname.replace(/^www\./, '');
        ['', '; domain=' + host, '; domain=.' + host].forEach(function (d) { document.cookie = n + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + d; });
      }
    });
  }
  // Mesure d'une action (seulement si accord)
  function track(kind, method) {
    if (!granted) return;
    if (cfg.ga) gtag('event', kind === 'rdv' ? 'ads_conversion_book_appointment' : 'ads_conversion_contact', method ? { method: method } : {});
    var label = kind === 'rdv' ? cfg.lr : (method === 'whatsapp' && cfg.lw ? cfg.lw : cfg.lc);
    if (cfg.aw && label) gtag('event', 'conversion', { send_to: cfg.aw + '/' + label });
  }
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if (!a) return;
    var h = a.getAttribute('href') || '';
    if (/^tel:/i.test(h)) track('contact', 'phone');
    else if (/(^whatsapp:|\/\/(wa\.me|api\.whatsapp\.com|web\.whatsapp\.com)\/)/i.test(h)) track('contact', 'whatsapp');
  }, true);
  // Demande de rendez-vous réellement acceptée par le site (réponse « ok » du service /mc-rdv)
  if (window.fetch) {
    var f0 = window.fetch;
    window.fetch = function (input, init) {
      var p = f0.apply(this, arguments);
      try {
        var url = typeof input === 'string' ? input : (input && input.url) || '';
        var m = ((init && init.method) || (input && input.method) || 'GET').toUpperCase();
        if (m === 'POST' && /\/mc-rdv\/?(\?|$)/.test(url.replace(/^https?:\/\/[^/]+/, ''))) {
          p.then(function (r) { if (r && r.ok) r.clone().json().then(function (j) { if (j && j.ok) track('rdv'); }).catch(function () {}); }).catch(function () {});
        }
      } catch (e) {}
      return p;
    };
  }

  // ---------- Bandeau ----------
  var css = '#mc-ck{position:fixed;left:16px;bottom:16px;z-index:2147483000;max-width:520px;width:calc(100% - 32px);box-sizing:border-box;'
    + 'background:#1f1f24;color:#f2f2f2;border:1px solid #5e5e68;border-radius:14px;padding:18px 18px 16px;box-shadow:0 10px 40px rgba(0,0,0,.55);'
    + 'font-size:15px;line-height:1.5;font-family:inherit;text-align:left}'
    + '#mc-ck h2{font-size:17px;line-height:1.3;margin:0 0 6px;color:#fff;font-family:inherit;letter-spacing:0;text-transform:none}'
    + '#mc-ck p{margin:0 0 12px;color:#d2d2d9;font-size:14.5px}#mc-ck a{color:#ff7a70;text-decoration:underline}'
    + '#mc-ck .mc-ck-b{display:flex;flex-wrap:wrap;gap:10px}'
    + '#mc-ck button{font:inherit;font-weight:700;font-size:15px;min-height:44px;padding:10px 18px;border-radius:10px;cursor:pointer;flex:1 1 140px}'
    + '#mc-ck .mc-ck-m{background:#d42a21;color:#fff;border:2px solid #d42a21}#mc-ck .mc-ck-m:hover{background:#b8231c;border-color:#b8231c}'
    + '#mc-ck .mc-ck-l{background:transparent;color:#f2f2f2;border:2px solid #5e5e68;flex:1 1 100%}#mc-ck .mc-ck-l:hover{border-color:#f2f2f2}'
    + '#mc-ck button:focus-visible,#mc-ck input:focus-visible,#mc-ck a:focus-visible{outline:3px solid #20e3ff;outline-offset:2px}'
    + '#mc-ck .mc-ck-p{border-top:1px solid #5e5e68;margin:4px 0 12px;padding-top:12px}#mc-ck .mc-ck-p[hidden]{display:none}'
    + '#mc-ck label{display:flex;gap:10px;align-items:flex-start;font-size:14.5px;color:#f2f2f2;cursor:pointer;margin-bottom:8px}'
    + '#mc-ck input{width:22px;height:22px;margin:1px 0 0;flex:none;accent-color:#d42a21}'
    + '#mc-ck .mc-ck-s{color:#d2d2d9;font-size:13.5px;display:block}'
    // Téléphone : en haut de l'écran, pour laisser libres la barre d'appel, WhatsApp et l'assistant (en bas)
    + '@media (max-width:560px){#mc-ck{left:8px;top:8px;bottom:auto;width:calc(100% - 16px);max-height:calc(100vh - 16px);overflow:auto;padding:14px}#mc-ck p{font-size:14px;margin-bottom:10px}#mc-ck button{flex:1 1 120px}}'
    + '@media print{#mc-ck{display:none}}';
  var box = null;
  function close() { if (box) { box.remove(); box = null; } }
  function choose(ads) { save(ads); if (ads) grant(); else revoke(); close(); }
  function show(open) {
    if (box) { var pp = box.querySelector('.mc-ck-p'); if (open && pp) pp.hidden = false; return; }
    if (!document.getElementById('mc-ck-css')) { var st = document.createElement('style'); st.id = 'mc-ck-css'; st.textContent = css; document.head.appendChild(st); }
    var c = read();
    box = document.createElement('div');
    box.id = 'mc-ck'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'false'); box.setAttribute('aria-labelledby', 'mc-ck-t');
    box.innerHTML = '<h2 id="mc-ck-t">Cookies</h2>'
      + '<p>Avec votre accord, nous utilisons des cookies Google (Google Ads, Google Analytics) pour savoir si nos annonces vous ont amené jusqu\'à nous (appel, WhatsApp, demande de rendez-vous). Refuser ne change rien au site. <a href="' + cfg.pol.replace(/"/g, '') + '">En savoir plus</a></p>'
      + '<div class="mc-ck-p"' + (open ? '' : ' hidden') + '><label><input type="checkbox" id="mc-ck-ads"' + (c && c.ads ? ' checked' : '') + '><span>Mesure de l\'efficacité de nos publicités'
      + '<span class="mc-ck-s">Google Ads et Google Analytics (Google Ireland). Cookies conservés 13 mois au plus.</span></span></label>'
      + '<label><input type="checkbox" checked disabled><span>Fonctionnement du site<span class="mc-ck-s">Indispensable, sans cookie de suivi (toujours actif).</span></span></label></div>'
      + '<div class="mc-ck-b"><button type="button" class="mc-ck-m" data-a="0">Tout refuser</button><button type="button" class="mc-ck-m" data-a="1">Tout accepter</button>'
      + '<button type="button" class="mc-ck-l" data-a="p">' + (open ? 'Enregistrer mon choix' : 'Personnaliser') + '</button></div>';
    box.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('button[data-a]') : null;
      if (!b) return;
      var a = b.getAttribute('data-a');
      if (a === '0') choose(false);
      else if (a === '1') choose(true);
      else {
        var p = box.querySelector('.mc-ck-p');
        if (p.hidden) { p.hidden = false; b.textContent = 'Enregistrer mon choix'; var i = box.querySelector('#mc-ck-ads'); if (i) i.focus(); }
        else choose(box.querySelector('#mc-ck-ads').checked);
      }
    });
    document.body.appendChild(box);
    if (open) { var f = box.querySelector('#mc-ck-ads'); if (f) f.focus(); }
  }
  // « Gestion des cookies » (bas de page) : rouvre le choix
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a[href$="#cookies"],[data-mc-cookies]') : null;
    if (!a || (!/gestion des cookies/i.test(a.textContent || '') && !a.hasAttribute('data-mc-cookies'))) return;
    e.preventDefault();
    show(true);
  });

  window.mcConsent = { open: function () { show(true); }, state: function () { var c = read(); return c ? (c.ads ? 'accepte' : 'refuse') : 'aucun'; } };
  var c0 = read();
  if (c0 && c0.ads) grant();
  function start() { if (!read()) show(false); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
