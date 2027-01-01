<?php
require_once 'models/Modele.php';

// Les demandes d'accompagnement envoyées au ministère
class AccompagnementModel extends Modele
{
    // Les demandes d'un projet, de la plus récente à la plus ancienne
    public function getDuProjet($idProjet)
    {
        $sql = "SELECT type_besoin, description, statut, reponse, date_demande, date_traitement
                FROM besoin_accompagnement
                WHERE id_projet = ?
                ORDER BY date_demande DESC";

        return $this->lireTout($sql, [$idProjet]);
    }

    // Une nouvelle demande du chercheur (statut « en_attente » par défaut)
    public function ajouter($idProjet, $typeBesoin, $description)
    {
        $sql = "INSERT INTO besoin_accompagnement (type_besoin, description, origine, id_projet)
                VALUES (?, ?, 'demande_porteur', ?)";

        $this->executer($sql, [$typeBesoin, $description, $idProjet]);
    }

    // ==================== Côté ministère ====================

    // Toutes les demandes, avec les filtres. '' veut dire « pas de filtre ».
    public function getDemandes($f)
    {
        $conditions = ['projet.supprime = 0'];
        $valeurs = [];
        $colonnes = [
            'statut' => 'besoin_accompagnement.statut',
            'type' => 'besoin_accompagnement.type_besoin',
            'etablissement' => 'projet.id_etablissement'
        ];
        foreach ($colonnes as $filtre => $colonne) {
            if ($f[$filtre] != '') {
                $conditions[] = $colonne . ' = ?';
                $valeurs[] = $f[$filtre];
            }
        }
        $where = implode(' AND ', $conditions);

        // FIELD donne la place du statut dans la liste : en attente (1), en cours (2), traité (3).
        // Dans chaque statut, la demande la plus ancienne est la première.
        $sql = "SELECT besoin_accompagnement.id_besoin, besoin_accompagnement.type_besoin,
                       besoin_accompagnement.description, besoin_accompagnement.statut,
                       besoin_accompagnement.reponse, besoin_accompagnement.date_demande,
                       besoin_accompagnement.date_traitement,
                       projet.id_projet, projet.titre,
                       utilisateur.prenom, utilisateur.nom,
                       etablissement.nom AS etablissement
                FROM besoin_accompagnement
                JOIN projet ON besoin_accompagnement.id_projet = projet.id_projet
                JOIN utilisateur ON projet.id_porteur = utilisateur.id_utilisateur
                JOIN etablissement ON projet.id_etablissement = etablissement.id_etablissement
                WHERE $where
                ORDER BY FIELD(besoin_accompagnement.statut, 'en_attente', 'en_cours', 'traite'),
                         besoin_accompagnement.date_demande";

        return $this->lireTout($sql, $valeurs);
    }

    // Combien de demandes pour chaque type d'aide, de la plus demandée à la moins demandée
    public function compterParType()
    {
        $sql = "SELECT besoin_accompagnement.type_besoin, COUNT(*) AS nombre
                FROM besoin_accompagnement
                JOIN projet ON besoin_accompagnement.id_projet = projet.id_projet
                WHERE projet.supprime = 0
                GROUP BY besoin_accompagnement.type_besoin
                ORDER BY nombre DESC";
        return $this->lireTout($sql);
    }

    public function compterEnAttente()
    {
        $sql = "SELECT COUNT(*)
                FROM besoin_accompagnement
                JOIN projet ON besoin_accompagnement.id_projet = projet.id_projet
                WHERE projet.supprime = 0 AND besoin_accompagnement.statut = 'en_attente'";
        return (int) $this->lireValeur($sql);
    }

    // Enregistre la réponse. Renvoie false si la demande avait déjà une réponse.
    public function repondre($idBesoin, $reponse, $idAdmin)
    {
        $sql = "UPDATE besoin_accompagnement
                SET reponse = ?, statut = 'traite', date_traitement = NOW(), id_traite_par = ?
                WHERE id_besoin = ? AND statut <> 'traite'";
        return $this->executer($sql, [$reponse, $idAdmin, $idBesoin])->rowCount() == 1;
    }

    // Le ministère s'occupe de la demande, mais n'a pas encore répondu
    public function prendreEnCharge($idBesoin, $idAdmin)
    {
        $sql = "UPDATE besoin_accompagnement
                SET statut = 'en_cours', id_traite_par = ?
                WHERE id_besoin = ? AND statut = 'en_attente'";
        return $this->executer($sql, [$idAdmin, $idBesoin])->rowCount() == 1;
    }
}
