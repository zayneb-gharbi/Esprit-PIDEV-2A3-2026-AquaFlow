<?php
namespace App\Models;

use PDO;
use InvalidArgumentException;

/** Modèle Zone : accès PDO à la table `zone`. */
class Zone
{
    private PDO $db;

    // Attributs : une colonne de la table = un attribut privé
    private ?int $idZone = null;
    private string $nom = '';
    private string $code = '';
    private string $gouvernorat = '';
    private ?string $description = null;
    private int $capaciteMax = 1;
    private string $priorite = 'normale';
    private string $statut = 'active';

    public function __construct() { $this->db = Model::getConnexion(); }

    /* ----------------- Getters et Setters ----------------- */

    public function getIdZone(): ?int { return $this->idZone; }
    public function setIdZone(?int $idZone): void { $this->idZone = $idZone; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }

    public function getCode(): string { return $this->code; }
    public function setCode(string $code): void { $this->code = $code; }

    public function getGouvernorat(): string { return $this->gouvernorat; }
    public function setGouvernorat(string $gouvernorat): void { $this->gouvernorat = $gouvernorat; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): void { $this->description = $description === '' ? null : $description; }

    public function getCapaciteMax(): int { return $this->capaciteMax; }
    public function setCapaciteMax(int $capaciteMax): void { $this->capaciteMax = $capaciteMax; }

    public function getPriorite(): string { return $this->priorite; }
    public function setPriorite(string $priorite): void { $this->priorite = $priorite; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }

    /** Remplit l'objet à partir des données du formulaire (déjà validées). */
    public function hydrate(array $d): self
    {
        $this->setNom($d['nom']);
        $this->setCode($d['code']);
        $this->setGouvernorat($d['gouvernorat']);
        $this->setDescription($d['description']);
        $this->setCapaciteMax((int)$d['capacite_max']);
        $this->setPriorite($d['priorite']);
        $this->setStatut($d['statut']);
        return $this;
    }

    /** Liste des zones + nombre d'affectations actives (jointure LEFT JOIN). */
    public function all(array $f = []): array
    {
        $sql = "SELECT z.*, COUNT(a.id_affectation) AS nb_affectations
                FROM zone z
                LEFT JOIN affectation_zone a ON a.id_zone = z.id_zone AND a.statut = 'active'
                WHERE 1=1";
        $p = [];
        if (!empty($f['q']))           { $sql .= " AND (z.nom LIKE :q1 OR z.code LIKE :q2)"; $p[':q1'] = $p[':q2'] = '%' . $f['q'] . '%'; }
        if (!empty($f['statut']))      { $sql .= " AND z.statut = :statut";           $p[':statut'] = $f['statut']; }
        if (!empty($f['gouvernorat'])) { $sql .= " AND z.gouvernorat = :gouv";        $p[':gouv'] = $f['gouvernorat']; }
        $sql .= " GROUP BY z.id_zone ORDER BY z.nom";
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare("SELECT * FROM zone WHERE id_zone = :id");
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function create(): int
    {
        $st = $this->db->prepare(
            "INSERT INTO zone (nom, code, gouvernorat, description, capacite_max, priorite, statut)
             VALUES (:nom, :code, :gouv, :descr, :cap, :prio, :statut)");
        $st->execute($this->bind());
        return (int)$this->db->lastInsertId();
    }

    public function update(): void
    {
        $st = $this->db->prepare(
            "UPDATE zone SET nom=:nom, code=:code, gouvernorat=:gouv, description=:descr,
                    capacite_max=:cap, priorite=:prio, statut=:statut
             WHERE id_zone=:id");
        $st->execute($this->bind() + [':id' => $this->getIdZone()]);
    }

    public function delete(int $id): void
    {
        $st = $this->db->prepare("DELETE FROM zone WHERE id_zone = :id");
        $st->execute([':id' => $id]);
    }

    /** Unicité du nom / code (en excluant la zone en cours de modification). */
    public function exists(string $champ, string $valeur, ?int $exceptId = null): bool
    {
        if (!in_array($champ, ['nom', 'code'], true)) { throw new InvalidArgumentException('Champ invalide'); }
        $sql = "SELECT COUNT(*) FROM zone WHERE $champ = :v";
        $p = [':v' => $valeur];
        if ($exceptId) { $sql .= " AND id_zone <> :id"; $p[':id'] = $exceptId; }
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return (int)$st->fetchColumn() > 0;
    }

    /** Indicateurs pour les cartes KPI. */
    public function stats(): array
    {
        $r = $this->db->query("SELECT COUNT(*) AS total, COALESCE(SUM(statut='active'),0) AS actives FROM zone")->fetch();
        $couvertes = (int)$this->db->query(
            "SELECT COUNT(DISTINCT z.id_zone) FROM zone z
             JOIN affectation_zone a ON a.id_zone = z.id_zone AND a.statut='active'
             WHERE z.statut='active'")->fetchColumn();
        $aff = (int)$this->db->query("SELECT COUNT(*) FROM affectation_zone WHERE statut='active'")->fetchColumn();
        return [
            'total'        => (int)$r['total'],
            'actives'      => (int)$r['actives'],
            'couvertes'    => $couvertes,
            'sans_plombier'=> (int)$r['actives'] - $couvertes,   // règle avancée : zones à risque
            'affectations' => $aff,
        ];
    }

    /** Zones actives sans aucun plombier actif, haute priorité en premier (alerte). */
    public function zonesNonCouvertes(): array
    {
        return $this->db->query(
            "SELECT z.* FROM zone z
             LEFT JOIN affectation_zone a ON a.id_zone = z.id_zone AND a.statut='active'
             WHERE z.statut='active'
             GROUP BY z.id_zone
             HAVING COUNT(a.id_affectation) = 0
             ORDER BY FIELD(z.priorite,'haute','normale','basse'), z.nom")->fetchAll();
    }

    private function bind(): array
    {
        return [
            ':nom' => $this->getNom(),
            ':code' => $this->getCode(),
            ':gouv' => $this->getGouvernorat(),
            ':descr' => $this->getDescription(),
            ':cap' => $this->getCapaciteMax(),
            ':prio' => $this->getPriorite(),
            ':statut' => $this->getStatut(),
        ];
    }
}
