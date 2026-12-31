<?php
namespace App\Models;

// Entité Participation (inscription d'un citoyen à un événement) + validation
class Participation
{
    public const MIN_PERSONNES = 1;
    public const MAX_PERSONNES = 5;

    public function __construct(
        private ?int $id = null,
        private int $evenement_id = 0,
        private int $utilisateur_id = 0,
        private int $nb_personnes = 1,
        private ?string $date_inscription = null
    ) {}

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getEvenementId(): int { return $this->evenement_id; }
    public function setEvenementId(int $evenement_id): void { $this->evenement_id = $evenement_id; }

    public function getUtilisateurId(): int { return $this->utilisateur_id; }
    public function setUtilisateurId(int $utilisateur_id): void { $this->utilisateur_id = $utilisateur_id; }

    public function getNbPersonnes(): int { return $this->nb_personnes; }
    public function setNbPersonnes(int $nb_personnes): void { $this->nb_personnes = $nb_personnes; }

    public function getDateInscription(): ?string { return $this->date_inscription; }
    public function setDateInscription(?string $date_inscription): void { $this->date_inscription = $date_inscription; }

    /** @return string[] erreurs indexées par champ */
    public function valider(): array
    {
        if ($this->nb_personnes < self::MIN_PERSONNES || $this->nb_personnes > self::MAX_PERSONNES) {
            return ['nb_personnes' => 'Choisissez entre ' . self::MIN_PERSONNES . ' et ' . self::MAX_PERSONNES . ' personnes.'];
        }
        return [];
    }
}
