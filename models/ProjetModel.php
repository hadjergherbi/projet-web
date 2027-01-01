<?php
require_once 'models/Modele.php';

class ProjetModel extends Modele
{
    public function getAcceptes()
    {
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

        return $this->lireTout($sql);
    }

    public function getTopPays()
    {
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

        return $this->lireTout($sql);
    }

    public function getChiffres()
    {
        $sql = "SELECT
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

        return $this->lireUn($sql);
    }

    public function getDuPorteur($idPorteur)
    {
        $sql = "SELECT projet.id_projet, projet.titre, projet.type, projet.etape_actuelle, projet.archive,
                       projet.date_creation, projet.id_programme,
                       programme.nom AS programme, programme.annee, programme.date_cloture
                FROM projet
                JOIN programme ON projet.id_programme = programme.id_programme
                WHERE projet.id_porteur = ?
                  AND projet.supprime = 0
                ORDER BY projet.date_creation DESC";

        return $this->lireTout($sql, [$idPorteur]);
    }

    // Les quatre chiffres du tableau de bord d'un chercheur
    public function getChiffresPorteur($idPorteur)
    {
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

        return $this->lireChiffres($sql, [$idPorteur]);
    }

    // Les demandes d'accompagnement auxquelles le ministère a répondu
    // ces 30 derniers jours (pour le bloc « À faire » du tableau de bord)
    public function getReponsesRecentes($idPorteur)
    {
        $sql = "SELECT besoin_accompagnement.type_besoin, besoin_accompagnement.date_traitement,
                       projet.id_projet, projet.titre
                FROM besoin_accompagnement
                JOIN projet ON besoin_accompagnement.id_projet = projet.id_projet
                WHERE projet.id_porteur = ?
                  AND projet.supprime = 0
                  AND besoin_accompagnement.statut = 'traite'
                  AND besoin_accompagnement.date_traitement >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                ORDER BY besoin_accompagnement.date_traitement DESC";

        return $this->lireTout($sql, [$idPorteur]);
    }

    // Un projet, seulement si cette personne a le droit de le remplir :
    //  - le chercheur : ses projets ;
    //  - le gestionnaire : les projets de son établissement qu'il a ajoutés lui-même
    //    (il est l'auteur de la première ligne de l'historique)
    public function getAccessible($idProjet, $idUtilisateur, $role)
    {
        $acces = "projet.id_porteur = :moi";
        if ($role == 'gestionnaire') {
            $acces = "projet.id_etablissement = (SELECT id_etablissement FROM utilisateur WHERE id_utilisateur = :moi)
                  AND :moi = (SELECT id_auteur FROM historique_etape
                              WHERE historique_etape.id_projet = projet.id_projet
                              ORDER BY id_historique LIMIT 1)";
        }

        $sql = "SELECT projet.id_projet, projet.titre, projet.etape_actuelle, projet.archive,
                       projet.date_soumission, projet.portee, projet.type, projet.budget,
                       projet.date_debut, projet.date_fin,
                       programme.nom AS programme, programme.annee, programme.date_cloture,
                       etablissement.nom AS etablissement, region.nom AS region,
                       utilisateur.prenom, utilisateur.nom
                FROM projet
                JOIN programme ON projet.id_programme = programme.id_programme
                JOIN etablissement ON projet.id_etablissement = etablissement.id_etablissement
                JOIN wilaya ON etablissement.id_wilaya = wilaya.id_wilaya
                JOIN region ON wilaya.id_region = region.id_region
                JOIN utilisateur ON projet.id_porteur = utilisateur.id_utilisateur
                WHERE projet.id_projet = :projet
                  AND $acces
                  AND projet.supprime = 0";

        return $this->lireUn($sql, ['projet' => $idProjet, 'moi' => $idUtilisateur]);
    }

    // La liste des changements d'étape, du plus récent au plus ancien.
    // UNION ALL ajoute l'abandon ou la non-soumission, qui sont rangés dans cause_echec.
    public function getHistorique($idProjet)
    {
        $sql = "SELECT 0 AS fin, id_historique AS numero, etape, date_changement, prenom, nom
                FROM historique_etape
                JOIN utilisateur ON historique_etape.id_auteur = utilisateur.id_utilisateur
                WHERE id_projet = ?
                UNION ALL
                SELECT 1, id_cause, nature, date_saisie, prenom, nom
                FROM cause_echec
                JOIN utilisateur ON cause_echec.id_auteur = utilisateur.id_utilisateur
                WHERE id_projet = ? AND nature <> 'refus'
                ORDER BY date_changement DESC, fin DESC, numero DESC";

        return $this->lireTout($sql, [$idProjet, $idProjet]);
    }

    // ---------- Les petits enregistrements utilisés par plusieurs méthodes ----------

    // Chaque changement d'étape est noté avec sa date et son auteur
    public function ajouterHistorique($etape, $idProjet, $idAuteur)
    {
        $sql = "INSERT INTO historique_etape (etape, id_projet, id_auteur) VALUES (?, ?, ?)";
        $this->executer($sql, [$etape, $idProjet, $idAuteur]);
    }

    public function ajouterPartenaires($idProjet, $idsPartenaires)
    {
        foreach ($idsPartenaires as $idPartenaire) {
            $this->executer("INSERT INTO projet_partenaire (id_projet, id_partenaire) VALUES (?, ?)", [$idProjet, $idPartenaire]);
        }
    }

    // Un partenaire retiré reste dans la table partenaire : on efface seulement son lien avec le projet
    public function retirerPartenaire($idProjet, $idPartenaire)
    {
        $this->executer("DELETE FROM projet_partenaire WHERE id_projet = ? AND id_partenaire = ?", [$idProjet, $idPartenaire]);
    }

    // $nature vaut 'refus', 'non_soumission' ou 'abandon'
    public function ajouterCause($nature, $typeCause, $commentaire, $idProjet, $idAuteur)
    {
        $sql = "INSERT INTO cause_echec (nature, type_cause, commentaire, id_projet, id_auteur) VALUES (?, ?, ?, ?, ?)";
        $this->executer($sql, [$nature, $typeCause, $commentaire, $idProjet, $idAuteur]);
    }

    // ---------- Les étapes ----------

    // Passer à une autre étape (avant la soumission)
    public function changerEtape($idProjet, $etape, $idAuteur)
    {
        $this->commencer();

        $this->executer("UPDATE projet SET etape_actuelle = ? WHERE id_projet = ?", [$etape, $idProjet]);

        $this->ajouterHistorique($etape, $idProjet, $idAuteur);

        $this->terminer();
    }

    // Déclarer la soumission : le projet passe à 'soumission' avec sa date de dépôt
    public function soumettre($idProjet, $dateSoumission, $idAuteur)
    {
        $this->commencer();

        $this->executer("UPDATE projet SET etape_actuelle = 'soumission', date_soumission = ? WHERE id_projet = ?", [$dateSoumission, $idProjet]);

        $this->ajouterHistorique('soumission', $idProjet, $idAuteur);

        $this->terminer();
    }

    public function creerIntention($idPorteur, $idProgramme, $titre, $idsPartenaires = [])
    {
        // On a besoin de l'établissement du chercheur
        $idEtablissement = $this->lireValeur("SELECT id_etablissement FROM utilisateur WHERE id_utilisateur = ?", [$idPorteur]);

        // Tous les INSERT marchent ensemble ou pas du tout
        $this->commencer();

        $sql = "INSERT INTO projet (titre, etape_actuelle, id_etablissement, id_programme, id_porteur)
                VALUES (?, 'intention', ?, ?, ?)";
        $this->executer($sql, [$titre, $idEtablissement, $idProgramme, $idPorteur]);
        $idProjet = $this->dernierId();

        // Chaque changement d'étape est noté avec sa date et son auteur
        $this->ajouterHistorique('intention', $idProjet, $idPorteur);

        $this->ajouterPartenaires($idProjet, $idsPartenaires);

        $this->terminer();

        return $idProjet;
    }

    // Les projets soumis dont l'appel est clôturé passent à l'évaluation.
    // Pour un seul chercheur, ou pour tous si $idPorteur vaut 0.
    public function mettreAJourEvaluations($idPorteur = 0)
    {
        $condition = "projet.etape_actuelle = 'soumission' AND programme.date_cloture < CURDATE()
                      AND (:porteur = 0 OR projet.id_porteur = :porteur)";
        $valeurs = ['porteur' => $idPorteur];
        $this->commencer();

        // D'abord la ligne d'historique (tant que l'étape est encore « soumission »)
        $this->executer("INSERT INTO historique_etape (etape, id_projet, id_auteur)
                         SELECT 'evaluation', projet.id_projet, projet.id_porteur
                         FROM projet
                         JOIN programme ON projet.id_programme = programme.id_programme
                         WHERE $condition", $valeurs);

        // Ensuite le changement d'étape
        $this->executer("UPDATE projet
                         JOIN programme ON projet.id_programme = programme.id_programme
                         SET projet.etape_actuelle = 'evaluation'
                         WHERE $condition", $valeurs);

        $this->terminer();
    }

    // Enregistrer la décision (accepte ou refuse). Un refus a une cause.
    public function decider($idProjet, $decision, $idAuteur, $typeCause, $commentaire)
    {
        $this->commencer();

        $this->executer("UPDATE projet SET etape_actuelle = ? WHERE id_projet = ?", [$decision, $idProjet]);

        $this->ajouterHistorique($decision, $idProjet, $idAuteur);

        if ($decision == 'refuse') {
            $this->ajouterCause('refus', $typeCause, $commentaire, $idProjet, $idAuteur);
        }

        $this->terminer();
    }

    // Un projet jamais soumis : on enregistre la raison, puis on l'archive.
    // $nature vaut 'abandon' (avant la clôture) ou 'non_soumission' (après)
    public function archiver($nature, $idProjet, $idAuteur, $typeCause, $commentaire)
    {
        $this->commencer();

        $this->ajouterCause($nature, $typeCause, $commentaire, $idProjet, $idAuteur);

        $this->executer("UPDATE projet SET archive = 1 WHERE id_projet = ?", [$idProjet]);

        $this->terminer();
    }

    // ---------- Revenir en arrière ----------

    // La cause ne compte plus dans les statistiques du ministère
    public function effacerCause($idProjet, $nature)
    {
        $this->executer("DELETE FROM cause_echec WHERE id_projet = ? AND nature = ?", [$idProjet, $nature]);
    }

    // Décision saisie par erreur : le projet retourne en évaluation.
    // L'ancienne décision reste dans l'historique.
    public function corrigerDecision($idProjet, $idAuteur)
    {
        $this->commencer();
        $this->effacerCause($idProjet, 'refus');
        $this->executer("UPDATE projet SET etape_actuelle = 'evaluation' WHERE id_projet = ?", [$idProjet]);
        $this->ajouterHistorique('evaluation', $idProjet, $idAuteur);
        $this->terminer();
    }

    // Projet abandonné : il redevient modifiable, à l'étape où il était
    public function reprendre($idProjet, $etape, $idAuteur)
    {
        $this->commencer();
        $this->effacerCause($idProjet, 'abandon');
        $this->executer("UPDATE projet SET archive = 0 WHERE id_projet = ?", [$idProjet]);
        $this->ajouterHistorique($etape, $idProjet, $idAuteur);
        $this->terminer();
    }

    // La dernière cause saisie pour un projet (refus, non-soumission ou abandon)
    public function getCause($idProjet)
    {
        $sql = "SELECT nature, type_cause, commentaire
                FROM cause_echec
                WHERE id_projet = ?
                ORDER BY date_saisie DESC, id_cause DESC
                LIMIT 1";
        return $this->lireUn($sql, [$idProjet]);
    }

    // ---------- Fiche projet complète ----------

    // Enregistre le dossier du projet (NULLIF : une valeur vide devient NULL)
    public function modifierDossier($idProjet, $dossier)
    {
        $sql = "UPDATE projet
                SET titre = ?, portee = NULLIF(?, ''), type = NULLIF(?, ''), budget = NULLIF(?, ''),
                    date_debut = NULLIF(?, ''), date_fin = NULLIF(?, '')
                WHERE id_projet = ?";

        $this->executer($sql, [$dossier['titre'], $dossier['portee'], $dossier['type'], $dossier['budget'],
                               $dossier['date_debut'], $dossier['date_fin'], $idProjet]);
    }

    // Les partenaires du projet, avec leur pays
    public function getPartenaires($idProjet)
    {
        $sql = "SELECT partenaire.id_partenaire, partenaire.nom, partenaire.ville, partenaire.verifie, pays.nom AS pays
                FROM projet_partenaire
                JOIN partenaire ON projet_partenaire.id_partenaire = partenaire.id_partenaire
                JOIN pays ON partenaire.id_pays = pays.id_pays
                WHERE projet_partenaire.id_projet = ? AND partenaire.supprime = 0
                ORDER BY pays.nom, partenaire.nom";

        return $this->lireTout($sql, [$idProjet]);
    }

    // Les avis des évaluateurs, du plus récent au plus ancien
    public function getAvis($idProjet)
    {
        $sql = "SELECT id_commentaire, texte, recommandation, categorie, date_commentaire
                FROM commentaire_evaluateur
                WHERE id_projet = ? AND supprime = 0
                ORDER BY date_commentaire DESC";

        return $this->lireTout($sql, [$idProjet]);
    }
}