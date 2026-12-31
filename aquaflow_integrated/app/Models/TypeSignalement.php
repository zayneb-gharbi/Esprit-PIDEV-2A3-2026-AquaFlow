<?php
namespace App\Models;

// TypeSignalement.php : l'entite (attributs private + constructeur + getters + setters).
// Les requetes SQL sont dans Controllers/TypeSignalementC.php.
class TypeSignalement
{
    private $id_type;
    private $libelle;
    private $description;

    public function __construct($id_type, $libelle, $description = null)
    {
        $this->id_type = $id_type;
        $this->libelle = $libelle;
        $this->description = $description;
    }

    public function getIdType() { return $this->id_type; }
    public function getLibelle() { return $this->libelle; }
    public function getDescription() { return $this->description; }

    public function setIdType($id_type) { $this->id_type = $id_type; }
    public function setLibelle($libelle) { $this->libelle = $libelle; }
    public function setDescription($description) { $this->description = $description; }
}
