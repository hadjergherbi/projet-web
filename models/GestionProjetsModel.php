<?php
require_once 'models/GestionModel.php';
require_once 'models/ProjetModel.php';
require_once 'models/UtilisateurModel.php';

// Les requêtes sur les projets de l'établissement.
// « extends GestionModel » : on récupère ses méthodes (ici, ajouterJournal).
class GestionProjetsModel extends GestionModel
{
    // ---------- La liste ----------

    // Les projets de l'établissement, avec les filtres
    public function getProjets($idEtablissement, $f)
    {
        $conditions = ['projet.id_etablissement = ?', 'projet.supprime = 0'];
        $valeurs = [$idEtablissement];

        // La recherche ignore les majuscules et les accents grâce à COLLATE
        if ($f['recherche'] != '') {
            $conditions[] = "CONCAT_WS(' ', projet.titre, utilisateur.prenom, utilisateur.nom, utilisateur.prenom)
                             COLLATE utf8mb4_general_ci LIKE ?";
            $valeurs[] = '%' . addcslashes($f['recherche'], '%_\\') . '%';
        }
        if ($f['etape'] != '') {
            $conditions[] = 'projet.etape_actuelle = ?';
            $valeurs[] = $f['etape'];
        }
        if ($f['programme'] != '') {
            $conditions[] = 'projet.id_programme = ?';
            $valeurs[] = $f['programme'];
        }

        $where = implode(' AND ', $conditions);

        // Trois petites sous-requêtes regardent l'historique et les causes de chaque projet :
        //  - depuis combien de jours l'étape n'a pas changé
        //  - qui a créé le projet (la première ligne de l'historique)
        //  - la dernière cause d'échec
        $sql = "SELECT projet.id_projet, projet.titre, projet.etape_actuelle, projet.archive, projet.id_porteur,
                       projet.date_soumission,
                       programme.nom AS programme, programme.annee, programme.date_cloture,
                       DATEDIFF(programme.date_cloture, CURDATE()) AS jours_restants,
                       utilisateur.prenom, utilisateur.nom, utilisateur.email,
                       DATEDIFF(CURDATE(), (SELECT MAX(date_changement) FROM historique_etape
                                            WHERE historique_etape.id_projet = projet.id_projet)) AS jours_etape,
                       (SELECT id_auteur FROM historique_etape
                        WHERE historique_etape.id_projet = projet.id_projet
                        ORDER BY id_historique LIMIT 1) AS id_createur,
                       (SELECT type_cause FROM cause_echec
                        WHERE cause_echec.id_projet = projet.id_projet
                        ORDER BY id_cause DESC LIMIT 1) AS type_cause
                FROM projet
                JOIN programme ON projet.id_programme = programme.id_programme
                JOIN utilisateur ON projet.id_porteur = utilisateur.id_utilisateur
                WHERE $where
                ORDER BY (programme.date_cloture >= CURDATE()) DESC, programme.date_cloture DESC, projet.titre";

        return $this->lireTout($sql, $valeurs);
    }

    // Les programmes où l'établissement a au moins un projet (pour la liste déroulante)
    public function getProgrammesUtilises($idEtablissement)
    {
        $sql = "SELECT DISTINCT programme.id_programme, programme.nom, programme.annee
                FROM programme
                JOIN projet ON projet.id_programme = programme.id_programme
                WHERE projet.id_etablissement = ? AND projet.supprime = 0
                ORDER BY programme.annee DESC, programme.nom";
        return $this->lireTout($sql, [$idEtablissement]);
    }

    // Ce projet est-il à nous, et attend-il son résultat ? (sécurité avant d'enregistrer)
    public function attendResultat($idProjet, $idEtablissement)
    {
        $sql = "SELECT COUNT(*) FROM projet
                WHERE id_projet = ? AND id_etablissement = ?
                  AND supprime = 0 AND etape_actuelle = 'evaluation'";
        return $this->lireValeur($sql, [$idProjet, $idEtablissement]) == 1;
    }

    // ---------- L'ajout d'un projet ----------

    // Les chercheurs validés de l'établissement
    public function getChercheurs($idEtablissement)
    {
        $sql = "SELECT id_utilisateur AS id, CONCAT(nom, ' ', prenom) AS nom FROM utilisateur
                WHERE id_etablissement = ? AND role = 'porteur' AND statut = 'valide'
                ORDER BY utilisateur.nom, utilisateur.prenom";
        return $this->lireTout($sql, [$idEtablissement]);
    }

    // Les appels ouverts, et ceux clos depuis moins de 2 ans (pour un projet déjà soumis)
    public function getAppelsPossibles()
    {
        $sql = "SELECT id_programme, nom, annee, date_ouverture, date_cloture,
                       (date_cloture >= CURDATE()) AS ouvert
                FROM programme
                WHERE supprime = 0 AND date_ouverture <= CURDATE()
                  AND date_cloture >= DATE_SUB(CURDATE(), INTERVAL 2 YEAR)
                ORDER BY date_cloture DESC";
        return $this->lireTout($sql);
    }

    // Les partenaires avec le nom de leur pays
    public function getPartenairesParPays()
    {
        $sql = "SELECT partenaire.id_partenaire, partenaire.nom, partenaire.ville, pays.nom AS pays
                FROM partenaire
                JOIN pays ON partenaire.id_pays = pays.id_pays
                WHERE partenaire.supprime = 0
                ORDER BY pays.nom, partenaire.nom";

        // On range les partenaires par pays : ['France' => [...], 'Italie' => [...]]
        $parPays = [];
        foreach ($this->lireTout($sql) as $partenaire) {
            $parPays[$partenaire['pays']][] = $partenaire;
        }
        return $parPays;
    }

    // Enregistre le projet (et le compte du chercheur s'il n'en a pas). Renvoie le numéro du chercheur.
    // La transaction : tout est enregistré, ou rien du tout s'il y a une erreur.
    public function ajouterProjet($d, $idEtablissement, $idGestionnaire)
    {
        $this->commencer();

        $idPorteur = $d['id_porteur'];

        // 1. Le compte du chercheur, déjà validé par le gestionnaire
        if ($d['porteur'] == 'sans') {
            $utilisateurs = new UtilisateurModel();
            $idPorteur = $utilisateurs->creerValide($d, 'porteur', $idEtablissement, $idGestionnaire);
            $this->ajouterJournal('creation_compte', $idPorteur, 'Compte créé par le gestionnaire', $idGestionnaire);
        }

        // 2. Le projet
        $dateSoumission = ($d['etape'] == 'soumission') ? $d['date_soumission'] : null;
        $sql = "INSERT INTO projet
                    (titre, etape_actuelle, date_soumission, id_etablissement, id_programme, id_porteur)
                VALUES (?, ?, ?, ?, ?, ?)";
        $this->executer($sql, [$d['titre'], $d['etape'], $dateSoumission, $idEtablissement, $d['programme'], $idPorteur]);
        $idProjet = $this->dernierId();

        // 3. L'historique : l'auteur est le gestionnaire, pas le chercheur
        $modeleProjet = new ProjetModel();
        $modeleProjet->ajouterHistorique($d['etape'], $idProjet, $idGestionnaire);

        // 4. Les partenaires cochés
        $modeleProjet->ajouterPartenaires($idProjet, $d['partenaires']);

        $this->terminer();
        return $idPorteur;
    }
}
