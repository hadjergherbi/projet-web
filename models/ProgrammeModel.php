<?php
require_once 'config/Database.php';

class ProgrammeModel {
    public function getAppelsEnCours() {
        $sql = "SELECT id_programme, nom, organisme, annee, description, date_ouverture, date_cloture
                FROM programme
                -- supprime =1 pour les programmes supprimés logiquement 
                WHERE supprime = 0
                  AND CURDATE() BETWEEN date_ouverture AND date_cloture
                ORDER BY date_cloture";
        $requete = Database::getConnexion()->query($sql);
        return $requete->fetchAll(PDO::FETCH_ASSOC);
        //on envoie ce tableau au controleur qui va l'envoyer a la vue pour l'affichage
    }
    public function getResultats(){
        $pdo=Database::getConnexion();
           $sql = "SELECT programme.nom, programme.annee, programme.date_resultats,
                       COUNT(projet.id_projet) AS nb_acceptes
                FROM programme
                LEFT JOIN projet ON projet.id_programme = programme.id_programme
                                AND projet.supprime = 0
                                AND projet.etape_actuelle = 'accepte'
                WHERE programme.supprime = 0
                  AND programme.date_resultats <= CURDATE()
                GROUP BY programme.id_programme, programme.nom, programme.annee, programme.date_resultats
                ORDER BY programme.date_resultats DESC";

        return $pdo->query($sql)->fetchAll();
    }
}