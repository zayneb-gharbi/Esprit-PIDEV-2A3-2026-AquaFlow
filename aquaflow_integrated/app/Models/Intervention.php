<?php
namespace App\Models;

// Intervention.php : l'entite (attributs private + constructeur + getters + setters).
// Les requetes SQL sont dans Controllers/InterventionC.php (comme UtilisateurC pour Utilisateur).
class Intervention
{
    private $id_intervention;
    private $id_signalement;     // signalement concerne (peut etre NULL)
    private $id_plombier;        // plombier affecte (peut etre NULL)
    private $titre;
    private $description;
    private $date_intervention;
    private $statut;
    private $date_creation;
    private $materiel_prevu;

    public function __construct($id_intervention, $id_signalement, $id_plombier, $titre, $description,
                                $date_intervention, $statut = 'planifiee', $date_creation = null, $materiel_prevu = null)
    {
        $this->id_intervention = $id_intervention;
        $this->id_signalement = $id_signalement;
        $this->id_plombier = $id_plombier;
        $this->titre = $titre;
        $this->description = $description;
        $this->date_intervention = $date_intervention;
        $this->statut = $statut;
        $this->date_creation = $date_creation;
        $this->materiel_prevu = $materiel_prevu;
    }

    // ---------- Getters ----------
    public function getIdIntervention() { return $this->id_intervention; }
    public function getIdSignalement() { return $this->id_signalement; }
    public function getIdPlombier() { return $this->id_plombier; }
    public function getTitre() { return $this->titre; }
    public function getDescription() { return $this->description; }
    public function getDateIntervention() { return $this->date_intervention; }
    public function getStatut() { return $this->statut; }
    public function getDateCreation() { return $this->date_creation; }
    public function getMaterielPrevu() { return $this->materiel_prevu; }

    // ---------- Setters ----------
    public function setIdIntervention($id_intervention) { $this->id_intervention = $id_intervention; }
    public function setIdSignalement($id_signalement) { $this->id_signalement = $id_signalement; }
    public function setIdPlombier($id_plombier) { $this->id_plombier = $id_plombier; }
    public function setTitre($titre) { $this->titre = $titre; }
    public function setDescription($description) { $this->description = $description; }
    public function setDateIntervention($date_intervention) { $this->date_intervention = $date_intervention; }
    public function setStatut($statut) { $this->statut = $statut; }
    public function setDateCreation($date_creation) { $this->date_creation = $date_creation; }
    public function setMaterielPrevu($materiel_prevu) { $this->materiel_prevu = $materiel_prevu; }
}
