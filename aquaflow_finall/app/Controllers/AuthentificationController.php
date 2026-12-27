<?php
namespace App\Controllers;
require_once __DIR__.'/Controller.php';
require_once __DIR__.'/AuthentificationC.php';
require_once __DIR__.'/UtilisateurC.php';
require_once __DIR__.'/TotpC.php';
use DomainException;
class AuthentificationController extends Controller
{
    protected string $page='securite';
    protected string $title='Sécurité | AquaFlow';
    public function premierFacteur($user)
    {
        if (!$user || $user['statut']!=='actif') throw new DomainException('Compte indisponible.');
        $s=(new AuthentificationC())->lire($user['id_user']);
        $_SESSION=[]; session_regenerate_id(true);
        if ($s->getSecret()) {
            $_SESSION['auth_pending']=['id'=>(int)$user['id_user'],'version'=>$s->getVersion(),'expiration'=>time()+300,
                'password_hash'=>hash('sha256',$user['mot_de_passe'])];
            redirect('verification');
        }
        $this->terminer($user,$s->getVersion());
    }
    public function terminer($user,$version)
    {
        $_SESSION=[]; session_regenerate_id(true);
        foreach (['id_user','nom','prenom','role'] as $key) $_SESSION[$key]=$user[$key];
        $_SESSION['auth_version']=$version;
        $_SESSION['auth_time']=time();
        $_SESSION['auth_password_hash']=hash('sha256',$user['mot_de_passe']);
        logActivity((int)$user['id_user'],'Connexion','Connexion réussie');
        redirect($user['role']==='A'?'dashboard':'profile');
    }
    private function verifier($s,$code)
    {
        $c=new AuthentificationC(); $c->limiter('totp-'.$s->getIdUser());
        if (!$s->getSecret()) throw new DomainException('La double authentification n’est pas activée.');
        if (preg_match('/^[a-f0-9]{16}$/',$code) && $c->secours($s->getIdUser(),$code,$s->getVersion())) return;
        $totp=new TotpC();
        $pas=$totp->trouver($totp->dechiffrer($s->getSecret()),$code,$s->getDernierPas());
        if ($pas===null || !$c->consommer($s->getIdUser(),$pas,$s->getVersion())) throw new DomainException('Code incorrect ou déjà utilisé.');
    }
    public function verification(): void
    {
        if (!empty($_SESSION['id_user'])) redirect('profile');
        $pending=$_SESSION['auth_pending']??[];
        if (($pending['expiration']??0)<time()) { unset($_SESSION['auth_pending']); redirect('signin'); }
        $user=(new UtilisateurC())->getUtilisateur($pending['id']);
        $s=(new AuthentificationC())->lire($pending['id']);
        if (!$user || $user['statut']!=='actif' || $s->getVersion()!==$pending['version']
            || !hash_equals($pending['password_hash'],hash('sha256',$user['mot_de_passe']))) {
            $_SESSION=[]; redirect('signin');
        }
        $erreur='';
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            try { authPost(); $this->verifier($s,authChamp($_POST,'code',16)); $this->terminer($user,$s->getVersion()); }
            catch (DomainException $e) { $erreur=$e->getMessage(); }
        }
        $this->withNav=false;
        $this->render('verification',['erreur'=>$erreur]);
    }
    public function index(): void
    {
        requireLogin(); $id=(int)$_SESSION['id_user'];
        $c=new AuthentificationC(); $s=$c->lire($id); $totp=new TotpC(); $erreur='';
        $codes=$_SESSION['auth_codes']??[]; unset($_SESSION['auth_codes']);
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            try {
                authPost(); authRecente();
                $action=authChamp($_POST,'action',20);
                if ($action==='preparer' && !$s->getSecret()) {
                    $totp->chiffrer('verification');
                    $_SESSION['auth_setup']=['secret'=>$totp->base32(random_bytes(20)),'expiration'=>time()+600,'version'=>$s->getVersion(),'id'=>$id];
                } elseif ($action==='activer') {
                    $setup=$_SESSION['auth_setup']??[];
                    if (($setup['expiration']??0)<time() || ($setup['id']??0)!==$id || ($setup['version']??-1)!==$s->getVersion() || $s->getSecret()) throw new DomainException('Configuration expirée. Recommence.');
                    $c->limiter('setup-'.$id);
                    $pas=$totp->trouver($setup['secret'],authChamp($_POST,'code',6));
                    if ($pas===null) throw new DomainException('Code incorrect. Vérifie l’heure de ton téléphone.');
                    $codes=[]; for ($i=0;$i<8;$i++) $codes[]=bin2hex(random_bytes(8));
                    $c->activer($id,$totp->chiffrer($setup['secret']),$pas,$s->getVersion(),$codes);
                    $_SESSION['auth_version']=$s->getVersion()+1;
                    $_SESSION['auth_codes']=$codes; unset($_SESSION['auth_setup'],$_SESSION['oauth']);
                    logActivity($id,'Activation 2FA','Google Authenticator activé');
                } elseif ($action==='desactiver') {
                    $this->verifier($s,authChamp($_POST,'code',16));
                    $c->desactiver($id,$s->getVersion());
                    $_SESSION['auth_version']=$s->getVersion()+1;
                    unset($_SESSION['auth_setup'],$_SESSION['oauth']);
                    logActivity($id,'Désactivation 2FA','Google Authenticator désactivé');
                } else throw new DomainException('Action invalide.');
                redirect('securite');
            } catch (DomainException $e) { $erreur=$e->getMessage(); }
        }
        $setup=$_SESSION['auth_setup']??[];
        if (($setup['expiration']??0)<time()) $setup=[];
        $this->office=$this->officeForSession();
        $this->render('securite',['active'=>(bool)$s->getSecret(),'setup'=>$setup,'codes'=>$codes,'erreur'=>$erreur,
            'services'=>$c->services($id),'providers'=>authProviders()]);
    }
}
