<?php
require_once 'controllers/Controleur.php';
require_once 'models/ProjetModel.php';
require_once 'views/MesProjetsView.php';

class MesProjetsController extends Controleur
{
    public function index()
    {
        $this->exigerRole(['porteur']);

        $modele = new ProjetModel();
        $modele->mettreAJourEvaluations($_SESSION['id_utilisateur']);

        // Tous les projets du chercheur : le tri par état se fait dans la page
        $vue = new MesProjetsView();
        $vue->afficher($modele->getDuPorteur($_SESSION['id_utilisateur']));
    }
}
