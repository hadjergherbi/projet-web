<?php
require_once 'models/Modele.php';
require_once 'models/PartenaireModel.php';

// Ce qui a été supprimé par les administrateurs (suppression logique)
class CorbeilleModel extends Modele
{
    // Pour chaque type : sa table, sa clé, le nom à afficher, comment savoir qu'il est supprimé,
    // et où il peut encore être utilisé : [table, colonne, mot à afficher]
    public $types = [
        'programme' => [
            'table' => 'programme', 'nom' => 'Appel', 'cle' => 'id_programme',
            'titre' => "CONCAT(nom, ' ', annee)", 'supprime' => 'supprime = 1', 'restaurer' => 'supprime = 0',
            'liens' => [['projet', 'id_programme', 'projet(s)']]
        ],
        'etablissement' => [
            'table' => 'etablissement', 'nom' => 'Établissement', 'cle' => 'id_etablissement',
            'titre' => 'nom', 'supprime' => 'supprime = 1', 'restaurer' => 'supprime = 0',
            'liens' => [
                ['projet', 'id_etablissement', 'projet(s)'],
                ['utilisateur', 'id_etablissement', 'compte(s)'],
                ['partenaire', 'id_etablissement', 'partenaire(s)']
            ]
        ],
        'partenaire' => [
            'table' => 'partenaire', 'nom' => 'Partenaire', 'cle' => 'id_partenaire',
            'titre' => 'nom', 'supprime' => 'supprime = 1', 'restaurer' => 'supprime = 0',
            'liens' => [['projet_partenaire', 'id_partenaire', 'projet(s)']]
        ],
        'utilisateur' => [
            'table' => 'utilisateur', 'nom' => 'Compte désactivé', 'cle' => 'id_utilisateur',
            'titre' => "CONCAT(prenom, ' ', nom)", 'supprime' => "statut = 'desactive'", 'restaurer' => "statut = 'valide'",
            'liens' => [
                ['projet', 'id_porteur', 'projet(s)'],
                ['journal', 'id_utilisateur', 'action(s) dans le journal'],
                ['historique_etape', 'id_auteur', 'étape(s) enregistrée(s)'],
                ['cause_echec', 'id_auteur', 'cause(s) d\'échec'],
                ['utilisateur', 'id_valide_par', 'compte(s) validé(s)'],
                ['besoin_accompagnement', 'id_traite_par', 'demande(s) d\'aide']
            ]
        ]
    ];

    // Tous les éléments supprimés, ou ceux d'un seul type
    public function lister($type)
    {
        $elements = [];
        foreach ($this->types as $nom => $t) {
            if ($type == '' || $type == $nom) {
                $elements = array_merge($elements, $this->lireType($nom));
            }
        }
        return $elements;
    }

    // Un seul élément, seulement s'il est bien dans la corbeille
    public function trouver($type, $id)
    {
        return $this->lireType($type, $id)[0] ?? false;
    }

    // Les éléments d'un type, avec la dernière ligne du journal (qui l'a supprimé, et quand)
    public function lireType($type, $id = 0)
    {
        $t = $this->types[$type];
        $sql = "SELECT element.id, element.titre AS nom, journal.date_action,
                       CONCAT(auteur.prenom, ' ', auteur.nom) AS auteur
                FROM (SELECT $t[cle] AS id, $t[titre] AS titre FROM $t[table] WHERE $t[supprime]) AS element
                LEFT JOIN journal ON journal.id_journal =
                    (SELECT MAX(j.id_journal) FROM journal AS j WHERE j.table_concernee = ? AND j.id_ligne = element.id)
                LEFT JOIN utilisateur AS auteur ON journal.id_utilisateur = auteur.id_utilisateur
                WHERE ? = 0 OR element.id = ?
                ORDER BY journal.date_action DESC, element.titre";

        $elements = $this->lireTout($sql, [$t['table'], $id, $id]);
        foreach ($elements as $i => $element) {
            $elements[$i]['type'] = $type;
            $elements[$i]['liens'] = $this->compterLiens($t, $element['id']);
        }
        return $elements;
    }

    // Par exemple ['3 projet(s)', '2 compte(s)'], ou [] si rien ne l'utilise
    public function compterLiens($t, $id)
    {
        $liens = [];
        foreach ($t['liens'] as [$table, $colonne, $mot]) {
            $nombre = $this->lireValeur("SELECT COUNT(*) FROM $table WHERE $colonne = ?", [$id]);
            if ($nombre > 0) {
                $liens[] = $nombre . ' ' . $mot;
            }
        }
        return $liens;
    }

    // Renvoie le message d'erreur, ou '' si c'est restauré
    public function restaurer($element)
    {
        $t = $this->types[$element['type']];

        // Un partenaire retrouve aussi son nom normalisé, sauf si un autre l'a pris entre-temps
        if ($element['type'] == 'partenaire') {
            $modele = new PartenaireModel();
            $idPays = $this->lireValeur("SELECT id_pays FROM partenaire WHERE id_partenaire = ?", [$element['id']]);
            if ($modele->nomDejaPris($element['id'], $element['nom'], $idPays)) {
                return 'Un autre partenaire a déjà ce nom dans ce pays : impossible de restaurer celui-ci.';
            }
            $this->executer("UPDATE partenaire SET nom_normalise = ? WHERE id_partenaire = ?",
                            [$modele->normaliser($element['nom']), $element['id']]);
        }
        $this->executer("UPDATE $t[table] SET $t[restaurer] WHERE $t[cle] = ?", [$element['id']]);
        return '';
    }

    // La suppression physique : la ligne disparaît de la base
    public function effacer($element)
    {
        // On revérifie ici : cacher le bouton ne suffit pas
        if (count($element['liens']) > 0) {
            return '« ' . $element['nom'] . ' » est encore utilisé : impossible de le supprimer.';
        }
        $t = $this->types[$element['type']];
        $this->executer("DELETE FROM $t[table] WHERE $t[cle] = ? AND $t[supprime]", [$element['id']]);
        return '';
    }
}
