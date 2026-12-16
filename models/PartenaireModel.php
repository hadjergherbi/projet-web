<?php
require_once 'config/Database.php';

class PartenaireModel
{
    // Tous les pays (pour la liste déroulante), classés par nom
    public function getPays()
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT id_pays, nom FROM pays ORDER BY nom";

        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Tous les partenaires non supprimés, classés par nom
    public function getTous()
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT id_partenaire, nom, ville, verifie, id_pays
                FROM partenaire
                WHERE supprime = 0
                ORDER BY nom";

        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Le nom « normalisé » sert à repérer les doublons :
    // « Université  de SFAX » et « université de sfax » donnent le même résultat
    public function normaliser($nom)
    {
        $nom = trim($nom);
        $nom = preg_replace('/\s+/', ' ', $nom);   // plusieurs espaces -> un seul
        return mb_strtolower($nom);
    }

    // Renvoie l'identifiant du partenaire. S'il n'existe pas encore dans ce pays, on le crée.
    // Un partenaire ajouté par un chercheur n'est pas vérifié (verifie = 0).
    public function trouverOuCreer($nom, $ville, $idPays)
    {
        $pdo = Database::getConnexion();
        $nomNormalise = $this->normaliser($nom);

        // Existe-t-il déjà dans ce pays ?
        $requete = $pdo->prepare("SELECT id_partenaire FROM partenaire WHERE nom_normalise = ? AND id_pays = ?");
        $requete->execute([$nomNormalise, $idPays]);
        $idExistant = $requete->fetchColumn();

        if ($idExistant) {
            return (int) $idExistant;
        }

        // Sinon on l'ajoute
        $requete = $pdo->prepare("INSERT INTO partenaire (nom, nom_normalise, ville, verifie, id_pays)
                                  VALUES (?, ?, ?, 0, ?)");
        $requete->execute([trim($nom), $nomNormalise, trim($ville), $idPays]);

        return (int) $pdo->lastInsertId();
    }
}