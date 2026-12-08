<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Evenement.php';

class EvenementC
{
    private PDO $db;
    public function __construct() { $this->db = Database::pdo(); }

    /** Condition SQL d'une phase (calculée avec les dates, comme phase() en PHP) */
    private function condPhase(string $p): ?string
    {
        return match ($p) {
            'en_cours' => "(e.statut IN ('planifie','en_cours') AND e.date_debut <= NOW() AND e.date_fin >= NOW())",
            'planifie' => "(e.statut IN ('planifie','en_cours') AND e.date_debut > NOW())",
            'termine'  => "(e.statut = 'termine' OR (e.statut IN ('planifie','en_cours') AND e.date_fin < NOW()))",
            default    => null,
        };
    }

    // ---------- Accès aux données (requêtes préparées) ----------
    public function lister(string $q = '', string $phase = '', string $tri = 'date_debut', bool $publicOnly = false, int $createurId = 0): array
    {
        $tris = ['date_debut' => 'e.date_debut ASC', 'date_desc' => 'e.date_debut DESC', 'titre' => 'e.titre ASC', 'capacite_max' => 'e.capacite_max DESC'];
        $ordre = $tris[$tri] ?? $tris['date_debut'];
        $where = ['(e.titre LIKE :q1 OR e.lieu LIKE :q2)'];
        $params = [':q1' => "%$q%", ':q2' => "%$q%"];
        if ($phase !== '') {
            if ($c = $this->condPhase($phase)) $where[] = $c;
            elseif (isset(Evenement::STATUTS[$phase])) { $where[] = 'e.statut = :s'; $params[':s'] = $phase; }
        }
        if ($publicOnly) $where[] = "e.statut NOT IN ('en_attente','rejete')";
        if ($createurId) { $where[] = 'e.createur_id = :cid'; $params[':cid'] = $createurId; }
        // JOIN Evenement ⋈ RessourceEvenement : nombre de ressources, confirmées et coût total
        $sql = "SELECT e.*,
                  (SELECT COALESCE(SUM(p.nb_personnes),0) FROM participation p WHERE p.evenement_id = e.id) AS inscrits,
                  (SELECT CONCAT(u.prenom,' ',u.nom) FROM utilisateur u WHERE u.id_user = e.createur_id) AS createur,
                  COUNT(r.id) AS nb_ressources,
                  COALESCE(SUM(r.statut = 'confirme'),0) AS nb_confirmes,
                  COALESCE(SUM(r.quantite * r.cout_unitaire),0) AS cout_total
                FROM evenement e LEFT JOIN ressource_evenement r ON r.evenement_id = e.id
                WHERE " . implode(' AND ', $where) . " GROUP BY e.id ORDER BY $ordre";
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function trouver(int $id): ?array
    {
        $st = $this->db->prepare("SELECT e.*, (SELECT CONCAT(u.prenom,' ',u.nom) FROM utilisateur u WHERE u.id_user = e.createur_id) AS createur
                                  FROM evenement e WHERE e.id = ?");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function ajouter(Evenement $e, int $createurId): void
    {
        $st = $this->db->prepare('INSERT INTO evenement (titre,description,lieu,date_debut,date_fin,capacite_max,statut,categorie,createur_id)
                                  VALUES (?,?,?,?,?,?,?,?,?)');
        $st->execute([$e->titre, $e->description, $e->lieu, $e->date_debut, $e->date_fin, $e->capacite_max, $e->statut, $e->categorie, $createurId]);
    }

    public function modifier(Evenement $e): void
    {
        $st = $this->db->prepare('UPDATE evenement SET titre=?,description=?,lieu=?,date_debut=?,date_fin=?,capacite_max=?,statut=?,categorie=? WHERE id=?');
        $st->execute([$e->titre, $e->description, $e->lieu, $e->date_debut, $e->date_fin, $e->capacite_max, $e->statut, $e->categorie, $e->id]);
    }

    public function changerStatut(int $id, string $statut): void
    {
        $this->db->prepare('UPDATE evenement SET statut = ? WHERE id = ?')->execute([$statut, $id]);
    }

    public function supprimer(int $id): void
    {
        $this->db->prepare('DELETE FROM evenement WHERE id = ?')->execute([$id]); // ressources et inscriptions supprimées en cascade
    }

    /** Exécute une requête préparée et retourne la première ligne */
    private function ligne(string $sql, array $params = []): array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetch();
    }

    /** Indicateurs du tableau de bord (calculés en base, requêtes préparées ; $uid > 0 = événements d'un seul plombier) */
    public function stats(int $uid = 0): array
    {
        $w  = $uid ? ' WHERE createur_id = :uid' : '';
        $w2 = $uid ? ' WHERE e.createur_id = :uid' : '';
        $par = $uid ? [':uid' => $uid] : [];
        $e = $this->ligne("SELECT COUNT(*) AS total,
            COALESCE(SUM(statut IN ('planifie','en_cours') AND date_debut <= NOW() AND date_fin >= NOW()),0) AS en_cours,
            COALESCE(SUM(statut IN ('planifie','en_cours') AND date_debut > NOW()),0) AS planifies,
            COALESCE(SUM(statut = 'termine' OR (statut IN ('planifie','en_cours') AND date_fin < NOW())),0) AS termines,
            COALESCE(SUM(statut = 'annule'),0) AS annules,
            COALESCE(SUM(statut = 'en_attente'),0) AS attente,
            COALESCE(SUM(statut = 'rejete'),0) AS rejetes
            FROM evenement$w", $par);
        $r = $this->ligne("SELECT COUNT(r.id) AS total, COALESCE(SUM(r.quantite * r.cout_unitaire),0) AS budget
            FROM ressource_evenement r JOIN evenement e ON e.id = r.evenement_id$w2", $par);
        $p = $this->ligne("SELECT COALESCE(SUM(p.nb_personnes),0) AS personnes
            FROM participation p JOIN evenement e ON e.id = p.evenement_id$w2", $par);
        return $e + ['ressources' => $r['total'], 'budget' => $r['budget'], 'personnes' => $p['personnes']];
    }

    public function compterAttente(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM evenement WHERE statut = 'en_attente'")->fetchColumn();
    }

    // ---------- Règles métier ----------
    /** Règles de suppression : pas d'événement en cours, ni avec participants/ressources confirmées (on l'annule plutôt) */
    public function peutSupprimer(array $ev): ?string
    {
        if (phase($ev) === 'en_cours') return 'Impossible de supprimer un événement en cours.';
        if (in_array($ev['statut'], ['en_attente', 'rejete'], true)) return null;
        $st = $this->db->prepare('SELECT COUNT(*) FROM participation WHERE evenement_id = ?');
        $st->execute([$ev['id']]);
        if ((int)$st->fetchColumn() > 0 && !in_array($ev['statut'], ['annule', 'termine'], true))
            return 'Impossible : des participants sont inscrits. Annulez d\'abord l\'événement.';
        $st = $this->db->prepare("SELECT COUNT(*) FROM ressource_evenement WHERE evenement_id = ? AND statut = 'confirme'");
        $st->execute([$ev['id']]);
        if ((int)$st->fetchColumn() > 0) return 'Impossible : des ressources confirmées sont rattachées à cet événement.';
        return null;
    }

    /** Règles : capacité ≥ personnel affecté et ≥ inscrits ; un événement futur ne peut pas être « Terminé » */
    public function verifierRegles(Evenement $e): array
    {
        $err = [];
        if ($e->id) {
            $st = $this->db->prepare("SELECT COALESCE(SUM(quantite),0) FROM ressource_evenement WHERE evenement_id = ? AND type = 'personnel'");
            $st->execute([$e->id]);
            if ((int)$st->fetchColumn() > $e->capacite_max) $err['capacite_max'] = 'La capacité est inférieure au personnel déjà affecté.';
            $st = $this->db->prepare('SELECT COALESCE(SUM(nb_personnes),0) FROM participation WHERE evenement_id = ?');
            $st->execute([$e->id]);
            $ins = (int)$st->fetchColumn();
            if ($ins > $e->capacite_max && !isset($err['capacite_max']))
                $err['capacite_max'] = 'La capacité est inférieure au nombre de personnes déjà inscrites (' . $ins . ').';
        }
        if ($e->statut === 'termine' && strtotime($e->date_debut) > time())
            $err['statut'] = 'Un événement futur ne peut pas être marqué « Terminé ».';
        return $err;
    }
}
