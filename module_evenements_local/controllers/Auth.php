<?php
// Rôles (admin, plombier, user) — contrôle côté serveur.
// Version sans écran de connexion : chaque interface ouvre automatiquement son compte de démonstration
// (back office = administrateur, front office = citoyen). Chaque interface a sa propre session.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Utilisateur.php';

class Auth
{
    /** Clé de session propre à l'interface (ESPACE défini par admin.php ou index.php) */
    private static function cle(): string { return 'user_' . (defined('ESPACE') ? ESPACE : 'front'); }

    /** Ouvre automatiquement le premier compte actif du rôle demandé (aucun mot de passe demandé) */
    public static function auto(string $role): void
    {
        if (self::estConnecte()) return;
        $code = array_search($role, Utilisateur::ROLES, true) ?: 'C';   // admin → 'A', plombier → 'P', user → 'C'
        $st = Database::pdo()->prepare("SELECT * FROM utilisateur WHERE role = ? AND statut = 'actif' ORDER BY id_user LIMIT 1");
        $st->execute([$code]);
        $u = $st->fetch();
        if (!$u) exit('Aucun compte de démonstration trouvé : importez sql/schema.sql dans phpMyAdmin.');
        self::connecter(Utilisateur::normaliser($u));
    }

    public static function user(): ?array { return $_SESSION[self::cle()] ?? null; }
    public static function id(): int { return (int)($_SESSION[self::cle()]['id'] ?? 0); }
    public static function role(): string { return $_SESSION[self::cle()]['role'] ?? ''; }
    public static function estConnecte(): bool { return isset($_SESSION[self::cle()]); }
    public static function estAdmin(): bool { return self::role() === 'admin'; }
    public static function estPlombier(): bool { return self::role() === 'plombier'; }
    public static function estStaff(): bool { return in_array(self::role(), ['admin', 'plombier'], true); }
    public static function estCitoyen(): bool { return self::role() === 'user'; }

    public static function connecter(array $u): void
    {
        session_regenerate_id(true);
        $_SESSION[self::cle()] = ['id' => (int)$u['id'], 'nom' => $u['nom'], 'prenom' => $u['prenom'], 'email' => $u['email'], 'role' => $u['role']];
    }

    public static function deconnecter(): void
    {
        unset($_SESSION[self::cle()]);
        session_regenerate_id(true);
    }

    /** Back office : réservé à l'administrateur et au plombier */
    public static function exigerStaff(): void
    {
        if (!self::estStaff()) {
            if (self::estConnecte()) flash('Cet espace est réservé au personnel.', 'err');
            redirect('admin.php?a=login');
        }
    }

    /** Opérations réservées à l'administrateur */
    public static function exigerAdmin(): void
    {
        self::exigerStaff();
        if (!self::estAdmin()) { flash('Action réservée à l\'administrateur.', 'err'); redirect('admin.php'); }
    }

    /** Un administrateur gère tout ; un plombier uniquement ses propres événements encore en attente de validation */
    public static function peutGererEvenement(array $ev): bool
    {
        if (self::estAdmin()) return true;
        return self::estPlombier() && (int)$ev['createur_id'] === self::id() && $ev['statut'] === 'en_attente';
    }
}
