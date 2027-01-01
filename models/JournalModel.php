<?php
require_once 'models/Modele.php';

// Le journal : qui a fait quoi, et quand
class JournalModel extends Modele
{
    // « auteur » : la personne qui a fait l'action. « cible » : le compte concerné.
    // Une demande d'aide et un avis sont reliés à leur projet : on affiche le titre du projet.
    public $tables = "FROM journal
                LEFT JOIN utilisateur AS auteur ON journal.id_utilisateur = auteur.id_utilisateur
                LEFT JOIN utilisateur AS cible
                       ON journal.table_concernee = 'utilisateur' AND journal.id_ligne = cible.id_utilisateur
                LEFT JOIN besoin_accompagnement
                       ON journal.table_concernee = 'besoin_accompagnement' AND journal.id_ligne = besoin_accompagnement.id_besoin
                LEFT JOIN commentaire_evaluateur
                       ON journal.table_concernee = 'commentaire_evaluateur' AND journal.id_ligne = commentaire_evaluateur.id_commentaire
                LEFT JOIN projet
                       ON projet.id_projet = COALESCE(IF(journal.table_concernee = 'projet', journal.id_ligne, NULL),
                                                      besoin_accompagnement.id_projet, commentaire_evaluateur.id_projet)";

    // '' veut dire « pas de filtre ». Lire ses notifications n'est pas une vraie action : on ne l'affiche pas.
    public $conditions = "WHERE journal.action <> 'lecture_notifications'
                AND (:action = '' OR journal.action = :action)
                AND (:role = '' OR auteur.role = :role OR (:role = 'admin' AND auteur.role = 'super_admin'))";

    public function compter($filtres)
    {
        return $this->lireValeur("SELECT COUNT(*) $this->tables $this->conditions", $filtres);
    }

    public function lister($filtres, $page, $parPage)
    {
        $debut = (int) (($page - 1) * $parPage);
        $parPage = (int) $parPage;
        $sql = "SELECT journal.date_action, journal.action, journal.details,
                       CONCAT(auteur.prenom, ' ', auteur.nom) AS auteur, auteur.role,
                       COALESCE(CONCAT(cible.prenom, ' ', cible.nom), projet.titre) AS element
                $this->tables
                $this->conditions
                ORDER BY journal.date_action DESC, journal.id_journal DESC
                LIMIT $debut, $parPage";
        return $this->lireTout($sql, $filtres);
    }
}
