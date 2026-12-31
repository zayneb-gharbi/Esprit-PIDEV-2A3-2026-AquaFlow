<?php
namespace App\Models;

// Historique.php : l'entite (meme structure que Utilisateur.php :
// attributs private + constructeur + getters + setters).
// Les requetes SQL sont dans Controllers/HistoriqueC.php (comme UtilisateurC pour Utilisateur).
class Historique
{
    private $id_historique;
    private $id_user;
    private $action;
    private $description;
    private $date_action;

    public function __construct($id_historique, $id_user, $action, $description = null, $date_action = null)
    {
        $this->id_historique = $id_historique;
        $this->id_user = $id_user;
        $this->action = $action;
        $this->description = $description;
        $this->date_action = $date_action;
    }

    // ---------- Getters ----------
    public function getIdHistorique() { return $this->id_historique; }
    public function getIdUser() { return $this->id_user; }
    public function getAction() { return $this->action; }
    public function getDescription() { return $this->description; }
    public function getDateAction() { return $this->date_action; }

    // ---------- Setters ----------
    public function setIdHistorique($id_historique) { $this->id_historique = $id_historique; }
    public function setIdUser($id_user) { $this->id_user = $id_user; }
    public function setAction($action) { $this->action = $action; }
    public function setDescription($description) { $this->description = $description; }
    public function setDateAction($date_action) { $this->date_action = $date_action; }
}
