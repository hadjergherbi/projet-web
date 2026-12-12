<?php
require_once 'models/UtilisateurModel.php';
require_once 'views/ConnexionView.php';

class ConnexionController
{
    public function connexion()
    {
        $erreur = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $login = trim($_POST['login'] ?? '');
            $motDePasse = $_POST['mot_de_passe'] ?? '';

            $modele = new UtilisateurModel();
            $utilisateur = $modele->trouverParLogin($login);

            if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
                $erreur = 'Identifiant ou mot de passe incorrect.';
            } elseif ($utilisateur['email_verifie'] == 0) {
                $erreur = 'Confirmez d\'abord votre adresse e-mail.';
            } elseif ($utilisateur['statut'] == 'en_attente') {
                $erreur = 'Votre compte est en attente de validation.';
            } elseif ($utilisateur['statut'] != 'valide') {
                $erreur = 'Ce compte n\'est plus actif.';
            } else {
                session_regenerate_id(true);
                $_SESSION['id_utilisateur'] = $utilisateur['id_utilisateur'];
                $_SESSION['nom'] = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
                $_SESSION['role'] = $utilisateur['role'];

                  if ( $utilisateur['role'] == 'super_admin') {
                    header('Location: index.php?page=admin');
                } else {
                    header('Location: index.php');
                }
                exit;
                exit;
            }
        }

        $vue = new ConnexionView();
        $vue->afficher($erreur);
    }

    public function deconnexion()
    {
        session_destroy();
        header('Location: index.php');
        exit;
    }
}