<?php
/**
 * Moto's Cool : publicité Google (Google Ads / Google Analytics) avec bandeau cookies conforme CNIL.
 * Rien n'est chargé chez Google avant l'accord du visiteur (assets/mc-consent.js).
 * Réglages : Réglages → Moto's Cool RDV → « Publicité Google ». Tout vider = plus de bandeau, plus rien chez Google.
 */
if (!defined('ABSPATH')) exit;

define('MC_ADS_AW_DEFAUT', 'AW-812904783'); // compte Google Ads du garage
define('MC_ADS_GA_DEFAUT', 'G-ZXN02SS6K4'); // flux GA4 www.motoscool.fr

function mc_ads_cfg() {
    $aw = strtoupper(trim((string) get_option('mc_ads_aw', MC_ADS_AW_DEFAUT)));
    $ga = strtoupper(trim((string) get_option('mc_ads_ga', MC_ADS_GA_DEFAUT)));
    $c = [
        'aw' => preg_match('/^AW-\d{6,14}$/', $aw) ? $aw : '',
        'ga' => preg_match('/^G-[A-Z0-9]{4,16}$/', $ga) ? $ga : '',
        'lc' => (string) get_option('mc_ads_lc', ''), 'lw' => (string) get_option('mc_ads_lw', ''), 'lr' => (string) get_option('mc_ads_lr', ''),
    ];
    foreach (['lc', 'lw', 'lr'] as $k) if (!preg_match('/^[A-Za-z0-9_-]{4,40}$/', $c[$k])) $c[$k] = '';
    return $c;
}
function mc_ads_on() { $c = mc_ads_cfg(); return $c['aw'] !== '' || $c['ga'] !== ''; }

// Balise du bandeau (aucun code « en ligne » : compatible avec la protection CSP des pages)
function mc_ads_tag() {
    if (!mc_ads_on()) return '';
    $c = mc_ads_cfg();
    $src = home_url('/assets/mc-consent.js');
    if (function_exists('mc_asset_ver')) $src .= '?v=' . mc_asset_ver();
    $attr = '';
    foreach (['aw', 'ga', 'lc', 'lw', 'lr'] as $k) if ($c[$k] !== '') $attr .= ' data-' . $k . '="' . esc_attr($c[$k]) . '"';
    return '<script src="' . esc_url($src) . '"' . $attr . ' data-pol="' . esc_attr(home_url('/confidentialite.html#cookies')) . '" defer></script>' . "\n";
}
// Domaines Google à autoriser dans la protection CSP (pages servies en fichier fixe)
function mc_ads_csp($csp) {
    if (!mc_ads_on()) return $csp;
    $add = [
        'script-src' => 'https://www.googletagmanager.com https://*.googletagmanager.com https://www.googleadservices.com https://googleads.g.doubleclick.net https://www.google.com',
        'connect-src' => 'https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com https://www.google.com https://www.google.fr https://*.doubleclick.net https://www.googleadservices.com https://*.googlesyndication.com',
        'img-src' => 'https://*.google-analytics.com https://*.googletagmanager.com https://www.google.com https://www.google.fr https://*.doubleclick.net https://www.googleadservices.com',
        'frame-src' => 'https://td.doubleclick.net https://www.googletagmanager.com',
    ];
    foreach ($add as $dir => $hosts) {
        if (preg_match('/(^|;\s*)' . preg_quote($dir, '/') . '\s+[^;]*/', $csp)) {
            $csp = preg_replace_callback('/(^|;\s*)(' . preg_quote($dir, '/') . ')(\s+)([^;]*)/', function ($m) use ($hosts) {
                $v = trim(str_replace("'none'", '', $m[4]));
                return $m[1] . $m[2] . ' ' . trim($v . ' ' . $hosts);
            }, $csp, 1);
        } else $csp = rtrim($csp, '; ') . '; ' . $dir . " 'self' " . $hosts;
    }
    return $csp;
}
// Pages Moto's Cool (Elementor) : balise en bas de page, jamais dans l'éditeur ni les aperçus
add_action('wp_footer', function () {
    if (!function_exists('mc_is_mc_front') || !mc_is_mc_front()) return;
    echo mc_ads_tag();
}, 1);

/* ---------- Avis clients (bas de l'accueil) ---------- */
// Format collé dans les réglages : une ligne par avis « Prénom N. | 5 | texte de l'avis | il y a 2 mois » (date facultative)
function mc_avis_list() {
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string) get_option('mc_avis_liste', '')) as $l) {
        $p = array_map('trim', explode('|', $l));
        if (count($p) < 3 || $p[0] === '' || $p[2] === '') continue;
        $out[] = ['n' => mb_substr(wp_strip_all_tags($p[0]), 0, 40), 's' => max(1, min(5, (int) $p[1] ?: 5)), 't' => mb_substr(wp_strip_all_tags($p[2]), 0, 600), 'd' => isset($p[3]) ? mb_substr(wp_strip_all_tags($p[3]), 0, 30) : ''];
        if (count($out) >= 12) break;
    }
    return $out;
}
function mc_avis_scripts($html) {
    $w = esc_url_raw(trim((string) get_option('mc_avis_ecrire', '')));
    if (strpos($html, "googleReviewWriteUrl: ''") !== false && preg_match('#^https://#', $w)) $html = str_replace("googleReviewWriteUrl: ''", 'googleReviewWriteUrl: ' . wp_json_encode($w, JSON_UNESCAPED_SLASHES), $html);
    $l = mc_avis_list();
    if ($l && strpos($html, 'reviews: [],') !== false) $html = str_replace('reviews: [],', 'reviews: ' . wp_json_encode($l, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ',', $html);
    $note = str_replace('.', ',', trim((string) get_option('mc_avis_note', '')));
    $nb = (int) get_option('mc_avis_nombre', 0);
    if (preg_match('/^[1-5](,\d)?$/', $note)) $html = str_replace("reviewsRating: '', reviewsCount: ''", "reviewsRating: '" . $note . "', reviewsCount: '" . ($nb > 0 ? $nb : '') . "'", $html);
    return $html;
}

/* ---------- Réglages ---------- */
add_action('admin_init', function () {
    $code = function ($opt, $re, $label) {
        return function ($v) use ($opt, $re, $label) {
            $v = strtoupper(trim((string) $v));
            if ($v === '' || preg_match($re, $v)) return $v;
            add_settings_error($opt, $opt, $label . ' invalide : la valeur précédente est conservée.');
            return get_option($opt, '');
        };
    };
    register_setting('mc_rdv', 'mc_avis_ecrire', ['sanitize_callback' => function ($v) { $v = esc_url_raw(trim((string) $v)); return preg_match('#^https://#', $v) ? $v : ''; }]);
    register_setting('mc_rdv', 'mc_avis_note', ['sanitize_callback' => function ($v) { $v = str_replace('.', ',', trim((string) $v)); return preg_match('/^[1-5](,\d)?$/', $v) ? $v : ''; }]);
    register_setting('mc_rdv', 'mc_avis_nombre', ['sanitize_callback' => function ($v) { $n = (int) $v; return $n > 0 ? min($n, 100000) : ''; }]);
    register_setting('mc_rdv', 'mc_avis_liste', ['sanitize_callback' => function ($v) { return mb_substr(sanitize_textarea_field((string) $v), 0, 10000); }]);
    register_setting('mc_rdv', 'mc_ads_aw', ['sanitize_callback' => $code('mc_ads_aw', '/^AW-\d{6,14}$/', 'Identifiant Google Ads (AW-…)')]);
    register_setting('mc_rdv', 'mc_ads_ga', ['sanitize_callback' => $code('mc_ads_ga', '/^G-[A-Z0-9]{4,16}$/', 'Identifiant Google Analytics (G-…)')]);
    foreach (['mc_ads_lc' => 'Libellé « contact »', 'mc_ads_lw' => 'Libellé « WhatsApp »', 'mc_ads_lr' => 'Libellé « rendez-vous »'] as $o => $l) {
        register_setting('mc_rdv', $o, ['sanitize_callback' => function ($v) use ($o, $l) {
            $v = trim((string) $v);
            if (preg_match('#AW-\d+/([A-Za-z0-9_-]{4,40})#', $v, $m)) $v = $m[1]; // ligne send_to collée entière
            if ($v === '' || preg_match('/^[A-Za-z0-9_-]{4,40}$/', $v)) return $v;
            add_settings_error($o, $o, $l . ' invalide : la valeur précédente est conservée.');
            return get_option($o, '');
        }]);
    }
});
function mc_ads_settings_rows() {
    $c = mc_ads_cfg();
    $f = function ($name, $label, $val, $ph, $help) {
        echo '<tr><th>' . esc_html($label) . '</th><td><input type="text" class="regular-text" name="' . esc_attr($name) . '" value="' . esc_attr($val) . '" placeholder="' . esc_attr($ph) . '"><p class="description">' . $help . '</p></td></tr>';
    };
    echo '<tr><th colspan="2"><h2 style="margin:10px 0 0">Avis clients (bas de l\'accueil)</h2><p class="description" style="font-weight:400">Le gros bouton « Laisser un avis Google » est toujours affiché. Les avis ci-dessous doivent être de <b>vrais avis</b>, copiés depuis Google (inventer des avis est interdit par la loi).</p></th></tr>';
    $f('mc_avis_ecrire', 'Lien « Laisser un avis »', get_option('mc_avis_ecrire', ''), 'https://g.page/r/…/review', 'Fiche Google de l\'entreprise → « Demander des avis » → copier le lien. Vide : le lien des avis Google ci-dessus est utilisé.');
    $f('mc_avis_note', 'Note Google', get_option('mc_avis_note', ''), '4,8', 'La note affichée sur Google (ex. 4,8). Vide : pas de note affichée.');
    $f('mc_avis_nombre', 'Nombre d\'avis Google', get_option('mc_avis_nombre', ''), '120', 'Facultatif.');
    echo '<tr><th>Avis à afficher</th><td><textarea name="mc_avis_liste" rows="7" class="large-text" placeholder="Karim B. | 5 | Moto réparée le jour même, accueil top. | il y a 2 semaines">' . esc_textarea((string) get_option('mc_avis_liste', '')) . '</textarea><p class="description">Une ligne par avis : <b>Prénom N. | note sur 5 | texte de l\'avis | date (facultatif)</b>. 12 avis au plus. Vide : seul le bouton est affiché.</p></td></tr>';
    echo '<tr><th colspan="2"><h2 style="margin:10px 0 0">Publicité Google (bandeau cookies)</h2><p class="description" style="font-weight:400">Avec au moins un identifiant, le site affiche le bandeau cookies et, <b>seulement si le visiteur accepte</b>, mesure : clic sur le téléphone, clic WhatsApp, demande de rendez-vous envoyée. Tout vider : plus de bandeau, rien n\'est envoyé à Google.</p></th></tr>';
    $f('mc_ads_aw', 'Identifiant Google Ads', get_option('mc_ads_aw', MC_ADS_AW_DEFAUT), 'AW-123456789', 'Google Ads → Outils → Balise Google. Format AW-…');
    $f('mc_ads_ga', 'Identifiant Google Analytics', get_option('mc_ads_ga', MC_ADS_GA_DEFAUT), 'G-XXXXXXXXXX', 'Google Analytics → Administration → Flux de données → motoscool.fr → « ID de mesure ». Nécessaire pour les conversions Google Ads créées « depuis Google Analytics » (ads_conversion_contact, ads_conversion_book_appointment).');
    $f('mc_ads_lc', 'Libellé conversion « contact » (facultatif)', get_option('mc_ads_lc', ''), 'AbCdEf123', 'Seulement pour une conversion Google Ads créée « avec le code » : coller la ligne send_to ou la partie après « / ».');
    $f('mc_ads_lw', 'Libellé conversion « WhatsApp » (facultatif)', get_option('mc_ads_lw', ''), '', 'Vide : un clic WhatsApp compte comme « contact ».');
    $f('mc_ads_lr', 'Libellé conversion « rendez-vous » (facultatif)', get_option('mc_ads_lr', ''), '', 'Seulement pour une conversion Google Ads créée « avec le code ».');
    $etat = $c['aw'] || $c['ga'] ? '<b style="color:#1f8a4c">Bandeau cookies actif.</b> Mesures : ' . ($c['ga'] ? 'Google Analytics (contact, rendez-vous)' : '<span style="color:#c77700">ajouter l\'identifiant Google Analytics pour mesurer contact et rendez-vous</span>') . ($c['lc'] || $c['lr'] ? ' + conversions Google Ads par libellé' : '') . '.' : '<b>Désactivé</b> (aucun identifiant).';
    echo '<tr><th>État</th><td>' . $etat . '</td></tr>';
}
