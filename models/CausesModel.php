<?php
require_once 'models/Modele.php';

// L'analyse des projets qui n'ont pas abouti : refusés, ou jamais soumis alors que l'appel est clos
class CausesModel extends Modele
{
    // Un projet peut avoir plusieurs causes enregistrées : on relie seulement la dernière (MAX).
    // LEFT JOIN : on garde le projet même si personne n'a encore expliqué la cause.
    public $tables = "FROM projet
                JOIN programme ON projet.id_programme = programme.id_programme
                JOIN etablissement ON projet.id_etablissement = etablissement.id_etablissement
                LEFT JOIN cause_echec ON cause_echec.id_cause =
                    (SELECT MAX(c.id_cause) FROM cause_echec AS c WHERE c.id_projet = projet.id_projet)";

    // Les deux sortes d'échec, écrites une seule fois
    public $refuse = "projet.etape_actuelle = 'refuse'";
    public $jamaisSoumis = "(projet.etape_actuelle IN ('intention', 'draft', 'preparation')
                AND (projet.archive = 1 OR programme.date_cloture < CURDATE()))";

    // Les conditions des filtres. '' veut dire « pas de filtre ».
    // $f contient : annee, programme (le nom), etablissement (le numéro)
    public function construireFiltres($f)
    {
        $conditions = ['projet.supprime = 0'];
        $valeurs = [];
        $colonnes = [
            'annee' => 'YEAR(projet.date_creation)',
            'programme' => 'programme.nom',
            'etablissement' => 'etablissement.id_etablissement'
        ];
        foreach ($colonnes as $filtre => $colonne) {
            if ($f[$filtre] != '') {
                $conditions[] = $colonne . ' = ?';
                $valeurs[] = $f[$filtre];
            }
        }
        return ['WHERE ' . implode(' AND ', $conditions), $valeurs];
    }

    // ---------- Les 4 cartes ----------

    // Les nombres de refusés, de jamais soumis et d'acceptés
    public function getChiffres($f)
    {
        [$where, $valeurs] = $this->construireFiltres($f);
        $lignes = $this->lireTout("SELECT SUM($this->refuse) AS refuses,
                                      SUM($this->jamaisSoumis) AS jamais_soumis,
                                      SUM(projet.etape_actuelle = 'accepte') AS acceptes
                               $this->tables $where", $valeurs);

        // Sans aucun projet, SUM renvoie NULL : (int) le transforme en 0
        return array_map('intval', $lignes[0]);
    }

    // ---------- Les causes ----------

    // Une ligne par cause, avec le nombre de refus et de non-soumissions
    public function getCauses($f)
    {
        [$where, $valeurs] = $this->construireFiltres($f);

        // COALESCE : si la cause est NULL (pas encore expliquée), on écrit 'inconnue'.
        // cause = 'inconnue' vaut 1 ou 0 : en triant dessus, « inconnue » passe toujours à la fin.
        return $this->lireTout("SELECT COALESCE(cause_echec.type_cause, 'inconnue') AS cause,
                                   COUNT(*) AS nombre,
                                   SUM($this->refuse) AS refuses,
                                   SUM($this->jamaisSoumis) AS jamais_soumis
                            $this->tables $where AND ($this->refuse OR $this->jamaisSoumis)
                            GROUP BY cause
                            ORDER BY cause = 'inconnue', nombre DESC, cause", $valeurs);
    }

    // À quelle étape les projets se sont arrêtés : ['intention' => 4, 'draft' => 7, ...]
    public function getArrets($f)
    {
        [$where, $valeurs] = $this->construireFiltres($f);
        $lignes = $this->lireTout("SELECT projet.etape_actuelle AS etape, COUNT(*) AS nombre
                               $this->tables $where AND ($this->refuse OR $this->jamaisSoumis)
                               GROUP BY projet.etape_actuelle", $valeurs);

        // Un projet refusé s'est arrêté à l'évaluation
        $arrets = ['intention' => 0, 'draft' => 0, 'preparation' => 0, 'evaluation' => 0];
        foreach ($lignes as $ligne) {
            $etape = ($ligne['etape'] == 'refuse') ? 'evaluation' : $ligne['etape'];
            $arrets[$etape] = (int) $ligne['nombre'];
        }
        return $arrets;
    }

    // ---------- La comparaison ----------

    // $par : 'programme' ou 'etablissement'
    public function getComparaison($par, $f)
    {
        [$where, $valeurs] = $this->construireFiltres($f);
        // Un nom de colonne ne vient jamais de l'adresse : on le choisit ici
        $colonne = ($par == 'etablissement') ? 'etablissement.nom' : 'programme.nom';

        $lignes = $this->lireTout("SELECT $colonne AS groupe,
                                      SUM($this->refuse OR $this->jamaisSoumis) AS echecs,
                                      SUM(projet.etape_actuelle = 'accepte') AS acceptes
                               $this->tables $where
                               GROUP BY $colonne", $valeurs);

        // La première cause de chaque groupe. Les lignes sont triées par nombre :
        // la première qu'on rencontre pour un groupe est donc la plus fréquente.
        $causes = $this->lireTout("SELECT $colonne AS groupe, COALESCE(cause_echec.type_cause, 'inconnue') AS cause, COUNT(*) AS nombre
                               $this->tables $where AND ($this->refuse OR $this->jamaisSoumis)
                               GROUP BY $colonne, cause
                               ORDER BY cause = 'inconnue', nombre DESC, cause", $valeurs);
        $premiere = [];
        foreach ($causes as $ligne) {
            if (!isset($premiere[$ligne['groupe']])) {
                $premiere[$ligne['groupe']] = $ligne['cause'];
            }
        }

        $comparaison = [];
        foreach ($lignes as $ligne) {
            $termines = $ligne['echecs'] + $ligne['acceptes'];
            if ($termines > 0) {   // un groupe sans aucun projet terminé n'a rien à comparer
                $comparaison[] = [
                    'nom' => $ligne['groupe'],
                    'termines' => $termines,
                    'echecs' => (int) $ligne['echecs'],
                    'taux' => $ligne['echecs'] * 100 / $termines,
                    'cause' => $premiere[$ligne['groupe']] ?? ''
                ];
            }
        }

        // Du taux d'échec le plus élevé au plus faible. <=> compare deux nombres.
        usort($comparaison, function ($a, $b) {
            return $b['taux'] <=> $a['taux'];
        });
        return $comparaison;
    }

    // ---------- Les commentaires des évaluateurs ----------

    // Les 10 derniers commentaires, sur un sujet précis ou sur tous
    public function getAvis($f, $sujet)
    {
        [$where, $valeurs] = $this->construireFiltres($f);
        if ($sujet != '') {
            $where .= ' AND commentaire_evaluateur.categorie = ?';
            $valeurs[] = $sujet;
        }
        return $this->lireTout("SELECT commentaire_evaluateur.texte, commentaire_evaluateur.recommandation,
                                   commentaire_evaluateur.categorie, commentaire_evaluateur.date_commentaire,
                                   projet.id_projet, projet.titre
                            FROM commentaire_evaluateur
                            JOIN projet ON commentaire_evaluateur.id_projet = projet.id_projet
                            JOIN programme ON projet.id_programme = programme.id_programme
                            JOIN etablissement ON projet.id_etablissement = etablissement.id_etablissement
                            $where AND commentaire_evaluateur.supprime = 0
                            ORDER BY commentaire_evaluateur.date_commentaire DESC, commentaire_evaluateur.id_commentaire DESC
                            LIMIT 10", $valeurs);
    }

    // Les noms des programmes, sans répéter ceux qui reviennent chaque année
    public function getNomsProgrammes()
    {
        $lignes = $this->lireTout("SELECT DISTINCT nom FROM programme WHERE supprime = 0 ORDER BY nom", []);
        return array_column($lignes, 'nom');
    }
}
