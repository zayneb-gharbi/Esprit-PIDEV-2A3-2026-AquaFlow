<?php
require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../xlsx.php';

class ParticipationModel
{
    private PDO $db;
    public function __construct() { $this->db = Database::pdo(); }

    /** JOIN Participation ⋈ Utilisateur ⋈ Evenement (back office : coordonnées des participants) */
    public function lister(int $evenementId = 0, string $q = ''): array
    {
        $sql = "SELECT p.*, u.nom, u.prenom, u.email, u.telephone, e.titre AS evenement_titre
                FROM participation p JOIN utilisateur u ON u.id_user = p.utilisateur_id JOIN evenement e ON e.id = p.evenement_id
                WHERE (u.nom LIKE :q1 OR u.prenom LIKE :q2 OR u.email LIKE :q3 OR u.telephone LIKE :q4 OR CONCAT(u.prenom,' ',u.nom) LIKE :q5)" . ($evenementId ? ' AND p.evenement_id = :e' : '') .
               ' ORDER BY p.date_inscription DESC';
        $st = $this->db->prepare($sql);
        foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $k) $st->bindValue(":$k", "%$q%");
        if ($evenementId) $st->bindValue(':e', $evenementId, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    /** Événements auxquels un citoyen est inscrit */
    public function mesEvenements(int $userId): array
    {
        $st = $this->db->prepare("SELECT e.*, p.nb_personnes AS mes_places, p.date_inscription,
              (SELECT COALESCE(SUM(p2.nb_personnes),0) FROM participation p2 WHERE p2.evenement_id = e.id) AS inscrits
              FROM participation p JOIN evenement e ON e.id = p.evenement_id WHERE p.utilisateur_id = ? ORDER BY e.date_debut DESC");
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    public function inscriptionDe(int $userId, int $evenementId): ?array
    {
        $st = $this->db->prepare('SELECT *, (date_inscription >= NOW() - INTERVAL 24 HOUR) AS annulable
                                  FROM participation WHERE utilisateur_id = ? AND evenement_id = ?');
        $st->execute([$userId, $evenementId]);
        return $st->fetch() ?: null;
    }

    /** Le citoyen annule sa propre inscription, seulement dans les 24 heures qui suivent */
    public function annuler(int $userId, int $evenementId): bool
    {
        $st = $this->db->prepare('DELETE FROM participation
                                  WHERE utilisateur_id = ? AND evenement_id = ? AND date_inscription >= NOW() - INTERVAL 24 HOUR');
        $st->execute([$userId, $evenementId]);
        return $st->rowCount() === 1;
    }

    public function totalPlaces(int $evenementId): int
    {
        $st = $this->db->prepare('SELECT COALESCE(SUM(nb_personnes),0) FROM participation WHERE evenement_id = ?');
        $st->execute([$evenementId]);
        return (int)$st->fetchColumn();
    }

    public function supprimer(int $id): void
    {
        $this->db->prepare('DELETE FROM participation WHERE id = ?')->execute([$id]);
    }

    /**
     * Inscription d'un citoyen, dans une transaction (verrou sur l'événement : pas de dépassement de capacité
     * même avec des inscriptions simultanées). Règles :
     * 1. Événement publié (approuvé) et « À venir » ou « En cours » ; fermé s'il est terminé, annulé ou non approuvé.
     * 2. Un compte ne s'inscrit qu'une fois par événement (contrôle PHP + clé unique SQL).
     * 3. Le nombre de personnes (1 à 5) ne dépasse pas les places restantes.
     * @return string[] erreurs (vide si l'inscription est enregistrée)
     */
    public function inscrire(int $evenementId, int $userId, int $nb): array
    {
        if ($nb < 1 || $nb > 5) return ['nb_personnes' => 'Choisissez entre 1 et 5 personnes.'];
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT * FROM evenement WHERE id = ? FOR UPDATE');
            $st->execute([$evenementId]);
            $ev = $st->fetch();
            if (!$ev || in_array($ev['statut'], ['en_attente', 'rejete'], true)) return $this->echec('Événement introuvable ou non publié.');
            $ph = phase($ev);
            if ($ph === 'annule') return $this->echec('Cet événement est annulé : les inscriptions sont fermées.');
            if ($ph === 'termine') return $this->echec('Cet événement est terminé : les inscriptions sont closes.');

            $st = $this->db->prepare('SELECT COUNT(*) FROM participation WHERE evenement_id = ? AND utilisateur_id = ?');
            $st->execute([$evenementId, $userId]);
            if ((int)$st->fetchColumn() > 0) return $this->echec('Vous êtes déjà inscrit(e) à cet événement.');

            $st = $this->db->prepare('SELECT COALESCE(SUM(nb_personnes),0) FROM participation WHERE evenement_id = ?');
            $st->execute([$evenementId]);
            $reste = (int)$ev['capacite_max'] - (int)$st->fetchColumn();
            if ($reste <= 0) return $this->echec('Désolé, cet événement est complet.');
            if ($nb > $reste) return $this->echec('Il ne reste que ' . $reste . ' place(s).', 'nb_personnes');

            $this->db->prepare('INSERT INTO participation (evenement_id, utilisateur_id, nb_personnes) VALUES (?,?,?)')
                     ->execute([$evenementId, $userId, $nb]);
            $this->db->commit();
            return [];
        } catch (PDOException $ex) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($ex->getCode() === '23000') return ['global' => 'Vous êtes déjà inscrit(e) à cet événement.'];
            throw $ex;
        }
    }

    private function echec(string $msg, string $champ = 'global'): array
    {
        $this->db->rollBack();
        return [$champ => $msg];
    }

    public function exporterExcel(int $evenementId): void
    {
        $data = [['Événement', 'Nom', 'Prénom', 'E-mail', 'Téléphone', 'Personnes', 'Date inscription']];
        foreach ($this->lister($evenementId) as $r)
            $data[] = [$r['evenement_titre'], $r['nom'], $r['prenom'], $r['email'], $r['telephone'], (int)$r['nb_personnes'], $r['date_inscription']];
        $xlsx = xlsx($data, [42, 18, 16, 28, 14, 12, 20]);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="participants' . ($evenementId ? "_evenement_$evenementId" : '') . '.xlsx"');
        header('Content-Length: ' . strlen($xlsx));
        echo $xlsx;
    }
}
