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
}