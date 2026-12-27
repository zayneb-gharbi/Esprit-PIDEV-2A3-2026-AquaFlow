<?php
// Fonctions du module Zones / Affectations.
const MAX_ZONES_PAR_PLOMBIER = 3;

/** (page, action) => index.php?page=page[-action] */
function zurl(string $page, string $action = 'index', array $params = []): string
{
    if ($action !== 'index' && $action !== 'zones') $page .= '-' . $action;
    return BASE_URL . '?' . http_build_query(['page' => $page] + $params);
}

function zn_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function fmt_date(?string $d): string
{
    $t = $d ? strtotime($d) : false;
    return $t ? date('d/m/Y', $t) : '—';
}

function gouvernorats(): array
{
    return ['Ariana','Béja','Ben Arous','Bizerte','Gabès','Gafsa','Jendouba','Kairouan','Kasserine','Kébili',
            'Le Kef','Mahdia','La Manouba','Médenine','Monastir','Nabeul','Sfax','Sidi Bouzid','Siliana',
            'Sousse','Tataouine','Tozeur','Tunis','Zaghouan'];
}
