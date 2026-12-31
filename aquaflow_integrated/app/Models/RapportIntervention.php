<?php
namespace App\Models;

// RapportIntervention.php : l'entite (attributs private + constructeur + getters + setters).
// Une intervention possede plusieurs rapports (relation 1-N).
// Les requetes SQL sont dans Controllers/RapportInterventionC.php.
class RapportIntervention
{
    private $id_rapport;
    private $id_intervention;    // l'intervention concernee
    private $id_user;            // l'auteur du rapport (plombier ou admin)
    private $description_travaux;
    private $materiel_utilise;
    private $duree_minutes;
    private $date_rapport;

    public function __construct($id_rapport, $id_intervention, $id_user, $description_travaux,
                                $materiel_utilise = null, $duree_minutes = 0, $date_rapport = null)
    {
        $this->id_rapport = $id_rapport;
        $this->id_intervention = $id_intervention;
        $this->id_user = $id_user;
        $this->description_travaux = $description_travaux;
        $this->materiel_utilise = $materiel_utilise;
        $this->duree_minutes = $duree_minutes;
        $this->date_rapport = $date_rapport;
    }

    // ---------- Getters ----------
    public function getIdRapport() { return $this->id_rapport; }
    public function getIdIntervention() { return $this->id_intervention; }
    public function getIdUser() { return $this->id_user; }
    public function getDescriptionTravaux() { return $this->description_travaux; }
    public function getMaterielUtilise() { return $this->materiel_utilise; }
    public function getDureeMinutes() { return $this->duree_minutes; }
    public function getDateRapport() { return $this->date_rapport; }

    // ---------- Setters ----------
    public function setIdRapport($id_rapport) { $this->id_rapport = $id_rapport; }
    public function setIdIntervention($id_intervention) { $this->id_intervention = $id_intervention; }
    public function setIdUser($id_user) { $this->id_user = $id_user; }
    public function setDescriptionTravaux($description_travaux) { $this->description_travaux = $description_travaux; }
    public function setMaterielUtilise($materiel_utilise) { $this->materiel_utilise = $materiel_utilise; }
    public function setDureeMinutes($duree_minutes) { $this->duree_minutes = $duree_minutes; }
    public function setDateRapport($date_rapport) { $this->date_rapport = $date_rapport; }
}
