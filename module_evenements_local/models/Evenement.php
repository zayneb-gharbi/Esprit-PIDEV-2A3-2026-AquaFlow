<?php
// Entité Evenement + validation (contrôle de saisie côté serveur)
class Evenement
{
    public const STATUTS = ['en_attente' => 'En attente de validation', 'planifie' => 'Planifié', 'en_cours' => 'En cours',
                            'termine' => 'Terminé', 'annule' => 'Annulé', 'rejete' => 'Rejeté'];
    /** Statuts qu'un administrateur peut choisir dans le formulaire */
    public const STATUTS_ADMIN = ['planifie' => 'Planifié', 'en_cours' => 'En cours', 'termine' => 'Terminé', 'annule' => 'Annulé'];
    public const CATEGORIES = ['Sensibilisation', 'Maintenance', 'Conférence', 'Atelier', 'Nettoyage'];

    public function __construct(
        public ?int $id = null,
        public string $titre = '',
        public string $description = '',
        public string $lieu = '',
        public string $date_debut = '',
        public string $date_fin = '',
        public int $capacite_max = 0,
        public string $statut = 'planifie',
        public string $categorie = 'Sensibilisation',
        public ?int $createur_id = null
    ) {}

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
