<?php
require_once 'models/Modele.php';

// Les requêtes de l'espace du ministère : les projets de TOUS les établissements
class NationalModel extends Modele
{
    // Les tables à relier pour connaître le porteur, l'établissement, la région et le programme.
    // Ce morceau sert dans toutes les requêtes du tableau national.
    public $tables = "FROM projet
                JOIN programme ON projet.id_programme = programme.id_programme
                JOIN etablissement ON projet.id_etablissement = etablissement.id_etablissement
                JOIN wilaya ON etablissement.id_wilaya = wilaya.id_wilaya
                JOIN region ON wilaya.id_region = region.id_region
                JOIN utilisateur ON projet.id_porteur = utilisateur.id_utilisateur";

    //  Les filtres 

    // Transforme les filtres remplis en conditions SQL.
    // Renvoie deux choses : le texte des conditions, et les valeurs des « ? » dans le même ordre.
    public function construireFiltres($f)
    {
        $conditions = ['projet.supprime = 0'];
        $valeurs = [];

        // La recherche : titre, établissement, porteur ou programme.
        // La base distingue majuscules et accents (utf8mb4_bin) :
        // COLLATE utf8mb4_general_ci les ignore, seulement pour cette comparaison.
        if ($f['recherche'] != '') {
            $conditions[] = "CONCAT_WS(' ', projet.titre, etablissement.nom, utilisateur.prenom, utilisateur.nom,
                                       utilisateur.prenom, programme.nom, programme.annee)
                             COLLATE utf8mb4_general_ci LIKE ?";
            // addcslashes : si on tape % ou _, on cherche vraiment ce caractère
            $valeurs[] = '%' . addcslashes($f['recherche'], '%_\\') . '%';
        }

        // Les filtres simples : une colonne = une valeur
        $colonnes = [
            'region' => 'region.id_region',
            'etablissement' => 'etablissement.id_etablissement',
            'programme' => 'programme.id_programme',
            'portee' => 'projet.portee',
            'type' => 'projet.type',
            'etape' => 'projet.etape_actuelle'
        ];
        foreach ($colonnes as $filtre => $colonne) {
            if ($f[$filtre] != '') {
                $conditions[] = $colonne . ' = ?';
                $valeurs[] = $f[$filtre];
            }
        }

        // Le résultat
        if ($f['resultat'] == 'accepte') {
            $conditions[] = "projet.etape_actuelle = 'accepte'";
        }
        if ($f['resultat'] == 'refuse') {
            $conditions[] = "projet.etape_actuelle = 'refuse'";
        }
        if ($f['resultat'] == 'attente') {
            $conditions[] = "projet.etape_actuelle IN ('soumission', 'evaluation')";
        }
        if ($f['resultat'] == 'non_concretise') {
            // Jamais soumis : archivé, ou appel déjà clôturé
            $conditions[] = "projet.etape_actuelle IN ('intention', 'draft', 'preparation')
                             AND (projet.archive = 1 OR programme.date_cloture < CURDATE())";
        }

        // La période : date où le projet a été déclaré
        if ($f['du'] != '') {
            $conditions[] = 'DATE(projet.date_creation) >= ?';
            $valeurs[] = $f['du'];
        }
        if ($f['au'] != '') {
            $conditions[] = 'DATE(projet.date_creation) <= ?';
            $valeurs[] = $f['au'];
        }

        // Les appels clos des années précédentes sont cachés, sauf si on les demande
        if ($f['anciens'] != '1') {
            $conditions[] = 'YEAR(programme.date_cloture) >= YEAR(CURDATE())';
        }

        // implode colle les conditions avec AND : c'est ce qui permet de combiner les filtres
        return ['WHERE ' . implode(' AND ', $conditions), $valeurs];
    }

    //  Le tableau 

    // Une page de projets. Les appels en cours sont affichés en premier.
    public function getProjets($filtres, $page, $parPage)
    {
        [$where, $valeurs] = $this->construireFiltres($filtres);

        // Page 1 : on saute 0 ligne ; page 2 : on saute 10 lignes...
        $debut = (int) (($page - 1) * $parPage);
        $parPage = (int) $parPage;

        $sql = "SELECT projet.id_projet, projet.titre, projet.type, projet.portee, projet.budget, projet.date_soumission,
                       projet.etape_actuelle, projet.archive, projet.date_creation,
                       programme.nom AS programme, programme.annee, programme.date_cloture,
                       etablissement.nom AS etablissement, region.nom AS region,
                       utilisateur.prenom, utilisateur.nom,
                       (CURDATE() BETWEEN programme.date_ouverture AND programme.date_cloture) AS en_cours
                $this->tables
                $where
                ORDER BY en_cours DESC, programme.date_cloture DESC, projet.date_creation DESC, projet.id_projet DESC
                LIMIT $debut, $parPage";

        return $this->lireTout($sql, $valeurs);
    }

    // Les chiffres des projets filtrés (pour la ligne de résumé au-dessus du tableau)
    public function getResume($filtres)
    {
        [$where, $valeurs] = $this->construireFiltres($filtres);

        $sql = "SELECT COUNT(*) AS total,
                       SUM(projet.etape_actuelle IN ('soumission', 'evaluation', 'accepte', 'refuse')) AS soumis,
                       SUM(projet.etape_actuelle IN ('soumission', 'evaluation')) AS attente,
                       SUM(projet.etape_actuelle = 'accepte') AS acceptes,
                       SUM(projet.etape_actuelle = 'refuse') AS refuses
                $this->tables
                $where";

        return $this->lireChiffres($sql, $valeurs);
    }

    //  Les listes déroulantes 

    public function getRegions()
    {
        return $this->lireTout("SELECT id_region AS id, nom FROM region ORDER BY nom");
    }

    public function getEtablissements()
    {
        return $this->lireTout("SELECT id_etablissement AS id, nom FROM etablissement
                            WHERE supprime = 0 ORDER BY nom");
    }

    public function getProgrammes()
    {
        return $this->lireTout("SELECT id_programme AS id, CONCAT(nom, ' ', annee) AS nom FROM programme
                            WHERE supprime = 0 ORDER BY annee DESC, programme.nom");
    }

    //  La fiche d'un projet 

    public function getProjet($idProjet)
    {
        $sql = "SELECT projet.*,
                       programme.nom AS programme, programme.annee, programme.organisme, programme.date_cloture,
                       etablissement.nom AS etablissement, region.nom AS region,
                       utilisateur.prenom, utilisateur.nom, utilisateur.email
                $this->tables
                WHERE projet.id_projet = ? AND projet.supprime = 0";

        return $this->lireUn($sql, [$idProjet]);
    }
}
