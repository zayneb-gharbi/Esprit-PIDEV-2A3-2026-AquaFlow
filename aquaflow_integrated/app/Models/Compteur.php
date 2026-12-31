<?php
namespace App\Models;
use PDO;
class Compteur
{
    public function __construct(private PDO $db) {}
    private function filteredQuery(array $filters=[],?int $userId=null): array
    {
        $sql="SELECT c.id_compteur AS ID_COMPTEUR,c.numero_serie AS NUMERO_SERIE,c.adresse AS ADRESSE,c.ville AS VILLE,c.date_installation AS DATE_INSTALLATION,c.motif AS MOTIF,c.statut AS STATUT,c.id_user AS ID_USER,CONCAT(u.nom,' ',u.prenom) AS CITOYEN FROM compteur c JOIN utilisateur u ON u.id_user=c.id_user WHERE 1=1"; $p=[];
        if($userId!==null){$sql.=' AND c.id_user=:scope_user';$p['scope_user']=$userId;}
        if(!empty($filters['numero'])){$sql.=' AND LOWER(c.numero_serie) LIKE :numero';$p['numero']='%'.mb_strtolower(trim((string)$filters['numero']),'UTF-8').'%';}
        if(!empty($filters['utilisateur']) && $userId===null){$sql.=' AND c.id_user=:filter_user';$p['filter_user']=(int)$filters['utilisateur'];}
        if(!empty($filters['ville'])){$sql.=' AND c.ville=:ville';$p['ville']=$filters['ville'];}
        if(!empty($filters['statut'])){$sql.=' AND c.statut=:statut';$p['statut']=$filters['statut'];}
        return [$sql,$p];
    }
    private function orderBy(string $sort,string $dir): string
    {
        $d=strtolower($dir)==='asc'?'ASC':'DESC';
        $cols=['numero'=>'UPPER(NUMERO_SERIE)','utilisateur'=>'UPPER(CITOYEN)','adresse'=>'UPPER(ADRESSE)','ville'=>'UPPER(VILLE)','installation'=>'DATE_INSTALLATION','motif'=>'UPPER(MOTIF)','statut'=>'UPPER(c.statut)'];
        $col=$cols[$sort]??'DATE_INSTALLATION';
        if($sort==='numero') return "REGEXP_REPLACE({$col}, '[0-9]+', '') {$d}, CAST(REGEXP_SUBSTR(NUMERO_SERIE,'[0-9]+') AS UNSIGNED) {$d}, ID_COMPTEUR DESC";
        return "{$col} {$d}, ID_COMPTEUR DESC";
    }
    public function all(string $q='',string $statut='',?int $userId=null): array { [$sql,$p]=$this->filteredQuery(['numero'=>$q,'statut'=>$statut],$userId);$sql.=' ORDER BY DATE_INSTALLATION DESC,ID_COMPTEUR DESC';$s=$this->db->prepare($sql);$s->execute($p);return $s->fetchAll(); }
    public function paginate(array $filters,?int $userId,int $page,int $size,string $sort='installation',string $dir='desc'): array { [$base,$p]=$this->filteredQuery($filters,$userId);$c=$this->db->prepare('SELECT COUNT(*) FROM ('.$base.') x');$c->execute($p);$total=(int)$c->fetchColumn();$sql=$base.' ORDER BY '.$this->orderBy($sort,$dir).' LIMIT :lim OFFSET :off';$s=$this->db->prepare($sql);foreach($p as $k=>$v)$s->bindValue(':'.$k,$v);$s->bindValue(':lim',$size,PDO::PARAM_INT);$s->bindValue(':off',(max(1,$page)-1)*$size,PDO::PARAM_INT);$s->execute();return ['items'=>$s->fetchAll(),'total'=>$total]; }
    public function allFiltered(array $filters,?int $userId,string $sort='installation',string $dir='desc'): array {[$sql,$p]=$this->filteredQuery($filters,$userId);$sql.=' ORDER BY '.$this->orderBy($sort,$dir);$s=$this->db->prepare($sql);$s->execute($p);return $s->fetchAll();}
    public function governorates(?int $userId=null): array {$sql='SELECT DISTINCT ville AS VILLE FROM compteur WHERE ville IS NOT NULL';$p=[];if($userId!==null){$sql.=' AND id_user=:id';$p['id']=$userId;}$sql.=' ORDER BY ville';$s=$this->db->prepare($sql);$s->execute($p);return array_column($s->fetchAll(),'VILLE');}
    public function find(int $id,?int $userId=null): ?array {$sql='SELECT id_compteur AS ID_COMPTEUR,numero_serie AS NUMERO_SERIE,adresse AS ADRESSE,ville AS VILLE,date_installation AS DATE_INSTALLATION,motif AS MOTIF,statut AS STATUT,id_user AS ID_USER FROM compteur WHERE id_compteur=:id';$p=['id'=>$id];if($userId!==null){$sql.=' AND id_user=:uid';$p['uid']=$userId;}$s=$this->db->prepare($sql);$s->execute($p);return $s->fetch()?:null;}
    public function save(array $data,?int $id=null): void {$p=['n'=>$data['numero_serie'],'a'=>$data['adresse'],'v'=>$data['ville'],'dt'=>$data['date_installation'],'m'=>$data['motif'],'s'=>$data['statut'],'uid'=>(int)$data['id_user']];if($id){$p['id']=$id;$sql='UPDATE compteur SET numero_serie=:n,adresse=:a,ville=:v,date_installation=:dt,motif=:m,statut=:s,id_user=:uid WHERE id_compteur=:id';}else{$sql='INSERT INTO compteur(numero_serie,adresse,ville,date_installation,motif,statut,id_user) VALUES(:n,:a,:v,:dt,:m,:s,:uid)';}$this->db->prepare($sql)->execute($p);}
    public function delete(int $id): void {$this->db->prepare('DELETE FROM compteur WHERE id_compteur=:id')->execute(['id'=>$id]);}
    public function count(?int $userId=null): int {if($userId===null)return (int)$this->db->query('SELECT COUNT(*) FROM compteur')->fetchColumn();$s=$this->db->prepare('SELECT COUNT(*) FROM compteur WHERE id_user=:id');$s->execute(['id'=>$userId]);return (int)$s->fetchColumn();}
    public function statusBreakdown(?int $userId=null,?string $ville=null): array {$sql='SELECT statut AS STATUT,COUNT(*) AS TOTAL FROM compteur WHERE 1=1';$p=[];if($userId!==null){$sql.=' AND id_user=:uid';$p['uid']=$userId;}if($ville){$sql.=' AND ville=:ville';$p['ville']=$ville;}$sql.=' GROUP BY statut ORDER BY statut';$s=$this->db->prepare($sql);$s->execute($p);return $s->fetchAll();}
    public function countByStatus(string $status,?int $userId=null,?string $ville=null): int {$sql='SELECT COUNT(*) FROM compteur WHERE statut=:status';$p=['status'=>$status];if($userId!==null){$sql.=' AND id_user=:uid';$p['uid']=$userId;}if($ville){$sql.=' AND ville=:ville';$p['ville']=$ville;}$s=$this->db->prepare($sql);$s->execute($p);return (int)$s->fetchColumn();}
}
