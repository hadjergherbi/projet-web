<?php
require_once 'controllers/Controleur.php';
require_once 'models/UtilisateurModel.php';
require_once 'views/ConnexionView.php';

class ConnexionController extends Controleur
{
    // La première page de chaque rôle
    public $accueils = [
        'super_admin' => 'admin', 'admin' => 'admin',
        'gestionnaire' => 'gestion', 'porteur' => 'tableau-de-bord'
    ];

    public function connexion()
    {
        $cas = '';
        $login = '';

        if ($this->formulaireEnvoye()) {
            $login = trim($_POST['login'] ?? '');
            $modele = new UtilisateurModel();
            $utilisateur = $modele->trouverParLogin($login);
            $cas = $this->verifier($utilisateur, $_POST['mot_de_passe'] ?? '');

            if ($cas == '') {
                session_regenerate_id(true);
                $_SESSION['id_utilisateur'] = $utilisateur['id_utilisateur'];
                $_SESSION['nom'] = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
                $_SESSION['role'] = $utilisateur['role'];
                $this->aller($this->accueils[$utilisateur['role']]);
            }
        }

        $vue = new ConnexionView();
        $vue->afficher($cas, $login);
    }

    // Pourquoi la connexion est refusée ? '' veut dire que tout va bien.
    public function verifier($utilisateur, $motDePasse)
    {
        if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            return 'incorrect';
        }
        if ($utilisateur['email_verifie'] == 0) {
            return 'email';
        }
        // Chaque statut donne un message différent
        $cas = ['valide' => '', 'en_attente' => 'attente', 'refuse' => 'refuse'];
        return $cas[$utilisateur['statut']] ?? 'desactive';
    }

    public function deconnexion()
    {
        Database::deconnecter();   // ferme la connexion à la base
        session_destroy();
        $this->aller('accueil');
    }
}
