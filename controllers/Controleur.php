<?php
require_once 'config/Listes.php';
require_once 'models/GestionModel.php';
require_once 'models/NotificationModel.php';
require_once 'models/UtilisateurModel.php';

// La classe mère de tous les contrôleurs : ce qu'ils ont en commun.
class Controleur
{
    // ---------- Les accès ----------

    // Si la personne n'a pas un de ces rôles, elle retourne à la connexion
    public function exigerRole($roles)
    {
        if (!in_array($_SESSION['role'] ?? '', $roles)) {
            $this->aller('connexion');
        }
        // Un compte désactivé perd son accès tout de suite, même s'il est déjà connecté
        $utilisateurs = new UtilisateurModel();
        if ($utilisateurs->getStatut($_SESSION['id_utilisateur']) != 'valide') {
            session_unset();
            $this->aller('connexion');
        }
        // Le nombre affiché dans le menu du chercheur, recalculé à chaque page
        if ($_SESSION['role'] == 'porteur') {
            $modele = new NotificationModel();
            $_SESSION['nb_notifications'] = $modele->compterNouvelles($_SESSION['id_utilisateur']);
        }
    }

    public function exigerMinistere()
    {
        $this->exigerRole(['admin', 'super_admin']);
    }

    public function formulaireEnvoye()
    {
        return $_SERVER['REQUEST_METHOD'] == 'POST';
    }

    // ---------- Changer de page ----------

    // $this->aller('projet&id=5') ouvre index.php?page=projet&id=5
    public function aller($page)
    {
        header('Location: index.php?page=' . $page);
        exit;
    }

    // Garde un message de réussite, puis change de page : le message s'affichera là-bas
    public function reussite($message, $page)
    {
        $_SESSION['message'] = $message;
        $this->aller($page);
    }

    // Lit un message de la session et l'efface : il s'affiche une seule fois
    public function lireMessage($cle = 'message')
    {
        $texte = $_SESSION[$cle] ?? '';
        unset($_SESSION[$cle]);
        return $texte;
    }

    // ---------- Lire ce que la personne envoie ----------

    // $source vaut $_GET ou $_POST. Un champ absent vaut ''.
    public function lireChamps($source, $noms)
    {
        $champs = [];
        foreach ($noms as $nom) {
            $valeur = $source[$nom] ?? '';
            $champs[$nom] = is_string($valeur) ? trim($valeur) : '';
        }
        return $champs;
    }

    // Les filtres de l'adresse : on garde un choix seulement s'il existe dans sa liste
    public function lireChoix($listes)
    {
        $choix = $this->lireChamps($_GET, array_keys($listes));
        foreach ($choix as $nom => $valeur) {
            if (!isset($listes[$nom][$valeur])) {
                $choix[$nom] = '';
            }
        }
        return $choix;
    }

    // Une vraie date, écrite 2026-12-31 ?
    public function estUneDate($date)
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            && checkdate(substr($date, 5, 2), substr($date, 8, 2), substr($date, 0, 4));
    }

    // ---------- Les mots de passe ----------

    // La même règle partout. Renvoie le message d'erreur, ou '' si tout va bien.
    public function verifierNouveau($motDePasse, $confirmation)
    {
        if (strlen($motDePasse) < 8 || !preg_match('/[A-Za-z]/', $motDePasse) || !preg_match('/[0-9]/', $motDePasse)) {
            return 'Le mot de passe doit avoir 8 caractères minimum, avec au moins une lettre et un chiffre.';
        }
        return $motDePasse == $confirmation ? '' : 'Les deux mots de passe doivent être identiques.';
    }

    // Crée un lien pour que la personne choisisse son mot de passe. La page suivante l'affichera une fois.
    public function preparerLien($idUtilisateur)
    {
        $utilisateurs = new UtilisateurModel();
        $token = $utilisateurs->creerJeton($idUtilisateur);
        // L'adresse complète du site, pour pouvoir copier le lien dans un message
        $_SESSION['lien'] = 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'] . '?page=invitation&token=' . $token;
    }

    // ---------- Préparer les listes déroulantes ----------

    // [['id' => 1, 'nom' => 'Est'], ...] devient [1 => 'Est', ...]
    public function enListe($lignes)
    {
        return array_column($lignes, 'nom', 'id');
    }

    // Cette année et les 4 précédentes : [2027 => 2027, 2026 => 2026, ...]
    public function dernieresAnnees()
    {
        $annees = range((int) date('Y'), date('Y') - 4);
        return array_combine($annees, $annees);
    }

    // ---------- Le journal ----------

    // Écrit dans le journal : qui a fait quoi, sur quelle ligne de quelle table
    public function noter($action, $id, $table, $details = null)
    {
        $modele = new GestionModel();
        $modele->ajouterJournal($action, $id, $details, $_SESSION['id_utilisateur'], $table);
    }
}
