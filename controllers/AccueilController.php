<?php
require_once 'models/ProgrammeModel.php';
require_once 'views/AccueilView.php';
require_once 'models/ProjetModel.php';
//car le controleur recoit et envoie au modele et au view 
class AccueilController {
    public function index() {
      $role = $_SESSION['role'] ?? '';
        if ($role == 'admin' || $role == 'super_admin') {
            header('Location: index.php?page=admin');
            exit;
        }
        //il cree le modele et lui demande les aappels en cours 
        $modele = new ProgrammeModel();
        $projetModel= new ProjetModel();
        //on reccupere les appels en cours du modele dans la variable $appels
        $appels = $modele->getAppelsEnCours();
        $resultats = $modele->getResultats();
        $projets =$projetModel->getAcceptes();
        $topPays=$projetModel->getTopPays();
        $chiffres=$projetModel->getChiffres();
        $vue = new AccueilView();
        $vue->afficher($appels,$projets,$topPays,$chiffres,$resultats);
    }
}