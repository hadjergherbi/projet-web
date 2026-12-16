<?php
require_once 'models/UtilisateurModel.php';
require_once 'models/ProjetModel.php';
require_once 'views/CompteView.php';

class CompteController
{
    public function index()
    {
        // Le chercheur et le gestionnaire ont chacun leur page « Mon compte »
        $role = $_SESSION['role'] ?? '';
        if ($role != 'porteur' && $role != 'gestionnaire') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $idUtilisateur = $_SESSION['id_utilisateur'];
        $modele = new UtilisateurModel();
        $profil = $modele->getProfil($idUtilisateur);

        // Les erreurs de chaque formulaire, et les valeurs à réafficher
        $erreursInfos = [];
        $erreursMotDePasse = [];
        $prenom = $profil['prenom'];
        $nom = $profil['nom'];

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // La page a deux formulaires : le champ caché « action » dit lequel a été envoyé
            $action = $_POST['action'] ?? '';

            if ($action == 'infos') {
                $prenom = trim($_POST['prenom'] ?? '');
                $nom = trim($_POST['nom'] ?? '');
                $erreursInfos = $this->verifierInfos($prenom, $nom);

                if (count($erreursInfos) == 0) {
                    $modele->modifierNom($idUtilisateur, $prenom, $nom);
                    // Le nom affiché dans le menu vient de la session : on le met à jour
                    $_SESSION['nom'] = $prenom . ' ' . $nom;
                    $_SESSION['message'] = 'Vos informations sont enregistrées.';
                    header('Location: index.php?page=compte');
                    exit;
                }
            }

            if ($action == 'mot_de_passe') {
                $actuel = $_POST['actuel'] ?? '';
                $nouveau = $_POST['nouveau'] ?? '';
                $confirmation = $_POST['confirmation'] ?? '';
                $erreursMotDePasse = $this->verifierMotDePasse($modele, $idUtilisateur, $actuel, $nouveau, $confirmation);

                if (count($erreursMotDePasse) == 0) {
                    $modele->changerMotDePasse($idUtilisateur, password_hash($nouveau, PASSWORD_DEFAULT));
                    $_SESSION['message'] = 'Votre mot de passe a été changé.';
                    header('Location: index.php?page=compte');
                    exit;
                }
            }
        }

        // Le message de réussite (affiché une seule fois)
        $message = $_SESSION['message'] ?? '';
        unset($_SESSION['message']);

        // Les chiffres des projets n'ont de sens que pour un chercheur
        $chiffres = null;
        if ($role == 'porteur') {
            $modeleProjet = new ProjetModel();
            $chiffres = $modeleProjet->getChiffresPorteur($idUtilisateur);
        }

        $vue = new CompteView();
        $vue->afficher($profil, $chiffres, $prenom, $nom, $erreursInfos, $erreursMotDePasse, $message);
    }

    // Le prénom et le nom sont obligatoires (100 caractères au maximum)
    public function verifierInfos($prenom, $nom)
    {
        $erreurs = [];

        if ($prenom == '') {
            $erreurs['prenom'] = 'Saisissez votre prénom.';
        } elseif (mb_strlen($prenom) > 100) {
            $erreurs['prenom'] = 'Le prénom est trop long (100 caractères au maximum).';
        }

        if ($nom == '') {
            $erreurs['nom'] = 'Saisissez votre nom.';
        } elseif (mb_strlen($nom) > 100) {
            $erreurs['nom'] = 'Le nom est trop long (100 caractères au maximum).';
        }

        return $erreurs;
    }

    // Vérifie l'ancien mot de passe, puis le nouveau
    public function verifierMotDePasse($modele, $idUtilisateur, $actuel, $nouveau, $confirmation)
    {
        $erreurs = [];

        // password_verify compare le mot de passe tapé avec la version hachée de la base
        if (!password_verify($actuel, $modele->getMotDePasse($idUtilisateur))) {
            $erreurs['actuel'] = 'Le mot de passe actuel est incorrect.';
        }

        if (strlen($nouveau) < 8) {
            $erreurs['nouveau'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        } elseif ($nouveau == $actuel) {
            $erreurs['nouveau'] = 'Le nouveau mot de passe doit être différent de l\'actuel.';
        }

        if ($nouveau != $confirmation) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }

        return $erreurs;
    }
}