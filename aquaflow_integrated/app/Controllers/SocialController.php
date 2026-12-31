<?php
namespace App\Controllers;
require_once __DIR__.'/AuthentificationController.php';
use DomainException;
use PDOException;
class SocialController extends Controller
{
    protected string $title='Connexion externe | AquaFlow';
    private function utilisateur()
    {
        if (empty($_SESSION['id_user'])) return null;
        $u=(new UtilisateurC())->getUtilisateur($_SESSION['id_user']);
        if (!$u || $u['statut']!=='actif') throw new DomainException('Compte indisponible.');
        $u['id']=(int)$u['id_user'];
        $u['version']=(new AuthentificationC())->lire($u['id_user'])->getVersion();
        return $u;
    }
    private function erreur($message)
    {
        $this->withNav=false;
        $this->render('social_inscription',['erreur'=>$message,'inscription'=>false,'email'=>'']);
    }
    public function debut(): void
    {
        try {
            authPost();
            $provider=authChamp($_POST,'provider',10);
            if (!$this->disponible($provider)) throw new DomainException('Ce service n’est pas configuré : identifiant ou clé manquante. Consulte les services de connexion avec un compte administrateur.');
            unset($_SESSION['auth_pending'],$_SESSION['social_new']);
            $url=$this->commencer($provider,$this->utilisateur());
            header('Location: '.$url,true,303); exit;
        } catch (DomainException $e) { $this->erreur($e->getMessage()); }
    }
    public function callbackAction(): void
    {
        try { $this->retour($_GET,$this->utilisateur()); }
        catch (DomainException $e) { $this->erreur($e->getMessage()); }
        catch (PDOException $e) { $this->erreur('Association impossible. Ce service est peut-être déjà associé.'); }
    }
    public function disponible($provider)
    {
        return authProviders()[$provider] ?? false;
    }

    public function callback($provider)
    {
        $base = authConfig()['base_url'];
        if (!in_array($provider, ['google', 'facebook'], true)) throw new DomainException('Service inconnu.');
        $parts = parse_url($base);
        if (!$parts || !isset($parts['scheme'], $parts['host']) || isset($parts['query']) || isset($parts['fragment'])
            || isset($parts['user']) || ($parts['scheme'] !== 'https' && !($parts['scheme'] === 'http' && in_array($parts['host'],
            ['localhost', '127.0.0.1', '[::1]'], true)))) {
            throw new DomainException('Configure une adresse HTTPS ou localhost valide.');
        }
        return rtrim($base, '/') . '/index.php?page=oauth_callback&provider=' . $provider;
    }

    public function commencer($provider, $user)
    {
        if (!$this->disponible($provider)) {
            throw new DomainException('Ce service n’est pas encore configuré.');
        }
        if ($user) {
            authRecente();
        }
        $config = authConfig();
        $callback = $this->callback($provider);
        $local = localBaseUrl();
        if ($local !== '' && rtrim($config['base_url'], '/') !== $local) {
            throw new DomainException('Ouvre le site à l’adresse configurée : ' . $config['base_url'] . '/index.php');
        }
        if ($provider === 'facebook' && parse_url($callback, PHP_URL_SCHEME) !== 'https') {
            throw new DomainException('Facebook nécessite une adresse HTTPS fonctionnelle, enregistrée dans Meta. Consulte les services de connexion avec un compte administrateur.');
        }
        $state = bin2hex(random_bytes(32));
        $_SESSION['oauth'] = ['provider' => $provider, 'state' => $state, 'expires' => time() + 600, 'id' => $user ? (int) $user['id'] : null,
            'version' => $user ? (int) $user['version'] : null, 'redirect_uri' => $callback];
        $params = ['client_id' => $config[$provider . '_id'], 'redirect_uri' => $callback, 'state' => $state,
            'response_type' => 'code'];
        if ($provider === 'google') {
            $url = 'https://accounts.google.com/o/oauth2/v2/auth';
            $params['scope'] = 'openid email profile';
            $params['prompt'] = 'select_account';
            $params['nonce'] = bin2hex(random_bytes(32));
            $verifier = bin2hex(random_bytes(32));
            $_SESSION['oauth']['nonce'] = $params['nonce'];
            $_SESSION['oauth']['verifier'] = $verifier;
            $params['code_challenge'] = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'),
                '=');
            $params['code_challenge_method'] = 'S256';
        }
        else {
            if (!preg_match('/^v[0-9]+\.[0-9]+$/', $config['facebook_version'])) {
                throw new DomainException('Version Facebook invalide.');
            }
            $url = 'https://www.facebook.com/' . $config['facebook_version'] . '/dialog/oauth';
            $params['scope'] = !empty($config['facebook_email']) ? 'public_profile,email' : 'public_profile';
        }
        return $url . '?' . http_build_query($params);
    }

    protected function json($url, $post = null, $bearer = null)
    {
        if (!function_exists('curl_init')) {
            throw new DomainException('Active l’extension PHP curl.');
        }
        $curl = curl_init($url);
        $headers = ['Accept: application/json'];
        if ($bearer !== null) {
            $headers[] = 'Authorization: Bearer ' . $bearer;
        }
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 15,
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_HTTPHEADER => $headers,
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2]);
        if ($post !== null) {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $data = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $numero = curl_errno($curl);
        curl_close($curl);
        return $this->reponseExterne($url, $data, $status, $numero);
    }

    protected function reponseExterne($url, $data, $status, $numero)
    {
        $json = is_string($data) ? json_decode($data, true) : null;
        if ($numero === 0 && $status === 200 && is_array($json) && !isset($json['error'])) {
            return $json;
        }
        $provider = parse_url($url, PHP_URL_HOST) === 'graph.facebook.com' ? 'Facebook' : 'Google';
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $etape = str_ends_with($path, '/access_token') || str_ends_with($path, '/token') ? 'échange du code' : 'vérification du compte';
        if (str_ends_with($path, '/debug_token')) {
            $etape = 'vérification du jeton';
        } elseif (str_ends_with($path, '/me')) {
            $etape = 'lecture du profil';
        }
        $message = $provider . ' — ' . $etape . ' : ';
        if ($numero !== 0) {
            $raisons = [6 => 'serveur introuvable', 7 => 'connexion au serveur impossible',
                28 => 'délai dépassé', 35 => 'connexion TLS impossible',
                60 => 'PHP ne peut pas vérifier le certificat HTTPS distant',
                77 => 'fichier de certificats PHP absent ou illisible'];
            $message .= ($raisons[$numero] ?? 'erreur de communication') . ' (cURL ' . (int) $numero . ').';
        } else {
            $message .= 'réponse refusée ou invalide (HTTP ' . (int) $status;
            $erreur = is_array($json) ? ($json['error'] ?? null) : null;
            if (is_array($erreur) && is_int($erreur['code'] ?? null)) {
                $message .= ', code ' . $erreur['code'];
                if (is_int($erreur['error_subcode'] ?? null)) {
                    $message .= ', sous-code ' . $erreur['error_subcode'];
                }
                if ($provider === 'Facebook') {
                    if (is_bool($erreur['is_transient'] ?? null)) {
                        $message .= $erreur['is_transient'] ? ', temporaire selon Meta' : ', non temporaire selon Meta';
                    }
                    $description = is_string($erreur['message'] ?? null) ? strtolower($erreur['message']) : '';
                    if (str_contains($description, 'client secret')) {
                        $message .= ', clé secrète de l’application à vérifier';
                    } elseif (str_contains($description, 'redirect_uri') || str_contains($description, 'redirect uri')) {
                        $message .= ', adresse de retour à vérifier';
                    } elseif (str_contains($description, 'verification code')) {
                        $message .= ', code de connexion à renouveler';
                    }
                }
            } elseif (is_string($erreur) && in_array($erreur, ['invalid_client', 'invalid_grant', 'invalid_request',
                    'invalid_scope', 'unauthorized_client', 'access_denied', 'redirect_uri_mismatch',
                    'temporarily_unavailable', 'server_error'], true)) {
                $message .= ', ' . $erreur;
            }
            $message .= ').';
        }
        error_log($message);
        throw new DomainException($message);
    }

    private function decode64($value)
    {
        $result = base64_decode(strtr($value, '-_', '+/'), true);
        if ($result === false) {
            throw new DomainException('Identité Google invalide.');
        }
        return $result;
    }

    public function verifierGoogle($token, $nonce)
    {
        if (!is_string($token) || strlen($token) > 16000) {
            throw new DomainException('Identité Google invalide.');
        }
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new DomainException('Identité Google invalide.');
        }
        $header = json_decode($this->decode64($parts[0]), true);
        $claims = json_decode($this->decode64($parts[1]), true);
        if (!is_array($header) || !is_array($claims) || ($header['alg'] ?? '') !== 'RS256' || !is_string($header['kid'] ?? null)) {
            throw new DomainException('Identité Google invalide.');
        }
        $certs = $this->json('https://www.googleapis.com/oauth2/v1/certs');
        $cert = $certs[$header['kid']] ?? null;
        if (!is_string($cert) || openssl_verify($parts[0] . '.' . $parts[1], $this->decode64($parts[2]), $cert, OPENSSL_ALGO_SHA256) !== 1) {
            throw new DomainException('Signature Google invalide.');
        }
        $client = authConfig()['google_id'];
        if (!in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true) || ($claims['aud'] ?? '') !== $client
            || (isset($claims['azp']) && $claims['azp'] !== $client) || !is_int($claims['exp'] ?? null) || $claims['exp'] <= time()
            || !is_int($claims['iat'] ?? null) || $claims['iat'] > time() + 60 || !is_string($claims['nonce'] ?? null)
            || !hash_equals($nonce, $claims['nonce']) || ($claims['email_verified'] ?? false) !== true) {
            throw new DomainException('Identité Google expirée ou non vérifiée.');
        }
        return $claims;
    }

    public function retour($get, $user)
    {
        $session = $_SESSION['oauth'] ?? [];
        unset($_SESSION['oauth']);
        $provider = authChamp($get, 'provider', 20);
        $state = authChamp($get, 'state', 64);
        if (!$this->disponible($provider) || ($session['provider'] ?? '') !== $provider || ($session['expires'] ?? 0) < time()
            || $state === '' || !hash_equals($session['state'] ?? '', $state)) {
            throw new DomainException('Connexion externe expirée. Recommence.');
        }
        if (isset($get['error'])) {
            throw new DomainException('Connexion externe annulée.');
        }
        $code = authChamp($get, 'code', 4096);
        if ($code === '') {
            throw new DomainException('Code de connexion absent.');
        }
        $config = authConfig();
        $callback = $this->callback($provider);
        if (!is_string($session['redirect_uri'] ?? null) || !hash_equals($session['redirect_uri'], $callback)) {
            throw new DomainException('L’adresse du site a changé pendant la connexion. Recommence depuis la page de connexion.');
        }
        $params = ['client_id' => $config[$provider . '_id'], 'client_secret' => $config[$provider . '_secret'],
            'redirect_uri' => $session['redirect_uri'], 'code' => $code];
        if ($provider === 'google') {
            $params['grant_type'] = 'authorization_code';
            $params['code_verifier'] = $session['verifier'];
            $token = $this->json('https://oauth2.googleapis.com/token', $params);
            $info = $this->verifierGoogle($token['id_token'] ?? null, $session['nonce']);
            $subject = $info['sub'] ?? '';
        }
        else {
            $base = 'https://graph.facebook.com/' . $config['facebook_version'];
            $token = $this->json($base . '/oauth/access_token?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986));
            $access = $token['access_token'] ?? null;
            if (!is_string($access) || $access === '') {
                throw new DomainException('Jeton Facebook absent.');
            }
            $debug = $this->json($base . '/debug_token?' . http_build_query(['input_token' => $access]), null, $config['facebook_id'] . '|' . $config['facebook_secret']);
            $data = $debug['data'] ?? [];
            if (($data['is_valid'] ?? false) !== true || (string) ($data['app_id'] ?? '') !== (string) $config['facebook_id']
                || ($data['type'] ?? '') !== 'USER' || !isset($data['expires_at']) || ($data['expires_at'] != 0
                && $data['expires_at'] <= time()) || (isset($data['data_access_expires_at']) && $data['data_access_expires_at'] != 0
                && $data['data_access_expires_at'] <= time())) {
                throw new DomainException('Identité Facebook non vérifiée.');
            }
            $info = $this->json($base . '/me?' . http_build_query(['fields' => !empty($config['facebook_email']) ? 'id,name,email' : 'id,name', 'appsecret_proof' => hash_hmac('sha256',
                    $access, $config['facebook_secret'])]), null, $access);
            $subject = $info['id'] ?? '';
            if ((string) $subject !== (string) ($data['user_id'] ?? '')) {
                throw new DomainException('Identité Facebook incohérente.');
            }
        }
        if (!is_string($subject) || $subject === '' || strlen($subject) > 190) {
            throw new DomainException('Identifiant externe invalide.');
        }
        return $this->associer($provider, $subject, $info, $session, $user);
    }


    private function associer($provider,$subject,$info,$session,$user)
    {
        $c=new AuthentificationC(); $id=$c->idSocial($provider,$subject);
        if ($session['id']!==null) {
            authRecente();
            if (!$user || $user['id']!==$session['id'] || $user['version']!==$session['version']) throw new DomainException('Reconnecte-toi avant d’associer ce compte.');
            if ($id!==false && (int)$id!==$user['id']) throw new DomainException('Ce compte externe est déjà associé à un autre compte.');
            if ($id===false) $c->associer($user['id'],$provider,$subject);
            logActivity($user['id'],'Association externe','Service : '.$provider);
            redirect('securite');
        }
        if ($user) throw new DomainException('Déconnecte-toi pour changer de compte.');
        if ($id!==false) (new AuthentificationController())->premierFacteur((new UtilisateurC())->getUtilisateur($id));
        $email=strtolower(authChamp($info,'email',150));
        if ($email && (new UtilisateurC())->getUtilisateurByIdentifiant($email)) throw new DomainException('Cette adresse possède déjà un compte AquaFlow. Connecte-toi avec ton mot de passe puis utilise Sécurité → Associer.');
        $_SESSION['social_new']=['provider'=>$provider,'subject'=>$subject,'email'=>$email,'expiration'=>time()+600];
        redirect('social_inscription');
    }
    public function inscription(): void
    {
        $new=$_SESSION['social_new']??[];
        if (!empty($_SESSION['id_user'])) redirect('profile');
        if (($new['expiration']??0)<time()) { unset($_SESSION['social_new']); redirect('signin'); }
        $erreur=''; $email=$new['email'];
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            try {
                authPost();
                $nom=authChamp($_POST,'nom',100); $prenom=authChamp($_POST,'prenom',100);
                $telephone=authChamp($_POST,'telephone',30);
                $email=$new['email']?:strtolower(authChamp($_POST,'email',150));
                if ($nom==='' || $prenom==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9+ ()-]{8,20}$/',$telephone)) throw new DomainException('Vérifie ton nom, ton prénom, ton email et ton téléphone.');
                $uc=new UtilisateurC();
                if ($uc->getUtilisateurByIdentifiant($email) || $uc->getUtilisateurByIdentifiant($telephone)) throw new DomainException('Email ou téléphone déjà utilisé. Connecte-toi au compte existant puis associe le service dans Sécurité.');
                $db=\App\Models\Model::getConnexion(); $db->beginTransaction();
                try {
                    $u=new \App\Models\Utilisateur(null,$nom,$prenom,$email,$telephone,password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),'C',null,null,'actif');
                    if (!$uc->addUtilisateur($u)) throw new DomainException('Création impossible. Vérifie les contraintes de la base de données.');
                    $user=$uc->getUtilisateurByIdentifiant($telephone);
                    if (!$user) throw new DomainException('Compte créé introuvable.');
                    (new AuthentificationC($db))->associer($user['id_user'],$new['provider'],$new['subject']);
                    $db->commit();
                } catch (\Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
                unset($_SESSION['social_new']);
                logActivity((int)$user['id_user'],'Inscription','Compte citoyen créé via '.$new['provider']);
                (new AuthentificationController())->premierFacteur($user);
            } catch (DomainException $e) { $erreur=$e->getMessage(); }
            catch (PDOException $e) { $erreur='Création impossible : email, téléphone ou compte externe déjà utilisé.'; }
        }
        $this->withNav=false;
        $this->render('social_inscription',['erreur'=>$erreur,'inscription'=>true,'email'=>$email]);
    }
}
