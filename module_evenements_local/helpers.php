<?php
// Fonctions utilitaires : session sécurisée, échappement, flash, CSRF, rendu, dates et phases
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function redirect(string $url): never { header('Location: ' . $url); exit; }

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Jeton CSRF invalide. Rechargez la page et réessayez.');
    }
}

function render(string $view, array $data = [], string $layout = 'layout'): void
{
    extract($data);
    ob_start();
    require __DIR__ . '/views/' . $view . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/views/' . $layout . '.php';
}

function dt_input(string $mysql): string { return $mysql ? str_replace(' ', 'T', substr($mysql, 0, 16)) : ''; }

function texte_court(?string $s, int $n = 110): string { return mb_strimwidth(trim((string)$s), 0, $n, '…'); }

function initiales(string $prenom, string $nom): string
{
    return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}

function date_fr(): string
{
    $j = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
    $m = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    return $j[(int)date('w')] . ' ' . date('j') . ' ' . $m[(int)date('n') - 1] . ' ' . date('Y');
}

// Phase d'un événement : statut administratif + dates (En cours / À venir / Terminé / Annulé / En attente / Rejeté)
const PHASES = ['en_cours' => 'En cours', 'planifie' => 'À venir', 'termine' => 'Terminé', 'annule' => 'Annulé',
                'en_attente' => 'En attente de validation', 'rejete' => 'Rejeté'];

function phase(array $ev): string
{
    if (in_array($ev['statut'], ['annule', 'en_attente', 'rejete', 'termine'], true)) return $ev['statut'];
    $now = time();
    if ($now > strtotime($ev['date_fin'])) return 'termine';
    return $now >= strtotime($ev['date_debut']) ? 'en_cours' : 'planifie';
}

function periode(array $ev): string
{
    $d = strtotime($ev['date_debut']); $f = strtotime($ev['date_fin']);
    if (date('Y-m-d', $d) === date('Y-m-d', $f))
        return date('d/m/Y', $d) . ' · ' . date('H:i', $d) . ' – ' . date('H:i', $f);
    return date('d/m/Y', $d) . ' → ' . date('d/m/Y', $f);
}

function horaires(array $ev): string
{
    return date('H:i', strtotime($ev['date_debut'])) . ' – ' . date('H:i', strtotime($ev['date_fin']));
}

const ICONES = ['materiel' => '🔧', 'salle' => '🏛️', 'personnel' => '👷', 'vehicule' => '🚚', 'communication' => '📣'];
const MOIS = ['JAN', 'FÉV', 'MAR', 'AVR', 'MAI', 'JUN', 'JUL', 'AOÛ', 'SEP', 'OCT', 'NOV', 'DÉC'];

function duree(array $ev): string
{
    $min = (int)round((strtotime($ev['date_fin']) - strtotime($ev['date_debut'])) / 60);
    if ($min >= 1440) { $j = (int)ceil($min / 1440); return $j . ' jour' . ($j > 1 ? 's' : ''); }
    $h = intdiv($min, 60); $m = $min % 60;
    return $h . ' h' . ($m ? sprintf('%02d', $m) : '');
}

function compte_a_rebours(array $ev): string
{
    $now = time(); $d = strtotime($ev['date_debut']); $f = strtotime($ev['date_fin']);
    $p = phase($ev);
    if ($p === 'planifie') {
        $j = (int)floor(($d - $now) / 86400);
        return $j <= 0 ? "Commence aujourd'hui" : 'Dans ' . $j . ' jour' . ($j > 1 ? 's' : '');
    }
    if ($p === 'en_cours') return 'En direct maintenant';
    if ($p === 'termine') {
        $j = (int)floor(($now - $f) / 86400);
        return $j <= 0 ? "Terminé aujourd'hui" : 'Terminé il y a ' . $j . ' jour' . ($j > 1 ? 's' : '');
    }
    return PHASES[$p] ?? '';
}

// Icônes en traits (style NOVA), utilisées dans les menus : icone('calendrier')
function icone(string $nom): string
{
    static $p = [
        'accueil'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'tableau'     => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'calendrier'  => '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'ressources'  => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>',
        'participants'=> '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.2-5.5 6.5-5.5s5.9 1.9 6.5 5.5"/><path d="M16 4.7a3.5 3.5 0 0 1 0 6.6M18 14.8c2 .6 3.2 2.3 3.5 5.2"/>',
        'approbation' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.8 2.8L16 9.5"/>',
        'billet'      => '<path d="M3 9a2 2 0 0 0 0 6v3h18v-3a2 2 0 0 1 0-6V6H3z"/><path d="M14 6v12" stroke-dasharray="2 2"/>',
        'sortie'      => '<path d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4"/><path d="M16 8l4 4-4 4M20 12H9"/>',
        'entree'      => '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4"/><path d="M10 8l-4 4 4 4M6 12h11"/>',
        'ajout'       => '<circle cx="12" cy="8" r="3.5"/><path d="M4 20c.6-3.6 3.5-5.5 8-5.5M18 14v6M15 17h6"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$nom] ?? '') . '</svg>';
}
