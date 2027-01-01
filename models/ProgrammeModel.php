<?php
require_once 'models/Modele.php';

class ProgrammeModel extends Modele
{
    public $table = 'programme';

    public function getAppelsEnCours() {
        $sql = "SELECT id_programme, nom, organisme, annee, description, date_ouverture, date_cloture
                FROM programme
                -- supprime =1 pour les programmes supprimés logiquement 
                WHERE supprime = 0
                  AND CURDATE() BETWEEN date_ouverture AND date_cloture
                ORDER BY date_cloture";
        return $this->lireTout($sql);
        //on envoie ce tableau au controleur qui va l'envoyer a la vue pour l'affichage
    }
    public function getResultats(){
           $sql = "SELECT programme.nom, programme.annee, programme.date_resultats,
                       COUNT(projet.id_projet) AS nb_acceptes
                FROM programme
                LEFT JOIN projet ON projet.id_programme = programme.id_programme
                                AND projet.supprime = 0
                                AND projet.etape_actuelle = 'accepte'
                WHERE programme.supprime = 0
                  AND programme.date_resultats <= CURDATE()
                GROUP BY programme.id_programme, programme.nom, programme.annee, programme.date_resultats
                ORDER BY programme.date_resultats DESC";

        return $this->lireTout($sql);
    }

    // ==================== La page « Programmes et appels » du ministère ====================

    // L'état est calculé avec les dates. HAVING filtre sur une colonne calculée (WHERE ne peut pas).
    public function lister($f)
    {
        $sql = "SELECT id_programme AS id, CONCAT(nom, ' ', annee) AS nom, organisme, annee,
                       date_ouverture, date_cloture, date_resultats,
                       CASE WHEN date_cloture < CURDATE() THEN 'Clos'
                            WHEN date_ouverture > CURDATE() THEN 'À venir'
                            ELSE 'Ouvert' END AS etat,
                       (SELECT COUNT(*) FROM projet
                        WHERE projet.id_programme = programme.id_programme AND projet.supprime = 0) AS nb_projets
                FROM programme
                WHERE supprime = 0 AND (:annee = '' OR annee = :annee)
                HAVING :etat = '' OR etat = :etat
                ORDER BY annee DESC, date_cloture DESC";
        return $this->lireTout($sql, $f);
    }

    public function getAnnees()
    {
        return array_column($this->lireTout("SELECT DISTINCT annee FROM programme WHERE supprime = 0 ORDER BY annee DESC"), 'annee');
    }

    public function trouver($id)
    {
        return $this->lireUn("SELECT * FROM programme WHERE id_programme = ? AND supprime = 0", [$id]);
    }

    // Un AUTRE appel a-t-il déjà ce nom et cette année ? (même dans la corbeille)
    public function existe($nom, $annee, $id)
    {
        $sql = "SELECT COUNT(*) FROM programme
                WHERE nom COLLATE utf8mb4_general_ci = ? AND annee = ? AND id_programme <> ?";
        return $this->lireValeur($sql, [$nom, $annee, $id]) > 0;
    }

    // Ajoute (id = 0) ou modifie. Renvoie l'identifiant. NULLIF : un champ vide devient NULL.
    public function enregistrer($s, $id)
    {
        $valeurs = [$s['nom'], $s['organisme'], $s['annee'], $s['date_ouverture'], $s['date_cloture'],
                    $s['date_resultats'], $s['description']];
        if ($id > 0) {
            $this->executer("UPDATE programme
                             SET nom = ?, organisme = ?, annee = ?, date_ouverture = ?, date_cloture = ?,
                                 date_resultats = NULLIF(?, ''), description = NULLIF(?, '')
                             WHERE id_programme = ?", array_merge($valeurs, [$id]));
            return $id;
        }
        $this->executer("INSERT INTO programme (nom, organisme, annee, date_ouverture, date_cloture, date_resultats, description)
                         VALUES (?, ?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''))", $valeurs);
        return $this->dernierId();
    }

    // Suppression logique : la ligne reste dans la base
    public function supprimer($id)
    {
        $this->executer("UPDATE programme SET supprime = 1 WHERE id_programme = ?", [$id]);
    }
}
