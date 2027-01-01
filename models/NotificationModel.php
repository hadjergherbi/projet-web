<?php
require_once 'models/Modele.php';

// Les notifications d'un chercheur. Il n'y a pas de table « notification » :
// on les calcule avec ce qui existe déjà (étapes, demandes d'aide, appels).
class NotificationModel extends Modele
{
    // UNION ALL met les résultats de plusieurs SELECT les uns sous les autres.
    // Chaque SELECT donne les mêmes colonnes : type, date_notif, id_projet, titre, info.
    public function getToutes($idPorteur)
    {
        $sql = "SELECT * FROM (
                    -- 1. Une étape changée par quelqu'un d'autre, ou le passage automatique en évaluation
                    SELECT CASE WHEN historique_etape.etape IN ('evaluation', 'accepte', 'refuse')
                                THEN historique_etape.etape ELSE 'ajoute' END AS type,
                           historique_etape.date_changement AS date_notif, projet.id_projet, projet.titre,
                           CONCAT(programme.nom, ' ', programme.annee) AS info
                    FROM historique_etape
                    JOIN projet ON historique_etape.id_projet = projet.id_projet
                    JOIN programme ON projet.id_programme = programme.id_programme
                    WHERE projet.id_porteur = :porteur AND projet.supprime = 0
                      AND (historique_etape.id_auteur <> projet.id_porteur OR historique_etape.etape = 'evaluation')

                    UNION ALL
                    -- 2. Le ministère a répondu à une demande d'aide
                    SELECT 'reponse', besoin_accompagnement.date_traitement, projet.id_projet, projet.titre,
                           besoin_accompagnement.type_besoin
                    FROM besoin_accompagnement
                    JOIN projet ON besoin_accompagnement.id_projet = projet.id_projet
                    WHERE projet.id_porteur = :porteur AND projet.supprime = 0
                      AND besoin_accompagnement.statut = 'traite'

                    UNION ALL
                    -- 3. Un projet pas encore soumis : l'appel ferme dans 15 jours, ou il est déjà clos
                    SELECT CASE WHEN programme.date_cloture < CURDATE() THEN 'clos' ELSE 'rappel' END,
                           CASE WHEN programme.date_cloture < CURDATE() THEN DATE_ADD(programme.date_cloture, INTERVAL 1 DAY)
                                ELSE GREATEST(DATE_SUB(programme.date_cloture, INTERVAL 15 DAY), projet.date_creation) END,
                           projet.id_projet, projet.titre, programme.date_cloture
                    FROM projet
                    JOIN programme ON projet.id_programme = programme.id_programme
                    WHERE projet.id_porteur = :porteur AND projet.supprime = 0 AND projet.archive = 0
                      AND projet.etape_actuelle IN ('intention', 'draft', 'preparation')
                      AND programme.date_cloture <= DATE_ADD(CURDATE(), INTERVAL 15 DAY)

                    UNION ALL
                    -- 4. Les résultats du programme sont annoncés, mais la décision n'est pas enregistrée
                    SELECT 'resultats', programme.date_resultats, projet.id_projet, projet.titre,
                           CONCAT(programme.nom, ' ', programme.annee)
                    FROM projet
                    JOIN programme ON projet.id_programme = programme.id_programme
                    WHERE projet.id_porteur = :porteur AND projet.supprime = 0
                      AND projet.etape_actuelle = 'evaluation' AND programme.date_resultats <= CURDATE()

                    UNION ALL
                    -- 5. Un appel est ouvert
                    SELECT 'appel', date_ouverture, NULL, CONCAT(nom, ' ', annee), date_cloture
                    FROM programme
                    WHERE supprime = 0 AND CURDATE() BETWEEN date_ouverture AND date_cloture
                ) AS notifications
                ORDER BY date_notif DESC
                LIMIT 50";
        $notifications = $this->lireTout($sql, ['porteur' => $idPorteur]);

        // Une notification est nouvelle si elle est arrivée après la dernière visite de la page
        $visite = $this->getDerniereVisite($idPorteur);
        foreach ($notifications as $i => $n) {
            $notifications[$i]['nouvelle'] = ($n['date_notif'] > $visite);
        }
        return $notifications;
    }

    // La dernière ouverture de la page est notée dans le journal ('' si elle n'a jamais été ouverte)
    public function getDerniereVisite($idPorteur)
    {
        $sql = "SELECT MAX(date_action) FROM journal WHERE action = 'lecture_notifications' AND id_utilisateur = ?";
        return (string) $this->lireValeur($sql, [$idPorteur]);
    }

    public function compterNouvelles($idPorteur)
    {
        // array_filter sans fonction garde les valeurs vraies
        return count(array_filter(array_column($this->getToutes($idPorteur), 'nouvelle')));
    }
}
