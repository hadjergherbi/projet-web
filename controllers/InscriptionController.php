<?php
require_once 'controllers/Controleur.php';
require_once 'models/EtablissementModel.php';
require_once 'models/UtilisateurModel.php';
require_once 'views/InscriptionView.php';
require_once 'views/ConfirmationView.php';

class InscriptionController extends Controleur
{
    // Page du formulaire, et traitement quand on l'envoie
    public function inscription()
    {
        $etablissementModele = new EtablissementModel();
        $utilisateurModele = new UtilisateurModel();

        $valeurs = [];
        $erreurs = [];

        if ($this->formulaireEnvoye()) {

            // 1. On récupère ce qui a été envoyé
            // Seuls les chercheurs s'inscrivent ici. Les comptes gestionnaires
            // sont créés par le ministère : le rôle est donc toujours « porteur »
            $valeurs = $this->lireChamps($_POST, ['nom', 'prenom', 'wilaya', 'etablissement', 'email', 'login']);
            $valeurs['email'] = strtolower($valeurs['email']);
            $valeurs['role'] = 'porteur';
            $motDePasse = $_POST['mot_de_passe'] ?? '';
            $confirmation = $_POST['confirmation'] ?? '';

            // L'établissement choisi, relu dans la base (on ne fait pas confiance au formulaire)
            $etablissement = $etablissementModele->trouver($valeurs['etablissement']);

            // 2. On vérifie chaque champ
            $erreurs = $this->verifier($valeurs, $etablissement, $motDePasse, $confirmation, $utilisateurModele);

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
                $this->aller('inscription-ok');
            }
        }

        // Premier affichage, ou affichage avec erreurs
        $wilayas = $etablissementModele->getWilayas();
        $etablissements = $etablissementModele->getEtablissements();

        $vue = new InscriptionView();
        $vue->afficher($wilayas, $etablissements, $valeurs, $erreurs);
    }

    // Renvoie les erreurs, par exemple ['nom' => 'Saisissez votre nom.']
    public function verifier($valeurs, $etablissement, $motDePasse, $confirmation, $utilisateurModele)
    {
        $erreurs = [];

        $obligatoires = [
            'nom' => 'Saisissez votre nom.',
            'prenom' => 'Saisissez votre prénom.',
            'wilaya' => 'Choisissez votre wilaya.',
            'login' => 'Choisissez un identifiant.'
        ];
        foreach ($obligatoires as $champ => $message) {
            if ($valeurs[$champ] == '') {
                $erreurs[$champ] = $message;
            }
        }

        if (!$etablissement) {
            $erreurs['etablissement'] = 'Choisissez votre établissement.';
        } elseif ($etablissement['id_wilaya'] != $valeurs['wilaya']) {
            $erreurs['etablissement'] = "Cet établissement n'est pas dans la wilaya choisie.";
        }

        if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Saisissez une adresse e-mail complète.';
        } elseif ($etablissement && !str_ends_with($valeurs['email'], '@' . strtolower((string) $etablissement['domaine_email']))) {
            $erreurs['email'] = 'Utilisez votre adresse institutionnelle, qui se termine par @' . $etablissement['domaine_email'] . '.';
        } elseif ($utilisateurModele->emailExiste($valeurs['email'])) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($utilisateurModele->loginExiste($valeurs['login'])) {
            $erreurs['login'] = 'Cet identifiant est déjà pris.';
        }

        // On le compare ici à lui-même : la confirmation a sa propre erreur, juste en dessous
        if ($this->verifierNouveau($motDePasse, $motDePasse) != '') {
            $erreurs['mot_de_passe'] = $this->verifierNouveau($motDePasse, $motDePasse);
        }
        if ($motDePasse != $confirmation) {
            $erreurs['confirmation'] = 'Les deux mots de passe doivent être identiques.';
        }
        return $erreurs;
    }

    // Page « Confirmez votre e-mail » (après l'inscription)
    public function inscriptionOk()
    {
        $donnees = $_SESSION['inscription'] ?? null;

        if (!$donnees) {
            $this->aller('inscription');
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

    // Le lien a expiré : la personne donne son e-mail et reçoit un nouveau lien
    public function nouveauLien()
    {
        $email = '';
        $erreur = '';

        if ($this->formulaireEnvoye()) {
            $email = strtolower($this->lireChamps($_POST, ['email'])['email']);
            $token = bin2hex(random_bytes(32));
            $utilisateurModele = new UtilisateurModel();

            if ($utilisateurModele->renouvelerJeton($email, $token)) {
                $_SESSION['inscription'] = [
                    'email' => $email, 'role' => 'porteur', 'lien' => 'index.php?page=confirmer&token=' . $token
                ];
                $this->aller('inscription-ok');
            }
            $erreur = 'Aucune inscription à confirmer avec cette adresse.';
        }

        $vue = new ConfirmationView();
        $vue->afficher('invalide', $email, 'porteur', '', $erreur);
    }
}
