<?php
require_once 'config/Database.php';

// Les demandes d'accompagnement envoyées au ministère
class AccompagnementModel
{
    // Les demandes d'un projet, de la plus récente à la plus ancienne
    public function getDuProjet($idProjet)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT type_besoin, description, statut, reponse, date_demande, date_traitement
                FROM besoin_accompagnement
                WHERE id_projet = ?
                ORDER BY date_demande DESC";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idProjet]);

        return $requete->fetchAll();
    }

    // Une nouvelle demande du chercheur (statut « en_attente » par défaut)
    public function ajouter($idProjet, $typeBesoin, $description)
    {
        $pdo = Database::getConnexion();

        $sql = "INSERT INTO besoin_accompagnement (type_besoin, description, origine, id_projet)
                VALUES (?, ?, 'demande_porteur', ?)";

        $requete = $pdo->prepare($sql);
        $requete->execute([$typeBesoin, $description, $idProjet]);
    }
}