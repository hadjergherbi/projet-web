<?php
require_once 'models/EtablissementModel.php';
require_once 'models/UtilisateurModel.php';
require_once 'views/InscriptionView.php';
require_once 'views/ConfirmationView.php';

class InscriptionController
{
    // Page du formulaire, et traitement quand on l'envoie
    public function inscription()
    {
        $etablissementModele = new EtablissementModel();
        $utilisateurModele = new UtilisateurModel();

        $valeurs = [];
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            // 1. On récupère ce qui a été envoyé
            // Seuls les chercheurs s'inscrivent ici. Les comptes gestionnaires
            // sont créés par le ministère : le rôle est donc toujours « porteur »
            $valeurs['role'] = 'porteur';
            $valeurs['nom'] = trim($_POST['nom'] ?? '');
            $valeurs['prenom'] = trim($_POST['prenom'] ?? '');
            $valeurs['wilaya'] = $_POST['wilaya'] ?? '';
            $valeurs['etablissement'] = $_POST['etablissement'] ?? '';
            $valeurs['email'] = strtolower(trim($_POST['email'] ?? ''));
            $valeurs['login'] = trim($_POST['login'] ?? '');
            $motDePasse = $_POST['mot_de_passe'] ?? '';
            $confirmation = $_POST['confirmation'] ?? '';

            // L'établissement choisi, relu dans la base (on ne fait pas confiance au formulaire)
            $etablissement = $etablissementModele->trouver($valeurs['etablissement']);

            // 2. On vérifie chaque champ
            if ($valeurs['nom'] == '') {
                $erreurs['nom'] = 'Saisissez votre nom.';
            }
            if ($valeurs['prenom'] == '') {
                $erreurs['prenom'] = 'Saisissez votre prénom.';
            }
            if ($valeurs['wilaya'] == '') {
                $erreurs['wilaya'] = 'Choisissez votre wilaya.';
            }

            if (!$etablissement) {
                $erreurs['etablissement'] = 'Choisissez votre établissement.';
            } elseif ($etablissement['id_wilaya'] != $valeurs['wilaya']) {
                $erreurs['etablissement'] = "Cet établissement n'est pas dans la wilaya choisie.";
            }

            if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
                $erreurs['email'] = 'Saisissez une adresse e-mail complète.';
            } elseif ($etablissement && !str_ends_with($valeurs['email'], '@' . strtolower($etablissement['domaine_email']))) {
                $erreurs['email'] = 'Utilisez votre adresse institutionnelle, qui se termine par @' . $etablissement['domaine_email'] . '.';
            } elseif ($utilisateurModele->emailExiste($valeurs['email'])) {
                $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }

            if ($valeurs['login'] == '') {
                $erreurs['login'] = 'Choisissez un identifiant.';
            } elseif ($utilisateurModele->loginExiste($valeurs['login'])) {
                $erreurs['login'] = 'Cet identifiant est déjà pris.';
            }

            if (strlen($motDePasse) < 8 || !preg_match('/[A-Za-z]/', $motDePasse) || !preg_match('/[0-9]/', $motDePasse)) {
                $erreurs['mot_de_passe'] = 'Le mot de passe doit avoir 8 caractères minimum, avec au moins une lettre et un chiffre.';
            }
            if ($motDePasse != $confirmation) {
                $erreurs['confirmation'] = 'Les deux mots de passe doivent être identiques.';
            }

            // 3. Aucune erreur : on enregistre le compte
            if (empty($erreurs)) {
                $token = bin2hex(random_bytes(32));
                $motDePasseHache = password_hash($motDePasse, PASSWORD_DEFAULT);

                $utilisateurModele->creer(
                    $valeurs['nom'],
                    $valeurs['prenom'],
                    $valeurs['email'],
                    $valeurs['login'],
                    $motDePasseHache,
                    $valeurs['role'],
                    $token,
                    $valeurs['etablissement']
                );

                // On garde de quoi afficher la page suivante, puis on y va
                $_SESSION['inscription'] = [
                    'email' => $valeurs['email'],
                    'role' => $valeurs['role'],
                    'lien' => 'index.php?page=confirmer&token=' . $token
                ];
                header('Location: index.php?page=inscription-ok');
                exit;
            }
        }

        // Premier affichage, ou affichage avec erreurs
        $wilayas = $etablissementModele->getWilayas();
        $etablissements = $etablissementModele->getEtablissements();

        $vue = new InscriptionView();
        $vue->afficher($wilayas, $etablissements, $valeurs, $erreurs);
    }

    // Page « Confirmez votre e-mail » (après l'inscription)
    public function inscriptionOk()
    {
        $donnees = $_SESSION['inscription'] ?? null;

        if (!$donnees) {
            header('Location: index.php?page=inscription');
            exit;
        }

        $vue = new ConfirmationView();
        $vue->afficher('envoye', $donnees['email'], $donnees['role'], $donnees['lien']);
    }

    // Page ouverte quand on clique sur le lien reçu par e-mail
    public function confirmer()
    {
        $token = $_GET['token'] ?? '';

        $utilisateurModele = new UtilisateurModel();
        $utilisateur = $utilisateurModele->confirmerEmail($token);

        $vue = new ConfirmationView();
        if ($utilisateur) {
            $vue->afficher('confirme', $utilisateur['email'], $utilisateur['role'], '');
        } else {
            $vue->afficher('invalide', '', 'porteur', '');
        }
    }
}