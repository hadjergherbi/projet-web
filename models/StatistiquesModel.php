<?php
require_once 'models/Modele.php';

// Les calculs du tableau de bord national.
// L'année d'un projet est l'année où il a été déclaré. '' veut dire « pas de filtre ».
class StatistiquesModel extends Modele
{
    // Les tables à relier pour connaître le programme, l'établissement et la région d'un projet
    public $tables = "FROM projet
                JOIN programme ON projet.id_programme = programme.id_programme
                JOIN etablissement ON projet.id_etablissement = etablissement.id_etablissement
                JOIN wilaya ON etablissement.id_wilaya = wilaya.id_wilaya
                JOIN region ON wilaya.id_region = region.id_region";

    // Les 5 nombres de base. SUM(condition) compte les lignes où la condition est vraie.
    // On les écrit une seule fois : ils servent aux chiffres, à la répartition et à la courbe.
    public $nombres = "COUNT(*) AS declares,
                SUM(projet.etape_actuelle IN ('soumission', 'evaluation', 'accepte', 'refuse')) AS soumis,
                SUM(projet.etape_actuelle IN ('soumission', 'evaluation')) AS attente,
                SUM(projet.etape_actuelle = 'accepte') AS acceptes,
                SUM(projet.etape_actuelle = 'refuse') AS refuses";

    // Les conditions pour l'année et la région choisies
    public function construireFiltres($annee, $region)
    {
        $conditions = ['projet.supprime = 0'];
        $valeurs = [];

        if ($annee != '') {
            $conditions[] = 'YEAR(projet.date_creation) = ?';
            $valeurs[] = $annee;
        }
        if ($region != '') {
            $conditions[] = 'region.id_region = ?';
            $valeurs[] = $region;
        }
        return ['WHERE ' . implode(' AND ', $conditions), $valeurs];
    }

    // ---------- Les cartes, le parcours et le diagramme circulaire ----------

    public function getChiffres($annee, $region)
    {
        [$where, $valeurs] = $this->construireFiltres($annee, $region);

        // En plus des 5 nombres : les drafts jamais soumis,
        // et les projets non concrétisés (jamais soumis, archivés ou avec un appel déjà clos)
        $sql = "SELECT $this->nombres,
                       SUM(projet.etape_actuelle IN ('draft', 'preparation')) AS drafts,
                       SUM(projet.etape_actuelle IN ('intention', 'draft', 'preparation')
                           AND (projet.archive = 1 OR programme.date_cloture < CURDATE())) AS non_concretises
                $this->tables
                $where";

        return $this->lireChiffres($sql, $valeurs);
    }

    // ---------- La répartition ----------

    // $par : 'programme', 'etablissement', 'region' ou 'annee'
    public function getRepartition($par, $annee, $region)
    {
        [$where, $valeurs] = $this->construireFiltres($annee, $region);

        // Pour chaque choix : la colonne qui sert à grouper, et la colonne du nom à afficher.
        // Un nom de colonne ne peut pas être un « ? » : on le prend dans cette liste, jamais dans l'adresse.
        $colonnes = [
            'programme' => ['programme.nom', 'programme.nom'],
            'etablissement' => ['etablissement.id_etablissement', 'etablissement.nom'],
            'region' => ['region.id_region', 'region.nom'],
            'annee' => ['YEAR(projet.date_creation)', 'YEAR(projet.date_creation)']
        ];
        [$groupe, $nom] = $colonnes[$par];

        // Les années dans l'ordre, le reste du plus grand au plus petit
        $ordre = ($par == 'annee') ? 'nom_groupe' : 'declares DESC, nom_groupe';

        $sql = "SELECT $groupe AS id_groupe, $nom AS nom_groupe, $this->nombres
                $this->tables
                $where
                GROUP BY id_groupe, nom_groupe
                ORDER BY $ordre";

        return $this->lireTout($sql, $valeurs);
    }

    // ---------- La courbe ----------

    // Les nombres de chaque année, de $debut à $fin (une année sans projet vaut 0)
    public function getEvolution($debut, $fin, $region)
    {
        $evolution = [];
        for ($annee = $debut; $annee <= $fin; $annee++) {
            $evolution[$annee] = ['declares' => 0, 'soumis' => 0, 'acceptes' => 0];
        }
        // On réutilise la répartition par année
        foreach ($this->getRepartition('annee', '', $region) as $ligne) {
            if (isset($evolution[$ligne['id_groupe']])) {
                $evolution[$ligne['id_groupe']] = [
                    'declares' => (int) $ligne['declares'],
                    'soumis' => (int) $ligne['soumis'],
                    'acceptes' => (int) $ligne['acceptes']
                ];
            }
        }
        return $evolution;
    }

    // ---------- Les partenaires étrangers ----------

    // Le nombre de partenaires par 'pays' ou par 'region' de l'établissement algérien
    public function getPartenaires($par, $annee, $region)
    {
        [$where, $valeurs] = $this->construireFiltres($annee, $region);
        $colonne = ($par == 'pays') ? 'pays.nom' : 'region.nom';

        // DISTINCT : un partenaire qui a 3 projets compte une seule fois
        $sql = "SELECT $colonne AS nom, COUNT(DISTINCT partenaire.id_partenaire) AS nombre
                $this->tables
                JOIN projet_partenaire ON projet_partenaire.id_projet = projet.id_projet
                JOIN partenaire ON projet_partenaire.id_partenaire = partenaire.id_partenaire
                JOIN pays ON partenaire.id_pays = pays.id_pays
                $where AND partenaire.supprime = 0 AND pays.nom <> 'Algérie'
                GROUP BY $colonne
                ORDER BY nombre DESC, nom";

        return $this->lireTout($sql, $valeurs);
    }
}
