<?php
require_once 'config/Database.php';
require_once 'models/UtilisateurModel.php';
require_once 'views/ConnexionView.php';
class ConnexionController{
    public function connexion(){
        $cas='';
        $login='';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $login = trim($_POST['login'] ?? '');
            $motDePasse = $_POST['mot_de_passe'] ?? '';

            $modele = new UtilisateurModel();
            $utilisateur = $modele->trouverParLogin($login);

            if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
                $cas = 'incorrect';
            } elseif ($utilisateur['email_verifie'] == 0) {
                $cas = 'email';
            } elseif ($utilisateur['statut'] == 'en_attente') {
                $cas = 'attente';
            } elseif ($utilisateur['statut'] == 'refuse') {
                $cas = 'refuse';
            } elseif ($utilisateur['statut'] != 'valide') {
                $cas = 'desactive';
            } else {
                session_regenerate_id(true);
                $_SESSION['id_utilisateur'] = $utilisateur['id_utilisateur'];
                $_SESSION['nom'] = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
                $_SESSION['role'] = $utilisateur['role'];

                if ($utilisateur['role'] == 'super_admin' || $utilisateur['role'] == 'admin') {
                    header('Location: index.php?page=admin');
                } else if ($utilisateur['role'] == 'porteur') {
    header('Location: index.php?page=tableau-de-bord');
} else if ($utilisateur['role'] == 'gestionnaire') {
    header('Location: index.php?page=gestion');
} else {
    header('Location: index.php');
}
exit;
                exit;
            }
        }
        $vue=new ConnexionView();
        $vue->afficher($cas,$login);
    }
    public function deconnexion (){
        // Ferme la connexion à la base
        Database::deconnecter();
        session_destroy();
        header('Location:index.php');
        exit;
    }
}
?>