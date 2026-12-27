<?php
namespace App\Controllers;
require_once __DIR__.'/FactureC.php';
require_once __DIR__.'/FacturePdf.php';
use App\Models\Facture;

class FacturationController extends Controller
{
    protected string $page='factures';
    protected string $title='Facturation | AquaFlow';

    private function acces(bool $admin = false): void
    {
        requireLogin();
        if (!in_array($_SESSION['role'] ?? '',$admin?['A']:['A','C'],true)) {
            http_response_code(403); exit('Accès interdit à la facturation.');
        }
        $this->office=$this->officeForSession();
    }

    private function id(array $input, string $key = 'id', bool $optionnel = false): int
    {
        if ($optionnel && (!isset($input[$key]) || $input[$key]==='')) return 0;
        $id=filter_var($input[$key] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if (!$id) throw new \DomainException('Identifiant invalide.');
        return $id;
    }

    private function charger(FactureC $c, int $id): array
    {
        return $c->detail($id,$_SESSION['role'],(int)$_SESSION['id_user']);
    }

    private function erreur(\Throwable $e): string
    {
        if ($e instanceof \OutOfBoundsException) { http_response_code(404); return $e->getMessage(); }
        if ($e instanceof \DomainException) { if (http_response_code()!==403) http_response_code(422); return $e->getMessage(); }
        http_response_code(500);
        error_log('Facturation : '.get_class($e).' '.$e->getCode());
        return 'Opération impossible. Vérifie la connexion MySQL et l’installation des tables de facturation.';
    }

    public function index(): void
    {
        $this->acces(); $c=new FactureC(); $rows=[]; $notifications=[]; $stats=[]; $error=''; $filters=[];
        try {
            foreach (['q','statut','emission_debut','emission_fin','periode_debut','periode_fin'] as $key) {
                $v=$_GET[$key] ?? '';
                if (!is_string($v) || strlen($v)>150) throw new \DomainException('Filtre invalide.');
                $filters[$key]=trim($v);
            }
            if ($filters['statut']!=='' && !in_array($filters['statut'],Facture::STATUTS,true)) throw new \DomainException('Statut invalide.');
            foreach ([['emission_debut','emission_fin'],['periode_debut','periode_fin']] as [$a,$b]) if ($filters[$a]!=='' && $filters[$b]!=='' && $filters[$a]>$filters[$b]) throw new \DomainException('Intervalle de dates inversé.');
            $rows=$c->liste($_SESSION['role'],(int)$_SESSION['id_user'],$filters);
            $all=$c->liste($_SESSION['role'],(int)$_SESSION['id_user']);
            $stats=$c->statistiques($all); $notifications=$c->notifications($all);
        } catch (\Throwable $e) { $error=$this->erreur($e); }
        $this->render('factures',['rows'=>$rows,'filters'=>$filters,'stats'=>$stats,'notifications'=>$notifications,'error'=>$error,'flash'=>takeFlash(),'admin'=>$_SESSION['role']==='A']);
    }

    public function formulaire(): void
    {
        $this->acces(true); $c=new FactureC(); $error=''; $id=0; $f=[]; $citoyens=[];
        try {
            $id=$this->id($_SERVER['REQUEST_METHOD']==='POST'?$_POST:$_GET,'id',true);
            if ($id) { $f=$this->charger($c,$id); if ($f['statut']!=='Brouillon') throw new \DomainException('Seul un brouillon est modifiable.'); }
            $citoyens=$c->citoyens();
            if ($_SERVER['REQUEST_METHOD']==='POST') {
                authPost(); $id=$c->enregistrer($_POST,$id);
                logActivity($_SESSION['id_user'],'FACTURE_ENREGISTREE','Facture #'.$id);
                setFlash('Brouillon enregistré. Ajoute ses lignes puis émets la facture.'); redirect('facture&id='.$id);
            }
        } catch (\Throwable $e) { $error=$this->erreur($e); if ($_SERVER['REQUEST_METHOD']==='POST') $f=array_filter($_POST,'is_string'); }
        $this->render('facture_form',['f'=>$f,'id'=>$id,'citoyens'=>$citoyens,'error'=>$error]);
    }

    public function detail(): void
    {
        $this->acces(); $f=null; $error=''; $edition=null;
        try {
            $c=new FactureC(); $f=$this->charger($c,$this->id($_GET));
            if (isset($_GET['ligne'])) {
                $id=$this->id($_GET,'ligne');
                foreach ($f['lignes'] as $l) if ((int)$l['id_ligne']===$id) $edition=$l;
                if (!$edition) throw new \OutOfBoundsException('Ligne introuvable.');
            }
        } catch (\Throwable $e) { $error=$this->erreur($e); }
        $this->render('facture_detail',['f'=>$f,'edition'=>$edition,'error'=>$error,'flash'=>takeFlash(),'admin'=>$_SESSION['role']==='A']);
    }

    public function action(): void
    {
        $this->acces(true); $error='';
        try {
            authPost(); $c=new FactureC(); $id=$this->id($_POST); $action=$_POST['action'] ?? '';
            if (!is_string($action)) throw new \DomainException('Action invalide.');
            if ($action==='ligne' || $action==='supprimer_ligne') $c->ligne($id,$_POST,$this->id($_POST,'id_ligne',true),$action==='supprimer_ligne');
            else {
                $regle=$_POST['montant_regle'] ?? '';
                if (!is_string($regle)) throw new \DomainException('Montant invalide.');
                $c->action($id,$action,trim($regle));
            }
            logActivity($_SESSION['id_user'],'FACTURE_'.strtoupper($action),'Facture #'.$id);
            setFlash('Opération enregistrée.'); redirect($action==='supprimer'?'factures':'facture&id='.$id);
        } catch (\Throwable $e) { $error=$this->erreur($e); }
        $this->render('facture_detail',['f'=>null,'edition'=>null,'error'=>$error,'flash'=>null,'admin'=>true]);
    }

    public function pdf(): void
    {
        $this->acces();
        try {
            $f=$this->charger(new FactureC(),$this->id($_GET));
            if ($f['statut']==='Brouillon') throw new \DomainException('Émets la facture avant de télécharger son PDF.');
            $pdf=(new FacturePdf())->generer($f);
            header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="facture-'.$f['reference'].'.pdf"'); header('Content-Length: '.strlen($pdf));
            echo $pdf;
        } catch (\Throwable $e) { $error=$this->erreur($e); $this->render('facture_detail',['f'=>null,'edition'=>null,'error'=>$error,'flash'=>null,'admin'=>$_SESSION['role']==='A']); }
    }
}
