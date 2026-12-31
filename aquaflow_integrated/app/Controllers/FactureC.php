<?php
namespace App\Controllers;
require_once __DIR__.'/../Models/Model.php';
require_once __DIR__.'/../Models/Facture.php';
require_once __DIR__.'/../Models/LigneFacture.php';
use App\Models\Model;
use App\Models\Facture;
use App\Models\LigneFacture;
use PDO;

class FactureC
{
    private PDO $db;
    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Model::getConnexion();
    }


    // Les modeles contiennent les donnees ; le controleur valide et calcule.
    private function dateValide(string $valeur): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        if (!$date || $date->format('Y-m-d') !== $valeur || $valeur < '1900-01-01') {
            throw new \DomainException('Date invalide (AAAA-MM-JJ).');
        }
        return $valeur;
    }

    private function validerFacture(Facture $facture): array
    {
        $champs = [
            'reference' => $facture->getReference(),
            'periode_debut' => $facture->getPeriodeDebut(),
            'periode_fin' => $facture->getPeriodeFin(),
            'date_echeance' => $facture->getDateEcheance(),
            'consommation_m3' => $facture->getConsommationM3(),
            'id_user' => $facture->getIdUser()
        ];
        $donnees = [];
        foreach ($champs as $champ => $valeur) {
            if (!is_string($valeur)) throw new \DomainException('Champ invalide : '.$champ);
            $donnees[$champ] = trim($valeur);
        }
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,49}$/D', $donnees['reference'])) {
            throw new \DomainException('Référence : 1 à 50 lettres, chiffres, tirets ou underscores.');
        }
        $donnees['id_user'] = filter_var($donnees['id_user'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$donnees['id_user']) throw new \DomainException('Choisis un citoyen.');
        foreach (['periode_debut', 'periode_fin', 'date_echeance'] as $champ) $this->dateValide($donnees[$champ]);
        if ($donnees['periode_fin'] < $donnees['periode_debut']) {
            throw new \DomainException('La fin de période doit suivre son début.');
        }
        if ($donnees['date_echeance'] < $donnees['periode_fin']) {
            throw new \DomainException('L’échéance doit suivre la période facturée.');
        }
        $donnees['consommation_m3'] = $this->formatDecimal($this->decimal($donnees['consommation_m3'], 2), 2);
        return $donnees;
    }

    private function statutAffiche(Facture $facture): string
    {
        $statut = $facture->getStatut();
        if (in_array($statut, ['Brouillon', 'Annulée', 'Payée'], true)) return $statut;
        if (substr($facture->getDateEcheance(), 0, 10) < date('Y-m-d')) return 'En retard';
        return $statut;
    }

    // Calculs en entiers : centiemes pour les quantites, millimes pour les montants.
    private function decimal(string $valeur, int $precision): int
    {
        if (str_starts_with($valeur, '.')) $valeur = '0'.$valeur;
        if (!preg_match('/^\d{1,8}(?:\.\d{1,'.$precision.'})?$/D', $valeur)) {
            throw new \DomainException('Nombre invalide : '.$precision.' décimales au maximum.');
        }
        $parties = explode('.', $valeur);
        $entier = (int)$parties[0] * (10 ** $precision) + (int)str_pad($parties[1] ?? '', $precision, '0');
        if ($entier > 9999999999) throw new \DomainException('Montant ou quantité trop élevé.');
        return $entier;
    }

    private function formatDecimal(int $valeur, int $precision = 3): string
    {
        $base = 10 ** $precision;
        return intdiv($valeur, $base).'.'.str_pad((string)($valeur % $base), $precision, '0', STR_PAD_LEFT);
    }

    private function validerLigne(LigneFacture $ligne): array
    {
        $champs = [
            'designation' => $ligne->getDesignation(),
            'categorie' => $ligne->getCategorie(),
            'quantite' => $ligne->getQuantite(),
            'prix_unitaire' => $ligne->getPrixUnitaire()
        ];
        foreach ($champs as $champ => $valeur) {
            if (!is_string($valeur)) throw new \DomainException('Champ manquant : '.$champ);
        }
        $designation = trim($ligne->getDesignation());
        if ($designation === '' || mb_strlen($designation) > 150 || preg_match('/[\x00-\x1f]/', $designation)) {
            throw new \DomainException('Désignation obligatoire, 150 caractères maximum.');
        }
        $categorie = $ligne->getCategorie();
        if (!in_array($categorie, ['consommation', 'redevance', 'taxe', 'autre'], true)) {
            throw new \DomainException('Catégorie invalide.');
        }
        $quantite = $this->decimal(trim($ligne->getQuantite()), 2);
        $unitaire = $this->decimal(trim($ligne->getPrixUnitaire()), 3);
        if ($quantite <= 0) throw new \DomainException('La quantité doit être positive.');
        if ($unitaire > 0 && $quantite > intdiv(9999999999 * 100 + 49, $unitaire)) {
            throw new \DomainException('Montant de ligne trop élevé.');
        }
        $total = intdiv($quantite * $unitaire + 50, 100);
        return [
            'designation' => $designation,
            'categorie' => $categorie,
            'quantite' => $this->formatDecimal($quantite, 2),
            'prix_unitaire' => $this->formatDecimal($unitaire),
            'montant_ligne' => $this->formatDecimal($total)
        ];
    }

    private function requete(string $sql, array $params = []): \PDOStatement
    {
        $q = $this->db->prepare($sql); $q->execute($params); return $q;
    }

    public function citoyens(): array
    {
        return $this->requete("SELECT id_user,nom,prenom,email FROM utilisateur WHERE role='C' AND statut='actif' ORDER BY nom,prenom")->fetchAll();
    }

    public function liste(string $role, int $user, array $filters = []): array
    {
        if (!in_array($role,['A','C'],true)) throw new \DomainException('Accès interdit.');
        $sql = "SELECT f.*,u.nom,u.prenom,u.email,COALESCE(l.nombre,0) AS nombre_lignes FROM facture f INNER JOIN utilisateur u ON u.id_user=f.id_user LEFT JOIN (SELECT id_facture,COUNT(*) nombre FROM ligne_facture GROUP BY id_facture) l ON l.id_facture=f.id_facture WHERE 1=1";
        $params = [];
        if ($role === 'C') { $sql .= " AND f.id_user=:user_id AND f.statut<>'Brouillon'"; $params['user_id']=$user; }
        if (($filters['q'] ?? '') !== '') {
            $sql .= ' AND (LOWER(f.reference) LIKE :ref OR LOWER(u.nom) LIKE :nom OR LOWER(u.prenom) LIKE :prenom OR f.id_facture=:id_search)';
            $search = '%'.strtolower($filters['q']).'%';
            $params += ['ref'=>$search,'nom'=>$search,'prenom'=>$search,'id_search'=>ctype_digit($filters['q'])?(int)$filters['q']:-1];
        }
        foreach (['emission_debut'=>['date_emission','>='],'emission_fin'=>['date_emission','<='],'periode_debut'=>['periode_fin','>='],'periode_fin'=>['periode_debut','<=']] as $key=>$rule) {
            if (($filters[$key] ?? '') !== '') {
                $this->dateValide($filters[$key]);
                $sql .= " AND f.{$rule[0]} {$rule[1]} CAST(:$key AS DATE)"; $params[$key]=$filters[$key];
            }
        }
        $rows = $this->requete($sql.' ORDER BY f.id_facture DESC',$params)->fetchAll();
        foreach ($rows as &$row) $row['statut_affiche']=$this->statutAffiche(new Facture($row));
        unset($row);
        if (($filters['statut'] ?? '') !== '') {
            $selection = [];
            foreach ($rows as $row) {
                if ($row['statut_affiche'] === $filters['statut']) $selection[] = $row;
            }
            $rows = $selection;
        }
        return $rows;
    }

    public function detail(int $id, string $role, int $user): array
    {
        if (!in_array($role,['A','C'],true)) throw new \DomainException('Accès interdit.');
        $sql='SELECT f.*,u.nom,u.prenom,u.email,u.telephone FROM facture f INNER JOIN utilisateur u ON u.id_user=f.id_user WHERE f.id_facture=:id';
        $params=['id'=>$id];
        if ($role==='C') { $sql.=" AND f.id_user=:user_id AND f.statut<>'Brouillon'"; $params['user_id']=$user; }
        $row=$this->requete($sql,$params)->fetch();
        if (!$row) throw new \OutOfBoundsException('Facture introuvable.');
        $row['statut_affiche']=$this->statutAffiche(new Facture($row));
        $row['lignes']=$this->requete('SELECT * FROM ligne_facture WHERE id_facture=:id ORDER BY id_ligne',['id'=>$id])->fetchAll();
        return $row;
    }

    public function enregistrer(array $input, int $id = 0): int
    {
        $d=$this->validerFacture(new Facture($input));
        $this->db->beginTransaction();
        try {
            if ($id) $this->brouillon($id);
            if (!$this->requete("SELECT id_user FROM utilisateur WHERE id_user=:id AND role='C' AND statut='actif'",['id'=>$d['id_user']])->fetch()) throw new \DomainException('Citoyen actif introuvable.');
            if ($this->requete('SELECT id_facture FROM facture WHERE reference=:ref AND id_facture<>:id',['ref'=>$d['reference'],'id'=>$id])->fetch()) throw new \DomainException('Cette référence existe déjà.');
            if ($id) {
                $this->requete("UPDATE facture SET id_user=:id_user,reference=:reference,periode_debut=:periode_debut,periode_fin=:periode_fin,date_echeance=:date_echeance,consommation_m3=:consommation_m3 WHERE id_facture=:id",$d+['id'=>$id]);
            } else {
                $this->requete("INSERT INTO facture(id_user,reference,periode_debut,periode_fin,date_echeance,consommation_m3,montant_total,montant_regle,statut) VALUES(:id_user,:reference,:periode_debut,:periode_fin,:date_echeance,:consommation_m3,0,0,'Brouillon')",$d);
                $id=(int)$this->db->lastInsertId();
            }
            $this->db->commit(); return $id;
        } catch (\Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    private function verrouiller(int $id): array
    {
        $row=$this->requete('SELECT * FROM facture WHERE id_facture=:id FOR UPDATE',['id'=>$id])->fetch();
        if (!$row) throw new \OutOfBoundsException('Facture introuvable.');
        return $row;
    }

    private function brouillon(int $id): array
    {
        $row=$this->verrouiller($id);
        if ($row['statut']!=='Brouillon') throw new \DomainException('Seul un brouillon est modifiable. Annule la facture émise puis crée une facture corrigée.');
        return $row;
    }

    public function ligne(int $id, array $input, int $ligne = 0, bool $supprimer = false): void
    {
        $d=$supprimer?[]:$this->validerLigne(new LigneFacture($input));
        $this->db->beginTransaction();
        try {
            $this->brouillon($id);
            if ($ligne && !$this->requete('SELECT id_ligne FROM ligne_facture WHERE id_ligne=:ligne AND id_facture=:id',['ligne'=>$ligne,'id'=>$id])->fetch()) throw new \OutOfBoundsException('Ligne introuvable.');
            if ($supprimer) {
                if (!$ligne) throw new \DomainException('Ligne obligatoire.');
                $this->requete('DELETE FROM ligne_facture WHERE id_ligne=:ligne AND id_facture=:id',['ligne'=>$ligne,'id'=>$id]);
            } elseif ($ligne) {
                $this->requete('UPDATE ligne_facture SET designation=:designation,categorie=:categorie,quantite=:quantite,prix_unitaire=:prix_unitaire,montant_ligne=:montant_ligne WHERE id_ligne=:ligne AND id_facture=:id',$d+['ligne'=>$ligne,'id'=>$id]);
            } else {
                $this->requete('INSERT INTO ligne_facture(id_facture,designation,categorie,quantite,prix_unitaire,montant_ligne) VALUES(:id,:designation,:categorie,:quantite,:prix_unitaire,:montant_ligne)',$d+['id'=>$id]);
            }
            $this->recalculer($id); $this->db->commit();
        } catch (\Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    private function recalculer(int $id): string
    {
        $total=0;
        foreach ($this->requete('SELECT montant_ligne FROM ligne_facture WHERE id_facture=:id',['id'=>$id])->fetchAll() as $r) $total+=$this->decimal((string)$r['montant_ligne'],3);
        if ($total>9999999999) throw new \DomainException('Total trop élevé.');
        $valeur=$this->formatDecimal($total);
        $this->requete('UPDATE facture SET montant_total=:total WHERE id_facture=:id',['total'=>$valeur,'id'=>$id]);
        return $valeur;
    }

    public function action(int $id, string $action, string $regle = ''): void
    {
        $this->db->beginTransaction();
        try {
            $f=$this->verrouiller($id);
            if ($action==='supprimer') {
                $this->brouillon($id);
                $this->requete('DELETE FROM ligne_facture WHERE id_facture=:id',['id'=>$id]);
                $this->requete('DELETE FROM facture WHERE id_facture=:id',['id'=>$id]);
            } elseif ($action==='emettre') {
                $this->brouillon($id);
                if (substr($f['date_echeance'],0,10) < date('Y-m-d') || substr($f['periode_fin'],0,10) > date('Y-m-d')) throw new \DomainException('Vérifie la période et l’échéance avant émission.');
                $total=$this->recalculer($id);
                if ($this->decimal($total,3)<=0) throw new \DomainException('Ajoute des lignes avec un total positif avant émission.');
                $this->requete("UPDATE facture SET statut='Non payée',date_emission=:jour WHERE id_facture=:id",['jour'=>date('Y-m-d'),'id'=>$id]);
            } elseif ($action==='annuler') {
                if (in_array($f['statut'],['Brouillon','Annulée'],true) || $this->decimal((string)$f['montant_regle'],3)>0) throw new \DomainException('Annulation possible uniquement pour une facture émise sans règlement.');
                $this->requete("UPDATE facture SET statut='Annulée' WHERE id_facture=:id",['id'=>$id]);
            } elseif ($action==='reglement') {
                if (in_array($f['statut'],['Brouillon','Annulée'],true)) throw new \DomainException('Cette facture ne peut pas recevoir de règlement.');
                $montant=$this->decimal($regle,3); $total=$this->decimal((string)$f['montant_total'],3);
                if ($montant>$total) throw new \DomainException('Le montant réglé dépasse le total.');
                $statut=$montant===$total?'Payée':($montant>0?'Partiellement payée':'Non payée');
                $this->requete('UPDATE facture SET montant_regle=:regle,statut=:statut WHERE id_facture=:id',['regle'=>$this->formatDecimal($montant),'statut'=>$statut,'id'=>$id]);
            } else throw new \DomainException('Action inconnue.');
            $this->db->commit();
        } catch (\Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    public function statistiques(array $rows): array
    {
        $s=['nombre'=>count($rows),'facture'=>0,'regle'=>0,'impaye'=>0,'retard'=>0];
        foreach ($rows as $r) {
            if (in_array($r['statut'],['Brouillon','Annulée'],true)) continue;
            $total=$this->decimal((string)$r['montant_total'],3); $regle=$this->decimal((string)$r['montant_regle'],3);
            $s['facture']+=$total; $s['regle']+=$regle; $s['impaye']+=$total-$regle;
            if ($r['statut_affiche']==='En retard') $s['retard']++;
        }
        foreach (['facture','regle','impaye'] as $k) $s[$k]=$this->formatDecimal($s[$k]);
        return $s;
    }

    public function notifications(array $rows): array
    {
        $messages=[]; $today=date('Y-m-d'); $soon=date('Y-m-d',strtotime('+7 days')); $recent=date('Y-m-d',strtotime('-7 days'));
        foreach ($rows as $r) {
            if (in_array($r['statut'],['Annulée','Brouillon'],true)) continue;
            if (substr($r['date_emission'],0,10)>=$recent) $messages[]=['id'=>$r['id_facture'],'texte'=>'Nouvelle facture : '.$r['reference']];
            $due=substr($r['date_echeance'],0,10);
            if ($r['statut']!=='Payée' && $due>=$today && $due<=$soon) $messages[]=['id'=>$r['id_facture'],'texte'=>'Échéance proche : '.$r['reference'].' — '.$due];
            if ($r['statut_affiche']==='En retard') $messages[]=['id'=>$r['id_facture'],'texte'=>'Facture en retard : '.$r['reference']];
        }
        return $messages;
    }
}
