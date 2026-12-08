<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/RessourceEvenement.php';
require_once __DIR__ . '/Auth.php';

class RessourceEvenementC
{
    private PDO $db;
    public function __construct() { $this->db = Database::pdo(); }

    /** Permission vérifiée côté serveur : seules les écritures (ajout, modification, suppression) sont réservées à l'administrateur */
    private function exigerAdmin(): void
    {
        if (!Auth::estAdmin()) {
            http_response_code(403);
            exit('Action réservée à l\'administrateur.');
        }
    }

    /**
     * JOIN Evenement ⋈ RessourceEvenement, filtrable par événement, par type et par nom.
     * $publicOnly = true (front office) : uniquement les ressources d'événements publiés.
     */
    public function lister(int $evenementId = 0, string $q = '', string $type = '', bool $publicOnly = false): array
    {
        $filtreType = $type !== '' && isset(RessourceEvenement::TYPES[$type]);
        $sql = "SELECT r.*, e.titre AS evenement_titre, e.statut AS evenement_statut, e.date_debut, e.date_fin,
                       (r.quantite * r.cout_unitaire) AS cout_total
                FROM ressource_evenement r JOIN evenement e ON e.id = r.evenement_id
                WHERE r.nom LIKE :q" . ($evenementId ? ' AND r.evenement_id = :e' : '')
                . ($filtreType ? ' AND r.type = :t' : '')
                . ($publicOnly ? " AND e.statut NOT IN ('en_attente','rejete')" : '')
                . ' ORDER BY e.date_debut, r.nom';
        $st = $this->db->prepare($sql);
        $st->bindValue(':q', "%$q%");
        if ($evenementId) $st->bindValue(':e', $evenementId, PDO::PARAM_INT);
        if ($filtreType) $st->bindValue(':t', $type);
        $st->execute();
        return $st->fetchAll();
    }

    public function trouver(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM ressource_evenement WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function ajouter(RessourceEvenement $r): void
    {
        $this->exigerAdmin();
        $st = $this->db->prepare('INSERT INTO ressource_evenement (evenement_id,nom,type,quantite,cout_unitaire,statut) VALUES (?,?,?,?,?,?)');
        $st->execute([$r->evenement_id, $r->nom, $r->type, $r->quantite, $r->cout_unitaire, $r->statut]);
    }

    public function modifier(RessourceEvenement $r): void
    {
        $this->exigerAdmin();
        $st = $this->db->prepare('UPDATE ressource_evenement SET evenement_id=?,nom=?,type=?,quantite=?,cout_unitaire=?,statut=? WHERE id=?');
        $st->execute([$r->evenement_id, $r->nom, $r->type, $r->quantite, $r->cout_unitaire, $r->statut, $r->id]);
    }

    public function supprimer(int $id): void
    {
        $this->exigerAdmin();
        $this->db->prepare('DELETE FROM ressource_evenement WHERE id = ?')->execute([$id]);
    }

    /**
     * Règles métier :
     * 1. L'événement doit exister ; pas de ressource pour un événement terminé, annulé ou rejeté.
     * 2. Nom unique par événement.
     * 3. Une salle : quantité = 1.
     * 4. Personnel total affecté <= capacité de l'événement.
     */
    public function verifierRegles(RessourceEvenement $r): array
    {
        $err = [];
        $st = $this->db->prepare('SELECT statut, capacite_max, date_debut, date_fin FROM evenement WHERE id=?');
        $st->execute([$r->evenement_id]);
        $ev = $st->fetch();
        if (!$ev) return ['evenement_id' => 'Événement introuvable.'];

        if (in_array(phase($ev), ['termine', 'annule', 'rejete'], true))
            $err['evenement_id'] = 'Impossible de gérer des ressources pour un événement terminé, annulé ou rejeté.';

        $st = $this->db->prepare('SELECT COUNT(*) FROM ressource_evenement WHERE evenement_id=? AND nom=? AND id<>?');
        $st->execute([$r->evenement_id, $r->nom, (int)$r->id]);
        if ((int)$st->fetchColumn() > 0) $err['nom'] = 'Cette ressource existe déjà pour cet événement.';

        if ($r->type === 'salle' && $r->quantite !== 1) $err['quantite'] = 'Une salle a une quantité de 1.';

        if ($r->type === 'personnel') {
            $st = $this->db->prepare("SELECT COALESCE(SUM(quantite),0) FROM ressource_evenement WHERE evenement_id=? AND type='personnel' AND id<>?");
            $st->execute([$r->evenement_id, (int)$r->id]);
            if ((int)$st->fetchColumn() + $r->quantite > (int)$ev['capacite_max'])
                $err['quantite'] = 'Le personnel total dépasse la capacité de l\'événement (' . $ev['capacite_max'] . ').';
        }
        return $err;
    }
}
