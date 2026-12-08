<?php
/**
 * Modèle AffectationZone : table `affectation_zone`.
 * Le plombier est un utilisateur existant (USER_TABLE) : pas d'entité Plombier.
 */
class AffectationZone
{
    private PDO $db;

    public function __construct() { $this->db = Database::get(); }

    /** Base de la jointure Affectation → Zone + Utilisateur. */
    private function baseSelect(): string
    {
        return "SELECT a.*, z.nom AS zone_nom, z.code AS zone_code, z.gouvernorat AS zone_gouvernorat,
                       u." . USER_NOM . " AS plombier_nom, u." . USER_PRENOM . " AS plombier_prenom,
                       u." . USER_EMAIL . " AS plombier_email
                FROM affectation_zone a
                JOIN zone z ON z.id_zone = a.id_zone
                JOIN " . USER_TABLE . " u ON u." . USER_ID . " = a.id_utilisateur";
    }

    public function all(array $f = []): array
    {
        $sql = $this->baseSelect() . " WHERE 1=1";
        $p = [];
        if (!empty($f['id_zone'])) { $sql .= " AND a.id_zone = :zone";     $p[':zone'] = (int)$f['id_zone']; }
        if (!empty($f['statut']))  { $sql .= " AND a.statut = :statut";    $p[':statut'] = $f['statut']; }
        if (!empty($f['q'])) {
            $sql .= " AND (u." . USER_NOM . " LIKE :q1 OR u." . USER_PRENOM . " LIKE :q2 OR z.nom LIKE :q3)";
            $p[':q1'] = $p[':q2'] = $p[':q3'] = '%' . $f['q'] . '%';
        }
        $sql .= " ORDER BY FIELD(a.statut,'active','suspendue','terminee'), z.nom, u." . USER_NOM;
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function byZone(int $idZone): array
    {
        $st = $this->db->prepare($this->baseSelect() . " WHERE a.id_zone = :z ORDER BY FIELD(a.statut,'active','suspendue','terminee'), a.date_debut DESC");
        $st->execute([':z' => $idZone]);
        return $st->fetchAll();
    }

    public function byUser(int $idUser): array
    {
        $st = $this->db->prepare($this->baseSelect() . " WHERE a.id_utilisateur = :u ORDER BY FIELD(a.statut,'active','suspendue','terminee'), a.date_debut DESC");
        $st->execute([':u' => $idUser]);
        return $st->fetchAll();
    }

    /** Front Office : plombiers actifs groupés par zone (une seule requête). */
    public function activesParZone(): array
    {
        $rows = $this->db->query($this->baseSelect() . " WHERE a.statut = 'active' ORDER BY u." . USER_NOM)->fetchAll();
        $out = [];
        foreach ($rows as $r) { $out[$r['id_zone']][] = $r; }
        return $out;
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare("SELECT * FROM affectation_zone WHERE id_affectation = :id");
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare(
            "INSERT INTO affectation_zone (id_zone, id_utilisateur, date_debut, date_fin, statut, commentaire)
             VALUES (:z, :u, :deb, :fin, :statut, :com)");
        $st->execute($this->bind($d));
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare(
            "UPDATE affectation_zone SET id_zone=:z, id_utilisateur=:u, date_debut=:deb, date_fin=:fin,
                    statut=:statut, commentaire=:com WHERE id_affectation=:id");
        $st->execute($this->bind($d) + [':id' => $id]);
    }

    public function delete(int $id): void
    {
        $st = $this->db->prepare("DELETE FROM affectation_zone WHERE id_affectation = :id");
        $st->execute([':id' => $id]);
    }

    public function terminer(int $id): void
    {
        $st = $this->db->prepare("UPDATE affectation_zone SET statut='terminee', date_fin = CURDATE() WHERE id_affectation = :id");
        $st->execute([':id' => $id]);
    }

    /* ----------------- Règles métiers : requêtes de contrôle ----------------- */

    /** Nombre d'affectations actives d'une zone (capacité). */
    public function countActiveZone(int $idZone, ?int $exceptId = null): int
    {
        $sql = "SELECT COUNT(*) FROM affectation_zone WHERE id_zone = :z AND statut = 'active'";
        $p = [':z' => $idZone];
        if ($exceptId) { $sql .= " AND id_affectation <> :id"; $p[':id'] = $exceptId; }
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return (int)$st->fetchColumn();
    }

    /** Nombre de zones actives d'un plombier (charge de travail). */
    public function countActiveUser(int $idUser, ?int $exceptId = null): int
    {
        $sql = "SELECT COUNT(*) FROM affectation_zone WHERE id_utilisateur = :u AND statut = 'active'";
        $p = [':u' => $idUser];
        if ($exceptId) { $sql .= " AND id_affectation <> :id"; $p[':id'] = $exceptId; }
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return (int)$st->fetchColumn();
    }

    /** Le plombier est-il déjà affecté (actif ou suspendu) à cette zone ? */
    public function dejaAffecte(int $idUser, int $idZone, ?int $exceptId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM affectation_zone
                WHERE id_utilisateur = :u AND id_zone = :z AND statut IN ('active','suspendue')";
        $p = [':u' => $idUser, ':z' => $idZone];
        if ($exceptId) { $sql .= " AND id_affectation <> :id"; $p[':id'] = $exceptId; }
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return (int)$st->fetchColumn() > 0;
    }

    /** Vérifie que l'utilisateur existe ET possède le rôle plombier. */
    public function estPlombier(int $idUser): bool
    {
        $st = $this->db->prepare("SELECT COUNT(*) FROM " . USER_TABLE . " WHERE " . USER_ID . " = :id AND " . USER_ROLE . " = :r");
        $st->execute([':id' => $idUser, ':r' => ROLE_PLOMBIER]);
        return (int)$st->fetchColumn() > 0;
    }

    /**
     * Règle avancée : clôture automatique des affectations dont la date de fin est dépassée.
     * Appelée avant l'affichage des listes.
     */
    public function cloturerExpirees(): int
    {
        return $this->db->exec("UPDATE affectation_zone SET statut='terminee'
                                WHERE statut='active' AND date_fin IS NOT NULL AND date_fin < CURDATE()");
    }

    /**
     * Plombiers (utilisateurs de rôle plombier) avec leur charge actuelle,
     * triés du moins chargé au plus chargé => base de la suggestion d'affectation.
     */
    public function plombiers(): array
    {
        $sql = "SELECT u." . USER_ID . " AS id, u." . USER_NOM . " AS nom, u." . USER_PRENOM . " AS prenom,
                       u." . USER_EMAIL . " AS email, COUNT(a.id_affectation) AS charge
                FROM " . USER_TABLE . " u
                LEFT JOIN affectation_zone a ON a.id_utilisateur = u." . USER_ID . " AND a.statut = 'active'
                WHERE u." . USER_ROLE . " = :r
                GROUP BY u." . USER_ID . ", u." . USER_NOM . ", u." . USER_PRENOM . ", u." . USER_EMAIL . "
                ORDER BY charge ASC, u." . USER_NOM;
        $st = $this->db->prepare($sql);
        $st->execute([':r' => ROLE_PLOMBIER]);
        return $st->fetchAll();
    }

    private function bind(array $d): array
    {
        return [
            ':z'      => (int)$d['id_zone'],
            ':u'      => (int)$d['id_utilisateur'],
            ':deb'    => $d['date_debut'],
            ':fin'    => $d['date_fin'] !== '' ? $d['date_fin'] : null,
            ':statut' => $d['statut'],
            ':com'    => $d['commentaire'] !== '' ? $d['commentaire'] : null,
        ];
    }
}
