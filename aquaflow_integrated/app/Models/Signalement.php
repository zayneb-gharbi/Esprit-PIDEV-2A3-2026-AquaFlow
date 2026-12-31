<?php
namespace App\Models;

// Signalement.php : l'entite (meme structure que Historique.php).
// Les requetes SQL sont dans Controllers/SignalementC.php.
class Signalement
{
    private $id_signalement;
    private $id_user;
    private $id_type;
    private $ville;
    private $adresse;
    private $description;
    private $photo;
    private $date_signalement;
    private $statut;

    public function __construct($id_signalement, $id_user, $id_type, $ville, $adresse, $description,
                                $photo = null, $date_signalement = null, $statut = 'a_traiter')
    {
        $this->id_signalement = $id_signalement;
        $this->id_user = $id_user;
        $this->id_type = $id_type;
        $this->ville = $ville;
        $this->adresse = $adresse;
        $this->description = $description;
        $this->photo = $photo;
        $this->date_signalement = $date_signalement;
        $this->statut = $statut;
    }

    // ---------- Getters ----------
    public function getIdSignalement() { return $this->id_signalement; }
    public function getIdUser() { return $this->id_user; }
    public function getIdType() { return $this->id_type; }
    public function getVille() { return $this->ville; }
    public function getAdresse() { return $this->adresse; }
    public function getDescription() { return $this->description; }
    public function getPhoto() { return $this->photo; }
    public function getDateSignalement() { return $this->date_signalement; }
    public function getStatut() { return $this->statut; }

    // ---------- Setters ----------
    public function setIdSignalement($v) { $this->id_signalement = $v; }
    public function setIdUser($v) { $this->id_user = $v; }
    public function setIdType($v) { $this->id_type = $v; }
    public function setVille($v) { $this->ville = $v; }
    public function setAdresse($v) { $this->adresse = $v; }
    public function setDescription($v) { $this->description = $v; }
    public function setPhoto($v) { $this->photo = $v; }
    public function setDateSignalement($v) { $this->date_signalement = $v; }
    public function setStatut($v) { $this->statut = $v; }
}
