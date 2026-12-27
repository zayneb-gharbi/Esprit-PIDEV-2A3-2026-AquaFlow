<?php
namespace App\Controllers;
require_once __DIR__.'/../Models/Model.php';
require_once __DIR__.'/../Models/Authentification.php';
use App\Models\Model;
use App\Models\Authentification;
use PDO;
use PDOException;
use DomainException;
class AuthentificationC
{
    private $db;
    public function __construct($db = null) { $this->db = $db ?? Model::getConnexion(); }
    public function lire($id)
    {
        $q=$this->db->prepare('SELECT * FROM aq_auth_securite WHERE id_user=:id');
        $q->execute(['id'=>$id]); $r=$q->fetch(PDO::FETCH_ASSOC);
        return new Authentification($id,$r['secret']??null,$r['dernier_pas']??-1,$r['version']??0);
    }
    public function initialiser($id)
    {
        $q=$this->db->prepare('SELECT id_user FROM aq_auth_securite WHERE id_user=:id');
        $q->execute(['id'=>$id]);
        if ($q->fetchColumn()!==false) return;
        try {
            $q=$this->db->prepare('INSERT INTO aq_auth_securite(id_user) VALUES(:id)');
            $q->execute(['id'=>$id]);
        } catch (PDOException $e) {
            $q=$this->db->prepare('SELECT id_user FROM aq_auth_securite WHERE id_user=:id');
            $q->execute(['id'=>$id]); if ($q->fetchColumn()===false) throw $e;
        }
    }
    public function limiter($cle, $maximum=5)
    {
        $cle=hash('sha256',$cle); $now=time();
        try {
            $q=$this->db->prepare('INSERT INTO aq_auth_limite(cle,debut,essais) VALUES(:cle,:debut,0)');
            $q->execute(['cle'=>$cle,'debut'=>$now]);
        } catch (PDOException $e) {
            $q=$this->db->prepare('SELECT cle FROM aq_auth_limite WHERE cle=:cle');
            $q->execute(['cle'=>$cle]); if ($q->fetchColumn()===false) throw $e;
        }
        $q=$this->db->prepare('UPDATE aq_auth_limite SET debut=:now, essais=0 WHERE cle=:cle AND debut<:expiration');
        $q->execute(['now'=>$now,'cle'=>$cle,'expiration'=>$now-300]);
        $q=$this->db->prepare('UPDATE aq_auth_limite SET essais=essais+1 WHERE cle=:cle AND essais<:maximum');
        $q->execute(['cle'=>$cle,'maximum'=>$maximum]);
        if ($q->rowCount()!==1) throw new DomainException('Trop de tentatives. Attends cinq minutes.');
    }
    public function activer($id,$secret,$pas,$version,$codes)
    {
        $this->initialiser($id); $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('UPDATE aq_auth_securite SET secret=:secret, dernier_pas=:pas, version=version+1 WHERE id_user=:id AND version=:version AND secret IS NULL');
            $q->execute(compact('secret','pas','id','version'));
            if ($q->rowCount()!==1) throw new DomainException('La configuration a changé. Reconnecte-toi.');
            foreach ($codes as $code) {
                $q=$this->db->prepare('INSERT INTO aq_auth_secours(id_user,empreinte) VALUES(:id,:empreinte)');
                $q->execute(['id'=>$id,'empreinte'=>hash('sha256',$code)]);
            }
            $this->db->commit();
        } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
    }
    public function consommer($id,$pas,$version)
    {
        $q=$this->db->prepare('UPDATE aq_auth_securite SET dernier_pas=:pas WHERE id_user=:id AND version=:version AND secret IS NOT NULL AND dernier_pas<:borne');
        $q->execute(['pas'=>$pas,'id'=>$id,'version'=>$version,'borne'=>$pas]);
        return $q->rowCount()===1;
    }
    public function secours($id,$code,$version)
    {
        $q=$this->db->prepare('DELETE FROM aq_auth_secours WHERE id_user=:id AND empreinte=:empreinte AND EXISTS (SELECT 1 FROM aq_auth_securite s WHERE s.id_user=aq_auth_secours.id_user AND s.version=:version AND s.secret IS NOT NULL)');
        $q->execute(['id'=>$id,'empreinte'=>hash('sha256',$code),'version'=>$version]);
        return $q->rowCount()===1;
    }
    public function desactiver($id,$version)
    {
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('UPDATE aq_auth_securite SET secret=NULL, dernier_pas=-1, version=version+1 WHERE id_user=:id AND version=:version');
            $q->execute(compact('id','version'));
            if ($q->rowCount()!==1) throw new DomainException('La configuration a changé.');
            $q=$this->db->prepare('DELETE FROM aq_auth_secours WHERE id_user=:id'); $q->execute(['id'=>$id]);
            $this->db->commit();
        } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
    }
    public function idSocial($fournisseur,$identifiant)
    {
        $q=$this->db->prepare('SELECT id_user FROM aq_auth_social WHERE fournisseur=:fournisseur AND identifiant=:identifiant');
        $q->execute(compact('fournisseur','identifiant')); return $q->fetchColumn();
    }
    public function associer($id,$fournisseur,$identifiant)
    {
        $q=$this->db->prepare('INSERT INTO aq_auth_social(id_user,fournisseur,identifiant) VALUES(:id,:fournisseur,:identifiant)');
        $q->execute(compact('id','fournisseur','identifiant'));
    }
    public function services($id)
    {
        $q=$this->db->prepare('SELECT fournisseur FROM aq_auth_social WHERE id_user=:id');
        $q->execute(['id'=>$id]); return $q->fetchAll(PDO::FETCH_COLUMN);
    }
}
