<?php
session_start();

// Le routeur : chaque page du site => [son contrôleur, la méthode à appeler]
$routes = [
    // Pages publiques
    'accueil' => ['AccueilController', 'index'],
    'connexion' => ['ConnexionController', 'connexion'],
    'deconnexion' => ['ConnexionController', 'deconnexion'],
    'inscription' => ['InscriptionController', 'inscription'],
    'inscription-ok' => ['InscriptionController', 'inscriptionOk'],
    'confirmer' => ['InscriptionController', 'confirmer'],
    'nouveau-lien' => ['InscriptionController', 'nouveauLien'],
    'invitation' => ['InvitationController', 'index'],

    // Espace chercheur
    'tableau-de-bord' => ['TableauDeBordController', 'index'],
    'mes-projets' => ['MesProjetsController', 'index'],
    'intention' => ['IntentionController', 'index'],
    'projet' => ['ProjetController', 'index'],
    'notifications' => ['NotificationsController', 'index'],

    // Espace gestionnaire
    'gestion' => ['GestionController', 'tableau'],
    'gestion-comptes' => ['GestionController', 'comptes'],
    'gestion-projets' => ['GestionProjetsController', 'liste'],
    'gestion-projet' => ['GestionProjetsController', 'fiche'],
    'gestion-ajout' => ['GestionProjetsController', 'ajout'],

    // Espace ministère
    'admin' => ['AdminController', 'index'],
    'national' => ['NationalController', 'index'],
    'national-projet' => ['NationalController', 'fiche'],
    'causes' => ['CausesController', 'index'],
    'aide' => ['AideController', 'index'],
    'programmes' => ['ProgrammesController', 'index'],
    'etablissements' => ['EtablissementsController', 'index'],
    'gestionnaires' => ['ComptesController', 'gestionnaires'],
    'journal' => ['JournalController', 'index'],

    // Seulement le super administrateur
    'administrateurs' => ['ComptesController', 'administrateurs'],
    'corbeille' => ['CorbeilleController', 'index'],

    // Pages communes à plusieurs rôles
    'partenaires' => ['PartenairesController', 'index'],
    'partenaire' => ['PartenairesController', 'fiche'],
    'logo' => ['EtablissementsController', 'logo'],
    'avis' => ['AvisController', 'index'],
    'compte' => ['CompteController', 'index']
];

$page = $_GET['page'] ?? 'accueil';

if (is_string($page) && isset($routes[$page])) {
    [$classe, $methode] = $routes[$page];
    require_once "controllers/$classe.php";
    $controleur = new $classe();
    $controleur->$methode();
} else {
    ?><h1>Page introuvable</h1><?php
}
