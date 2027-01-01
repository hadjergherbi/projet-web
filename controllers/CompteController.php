<?php
require_once 'controllers/Controleur.php';
require_once 'models/UtilisateurModel.php';
require_once 'models/ProjetModel.php';
require_once 'views/CompteView.php';

class CompteController extends Controleur
{
    public function index()
    {
        // Toute personne connectée a sa page « Mon compte »
        $this->exigerRole(['super_admin', 'admin', 'gestionnaire', 'porteur']);
        $role = $_SESSION['role'];

        $idUtilisateur = $_SESSION['id_utilisateur'];
        $modele = new UtilisateurModel();
        $profil = $modele->getProfil($idUtilisateur);

        // Les erreurs de chaque formulaire, et les valeurs à réafficher
        $erreursInfos = [];
        $erreursMotDePasse = [];
        $prenom = $profil['prenom'];
        $nom = $profil['nom'];

        if ($this->formulaireEnvoye()) {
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
                    $this->reussite('Vos informations sont enregistrées.', 'compte');
                }
            }

            if ($action == 'mot_de_passe') {
                $actuel = $_POST['actuel'] ?? '';
                $nouveau = $_POST['nouveau'] ?? '';
                $confirmation = $_POST['confirmation'] ?? '';
                $erreursMotDePasse = $this->verifierMotDePasse($modele, $idUtilisateur, $actuel, $nouveau, $confirmation);

                if (count($erreursMotDePasse) == 0) {
                    $modele->changerMotDePasse($idUtilisateur, password_hash($nouveau, PASSWORD_DEFAULT));
                    $this->reussite('Votre mot de passe a été changé.', 'compte');
                }
            }
        }

        // Le message de réussite (affiché une seule fois)
        $message = $this->lireMessage();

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
        if ($prenom == '' || mb_strlen($prenom) > 100) {
            $erreurs['prenom'] = 'Saisissez votre prénom (100 caractères au maximum).';
        }
        if ($nom == '' || mb_strlen($nom) > 100) {
            $erreurs['nom'] = 'Saisissez votre nom (100 caractères au maximum).';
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

        if ($this->verifierNouveau($nouveau, $nouveau) != '') {
            $erreurs['nouveau'] = $this->verifierNouveau($nouveau, $nouveau);
        } elseif ($nouveau == $actuel) {
            $erreurs['nouveau'] = 'Le nouveau mot de passe doit être différent de l\'actuel.';
        }

        if ($nouveau != $confirmation) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }

        return $erreurs;
    }
}
