<?php
require_once 'config/Database.php';

class ProjetModel
{
    public function getAcceptes()
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT projet.id_projet, projet.titre, projet.type,
                       etablissement.nom AS etablissement, etablissement.ville,
                       programme.nom AS programme, programme.annee
                FROM projet
                JOIN etablissement ON projet.id_etablissement = etablissement.id_etablissement
                JOIN programme ON projet.id_programme = programme.id_programme
                WHERE projet.supprime = 0
                  AND projet.etape_actuelle = 'accepte'
                ORDER BY programme.annee DESC, projet.titre
                LIMIT 6";

        return $pdo->query($sql)->fetchAll();
    }
        public function getTopPays()
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT pays.nom, COUNT(DISTINCT projet.id_projet) AS nb_projets
                FROM pays
                JOIN partenaire ON partenaire.id_pays = pays.id_pays
                JOIN projet_partenaire ON projet_partenaire.id_partenaire = partenaire.id_partenaire
                JOIN projet ON projet.id_projet = projet_partenaire.id_projet
                WHERE projet.supprime = 0
                  AND projet.etape_actuelle = 'accepte'
                GROUP BY pays.id_pays, pays.nom
                ORDER BY nb_projets DESC, pays.nom
                LIMIT 5";

        return $pdo->query($sql)->fetchAll();
    }
    public function getChiffres()  {
        $pdo=Database::getConnexion();
        $sql="SELECT
         (SELECT COUNT(*)
                     FROM projet
                     WHERE supprime = 0 AND etape_actuelle = 'accepte') AS nb_projets,

                    (SELECT COUNT(*)
                     FROM etablissement
                     WHERE supprime = 0) AS nb_etablissements,

                    (SELECT COUNT(DISTINCT partenaire.id_pays)
                     FROM partenaire
                     JOIN projet_partenaire ON projet_partenaire.id_partenaire = partenaire.id_partenaire
                     JOIN projet ON projet.id_projet = projet_partenaire.id_projet
                     WHERE projet.supprime = 0 AND projet.etape_actuelle = 'accepte') AS nb_pays";

                return $pdo->query($sql)->fetch();

    }
    public function getDuPorteur($idPorteur)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT projet.id_projet, projet.titre, projet.type, projet.etape_actuelle, projet.archive,
                       projet.date_creation, projet.id_programme,
                       programme.nom AS programme, programme.annee, programme.date_cloture
                FROM projet
                JOIN programme ON projet.id_programme = programme.id_programme
                WHERE projet.id_porteur = ?
                  AND projet.supprime = 0
                ORDER BY projet.date_creation DESC";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idPorteur]);

        return $requete->fetchAll();
    }
        // Les quatre chiffres du tableau de bord d'un chercheur
    public function getChiffresPorteur($idPorteur)
    {
        $pdo = Database::getConnexion();

        // SUM(condition) compte les lignes où la condition est vraie
        $sql = "SELECT
                    COUNT(*) AS nb_total,
                    SUM(archive = 1) AS nb_archives,
                    SUM(etape_actuelle IN ('soumission', 'evaluation', 'accepte', 'refuse')) AS nb_soumis,
                    SUM(etape_actuelle = 'evaluation') AS nb_evaluation,
                    SUM(etape_actuelle = 'accepte') AS nb_acceptes,
                    SUM(etape_actuelle = 'refuse') AS nb_refuses,
                    SUM(etape_actuelle IN ('intention', 'draft', 'preparation') AND archive = 0) AS nb_brouillons
                FROM projet
                WHERE id_porteur = ?
                  AND supprime = 0";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idPorteur]);
        $chiffres = $requete->fetch();

        // Sans aucun projet, SUM renvoie NULL : on remplace par 0
        foreach ($chiffres as $cle => $valeur) {
            $chiffres[$cle] = (int) $valeur;
        }

        return $chiffres;
    }

    // Les demandes d'accompagnement auxquelles le ministère a répondu
    // ces 30 derniers jours (pour le bloc « À faire » du tableau de bord)
    public function getReponsesRecentes($idPorteur)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT besoin_accompagnement.type_besoin, besoin_accompagnement.date_traitement,
                       projet.id_projet, projet.titre
                FROM besoin_accompagnement
                JOIN projet ON besoin_accompagnement.id_projet = projet.id_projet
                WHERE projet.id_porteur = ?
                  AND projet.supprime = 0
                  AND besoin_accompagnement.statut = 'traite'
                  AND besoin_accompagnement.date_traitement >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                ORDER BY besoin_accompagnement.date_traitement DESC";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idPorteur]);

        return $requete->fetchAll();
    }

    // Un projet, seulement s'il appartient bien à ce chercheur
    public function getUnDuPorteur($idProjet, $idPorteur)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT projet.id_projet, projet.titre, projet.etape_actuelle, projet.archive,
                       projet.date_soumission, projet.portee, projet.type, projet.budget,
                       projet.date_debut, projet.date_fin,
                       programme.nom AS programme, programme.annee, programme.date_cloture
                FROM projet
                JOIN programme ON projet.id_programme = programme.id_programme
                WHERE projet.id_projet = ?
                  AND projet.id_porteur = ?
                  AND projet.supprime = 0";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idProjet, $idPorteur]);

        return $requete->fetch();
    }

    // La liste des changements d'étape, du plus récent au plus ancien
    public function getHistorique($idProjet)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT historique_etape.etape, historique_etape.date_changement,
                       utilisateur.prenom, utilisateur.nom
                FROM historique_etape
                JOIN utilisateur ON historique_etape.id_auteur = utilisateur.id_utilisateur
                WHERE historique_etape.id_projet = ?
                ORDER BY historique_etape.date_changement DESC, historique_etape.id_historique DESC";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idProjet]);

        return $requete->fetchAll();
    }

    // Passer à une autre étape (avant la soumission)
    public function changerEtape($idProjet, $etape, $idAuteur)
    {
        $pdo = Database::getConnexion();
        $pdo->beginTransaction();

        $requete = $pdo->prepare("UPDATE projet SET etape_actuelle = ? WHERE id_projet = ?");
        $requete->execute([$etape, $idProjet]);

        $requete = $pdo->prepare("INSERT INTO historique_etape (etape, id_projet, id_auteur) VALUES (?, ?, ?)");
        $requete->execute([$etape, $idProjet, $idAuteur]);

        $pdo->commit();
    }

    // Déclarer la soumission : le projet passe à 'soumission' avec sa date de dépôt
    public function soumettre($idProjet, $dateSoumission, $idAuteur)
    {
        $pdo = Database::getConnexion();
        $pdo->beginTransaction();

        $requete = $pdo->prepare("UPDATE projet SET etape_actuelle = 'soumission', date_soumission = ? WHERE id_projet = ?");
        $requete->execute([$dateSoumission, $idProjet]);

        $requete = $pdo->prepare("INSERT INTO historique_etape (etape, id_projet, id_auteur) VALUES ('soumission', ?, ?)");
        $requete->execute([$idProjet, $idAuteur]);

        $pdo->commit();
    }
    public function creerIntention($idPorteur, $idProgramme, $titre, $idsPartenaires = [])
    {
        $pdo = Database::getConnexion();

        // On a besoin de l'établissement du chercheur
        $requete = $pdo->prepare("SELECT id_etablissement FROM utilisateur WHERE id_utilisateur = ?");
        $requete->execute([$idPorteur]);
        $idEtablissement = $requete->fetchColumn();

        // Tous les INSERT marchent ensemble ou pas du tout
        $pdo->beginTransaction();

        $requete = $pdo->prepare("INSERT INTO projet (titre, etape_actuelle, id_etablissement, id_programme, id_porteur)
                                  VALUES (?, 'intention', ?, ?, ?)");
        $requete->execute([$titre, $idEtablissement, $idProgramme, $idPorteur]);
        $idProjet = $pdo->lastInsertId();

        // Chaque changement d'étape est noté avec sa date et son auteur
        $requete = $pdo->prepare("INSERT INTO historique_etape (etape, id_projet, id_auteur)
                                  VALUES ('intention', ?, ?)");
        $requete->execute([$idProjet, $idPorteur]);

        // Un enregistrement par partenaire choisi
        $requete = $pdo->prepare("INSERT INTO projet_partenaire (id_projet, id_partenaire) VALUES (?, ?)");
        foreach ($idsPartenaires as $idPartenaire) {
            $requete->execute([$idProjet, $idPartenaire]);
        }

        $pdo->commit();

        return $idProjet;
    }

        // Les projets soumis dont l'appel est clôturé passent à l'évaluation
    public function mettreAJourEvaluations($idPorteur)
    {
        $pdo = Database::getConnexion();
        $pdo->beginTransaction();

        // D'abord la ligne d'historique (tant que l'étape est encore 'soumission')
        $requete = $pdo->prepare("INSERT INTO historique_etape (etape, id_projet, id_auteur)
                                  SELECT 'evaluation', projet.id_projet, projet.id_porteur
                                  FROM projet
                                  JOIN programme ON projet.id_programme = programme.id_programme
                                  WHERE projet.id_porteur = ?
                                    AND projet.etape_actuelle = 'soumission'
                                    AND programme.date_cloture < CURDATE()");
        $requete->execute([$idPorteur]);

        // Ensuite le changement d'étape
        $requete = $pdo->prepare("UPDATE projet
                                  JOIN programme ON projet.id_programme = programme.id_programme
                                  SET projet.etape_actuelle = 'evaluation'
                                  WHERE projet.id_porteur = ?
                                    AND projet.etape_actuelle = 'soumission'
                                    AND programme.date_cloture < CURDATE()");
        $requete->execute([$idPorteur]);

        $pdo->commit();
    }

    // Enregistrer la décision (accepte ou refuse). Un refus a une cause.
    public function decider($idProjet, $decision, $idAuteur, $typeCause, $commentaire)
    {
        $pdo = Database::getConnexion();
        $pdo->beginTransaction();

        $requete = $pdo->prepare("UPDATE projet SET etape_actuelle = ? WHERE id_projet = ?");
        $requete->execute([$decision, $idProjet]);

        $requete = $pdo->prepare("INSERT INTO historique_etape (etape, id_projet, id_auteur) VALUES (?, ?, ?)");
        $requete->execute([$decision, $idProjet, $idAuteur]);

        if ($decision == 'refuse') {
            $requete = $pdo->prepare("INSERT INTO cause_echec (nature, type_cause, commentaire, id_projet, id_auteur)
                                      VALUES ('refus', ?, ?, ?, ?)");
            $requete->execute([$typeCause, $commentaire, $idProjet, $idAuteur]);
        }

        $pdo->commit();
    }

    // Justifier la non-soumission, puis archiver le projet
    public function justifierNonSoumission($idProjet, $idAuteur, $typeCause, $commentaire)
    {
        $pdo = Database::getConnexion();
        $pdo->beginTransaction();

        $requete = $pdo->prepare("INSERT INTO cause_echec (nature, type_cause, commentaire, id_projet, id_auteur)
                                  VALUES ('non_soumission', ?, ?, ?, ?)");
        $requete->execute([$typeCause, $commentaire, $idProjet, $idAuteur]);

        $requete = $pdo->prepare("UPDATE projet SET archive = 1 WHERE id_projet = ?");
        $requete->execute([$idProjet]);

        $pdo->commit();
    }

    // La dernière cause saisie pour un projet (refus ou non-soumission)
    public function getCause($idProjet)
    {
        $pdo = Database::getConnexion();

        $requete = $pdo->prepare("SELECT nature, type_cause, commentaire
                                  FROM cause_echec
                                  WHERE id_projet = ?
                                  ORDER BY date_saisie DESC, id_cause DESC
                                  LIMIT 1");
        $requete->execute([$idProjet]);

        return $requete->fetch();
    }

    // ---------- Fiche projet complète ----------

    // Enregistre le dossier du projet (une valeur vide devient NULL dans la base)
    public function modifierDossier($idProjet, $portee, $type, $budget, $dateDebut, $dateFin)
    {
        $pdo = Database::getConnexion();

        $sql = "UPDATE projet
                SET portee = ?, type = ?, budget = ?, date_debut = ?, date_fin = ?
                WHERE id_projet = ?";

        $requete = $pdo->prepare($sql);
        $requete->execute([
            $portee == '' ? null : $portee,
            $type == '' ? null : $type,
            $budget == '' ? null : $budget,
            $dateDebut == '' ? null : $dateDebut,
            $dateFin == '' ? null : $dateFin,
            $idProjet
        ]);
    }

    // Les partenaires du projet, avec leur pays
    public function getPartenaires($idProjet)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT partenaire.nom, partenaire.ville, partenaire.verifie, pays.nom AS pays
                FROM projet_partenaire
                JOIN partenaire ON projet_partenaire.id_partenaire = partenaire.id_partenaire
                JOIN pays ON partenaire.id_pays = pays.id_pays
                WHERE projet_partenaire.id_projet = ?
                ORDER BY pays.nom, partenaire.nom";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idProjet]);

        return $requete->fetchAll();
    }

    // Les avis des évaluateurs, du plus récent au plus ancien
    public function getAvis($idProjet)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT texte, recommandation, categorie, date_commentaire
                FROM commentaire_evaluateur
                WHERE id_projet = ? AND supprime = 0
                ORDER BY date_commentaire DESC";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idProjet]);

        return $requete->fetchAll();
    }
}