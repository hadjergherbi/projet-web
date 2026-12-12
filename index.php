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
        //dans le cas ou on a aucune page on affiche la page introuvable
    default:
        ?><h1>Page introuvable</h1><?php
}