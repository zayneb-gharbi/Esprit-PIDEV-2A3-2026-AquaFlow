<?php
namespace App\Models;

use PDO;
use InvalidArgumentException;

/**
 * Modèle AffectationZone : table `affectation_zone`.
 * Le plombier est un utilisateur existant ('utilisateur') : pas d'entité Plombier.
 */
class AffectationZone
{
    private PDO $db;

    // Attributs : une colonne de la table = un attribut privé
    private ?int $idAffectation = null;
    private int $idZone = 0;
    private int $idUtilisateur = 0;
    private string $dateDebut = '';
    private ?string $dateFin = null;
    private string $statut = 'active';
    private ?string $commentaire = null;

    public function __construct() { $this->db = Model::getConnexion(); }

    /* ----------------- Getters et Setters ----------------- */

    public function getIdAffectation(): ?int { return $this->idAffectation; }
    public function setIdAffectation(?int $idAffectation): void { $this->idAffectation = $idAffectation; }

    public function getIdZone(): int { return $this->idZone; }
    public function setIdZone(int $idZone): void { $this->idZone = $idZone; }

    public function getIdUtilisateur(): int { return $this->idUtilisateur; }
    public function setIdUtilisateur(int $idUtilisateur): void { $this->idUtilisateur = $idUtilisateur; }

    public function getDateDebut(): string { return $this->dateDebut; }
    public function setDateDebut(string $dateDebut): void { $this->dateDebut = $dateDebut; }

    public function getDateFin(): ?string { return $this->dateFin; }
    public function setDateFin(?string $dateFin): void { $this->dateFin = $dateFin === '' ? null : $dateFin; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }

    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): void { $this->commentaire = $commentaire === '' ? null : $commentaire; }

    /** Remplit l'objet à partir des données du formulaire (déjà validées). */
    public function hydrate(array $d): self
    {
        $this->setIdZone((int)$d['id_zone']);
        $this->setIdUtilisateur((int)$d['id_utilisateur']);
        $this->setDateDebut($d['date_debut']);
        $this->setDateFin($d['date_fin']);
        $this->setStatut($d['statut']);
        $this->setCommentaire($d['commentaire']);
        return $this;
    }

    /** Base de la jointure Affectation → Zone + Utilisateur. */
    private function baseSelect(): string
    {
        return "SELECT a.*, z.nom AS zone_nom, z.code AS zone_code, z.gouvernorat AS zone_gouvernorat,
                       u." . 'nom' . " AS plombier_nom, u." . 'prenom' . " AS plombier_prenom,
                       u." . 'email' . " AS plombier_email
                FROM affectation_zone a
                JOIN zone z ON z.id_zone = a.id_zone
                JOIN " . 'utilisateur' . " u ON u." . 'id_user' . " = a.id_utilisateur";
    }

    public function all(array $f = []): array
    {
        $sql = $this->baseSelect() . " WHERE 1=1";
        $p = [];
        if (!empty($f['id_zone'])) { $sql .= " AND a.id_zone = :zone";     $p[':zone'] = (int)$f['id_zone']; }
        if (!empty($f['statut']))  { $sql .= " AND a.statut = :statut";    $p[':statut'] = $f['statut']; }
        if (!empty($f['q'])) {
            $sql .= " AND (u." . 'nom' . " LIKE :q1 OR u." . 'prenom' . " LIKE :q2 OR z.nom LIKE :q3)";
            $p[':q1'] = $p[':q2'] = $p[':q3'] = '%' . $f['q'] . '%';
        }
        $sql .= " ORDER BY FIELD(a.statut,'active','suspendue','terminee'), z.nom, u." . 'nom';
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

    /** Front Office : plombiers actifs groupés par zone (une seule requête). */
    public function activesParZone(): array
    {
        $rows = $this->db->query($this->baseSelect() . " WHERE a.statut = 'active' AND u.statut = 'actif' ORDER BY u." . 'nom')->fetchAll();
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

    public function create(): int
    {
        $st = $this->db->prepare(
            "INSERT INTO affectation_zone (id_zone, id_utilisateur, date_debut, date_fin, statut, commentaire)
             VALUES (:z, :u, :deb, :fin, :statut, :com)");
        $st->execute($this->bind());
        return (int)$this->db->lastInsertId();
    }

    public function update(): void
    {
        $st = $this->db->prepare(
            "UPDATE affectation_zone SET id_zone=:z, id_utilisateur=:u, date_debut=:deb, date_fin=:fin,
                    statut=:statut, commentaire=:com WHERE id_affectation=:id");
        $st->execute($this->bind() + [':id' => $this->getIdAffectation()]);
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
        $st = $this->db->prepare("SELECT COUNT(*) FROM " . 'utilisateur' . " WHERE " . 'id_user' . " = :id AND " . 'role' . " = :r AND statut = 'actif'");
        $st->execute([':id' => $idUser, ':r' => 'P']);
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
        $sql = "SELECT u." . 'id_user' . " AS id, u." . 'nom' . " AS nom, u." . 'prenom' . " AS prenom,
                       u." . 'email' . " AS email, COUNT(a.id_affectation) AS charge
                FROM " . 'utilisateur' . " u
                LEFT JOIN affectation_zone a ON a.id_utilisateur = u." . 'id_user' . " AND a.statut = 'active'
                WHERE u." . 'role' . " = :r AND u.statut = 'actif'
                GROUP BY u." . 'id_user' . ", u." . 'nom' . ", u." . 'prenom' . ", u." . 'email' . "
                ORDER BY charge ASC, u." . 'nom';
        $st = $this->db->prepare($sql);
        $st->execute([':r' => 'P']);
        return $st->fetchAll();
    }

    private function bind(): array
    {
        return [
            ':z' => $this->getIdZone(),
            ':u' => $this->getIdUtilisateur(),
            ':deb' => $this->getDateDebut(),
            ':fin' => $this->getDateFin(),
            ':statut' => $this->getStatut(),
            ':com' => $this->getCommentaire(),
        ];
    }
}
