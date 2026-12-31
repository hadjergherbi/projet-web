<?php
session_start();

$page = $_GET['page'] ?? 'accueil';

switch ($page) {
    case 'accueil':
        require_once 'controllers/AccueilController.php';
        //pour reconnait la classe de de controlleur on utilise  require_once et nsuite on instancier le controleur et on appelle la methode index
        $controleur = new AccueilController();
        $controleur->index();
        break;
    case 'connexion':
        require_once 'controllers/ConnexionController.php';
        $controller = new ConnexionController();
        $controller->connexion();
        break;

    case 'deconnexion':
        require_once 'controllers/ConnexionController.php';
        $controller = new ConnexionController();
        $controller->deconnexion();
        break;
    case 'admin':
        require_once 'controllers/AdminController.php';
    $controller = new AdminController();
    $controller->index();
    break;
        case 'inscription':
        require_once 'controllers/InscriptionController.php';
        $controller = new InscriptionController();
        $controller->inscription();
        break;
        case 'inscription-ok':
        require_once 'controllers/InscriptionController.php';
        $controller = new InscriptionController();
        $controller->inscriptionOk();
        break;
    case 'confirmer':
        require_once 'controllers/InscriptionController.php';
        $controller = new InscriptionController();
        $controller->confirmer();
        break; 
    case 'tableau-de-bord':
        require_once 'controllers/TableauDeBordController.php';
        $controller = new TableauDeBordController();
        $controller->index();
        break;
            case 'mes-projets':
        require_once 'controllers/MesProjetsController.php';
        $controller = new MesProjetsController();
        $controller->index();
        break;  
            case 'intention':
        require_once 'controllers/IntentionController.php';
        $controller = new IntentionController();
        $controller->index();
        break; 
            case 'projet':
        require_once 'controllers/ProjetController.php';
        $controller = new ProjetController();
        $controller->index();
        break;
            case 'compte':
        require_once 'controllers/CompteController.php';
        $controller = new CompteController();
        $controller->index();
        break;
            case 'gestion':
        require_once 'controllers/GestionController.php';
        $controller = new GestionController();
        $controller->tableau();
        break;
            case 'gestion-comptes':
        require_once 'controllers/GestionController.php';
        $controller = new GestionController();
        $controller->comptes();
        break;
        //dans le cas ou on a aucune page on affiche la page introuvable
    default:
        ?><h1>Page introuvable</h1><?php
}