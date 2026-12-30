<?php
date_default_timezone_set('Africa/Tunis');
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
        'recherche'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
        'filtre'      => '<path d="M3 5h18l-7 8v6l-4-2v-4z"/>',
        'enveloppe'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'telephone'   => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'corbeille'   => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'lieu'        => '<path d="M12 21s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
        'horloge'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'agenda'      => '<rect x="3" y="4" width="18" height="17" rx="2.5"/><path d="M3 9h18M8 2v4M16 2v4M7 13h2M11 13h2M15 13h2M7 17h2M11 17h2"/>',
        'planning'    => '<path d="M4 3v18"/><path d="M8 6h7M11 12h9M8 18h6"/>',
        'imprimer'    => '<path d="M7 9V3h10v6"/><path d="M7 17H5a1 1 0 0 1-1-1v-5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v5a1 1 0 0 1-1 1h-2"/><rect x="7" y="14" width="10" height="7" rx="1"/>',
        'chevron'     => '<path d="M9 6l6 6-6 6"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$nom] ?? '') . '</svg>';
}

// ---------- Jauge de places (citoyen) ----------
/** Remplissage d'un événement : pourcentage, classe CSS (ok / presque / complet) et texte. « Presque complet » dès 80 %. */
function jauge(int $capacite, int $inscrits): array
{
    $pct = $capacite > 0 ? min(100, (int)round($inscrits * 100 / $capacite)) : 0;
    $reste = max(0, $capacite - $inscrits);
    if ($reste === 0) return ['pct' => 100, 'classe' => 'complet', 'texte' => 'Complet'];
    if ($pct >= 80) return ['pct' => $pct, 'classe' => 'presque', 'texte' => 'Presque complet · ' . $reste . ' restante' . ($reste > 1 ? 's' : '')];
    return ['pct' => $pct, 'classe' => 'ok', 'texte' => $reste . ' place' . ($reste > 1 ? 's' : '') . ' restante' . ($reste > 1 ? 's' : '')];
}

// ---------- Calendrier mensuel ----------
const MOIS_LONGS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
const JOURS_COURTS = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

/** Mois demandé dans l'URL (?mois=2026-12) ; mois courant par défaut */
function mois_demande(): array
{
    if (preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', (string)($_GET['mois'] ?? ''), $m)) return [(int)$m[1], (int)$m[2]];
    return [(int)date('Y'), (int)date('n')];
}

/** Mois voisin au format AAAA-MM (delta = -1 ou +1) */
function mois_voisin(int $annee, int $mois, int $delta): string
{
    $d = new DateTime(sprintf('%04d-%02d-01', $annee, $mois));
    $d->modify(($delta < 0 ? '-' : '+') . '1 month');
    return $d->format('Y-m');
}

/** Grille d'un mois : semaines du lundi au dimanche ; chaque case contient les événements qui ont lieu ce jour-là */
function calendrier_mois(int $annee, int $mois, array $evenements): array
{
    $premier = new DateTime(sprintf('%04d-%02d-01', $annee, $mois));
    $nbJours = (int)$premier->format('t');
    $decalage = (int)$premier->format('N') - 1;               // 0 = lundi
    $cur = clone $premier;
    if ($decalage > 0) $cur->modify('-' . $decalage . ' day');
    $semaines = [];
    for ($s = 0, $nb = (int)ceil(($decalage + $nbJours) / 7); $s < $nb; $s++) {
        $sem = [];
        for ($j = 0; $j < 7; $j++) {
            $jour = $cur->format('Y-m-d');
            $sem[] = ['date' => $jour, 'num' => (int)$cur->format('j'), 'dans' => (int)$cur->format('n') === $mois,
                'events' => array_values(array_filter($evenements, fn($e) => substr($e['date_debut'], 0, 10) <= $jour && substr($e['date_fin'], 0, 10) >= $jour))];
            $cur->modify('+1 day');
        }
        $semaines[] = $sem;
    }
    return $semaines;
}

// ---------- Billet d'inscription ----------
/** Code de réservation d'une inscription (ligne de la table participation) : AQF-événement-inscription-contrôle */
function code_billet(array $p): string
{
    $ctrl = strtoupper(substr(hash('sha256', 'aquaflow|' . $p['id'] . '|' . $p['evenement_id'] . '|' . $p['utilisateur_id']), 0, 4));
    return 'AQF-' . str_pad((string)$p['evenement_id'], 3, '0', STR_PAD_LEFT) . '-' . str_pad((string)$p['id'], 4, '0', STR_PAD_LEFT) . '-' . $ctrl;
}

/** Code-barres décoratif dérivé du code de réservation (illustration du billet, non scannable) */
function code_barres(string $code): string
{
    $h = hash('sha256', $code); $x = 0; $barres = '';
    for ($i = 0; $i < 56; $i++) {
        $w = 1 + (hexdec($h[$i]) % 3);
        if ($i % 2 === 0) $barres .= '<rect x="' . $x . '" y="0" width="' . $w . '" height="48"/>';
        $x += $w;
    }
    return '<svg class="barres" viewBox="0 0 ' . $x . ' 48" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">' . $barres . '</svg>';
}

