<?php
/**
 * Fonctions utilitaires partagées entre les contrôleurs, les modèles et les vues.
 */
declare(strict_types=1);

use App\Core\Config;

/** Échappement HTML (protection XSS) — à utiliser pour TOUTE donnée affichée. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL de base de l'application (dossier public), ex. « /mbote-gestion/public ». */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $base = rtrim(dirname($script), '/');
    }
    return $base;
}

/** Construit une URL de l'application : url('ventes', 'show', ['id' => 3]). */
function url(string $page = 'dashboard', string $action = 'index', array $params = []): string
{
    $query = array_merge(['page' => $page, 'action' => $action], $params);
    return base_url() . '/index.php?' . http_build_query($query);
}

/** URL d'un fichier statique du dossier public. */
function asset(string $path): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/** Redirection HTTP 302 puis arrêt du script (les navigateurs suivent toujours la redirection). */
function redirect_to(string $url): never
{
    // Force le code 302 : un code 4xx (403, 419…) laissé avant l'appel empêcherait le navigateur
    // de suivre l'en-tête Location et d'afficher le message flash.
    if (!headers_sent()) {
        http_response_code(302);
    }
    header('Location: ' . $url);
    exit;
}

/** Nombre entier formaté à la française : 12500 → « 12 500 ». */
function num(int|float|string|null $n): string
{
    return number_format((float) ($n ?? 0), 0, ',', ' ');
}

/** Montant en FCFA (entier, sans décimale — RG1) : 12500 → « 12 500 FCFA ». */
function fcfa(int|float|string|null $n): string
{
    return num($n) . ' FCFA';
}

/** Date courte française : « 24 déc. 2026 » + éventuellement l'heure. */
function date_fr(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return (string) $datetime;
    }
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $out = date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    return $withTime ? $out . ' · ' . date('H:i', $ts) : $out;
}

/** Date longue française : « Jeudi 24 décembre 2026 ». */
function date_long_fr(?string $datetime = null): string
{
    $ts = $datetime ? strtotime($datetime) : time();
    $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $ts = $ts === false ? time() : $ts;
    return ucfirst($days[(int) date('w', $ts)]) . ' ' . date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

/** Initiales pour les avatars : « Mme Sylvie Ondongo » → « SO ». */
function initiales(string $nom): string
{
    $parts = preg_split('/\s+/u', trim($nom)) ?: [];
    $parts = array_values(array_filter($parts, static fn ($p) => $p !== '' && !in_array(mb_strtolower($p), ['m.', 'mme', 'mlle', 'mr'], true)));
    if (!$parts) {
        return '?';
    }
    if (count($parts) === 1) {
        return mb_strtoupper(mb_substr($parts[0], 0, 2));
    }
    return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
}

/** Classe d'avatar déterministe (c1…c7) à partir d'un identifiant. */
function avatar_class(int|string|null $seed): string
{
    return 'c' . ((abs((int) $seed) % 7) + 1);
}

/** Libellé lisible d'un rôle. */
function role_label(string $role): string
{
    return match ($role) {
        'administrateur' => 'Administrateur',
        'gerant'         => 'Gérant',
        'vendeur'        => 'Vendeur / Caissier',
        default          => ucfirst($role),
    };
}

/** Libellé lisible d'un mode de règlement. */
function mode_label(string $mode): string
{
    return match ($mode) {
        'especes' => 'Espèces',
        'mobile'  => 'Mobile Money',
        'credit'  => 'Crédit client',
        default   => ucfirst($mode),
    };
}

/** Classe de badge associée à un mode de règlement. */
function mode_badge(string $mode): string
{
    return match ($mode) {
        'especes' => 'badge-green',
        'mobile'  => 'badge-blue',
        'credit'  => 'badge-violet',
        default   => 'badge-gray',
    };
}

/** Icône du sprite associée à un mode de règlement. */
function mode_icon(string $mode): string
{
    return match ($mode) {
        'especes' => 'banknote',
        'mobile'  => 'phone',
        default   => 'card',
    };
}

/** URL de l'image d'un produit (ou null si aucune image). */
function produit_image(?string $image): ?string
{
    if (!$image) {
        return null;
    }
    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }
    $file = PUBLIC_PATH . '/assets/img/produits/' . $image;
    return is_file($file) ? asset('assets/img/produits/' . rawurlencode($image)) : null;
}

/** HTML de la vignette produit : vraie photo si disponible, sinon tuile de secours. */
function produit_thumb(?string $image, string $alt = '', string $class = 'prod-thumb'): string
{
    $src = produit_image($image);
    if ($src !== null) {
        return '<span class="' . e($class) . '"><img src="' . e($src) . '" alt="' . e($alt) . '" loading="lazy"></span>';
    }
    $init = mb_strtoupper(mb_substr(trim($alt) !== '' ? $alt : 'Produit', 0, 1));
    return '<span class="' . e($class) . ' prod-thumb-fallback">' . e($init) . '</span>';
}

/** Date/heure locale au format SQL. */
function now_sql(): string
{
    return date('Y-m-d H:i:s');
}

/** Construit une URL de pagination en conservant les filtres courants. */
function page_link(string $page, string $action, array $params, int $target): string
{
    $params['p'] = $target;
    return url($page, $action, $params);
}

/** Balise SVG utilisant le sprite d'icônes : icone('cart', 'icon-sm'). */
function icone(string $name, string $class = ''): string
{
    $cls = 'icon' . ($class !== '' ? ' ' . $class : '');
    return '<svg class="' . e($cls) . '" aria-hidden="true"><use href="#i-' . e($name) . '"/></svg>';
}

/** Badge de statut d'une vente (couleur + libellé). */
function statut_vente_badge(string $statut, string $mode): string
{
    if ($statut === 'annulee') {
        return '<span class="badge badge-red"><span class="dot"></span> Annulée</span>';
    }
    if ($statut === 'soldee') {
        return '<span class="badge badge-green"><span class="dot"></span> Soldée</span>';
    }
    if ($mode === 'credit') {
        return '<span class="badge badge-amber"><span class="dot"></span> Crédit en cours</span>';
    }
    return '<span class="badge badge-green"><span class="dot"></span> Encaissée</span>';
}

/** Badge de statut d'un remboursement. */
function statut_remb_badge(string $statut): string
{
    return $statut === 'annule'
        ? '<span class="badge badge-red"><span class="dot"></span> Annulé</span>'
        : '<span class="badge badge-green"><span class="dot"></span> Validé</span>';
}

/** Badge d'action du journal. */
function action_badge(string $action): string
{
    $class = match ($action) {
        'creation', 'vente', 'remboursement' => 'badge-green',
        'annulation', 'suppression', 'connexion_echouee' => 'badge-red',
        'ajustement', 'depense' => 'badge-amber',
        'approvisionnement', 'connexion', 'deconnexion' => 'badge-blue',
        default => 'badge-gray',
    };
    return '<span class="badge ' . $class . '">' . e(ucfirst(str_replace('_', ' ', $action))) . '</span>';
}

/** Numéro international simplifié pour wa.me / sms: (chiffres uniquement). */
function tel_digits(?string $tel): string
{
    return preg_replace('/\D+/', '', (string) $tel) ?? '';
}

/** Lien WhatsApp « wa.me » pré-rempli (rappel de dette). */
function wa_link(?string $tel, string $message): ?string
{
    $d = tel_digits($tel);
    return $d === '' ? null : 'https://wa.me/' . $d . '?text=' . rawurlencode($message);
}

/** Lien SMS pré-rempli. */
function sms_link(?string $tel, string $message): ?string
{
    $d = tel_digits($tel);
    return $d === '' ? null : 'sms:+' . $d . '?body=' . rawurlencode($message);
}

/** Pagination HTML (partial en fonction) : conserve les filtres via $params. */
function pagination(\App\Core\Paginator $pag, string $page, string $action, array $params = []): string
{
    if ($pag->pages <= 1) {
        return '';
    }
    unset($params['p']);
    $html = '<div class="pagination-bar"><span class="muted">' . $pag->from() . '–' . $pag->to() . ' sur ' . $pag->total . ' résultat' . ($pag->total > 1 ? 's' : '') . '</span>';
    $html .= '<nav class="pager" aria-label="Pagination">';
    if ($pag->page > 1) {
        $html .= '<a class="pager-step" href="' . e(page_link($page, $action, $params, $pag->page - 1)) . '" aria-label="Page précédente">‹</a>';
    }
    foreach ($pag->window() as $p) {
        if ($p === 0) {
            $html .= '<span class="gap">…</span>';
            continue;
        }
        $html .= $p === $pag->page
            ? '<span class="on" aria-current="page">' . $p . '</span>'
            : '<a href="' . e(page_link($page, $action, $params, $p)) . '">' . $p . '</a>';
    }
    if ($pag->page < $pag->pages) {
        $html .= '<a class="pager-step" href="' . e(page_link($page, $action, $params, $pag->page + 1)) . '" aria-label="Page suivante">›</a>';
    }
    return $html . '</nav></div>';
}

/** Message de rappel de dette pré-rempli (WhatsApp / SMS). */
function message_rappel(array $client): string
{
    $boutique = (string) Config::boutique('nom', 'notre boutique');
    $dette = (int) ($client['dette'] ?? 0);
    $tel = (string) Config::boutique('telephone', '');
    return 'Bonjour ' . $client['nom'] . ', votre solde chez ' . $boutique . ' est de ' . fcfa($dette)
        . '. Merci de passer régler votre crédit' . ($tel !== '' ? ' ou de nous contacter au ' . $tel : '') . '. Bonne journée !';
}
