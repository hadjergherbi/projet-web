<?php
require_once 'config/Database.php';

class UtilisateurModel
{
    public function trouverParLogin($login)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT id_utilisateur, nom, prenom, login, mot_de_passe,
                       role, statut, email_verifie
                FROM utilisateur
                WHERE login = ?";

        $requete = $pdo->prepare($sql);
        $requete->execute([$login]);

        return $requete->fetch();
    }

    // Vrai si cet e-mail est déjà pris
    public function emailExiste($email)
    {
        $pdo = Database::getConnexion();
        $requete = $pdo->prepare("SELECT COUNT(*) FROM utilisateur WHERE email = ?");
        $requete->execute([$email]);
        return $requete->fetchColumn() > 0;
    }

    // Vrai si cet identifiant est déjà pris
    public function loginExiste($login)
    {
        $pdo = Database::getConnexion();
        $requete = $pdo->prepare("SELECT COUNT(*) FROM utilisateur WHERE login = ?");
        $requete->execute([$login]);
        return $requete->fetchColumn() > 0;
    }

    // Enregistre un nouveau compte : en attente, e-mail non confirmé, jeton valable 24 h
    public function creer($nom, $prenom, $email, $login, $motDePasseHache, $role, $token, $idEtablissement)
    {
        $pdo = Database::getConnexion();

        $sql = "INSERT INTO utilisateur
                    (nom, prenom, email, login, mot_de_passe, role, statut,
                     email_verifie, token_verification, token_expiration, id_etablissement)
                VALUES (?, ?, ?, ?, ?, ?, 'en_attente',
                        0, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR), ?)";

        $requete = $pdo->prepare($sql);
        $requete->execute([$nom, $prenom, $email, $login, $motDePasseHache, $role, $token, $idEtablissement]);
    }

    // Confirme l'e-mail si le jeton est bon et pas expiré. Renvoie l'utilisateur, ou false.
    public function confirmerEmail($token)
    {
        if ($token == '') {
            return false;
        }

        $pdo = Database::getConnexion();

        $requete = $pdo->prepare("SELECT id_utilisateur, email, role
                                  FROM utilisateur
                                  WHERE token_verification = ?
                                    AND token_expiration > NOW()
                                    AND email_verifie = 0");
        $requete->execute([$token]);
        $utilisateur = $requete->fetch();

        if (!$utilisateur) {
            return false;
        }

        // On confirme l'e-mail et on efface le jeton (il ne sert qu'une fois)
        $mise = $pdo->prepare("UPDATE utilisateur
                               SET email_verifie = 1, token_verification = NULL, token_expiration = NULL
                               WHERE id_utilisateur = ?");
        $mise->execute([$utilisateur['id_utilisateur']]);

        return $utilisateur;
    }

    // ---------- Page « Mon compte » ----------

    // Le profil d'un utilisateur, avec le nom de son établissement
    // et le nom de la personne qui a validé son compte
    public function getProfil($idUtilisateur)
    {
        $pdo = Database::getConnexion();

        // « validateur » est un deuxième nom pour la table utilisateur :
        // on la relie à elle-même pour retrouver qui a validé le compte
        $sql = "SELECT utilisateur.nom, utilisateur.prenom, utilisateur.email, utilisateur.login,
                       utilisateur.date_validation,
                       etablissement.nom AS etablissement,
                       validateur.prenom AS prenom_validateur, validateur.nom AS nom_validateur
                FROM utilisateur
                LEFT JOIN etablissement ON utilisateur.id_etablissement = etablissement.id_etablissement
                LEFT JOIN utilisateur AS validateur ON utilisateur.id_valide_par = validateur.id_utilisateur
                WHERE utilisateur.id_utilisateur = ?";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idUtilisateur]);

        return $requete->fetch();
    }

    // Change le prénom et le nom
    public function modifierNom($idUtilisateur, $prenom, $nom)
    {
        $pdo = Database::getConnexion();
        $requete = $pdo->prepare("UPDATE utilisateur SET prenom = ?, nom = ? WHERE id_utilisateur = ?");
        $requete->execute([$prenom, $nom, $idUtilisateur]);
    }

    // Le mot de passe haché actuel (pour vérifier l'ancien mot de passe)
    public function getMotDePasse($idUtilisateur)
    {
        $pdo = Database::getConnexion();
        $requete = $pdo->prepare("SELECT mot_de_passe FROM utilisateur WHERE id_utilisateur = ?");
        $requete->execute([$idUtilisateur]);
        return $requete->fetchColumn();
    }

    // Enregistre le nouveau mot de passe (déjà haché par le contrôleur)
    public function changerMotDePasse($idUtilisateur, $motDePasseHache)
    {
        $pdo = Database::getConnexion();
        $requete = $pdo->prepare("UPDATE utilisateur SET mot_de_passe = ? WHERE id_utilisateur = ?");
        $requete->execute([$motDePasseHache, $idUtilisateur]);
    }
}