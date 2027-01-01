<?php
require_once 'models/Modele.php';

class PartenaireModel extends Modele
{
    // Tous les pays (pour la liste déroulante), classés par nom
    public function getPays()
    {
        $sql = "SELECT id_pays, nom FROM pays ORDER BY nom";

        return $this->lireTout($sql);
    }

    // Tous les partenaires non supprimés, classés par nom
    public function getTous()
    {
        $sql = "SELECT id_partenaire, nom, ville, verifie, id_pays
                FROM partenaire
                WHERE supprime = 0
                ORDER BY nom";

        return $this->lireTout($sql);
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
        $nomNormalise = $this->normaliser($nom);

        // Existe-t-il déjà dans ce pays ?
        $idExistant = $this->lireValeur("SELECT id_partenaire FROM partenaire WHERE nom_normalise = ? AND id_pays = ?", [$nomNormalise, $idPays]);

        if ($idExistant) {
            return (int) $idExistant;
        }

        // Sinon on l'ajoute
        $sql = "INSERT INTO partenaire (nom, nom_normalise, ville, verifie, id_pays)
                VALUES (?, ?, ?, 0, ?)";
        $this->executer($sql, [trim($nom), $nomNormalise, trim($ville), $idPays]);

        return (int) $this->dernierId();
    }

    // ==================== La page « Partenaires » ====================

    // Les tables à relier : un partenaire, son pays, et les projets où il participe
    public $tables = "FROM projet_partenaire
                JOIN partenaire ON projet_partenaire.id_partenaire = partenaire.id_partenaire
                JOIN pays ON partenaire.id_pays = pays.id_pays
                JOIN projet ON projet_partenaire.id_projet = projet.id_projet
                JOIN programme ON projet.id_programme = programme.id_programme
                JOIN etablissement ON projet.id_etablissement = etablissement.id_etablissement";

    // Transforme les filtres remplis en conditions SQL (même principe que le tableau national)
    public function construireFiltres($f)
    {
        // L'Algérie n'est pas un partenaire international
        $conditions = ['projet.supprime = 0', 'partenaire.supprime = 0', "pays.nom <> 'Algérie'"];
        $valeurs = [];

        $colonnes = [
            'pays' => 'pays.id_pays',
            'programme' => 'programme.id_programme',
            'etablissement' => 'etablissement.id_etablissement',
            'annee' => 'YEAR(projet.date_creation)'
        ];
        foreach ($colonnes as $filtre => $colonne) {
            if ($f[$filtre] != '') {
                $conditions[] = $colonne . ' = ?';
                $valeurs[] = $f[$filtre];
            }
        }
        return ['WHERE ' . implode(' AND ', $conditions), $valeurs];
    }

    // Une ligne par collaboration (un partenaire + un projet) : ce sont les données de la carte
    public function getCollaborations($filtres)
    {
        [$where, $valeurs] = $this->construireFiltres($filtres);

        $sql = "SELECT partenaire.id_partenaire, partenaire.nom, partenaire.ville,
                       pays.nom AS pays, pays.continent, pays.latitude, pays.longitude,
                       projet.id_projet, projet.titre, projet.etape_actuelle,
                       etablissement.nom AS etablissement
                $this->tables
                $where
                ORDER BY partenaire.nom, projet.date_creation DESC";

        return $this->lireTout($sql, $valeurs);
    }

    // Les 10 partenaires qui ont le plus de projets, avec les projets soumis et acceptés
    public function getPlusActifs($filtres)
    {
        [$where, $valeurs] = $this->construireFiltres($filtres);

        // GROUP BY : une seule ligne par partenaire. SUM(condition) compte les projets où elle est vraie.
        $sql = "SELECT partenaire.id_partenaire, partenaire.nom, partenaire.ville, pays.nom AS pays, pays.continent,
                       COUNT(*) AS nb_projets,
                       SUM(projet.etape_actuelle IN ('soumission', 'evaluation', 'accepte', 'refuse')) AS nb_soumis,
                       SUM(projet.etape_actuelle = 'accepte') AS nb_acceptes
                $this->tables
                $where
                GROUP BY partenaire.id_partenaire, partenaire.nom, partenaire.ville, pays.nom, pays.continent
                ORDER BY nb_projets DESC, nb_acceptes DESC, partenaire.nom
                LIMIT 10";

        return $this->lireTout($sql, $valeurs);
    }

    // Les choix de la liste « Pays » : seulement les pays qui ont une collaboration
    public function getPaysPartenaires($idEtablissement)
    {
        [$where, $valeurs] = $this->construireFiltres(
            ['pays' => '', 'programme' => '', 'etablissement' => $idEtablissement, 'annee' => '']);

        return $this->lireTout("SELECT DISTINCT pays.id_pays AS id, pays.nom $this->tables $where ORDER BY pays.nom", $valeurs);
    }

    // « 7 partenaires dans 3 pays » (tableau de bord du gestionnaire)
    public function compterPartenaires($idEtablissement)
    {
        [$where, $valeurs] = $this->construireFiltres(
            ['pays' => '', 'programme' => '', 'etablissement' => $idEtablissement, 'annee' => '']);

        $sql = "SELECT COUNT(DISTINCT partenaire.id_partenaire) AS partenaires,
                       COUNT(DISTINCT pays.id_pays) AS pays
                $this->tables $where";
        return $this->lireUn($sql, $valeurs);
    }

    // ==================== La fiche d'un partenaire ====================

    // Un seul partenaire, avec son pays. Renvoie false s'il n'existe pas.
    public function getPartenaire($id)
    {
        $sql = "SELECT partenaire.id_partenaire, partenaire.nom, partenaire.ville, partenaire.verifie,
                       partenaire.id_pays, pays.nom AS pays, pays.continent
                FROM partenaire
                JOIN pays ON partenaire.id_pays = pays.id_pays
                WHERE partenaire.id_partenaire = ? AND partenaire.supprime = 0";
        return $this->lireUn($sql, [$id]);
    }

    // Les projets communs avec ce partenaire, du plus récent au plus ancien.
    // $idEtablissement vaut '' pour le ministère : il voit tous les établissements.
    public function getProjetsCommuns($id, $idEtablissement)
    {
        $condition = '';
        $valeurs = [$id];
        if ($idEtablissement != '') {
            $condition = 'AND projet.id_etablissement = ?';
            $valeurs[] = $idEtablissement;
        }

        $sql = "SELECT projet.id_projet, projet.titre, projet.etape_actuelle, projet.archive, projet.date_creation,
                       programme.nom AS programme, programme.annee, programme.date_cloture,
                       etablissement.nom AS etablissement,
                       CONCAT(utilisateur.prenom, ' ', utilisateur.nom) AS porteur
                $this->tables
                JOIN utilisateur ON projet.id_porteur = utilisateur.id_utilisateur
                WHERE partenaire.id_partenaire = ? AND projet.supprime = 0 $condition
                ORDER BY projet.date_creation DESC, projet.id_projet DESC";

        return $this->lireTout($sql, $valeurs);
    }

    // ==================== La vérification par le ministère ====================

    // Les partenaires pas encore vérifiés, avec le chercheur du premier projet qui les utilise
    public function getAVerifier()
    {
        $sql = "SELECT partenaire.id_partenaire, partenaire.nom, partenaire.ville, pays.nom AS pays,
                       (SELECT CONCAT(utilisateur.prenom, ' ', utilisateur.nom)
                        FROM projet_partenaire
                        JOIN projet ON projet_partenaire.id_projet = projet.id_projet
                        JOIN utilisateur ON projet.id_porteur = utilisateur.id_utilisateur
                        WHERE projet_partenaire.id_partenaire = partenaire.id_partenaire
                        ORDER BY projet.date_creation, projet.id_projet
                        LIMIT 1) AS porteur
                FROM partenaire
                JOIN pays ON partenaire.id_pays = pays.id_pays
                WHERE partenaire.verifie = 0 AND partenaire.supprime = 0
                ORDER BY partenaire.id_partenaire DESC";

        return $this->lireTout($sql);
    }

    // Les partenaires vérifiés, sauf celui de la fiche. Ceux du même pays sont en premier.
    public function getVerifies($id, $idPays)
    {
        $sql = "SELECT partenaire.id_partenaire AS id,
                       CONCAT(partenaire.nom, ' (', partenaire.ville, ', ', pays.nom, ')') AS nom
                FROM partenaire
                JOIN pays ON partenaire.id_pays = pays.id_pays
                WHERE partenaire.verifie = 1 AND partenaire.supprime = 0 AND partenaire.id_partenaire <> ?
                ORDER BY partenaire.id_pays = ? DESC, pays.nom, partenaire.nom";
        return $this->lireTout($sql, [$id, $idPays]);
    }

    // Un AUTRE partenaire a-t-il déjà ce nom dans ce pays ?
    public function nomDejaPris($id, $nom, $idPays)
    {
        $sql = "SELECT COUNT(*) FROM partenaire
                WHERE nom_normalise = ? AND id_pays = ? AND id_partenaire <> ?";
        return $this->lireValeur($sql, [$this->normaliser($nom), $idPays, $id]) > 0;
    }

    // Enregistre le nom, la ville et le pays. Le ministère les a relus : verifie = 1.
    public function enregistrerVerifie($id, $nom, $ville, $idPays)
    {
        $sql = "UPDATE partenaire
                SET nom = ?, nom_normalise = ?, ville = ?, id_pays = ?, verifie = 1
                WHERE id_partenaire = ?";
        $this->executer($sql, [$nom, $this->normaliser($nom), $ville, $idPays, $id]);
    }

    // Le partenaire $id est un doublon de $idBon : ses projets passent à $idBon, puis on l'archive
    public function remplacer($id, $idBon)
    {

        // Une transaction : soit les deux requêtes réussissent, soit aucune
        $this->commencer();

        // IGNORE : si un projet a déjà le bon partenaire, MySQL saute cette ligne au lieu de donner une erreur
        $this->executer("UPDATE IGNORE projet_partenaire SET id_partenaire = ? WHERE id_partenaire = ?", [$idBon, $id]);

        // On archive au lieu de supprimer. Le nom normalisé change pour que le nom soit de nouveau libre.
        $sql = "UPDATE partenaire
                SET supprime = 1, nom_normalise = CONCAT('archive-', id_partenaire)
                WHERE id_partenaire = ?";
        $this->executer($sql, [$id]);
        $this->terminer();
    }
}
