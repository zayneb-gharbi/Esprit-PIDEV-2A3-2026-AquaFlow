<?php
namespace App\Models;
class Authentification
{
    private $idUser;
    private $secret;
    private $dernierPas;
    private $version;
    public function __construct($idUser, $secret = null, $dernierPas = -1, $version = 0)
    {
        $this->idUser = (int)$idUser;
        $this->secret = $secret;
        $this->dernierPas = (int)$dernierPas;
        $this->version = (int)$version;
    }
    public function getIdUser() { return $this->idUser; }
    public function getSecret() { return $this->secret; }
    public function getDernierPas() { return $this->dernierPas; }
    public function getVersion() { return $this->version; }
}
