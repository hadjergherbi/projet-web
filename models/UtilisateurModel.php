<?php
require_once 'models/Modele.php';

class UtilisateurModel extends Modele
{
    public function trouverParLogin($login)
    {
        $sql = "SELECT id_utilisateur, nom, prenom, login, mot_de_passe,
                       role, statut, email_verifie
                FROM utilisateur
                WHERE login = ?";

        return $this->lireUn($sql, [$login]);
    }

    // Vrai si cet e-mail est déjà pris (par un autre compte que $id, quand on modifie)
    public function emailExiste($email, $id = 0)
    {
        return $this->lireValeur("SELECT COUNT(*) FROM utilisateur WHERE email = ? AND id_utilisateur <> ?", [$email, $id]) > 0;
    }

    // Vrai si cet identifiant est déjà pris
    public function loginExiste($login)
    {
        return $this->lireValeur("SELECT COUNT(*) FROM utilisateur WHERE login = ?", [$login]) > 0;
    }

    // Enregistre un nouveau compte : en attente, e-mail non confirmé, jeton valable 24 h
    public function creer($nom, $prenom, $email, $login, $motDePasseHache, $role, $token, $idEtablissement)
    {
        $sql = "INSERT INTO utilisateur
                    (nom, prenom, email, login, mot_de_passe, role, statut,
                     email_verifie, token_verification, token_expiration, id_etablissement)
                VALUES (?, ?, ?, ?, ?, ?, 'en_attente',
                        0, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR), ?)";

        $this->executer($sql, [$nom, $prenom, $email, $login, $motDePasseHache, $role, $token, $idEtablissement]);
    }

    // Confirme l'e-mail si le jeton est bon et pas expiré. Renvoie l'utilisateur, ou false.
    public function confirmerEmail($token)
    {
        if ($token == '') {
            return false;
        }

        $sql = "SELECT id_utilisateur, email, role
                FROM utilisateur
                WHERE token_verification = ?
                  AND token_expiration > NOW()
                  AND email_verifie = 0";
        $utilisateur = $this->lireUn($sql, [$token]);

        if (!$utilisateur) {
            return false;
        }

        // On confirme l'e-mail et on efface le jeton (il ne sert qu'une fois)
        $sql = "UPDATE utilisateur
                SET email_verifie = 1, token_verification = NULL, token_expiration = NULL
                WHERE id_utilisateur = ?";
        $this->executer($sql, [$utilisateur['id_utilisateur']]);

        return $utilisateur;
    }

    // L'inscription n'a pas été confirmée à temps : un nouveau jeton de 24 h. Renvoie false si rien n'est à confirmer.
    public function renouvelerJeton($email, $token)
    {
        $sql = "UPDATE utilisateur
                SET token_verification = ?, token_expiration = DATE_ADD(NOW(), INTERVAL 24 HOUR)
                WHERE email = ? AND email_verifie = 0";
        return $this->executer($sql, [$token, $email])->rowCount() == 1;
    }

    // Les inscriptions en attente dans l'établissement de ce gestionnaire.
    // La table est reliée à elle-même : le gestionnaire d'un côté, ses chercheurs de l'autre
    public function compterAValider($idGestionnaire)
    {
        $sql = "SELECT COUNT(*)
                FROM utilisateur AS gestionnaire
                JOIN utilisateur AS chercheur ON chercheur.id_etablissement = gestionnaire.id_etablissement
                WHERE gestionnaire.id_utilisateur = ? AND chercheur.role = 'porteur' AND chercheur.statut = 'en_attente'";
        return $this->lireValeur($sql, [$idGestionnaire]);
    }

    // ---------- L'accès ----------

    // Le statut actuel : si le compte vient d'être désactivé, la personne perd son accès tout de suite
    public function getStatut($idUtilisateur)
    {
        return $this->lireValeur("SELECT statut FROM utilisateur WHERE id_utilisateur = ?", [$idUtilisateur]);
    }

    // Prépare un lien valable 7 jours pour choisir son mot de passe. Renvoie le jeton.
    public function creerJeton($idUtilisateur)
    {
        $token = bin2hex(random_bytes(32));
        $sql = "UPDATE utilisateur
                SET token_verification = ?, token_expiration = DATE_ADD(NOW(), INTERVAL 7 DAY)
                WHERE id_utilisateur = ?";
        $this->executer($sql, [$token, $idUtilisateur]);
        return $token;
    }

    // La personne qui a reçu ce lien, ou false s'il a expiré ou déjà servi.
    // « invite » vaut 1 si elle n'a encore jamais choisi de mot de passe.
    public function trouverParJeton($token)
    {
        $sql = "SELECT utilisateur.id_utilisateur, utilisateur.prenom, utilisateur.nom, utilisateur.login,
                       utilisateur.mot_de_passe = '' AS invite, etablissement.nom AS etablissement
                FROM utilisateur
                LEFT JOIN etablissement ON utilisateur.id_etablissement = etablissement.id_etablissement
                WHERE utilisateur.token_verification = ? AND utilisateur.token_expiration > NOW()
                  AND utilisateur.email_verifie = 1 AND utilisateur.statut = 'valide'";
        return $this->lireUn($sql, [$token]);
    }

    // ---------- Page « Mon compte » ----------

    // Le profil d'un utilisateur, avec le nom de son établissement
    // et le nom de la personne qui a validé son compte
    public function getProfil($idUtilisateur)
    {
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

        return $this->lireUn($sql, [$idUtilisateur]);
    }

    // Change le prénom et le nom
    public function modifierNom($idUtilisateur, $prenom, $nom)
    {
        $this->executer("UPDATE utilisateur SET prenom = ?, nom = ? WHERE id_utilisateur = ?", [$prenom, $nom, $idUtilisateur]);
    }

    // Le mot de passe haché actuel (pour vérifier l'ancien mot de passe)
    public function getMotDePasse($idUtilisateur)
    {
        return $this->lireValeur("SELECT mot_de_passe FROM utilisateur WHERE id_utilisateur = ?", [$idUtilisateur]);
    }

    // Enregistre le nouveau mot de passe (déjà haché par le contrôleur) et efface le jeton : un lien sert une seule fois
    public function changerMotDePasse($idUtilisateur, $motDePasseHache)
    {
        $this->executer("UPDATE utilisateur SET mot_de_passe = ?, token_verification = NULL, token_expiration = NULL
                         WHERE id_utilisateur = ?", [$motDePasseHache, $idUtilisateur]);
    }

    // ---------- Créer un compte pour quelqu'un d'autre ----------

    // Ajoute un identifiant libre aux informations du compte.
    // f.hamdi@univ.dz donne « f.hamdi » ; s'il est pris : « f.hamdi2 », « f.hamdi3 »...
    public function preparerLogin($d)
    {
        $debut = substr(explode('@', $d['email'])[0], 0, 45);
        $d['login'] = $debut;
        for ($numero = 2; $this->loginExiste($d['login']); $numero++) {
            $d['login'] = $debut . $numero;
        }
        return $d;
    }

    // Un compte déjà validé, créé par un gestionnaire ou par le ministère. Renvoie son numéro.
    // Le mot de passe est vide : personne ne peut se connecter avant d'avoir choisi le sien (page « invitation »).
    public function creerValide($d, $role, $idEtablissement, $idCreateur)
    {
        $sql = "INSERT INTO utilisateur
                    (nom, prenom, email, login, mot_de_passe, role, statut,
                     email_verifie, date_validation, id_etablissement, id_valide_par)
                VALUES (?, ?, ?, ?, '', ?, 'valide', 1, NOW(), ?, ?)";
        $this->executer($sql, [$d['nom'], $d['prenom'], $d['email'], $d['login'], $role, $idEtablissement, $idCreateur]);
        return $this->dernierId();
    }
}
