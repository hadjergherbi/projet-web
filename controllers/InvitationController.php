<?php
require_once 'controllers/Controleur.php';
require_once 'views/InvitationView.php';

// La page ouverte avec le lien reçu : la personne choisit elle-même son mot de passe.
// Elle sert pour une invitation (premier mot de passe) et pour un mot de passe oublié.
class InvitationController extends Controleur
{
    public function index()
    {
        $token = $this->lireChamps($_GET, ['token'])['token'];
        $modele = new UtilisateurModel();
        $personne = $modele->trouverParJeton($token);
        $erreur = '';
        $cas = $personne ? 'choisir' : 'expire';

        if ($personne && $this->formulaireEnvoye()) {
            $nouveau = $_POST['mot_de_passe'] ?? '';
            $erreur = $this->verifierNouveau($nouveau, $_POST['confirmation'] ?? '');
            if ($erreur == '') {
                $modele->changerMotDePasse($personne['id_utilisateur'], password_hash($nouveau, PASSWORD_DEFAULT));
                $cas = 'fini';
            }
        }

        $vue = new InvitationView();
        $vue->afficher($cas, $personne, $token, $erreur);
    }
}
