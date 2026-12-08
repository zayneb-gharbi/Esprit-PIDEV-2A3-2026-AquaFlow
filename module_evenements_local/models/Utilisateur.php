<?php
// Entité Utilisateur (compte citoyen) + validation de l'inscription
class Utilisateur
{
    public function __construct(
        public ?int $id = null,
        public string $nom = '',
        public string $prenom = '',
        public string $email = '',
        public string $telephone = '',
        public string $mot_de_passe = '',
        public string $confirmation = '',
        public string $role = 'user'
    ) {}

    public static function fromPost(array $p): self
    {
        return new self(null, trim($p['nom'] ?? ''), trim($p['prenom'] ?? ''), mb_strtolower(trim($p['email'] ?? '')),
            preg_replace('/\s+/', '', trim($p['telephone'] ?? '')), (string)($p['mot_de_passe'] ?? ''), (string)($p['confirmation'] ?? ''));
    }

    /** Rôles stockés en base (module utilisateurs du groupe) → rôles utilisés dans ce module */
    public const ROLES = ['A' => 'admin', 'P' => 'plombier', 'C' => 'user'];

    /** Ligne SQL de `utilisateur` → tableau uniforme : id, role (admin|plombier|user), actif (0|1) */
    public static function normaliser(array $r): array
    {
        $r['id'] = (int)($r['id_user'] ?? $r['id'] ?? 0);
        $r['role'] = self::ROLES[$r['role'] ?? ''] ?? ($r['role'] ?? 'user');
        $r['actif'] = ($r['statut'] ?? '') === 'actif' ? 1 : 0;
        return $r;
    }

    private const RE_NOM = '/^\p{L}[\p{L}\s\'-]{1,49}$/u';
    private const RE_TEL = '/^(\+216)?[0-9]{8}$/';

    /** Inscription complète (coordonnées + mot de passe) */
    public function valider(): array
    {
        $err = $this->validerCoordonnees();
        if (strlen($this->mot_de_passe) < 8 || !preg_match('/[A-Za-z]/', $this->mot_de_passe) || !preg_match('/\d/', $this->mot_de_passe))
            $err['mot_de_passe'] = 'Au moins 8 caractères, avec une lettre et un chiffre.';
        if ($this->mot_de_passe !== $this->confirmation) $err['confirmation'] = 'Les mots de passe ne correspondent pas.';
        return $err;
    }

    /** Coordonnées d'un participant (formulaire d'inscription sans compte) */
    public function validerCoordonnees(): array
    {
        $err = [];
        if (!preg_match(self::RE_NOM, $this->prenom)) $err['prenom'] = 'Prénom invalide (2 à 50 lettres).';
        if (!preg_match(self::RE_NOM, $this->nom)) $err['nom'] = 'Nom invalide (2 à 50 lettres).';
        if (!filter_var($this->email, FILTER_VALIDATE_EMAIL) || mb_strlen($this->email) > 120) $err['email'] = 'Adresse e-mail invalide.';
        if (!preg_match(self::RE_TEL, $this->telephone)) $err['telephone'] = 'Téléphone invalide (8 chiffres, ex. 22 123 456).';
        return $err;
    }
}
