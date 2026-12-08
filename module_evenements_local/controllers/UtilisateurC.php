<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Utilisateur.php';

// Table `utilisateur` partagée avec le module du groupe (clé id_user, rôles A/P/C, statut).
// Les lignes retournées sont normalisées par Utilisateur::normaliser() : id, role (admin|plombier|user), actif (0|1).
class UtilisateurC
{
    private PDO $db;
    public function __construct() { $this->db = Database::pdo(); }

    private function un(string $sql, string|int $valeur): ?array
    {
        $st = $this->db->prepare($sql);
        $st->execute([$valeur]);
        $r = $st->fetch();
        return $r ? Utilisateur::normaliser($r) : null;
    }

    public function trouverParEmail(string $email): ?array
    {
        return $this->un('SELECT * FROM utilisateur WHERE email = ?', mb_strtolower(trim($email)));
    }

    public function trouverParTelephone(string $telephone): ?array
    {
        return $this->un('SELECT * FROM utilisateur WHERE telephone = ?', $telephone);
    }

    public function trouver(int $id): ?array
    {
        return $this->un('SELECT * FROM utilisateur WHERE id_user = ?', $id);
    }

    public function emailExiste(string $email): bool { return $this->trouverParEmail($email) !== null; }

    public function creer(Utilisateur $u): void
    {
        $st = $this->db->prepare("INSERT INTO utilisateur (nom,prenom,email,telephone,mot_de_passe,role,statut) VALUES (?,?,?,?,?,'C','actif')");
        $st->execute([$u->nom, $u->prenom, $u->email, $u->telephone, password_hash($u->mot_de_passe, PASSWORD_DEFAULT)]);
    }

    /** Retourne l'utilisateur si e-mail + mot de passe + rôle autorisé (admin|plombier|user) + compte actif, sinon null */
    public function authentifier(string $email, string $mdp, array $rolesAutorises): ?array
    {
        $u = $this->trouverParEmail($email);
        $ok = password_verify($mdp, $u['mot_de_passe'] ?? '$2y$10$abcdefghijklmnopqrstuuabcdefghijklmnopqrstuvwxyz01234');
        if (!$u || !$ok || !(int)$u['actif'] || !in_array($u['role'], $rolesAutorises, true)) return null;
        return $u;
    }
}
