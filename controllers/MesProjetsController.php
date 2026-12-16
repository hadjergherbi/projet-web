<?php
require_once 'models/ProjetModel.php';
require_once 'views/MesProjetsView.php';

class MesProjetsController
{
    public function index()
    {
        // Seul un porteur (chercheur) connecté peut voir cette page
        if (($_SESSION['role'] ?? '') != 'porteur') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $modele = new ProjetModel();
        $modele->mettreAJourEvaluations($_SESSION['id_utilisateur']);

        // Tous les projets du chercheur : le tri par état se fait dans la page
        $projets = $modele->getDuPorteur($_SESSION['id_utilisateur']);

        $vue = new MesProjetsView();
        $vue->afficher($projets);
    }
}