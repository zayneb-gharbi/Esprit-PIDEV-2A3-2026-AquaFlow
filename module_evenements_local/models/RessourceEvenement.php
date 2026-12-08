<?php
// Entité RessourceEvenement + validation simple
class RessourceEvenement
{
    public const TYPES = ['materiel' => 'Matériel', 'salle' => 'Salle', 'personnel' => 'Personnel', 'vehicule' => 'Véhicule', 'communication' => 'Communication'];
    public const STATUTS = ['reserve' => 'Réservé', 'confirme' => 'Confirmé'];

    public function __construct(
        public ?int $id = null,
        public int $evenement_id = 0,
        public string $nom = '',
        public string $type = 'materiel',
        public int $quantite = 1,
        public float $cout_unitaire = 0,
        public string $statut = 'reserve'
    ) {}

    public static function fromPost(array $p): self
    {
        return new self(
            !empty($p['id']) ? (int)$p['id'] : null, (int)($p['evenement_id'] ?? 0), trim($p['nom'] ?? ''),
            $p['type'] ?? '', (int)($p['quantite'] ?? 0),
            (float)str_replace(',', '.', $p['cout_unitaire'] ?? '0'), $p['statut'] ?? ''
        );
    }

    public function valider(): array
    {
        $err = [];
        $len = mb_strlen($this->nom);
        if ($len < 2 || $len > 100) $err['nom'] = 'Le nom doit contenir 2 à 100 caractères.';
        if (!isset(self::TYPES[$this->type])) $err['type'] = 'Type invalide.';
        if ($this->quantite < 1 || $this->quantite > 10000) $err['quantite'] = 'Quantité entre 1 et 10000.';
        if ($this->cout_unitaire < 0 || $this->cout_unitaire > 1000000) $err['cout_unitaire'] = 'Coût invalide.';
        if (!isset(self::STATUTS[$this->statut])) $err['statut'] = 'Statut invalide.';
        if ($this->evenement_id < 1) $err['evenement_id'] = 'Choisissez un événement.';
        return $err;
    }
}
