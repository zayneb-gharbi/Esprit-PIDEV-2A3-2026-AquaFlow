<?php
namespace App\Controllers;
require_once __DIR__.'/AdminBaseController.php';
class DetailsController extends AdminBaseController
{
    protected string $page='details';
    protected string $title='Détails utilisateur | AquaFlow';
    public function index(): void
    {
        $uc=new UtilisateurC(); $this->requireAdmin($uc);
        $id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $user=$id?$uc->getUtilisateur($id):false;
        if (!$user) { http_response_code(404); $this->render('404'); return; }
        $this->render('details',['user'=>$user]);
    }
}
