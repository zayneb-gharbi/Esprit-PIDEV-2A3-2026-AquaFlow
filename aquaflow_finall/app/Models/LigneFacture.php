<?php
namespace App\Models;

class LigneFacture
{
    private $id_ligne;
    private $id_facture;
    private $designation;
    private $categorie;
    private $quantite;
    private $prix_unitaire;
    private $montant_ligne;

    public function __construct(array $donnees = [])
    {
        $this->id_ligne = $donnees['id_ligne'] ?? null;
        $this->id_facture = $donnees['id_facture'] ?? null;
        $this->designation = $donnees['designation'] ?? null;
        $this->categorie = $donnees['categorie'] ?? null;
        $this->quantite = $donnees['quantite'] ?? null;
        $this->prix_unitaire = $donnees['prix_unitaire'] ?? null;
        $this->montant_ligne = $donnees['montant_ligne'] ?? null;
    }

    public function getIdLigne() { return $this->id_ligne; }
    public function getIdFacture() { return $this->id_facture; }
    public function getDesignation() { return $this->designation; }
    public function getCategorie() { return $this->categorie; }
    public function getQuantite() { return $this->quantite; }
    public function getPrixUnitaire() { return $this->prix_unitaire; }
    public function getMontantLigne() { return $this->montant_ligne; }

    public function setIdLigne($valeur) { $this->id_ligne = $valeur; }
    public function setIdFacture($valeur) { $this->id_facture = $valeur; }
    public function setDesignation($valeur) { $this->designation = $valeur; }
    public function setCategorie($valeur) { $this->categorie = $valeur; }
    public function setQuantite($valeur) { $this->quantite = $valeur; }
    public function setPrixUnitaire($valeur) { $this->prix_unitaire = $valeur; }
    public function setMontantLigne($valeur) { $this->montant_ligne = $valeur; }
}
