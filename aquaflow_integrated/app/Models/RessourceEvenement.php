<?php
namespace App\Models;

// Entité RessourceEvenement + validation simple
class RessourceEvenement
{
    public const TYPES = ['materiel' => 'Matériel', 'salle' => 'Salle', 'personnel' => 'Personnel', 'vehicule' => 'Véhicule', 'communication' => 'Communication'];
    public const STATUTS = ['reserve' => 'Réservé', 'confirme' => 'Confirmé'];

    public function __construct(
        private ?int $id = null,
        private int $evenement_id = 0,
        private string $nom = '',
        private string $type = 'materiel',
        private int $quantite = 1,
        private float $cout_unitaire = 0,
        private string $statut = 'reserve'
    ) {}

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getEvenementId(): int { return $this->evenement_id; }
    public function setEvenementId(int $evenement_id): void { $this->evenement_id = $evenement_id; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): void { $this->type = $type; }

    public function getQuantite(): int { return $this->quantite; }
    public function setQuantite(int $quantite): void { $this->quantite = $quantite; }

    public function getCoutUnitaire(): float { return $this->cout_unitaire; }
    public function setCoutUnitaire(float $cout_unitaire): void { $this->cout_unitaire = $cout_unitaire; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }

    /** Construit l'objet à partir d'une ligne lue par PDO */
    public static function fromRow(array $r): self
    {
        return new self((int) $r['id'], (int) $r['evenement_id'], $r['nom'], $r['type'], (int) $r['quantite'],
            (float) $r['cout_unitaire'], $r['statut']);
    }

    public static function fromPost(array $p): self
    {
        return new self(
            !empty($p['id']) ? (int)$p['id'] : null, (int)($p['evenement_id'] ?? 0), trim($p['nom'] ?? ''),
            $p['type'] ?? '', (int)($p['quantite'] ?? 0),
            is_numeric($c = str_replace(',', '.', trim($p['cout_unitaire'] ?? ''))) ? (float)$c : -1, $p['statut'] ?? ''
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
