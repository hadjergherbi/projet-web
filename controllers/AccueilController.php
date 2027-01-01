<?php
require_once 'controllers/Controleur.php';
require_once 'models/ProgrammeModel.php';
require_once 'models/ProjetModel.php';
require_once 'views/AccueilView.php';

// La page d'accueil publique : le contrôleur demande les données aux modèles et les envoie à la vue
class AccueilController extends Controleur
{
    public function index()
    {
        // Le ministère arrive directement sur son tableau de bord
        if (in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'])) {
            $this->aller('admin');
        }

        $modele = new ProgrammeModel();
        $modeleProjet = new ProjetModel();
        $vue = new AccueilView();
        $vue->afficher($modele->getAppelsEnCours(), $modeleProjet->getAcceptes(), $modeleProjet->getTopPays(),
                       $modeleProjet->getChiffres(), $modele->getResultats());
    }
}
