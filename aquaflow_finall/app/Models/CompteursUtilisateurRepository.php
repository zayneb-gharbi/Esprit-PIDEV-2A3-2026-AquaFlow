<?php
namespace App\Models;
use PDO;

class CompteursUtilisateurRepository
{
    public function __construct(private PDO $db) {}

    public function all(): array
    {
        return $this->db->query("SELECT id_user AS ID_USER, nom AS NOM, prenom AS PRENOM, email AS EMAIL FROM utilisateur WHERE role='C' ORDER BY nom COLLATE utf8mb4_unicode_ci, prenom COLLATE utf8mb4_unicode_ci")->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st=$this->db->prepare("SELECT id_user AS ID_USER, nom AS NOM, prenom AS PRENOM, email AS EMAIL FROM utilisateur WHERE id_user=:id AND role='C'");
        $st->execute(['id'=>$id]); return $st->fetch() ?: null;
    }

    public function count(?string $governorate=null): int
    {
        if ($governorate===null || $governorate==='') return (int)$this->db->query("SELECT COUNT(*) FROM utilisateur WHERE role='C'")->fetchColumn();
        $st=$this->db->prepare('SELECT COUNT(DISTINCT id_user) FROM compteur WHERE ville=:ville'); $st->execute(['ville'=>$governorate]); return (int)$st->fetchColumn();
    }

    private function filteredQuery(array $filters): array
    {
        $sql="SELECT u.id_user AS ID_USER,u.nom AS NOM,u.prenom AS PRENOM,u.email AS EMAIL,u.telephone AS TELEPHONE,COALESCE(cm.nb_compteurs,0) AS NB_COMPTEURS,COALESCE(rv.nb_releves,0) AS NB_RELEVES,COALESCE(g.gouvernorats,'—') AS GOUVERNORATS
        FROM utilisateur u
        LEFT JOIN (SELECT id_user,COUNT(*) nb_compteurs FROM compteur GROUP BY id_user) cm ON cm.id_user=u.id_user
        LEFT JOIN (SELECT c.id_user,COUNT(r.id_releve) nb_releves FROM compteur c LEFT JOIN releve r ON r.id_compteur=c.id_compteur GROUP BY c.id_user) rv ON rv.id_user=u.id_user
        LEFT JOIN (SELECT id_user,GROUP_CONCAT(ville ORDER BY ville SEPARATOR ', ') gouvernorats FROM (SELECT DISTINCT id_user,ville FROM compteur) locations GROUP BY id_user) g ON g.id_user=u.id_user
        WHERE u.role='C'";
        $params=[];
        if (!empty($filters['nom'])) { $sql.=" AND (LOWER(CONCAT(u.prenom,' ',u.nom)) LIKE :n1 OR LOWER(CONCAT(u.nom,' ',u.prenom)) LIKE :n2)"; $v='%'.mb_strtolower(trim((string)$filters['nom']),'UTF-8').'%'; $params['n1']=$v; $params['n2']=$v; }
        if (!empty($filters['email'])) { $sql.=' AND LOWER(u.email) LIKE :email'; $params['email']='%'.mb_strtolower(trim((string)$filters['email']),'UTF-8').'%'; }
        if (!empty($filters['ville'])) { $sql.=' AND EXISTS(SELECT 1 FROM compteur cf WHERE cf.id_user=u.id_user AND cf.ville=:ville)'; $params['ville']=$filters['ville']; }
        return [$sql,$params];
    }

    public function paginate(array $filters,int $page,int $size,string $sort='nom',string $dir='asc'): array
    {
        [$base,$params]=$this->filteredQuery($filters); $cnt=$this->db->prepare('SELECT COUNT(*) FROM ('.$base.') x'); $cnt->execute($params); $total=(int)$cnt->fetchColumn();
        $cols=['nom'=>'NOM','email'=>'EMAIL','telephone'=>'TELEPHONE','ville'=>'GOUVERNORATS','compteurs'=>'NB_COMPTEURS','releves'=>'NB_RELEVES']; $col=$cols[$sort]??'NOM'; $direction=strtolower($dir)==='desc'?'DESC':'ASC';
        $st=$this->db->prepare($base." ORDER BY {$col} {$direction}, ID_USER ASC LIMIT :lim OFFSET :off"); foreach($params as $k=>$v)$st->bindValue(':'.$k,$v); $st->bindValue(':lim',$size,PDO::PARAM_INT); $st->bindValue(':off',(max(1,$page)-1)*$size,PDO::PARAM_INT); $st->execute(); return ['items'=>$st->fetchAll(),'total'=>$total];
    }

    public function governorates(): array { return array_column($this->db->query('SELECT DISTINCT ville AS VILLE FROM compteur WHERE ville IS NOT NULL ORDER BY ville')->fetchAll(),'VILLE'); }
}
