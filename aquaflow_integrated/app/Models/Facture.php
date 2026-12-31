<?php
namespace App\Models;

class Facture
{
    private $id_facture;
    private $id_user;
    private $reference;
    private $date_emission;
    private $date_echeance;
    private $periode_debut;
    private $periode_fin;
    private $consommation_m3;
    private $montant_total;
    private $montant_regle;
    private $statut;

    public const STATUTS = ['Brouillon', 'Non payée', 'Payée', 'Partiellement payée', 'En retard', 'Annulée'];

    public function __construct(array $donnees = [])
    {
        $this->id_facture = $donnees['id_facture'] ?? null;
        $this->id_user = $donnees['id_user'] ?? null;
        $this->reference = $donnees['reference'] ?? null;
        $this->date_emission = $donnees['date_emission'] ?? null;
        $this->date_echeance = $donnees['date_echeance'] ?? null;
        $this->periode_debut = $donnees['periode_debut'] ?? null;
        $this->periode_fin = $donnees['periode_fin'] ?? null;
        $this->consommation_m3 = $donnees['consommation_m3'] ?? null;
        $this->montant_total = $donnees['montant_total'] ?? null;
        $this->montant_regle = $donnees['montant_regle'] ?? null;
        $this->statut = $donnees['statut'] ?? null;
    }

    public function getIdFacture() { return $this->id_facture; }
    public function getIdUser() { return $this->id_user; }
    public function getReference() { return $this->reference; }
    public function getDateEmission() { return $this->date_emission; }
    public function getDateEcheance() { return $this->date_echeance; }
    public function getPeriodeDebut() { return $this->periode_debut; }
    public function getPeriodeFin() { return $this->periode_fin; }
    public function getConsommationM3() { return $this->consommation_m3; }
    public function getMontantTotal() { return $this->montant_total; }
    public function getMontantRegle() { return $this->montant_regle; }
    public function getStatut() { return $this->statut; }

    public function setIdFacture($valeur) { $this->id_facture = $valeur; }
    public function setIdUser($valeur) { $this->id_user = $valeur; }
    public function setReference($valeur) { $this->reference = $valeur; }
    public function setDateEmission($valeur) { $this->date_emission = $valeur; }
    public function setDateEcheance($valeur) { $this->date_echeance = $valeur; }
    public function setPeriodeDebut($valeur) { $this->periode_debut = $valeur; }
    public function setPeriodeFin($valeur) { $this->periode_fin = $valeur; }
    public function setConsommationM3($valeur) { $this->consommation_m3 = $valeur; }
    public function setMontantTotal($valeur) { $this->montant_total = $valeur; }
    public function setMontantRegle($valeur) { $this->montant_regle = $valeur; }
    public function setStatut($valeur) { $this->statut = $valeur; }
}
