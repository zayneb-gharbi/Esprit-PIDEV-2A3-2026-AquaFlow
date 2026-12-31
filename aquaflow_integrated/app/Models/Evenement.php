<?php
namespace App\Models;

// Entité Evenement + validation (contrôle de saisie côté serveur)
class Evenement
{
    public const STATUTS = ['en_attente' => 'En attente de validation', 'planifie' => 'Planifié', 'en_cours' => 'En cours',
                            'termine' => 'Terminé', 'annule' => 'Annulé', 'rejete' => 'Rejeté'];
    /** Statuts qu'un administrateur peut choisir dans le formulaire */
    public const STATUTS_ADMIN = ['planifie' => 'Planifié', 'termine' => 'Terminé', 'annule' => 'Annulé'];
    public const CATEGORIES = ['Sensibilisation', 'Maintenance', 'Conférence', 'Atelier', 'Nettoyage'];
    /** Indice de préparation minimum (sur 100) pour approuver un événement */
    public const SEUIL_PREPARATION = 60;
    /** Ressource indispensable selon la catégorie de l'événement */
    public const RESSOURCE_REQUISE = ['Sensibilisation' => 'communication', 'Maintenance' => 'vehicule',
                                      'Conférence' => 'salle', 'Atelier' => 'materiel', 'Nettoyage' => 'personnel'];

    public function __construct(
        private ?int $id = null,
        private string $titre = '',
        private string $description = '',
        private string $lieu = '',
        private string $date_debut = '',
        private string $date_fin = '',
        private int $capacite_max = 0,
        private string $statut = 'planifie',
        private string $categorie = 'Sensibilisation',
        private ?int $createur_id = null
    ) {}

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): void { $this->titre = $titre; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function getLieu(): string { return $this->lieu; }
    public function setLieu(string $lieu): void { $this->lieu = $lieu; }

    public function getDateDebut(): string { return $this->date_debut; }
    public function setDateDebut(string $date_debut): void { $this->date_debut = $date_debut; }

    public function getDateFin(): string { return $this->date_fin; }
    public function setDateFin(string $date_fin): void { $this->date_fin = $date_fin; }

    public function getCapaciteMax(): int { return $this->capacite_max; }
    public function setCapaciteMax(int $capacite_max): void { $this->capacite_max = $capacite_max; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }

    public function getCategorie(): string { return $this->categorie; }
    public function setCategorie(string $categorie): void { $this->categorie = $categorie; }

    public function getCreateurId(): ?int { return $this->createur_id; }
    public function setCreateurId(?int $createur_id): void { $this->createur_id = $createur_id; }

    /** Construit l'objet à partir d'une ligne lue par PDO */
    public static function fromRow(array $r): self
    {
        return new self((int) $r['id'], $r['titre'], (string) $r['description'], $r['lieu'], $r['date_debut'], $r['date_fin'],
            (int) $r['capacite_max'], $r['statut'], $r['categorie'], $r['createur_id'] === null ? null : (int) $r['createur_id']);
    }

    public static function fromPost(array $p): self
    {
        $norm = function ($v) {
            $v = trim((string)$v);
            if ($v === '') return '';
            return str_replace('T', ' ', $v) . (strlen($v) === 16 ? ':00' : '');
        };
        return new self(
            !empty($p['id']) ? (int)$p['id'] : null,
            trim($p['titre'] ?? ''), trim($p['description'] ?? ''), trim($p['lieu'] ?? ''),
            $norm($p['date_debut'] ?? ''), $norm($p['date_fin'] ?? ''),
            (int)($p['capacite_max'] ?? 0), $p['statut'] ?? 'planifie', $p['categorie'] ?? 'Sensibilisation'
        );
    }

    /** @return string[] erreurs indexées par champ */
    public function valider(bool $creation): array
    {
        $err = [];
        $len = mb_strlen($this->titre);
        if ($len < 3 || $len > 100) $err['titre'] = 'Le titre doit contenir 3 à 100 caractères.';
        $dl = mb_strlen($this->description);
        if ($dl < 10 || $dl > 1000) $err['description'] = 'La description doit contenir 10 à 1000 caractères.';
        if ($this->lieu === '' || mb_strlen($this->lieu) > 120) $err['lieu'] = 'Le lieu est obligatoire (120 caractères max).';
        if (!in_array($this->categorie, self::CATEGORIES, true)) $err['categorie'] = 'Catégorie invalide.';
        $d = strtotime($this->date_debut); $f = strtotime($this->date_fin);
        if (!$d) $err['date_debut'] = 'Date de début invalide.';
        if (!$f) $err['date_fin'] = 'Date de fin invalide.';
        if ($d && $f && $f <= $d) $err['date_fin'] = 'La date de fin doit être postérieure à la date de début.';
        if ($creation && $d && $d < time()) $err['date_debut'] = 'Un nouvel événement ne peut pas commencer dans le passé.';
        if ($this->capacite_max < 1 || $this->capacite_max > 100000) $err['capacite_max'] = 'La capacité doit être entre 1 et 100000.';
        if (!isset(self::STATUTS[$this->statut])) $err['statut'] = 'Statut invalide.';
        return $err;
    }
}
