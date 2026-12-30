<?php
// Entité Utilisateur (compte citoyen) + validation de l'inscription
class Utilisateur
{
    public function __construct(
        private ?int $id = null,
        private string $nom = '',
        private string $prenom = '',
        private string $email = '',
        private string $telephone = '',
        private string $mot_de_passe = '',
        private string $confirmation = '',
        private string $role = 'user'
    ) {}

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }

    public function getPrenom(): string { return $this->prenom; }
    public function setPrenom(string $prenom): void { $this->prenom = $prenom; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email = $email; }

    public function getTelephone(): string { return $this->telephone; }
    public function setTelephone(string $telephone): void { $this->telephone = $telephone; }

    public function getMotDePasse(): string { return $this->mot_de_passe; }
    public function setMotDePasse(string $mot_de_passe): void { $this->mot_de_passe = $mot_de_passe; }

    public function getConfirmation(): string { return $this->confirmation; }
    public function setConfirmation(string $confirmation): void { $this->confirmation = $confirmation; }

    public function getRole(): string { return $this->role; }
    public function setRole(string $role): void { $this->role = $role; }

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
