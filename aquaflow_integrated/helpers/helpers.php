<?php
// Fonctions globales partagees par l'application AquaFlow.
if (!defined('BASE_URL')) { define('BASE_URL', 'index.php'); }

// helpers.php : session securisee (workshop) + petites fonctions utilitaires

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off')?'1':'0');
ini_set('session.cookie_samesite', 'Lax');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// echappement XSS
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// redirection vers une page du routeur
function redirect($page)
{
    header('Location: index.php?page=' . $page);
    exit;
}

// ---------- CSRF (workshop) ----------
function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf($token)
{
    return is_string($token) && hash_equals(csrfToken(), $token);
}

// ---------- Messages flash (affiches une seule fois) ----------
function setFlash($text, $type = 'success')
{
    $_SESSION['flash'] = ['text' => $text, 'type' => $type];
}

function takeFlash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ---------- Protection des pages ----------
function requireLogin()
{
    if (empty($_SESSION['id_user'])) {
        redirect('signin');
    }
}

// ---------- Sidebar : lien actif (voir Views/*/partials/sidebar.php) ----------
function isActive($page, $currentPage)
{
    return $page === $currentPage ? 'active' : '';
}

// Journalisation centralisée des actions utilisateur.
function logActivity($idUser, $action, $description = null)
{
    if (!$idUser) return false;
    require_once dirname(__DIR__) . '/app/Models/Model.php';
    require_once dirname(__DIR__) . '/app/Models/Historique.php';
    require_once dirname(__DIR__) . '/app/Controllers/HistoriqueC.php';
    try {
        // l'entite porte les donnees, HistoriqueC fait l'INSERT (comme Utilisateur / UtilisateurC)
        $historique = new \App\Models\Historique(null, (int) $idUser, (string) $action, $description);
        return (new \App\Controllers\HistoriqueC())->addHistorique($historique);
    } catch (\Throwable $e) {
        error_log('Journalisation impossible: ' . $e->getMessage());
        return false;
    }
}

function localBaseUrl()
{
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (!is_string($host) || !preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(?::([0-9]{1,5}))?$/i', $host, $match)) {
        return '';
    }
    if (isset($match[2]) && ((int) $match[2] < 1 || (int) $match[2] > 65535)) return '';
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (!is_string($script) || strpos($script, "\\") !== false || preg_match('/[\x00-\x20?#]/', $script)) return '';
    $path = str_replace('\\', '/', dirname($script));
    if ($path === '.' || $path === '/') $path = '';
    if (strpos($path, '..') !== false || ($path !== '' && $path[0] !== '/')) return '';
    $scheme = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    return $scheme . '://' . strtolower($host) . rtrim($path, '/');
}
function authConfig()
{
    $config = require dirname(__DIR__).'/config/auth.local.example.php';
    $file = dirname(__DIR__).'/config/auth.local.php';
    if (is_file($file)) $config = array_replace($config, require $file);
    foreach (['base_url', 'google_id', 'google_secret', 'facebook_id', 'facebook_secret', 'facebook_version'] as $key) {
        $config[$key] = is_string($config[$key] ?? null) ? trim($config[$key]) : '';
    }
    $environmentUrl = getenv('APP_BASE_URL');
    if (is_string($environmentUrl) && trim($environmentUrl) !== '') $config['base_url'] = trim($environmentUrl);
    if ($config['base_url'] === '') $config['base_url'] = localBaseUrl();
    return $config;
}
function authCredentialReady($value)
{
    return is_string($value) && trim($value) !== '' && !preg_match('/REPLACE|YOUR_|CHANGEME|EXAMPLE/i', $value);
}
function authProviders()
{
    $config = authConfig();
    $providers = [];
    foreach (['google', 'facebook'] as $provider) {
        $providers[$provider] = authCredentialReady($config[$provider.'_id']) && authCredentialReady($config[$provider.'_secret']);
    }
    return $providers;
}
function authChamp($input,$key,$max)
{
    $v=$input[$key]??'';
    if (!is_string($v) || strlen($v)>$max) throw new \DomainException('Champ invalide : '.$key);
    return trim($v);
}
function authPost()
{
    if ($_SERVER['REQUEST_METHOD']!=='POST' || !is_string($_POST['csrf_token']??null) || !verifyCsrf($_POST['csrf_token'])) {
        http_response_code(403); throw new \DomainException('Formulaire expiré. Recharge la page.');
    }
}
function authRecente()
{
    if (empty($_SESSION['id_user']) || time()-($_SESSION['auth_time']??0)>300) throw new \DomainException('Déconnecte-toi puis reconnecte-toi pour modifier la sécurité.');
}
