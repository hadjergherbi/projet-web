<?php
require_once 'config/Database.php';

// Les requêtes de l'espace du gestionnaire d'établissement.
// $annee vaut par exemple 2026, ou 0 pour « depuis le début ».
// Dans le SQL, (:annee = 0 OR YEAR(...) = :annee) veut dire : « toutes les années si 0, sinon cette année-là ».
class GestionModel
{
    // L'établissement du gestionnaire connecté
    public function getEtablissement($idUtilisateur)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT etablissement.id_etablissement, etablissement.nom, etablissement.ville
                FROM utilisateur
                JOIN etablissement ON utilisateur.id_etablissement = etablissement.id_etablissement
                WHERE utilisateur.id_utilisateur = ?";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idUtilisateur]);

        return $requete->fetch();
    }

    //  Les chiffres 

    // Les chiffres des projets de l'établissement pour une année (0 = toutes)
    public function getChiffres($idEtablissement, $annee)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT
                    SUM(:annee = 0 OR YEAR(date_creation) = :annee) AS declares,
                    SUM((:annee = 0 OR YEAR(date_creation) = :annee)
                        AND etape_actuelle IN ('preparation', 'soumission', 'evaluation', 'accepte', 'refuse')) AS prepares,
                    SUM(date_soumission IS NOT NULL AND (:annee = 0 OR YEAR(date_soumission) = :annee)) AS soumis,
                    SUM(etape_actuelle = 'accepte' AND (:annee = 0 OR YEAR(date_soumission) = :annee)) AS acceptes,
                    SUM(etape_actuelle = 'refuse' AND (:annee = 0 OR YEAR(date_soumission) = :annee)) AS refuses,
                    SUM(archive = 1 AND (:annee = 0 OR YEAR(date_creation) = :annee)) AS non_concretises
                FROM projet
                WHERE id_etablissement = :etablissement AND supprime = 0";

        $requete = $pdo->prepare($sql);
        $requete->execute(['annee' => $annee, 'etablissement' => $idEtablissement]);
        $chiffres = $requete->fetch();

        // Sans aucun projet, SUM renvoie NULL : on remplace par 0
        foreach ($chiffres as $cle => $valeur) {
            $chiffres[$cle] = (int) $valeur;
        }
        return $chiffres;
    }

    // Les chercheurs validés de l'établissement
    public function compterChercheurs($idEtablissement)
    {
        $pdo = Database::getConnexion();
        $requete = $pdo->prepare("SELECT COUNT(*) FROM utilisateur
                                  WHERE id_etablissement = ? AND role = 'porteur' AND statut = 'valide'");
        $requete->execute([$idEtablissement]);
        return (int) $requete->fetchColumn();
    }

    // Le taux de réussite de toute la plateforme (pour comparer)
    public function getTauxNational()
    {
        $pdo = Database::getConnexion();
        $sql = "SELECT SUM(etape_actuelle = 'accepte') AS acceptes,
                       SUM(etape_actuelle IN ('accepte', 'refuse')) AS decides
                FROM projet WHERE supprime = 0";
        $ligne = $pdo->query($sql)->fetch();

        if ($ligne['decides'] == 0) {
            return 0;
        }
        return round($ligne['acceptes'] * 100 / $ligne['decides']);
    }

    //  Ce qui est à traiter 

    public function compterInscriptionsEnAttente($idEtablissement)
    {
        $pdo = Database::getConnexion();
        $requete = $pdo->prepare("SELECT COUNT(*) FROM utilisateur
                                  WHERE id_etablissement = ? AND role = 'porteur' AND statut = 'en_attente'");
        $requete->execute([$idEtablissement]);
        return (int) $requete->fetchColumn();
    }

    // Projets encore en intention ou draft, dont l'appel ferme dans 15 jours ou moins
    public function compterPasPrets($idEtablissement)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT COUNT(*)
                FROM projet
                JOIN programme ON projet.id_programme = programme.id_programme
                WHERE projet.id_etablissement = ? AND projet.supprime = 0 AND projet.archive = 0
                  AND projet.etape_actuelle IN ('intention', 'draft')
                  AND programme.date_cloture BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 15 DAY)";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idEtablissement]);
        return (int) $requete->fetchColumn();
    }

    // Projets pas encore soumis dont l'étape n'a pas changé depuis plus de 30 jours
    public function compterBloques($idEtablissement)
    {
        $pdo = Database::getConnexion();

        // La sous-requête trouve la date du dernier changement d'étape de chaque projet
        $sql = "SELECT COUNT(*)
                FROM projet
                WHERE projet.id_etablissement = ? AND projet.supprime = 0 AND projet.archive = 0
                  AND projet.etape_actuelle IN ('intention', 'draft', 'preparation')
                  AND (SELECT MAX(date_changement) FROM historique_etape
                       WHERE historique_etape.id_projet = projet.id_projet) < DATE_SUB(NOW(), INTERVAL 30 DAY)";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idEtablissement]);
        return (int) $requete->fetchColumn();
    }

    //  Les graphiques 

    // Nombre de projets soumis chaque mois d'une année, et combien ont été acceptés
    public function getSoumisParMois($idEtablissement, $annee)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT MONTH(date_soumission) AS mois,
                       COUNT(*) AS soumis,
                       SUM(etape_actuelle = 'accepte') AS acceptes
                FROM projet
                WHERE id_etablissement = ? AND supprime = 0
                  AND YEAR(date_soumission) = ?
                GROUP BY MONTH(date_soumission)";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idEtablissement, $annee]);

        // On prépare les 12 mois à 0, puis on remplit ceux qui ont des projets
        $mois = [];
        for ($i = 1; $i <= 12; $i++) {
            $mois[$i] = ['soumis' => 0, 'acceptes' => 0];
        }
        foreach ($requete->fetchAll() as $ligne) {
            $mois[$ligne['mois']] = ['soumis' => (int) $ligne['soumis'], 'acceptes' => (int) $ligne['acceptes']];
        }
        return $mois;
    }

    // Les causes d'échec (refus et non-soumissions), de la plus fréquente à la moins fréquente
    public function getCauses($idEtablissement, $annee)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT cause_echec.type_cause, COUNT(*) AS nombre
                FROM cause_echec
                JOIN projet ON cause_echec.id_projet = projet.id_projet
                WHERE projet.id_etablissement = :etablissement AND projet.supprime = 0
                  AND (:annee = 0 OR YEAR(cause_echec.date_saisie) = :annee)
                GROUP BY cause_echec.type_cause
                ORDER BY nombre DESC";

        $requete = $pdo->prepare($sql);
        $requete->execute(['annee' => $annee, 'etablissement' => $idEtablissement]);
        return $requete->fetchAll();
    }

    //  Les appels et les échéances 

    // Les appels ouverts, avec l'avancement des projets de l'établissement
    public function getAppelsOuverts($idEtablissement)
    {
        $pdo = Database::getConnexion();

        // LEFT JOIN : on garde l'appel même si l'établissement n'y a aucun projet
        $sql = "SELECT programme.id_programme, programme.nom, programme.annee, programme.organisme,
                       programme.date_cloture,
                       COUNT(projet.id_projet) AS nb_projets,
                       SUM(projet.etape_actuelle = 'preparation') AS nb_preparation,
                       SUM(projet.date_soumission IS NOT NULL) AS nb_soumis
                FROM programme
                LEFT JOIN projet ON projet.id_programme = programme.id_programme
                                AND projet.id_etablissement = ?
                                AND projet.supprime = 0 AND projet.archive = 0
                WHERE programme.supprime = 0
                  AND CURDATE() BETWEEN programme.date_ouverture AND programme.date_cloture
                GROUP BY programme.id_programme
                ORDER BY programme.date_cloture";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idEtablissement]);
        return $requete->fetchAll();
    }

    // Les dates de résultats des 90 prochains jours (les clôtures viennent de getAppelsOuverts)
    public function getResultatsAVenir($idEtablissement)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT programme.nom, programme.annee, programme.date_resultats,
                       SUM(projet.etape_actuelle = 'evaluation') AS nb_evaluation
                FROM programme
                JOIN projet ON projet.id_programme = programme.id_programme
                           AND projet.id_etablissement = ? AND projet.supprime = 0
                WHERE programme.date_resultats BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)
                GROUP BY programme.id_programme";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idEtablissement]);
        return $requete->fetchAll();
    }

    // ---------- Les chercheurs ----------

    // Les 5 chercheurs qui ont le plus de projets
    public function getChercheursActifs($idEtablissement)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT utilisateur.prenom, utilisateur.nom,
                       COUNT(projet.id_projet) AS nb_projets,
                       SUM(projet.etape_actuelle IN ('intention', 'draft', 'preparation') AND projet.archive = 0) AS en_cours,
                       SUM(projet.etape_actuelle = 'accepte') AS acceptes,
                       SUM(projet.etape_actuelle IN ('accepte', 'refuse')) AS decides
                FROM utilisateur
                JOIN projet ON projet.id_porteur = utilisateur.id_utilisateur AND projet.supprime = 0
                WHERE utilisateur.id_etablissement = ? AND utilisateur.role = 'porteur'
                GROUP BY utilisateur.id_utilisateur
                ORDER BY nb_projets DESC
                LIMIT 5";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idEtablissement]);
        return $requete->fetchAll();
    }
}