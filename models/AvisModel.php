<?php
require_once 'models/Modele.php';

// Les commentaires des évaluateurs (table commentaire_evaluateur)
class AvisModel extends Modele
{
    // Cette personne peut-elle écrire les commentaires de ce projet ?
    // Oui si le projet a reçu sa décision, et s'il est à elle (chercheur) ou à son établissement (gestionnaire).
    public function peutEcrire($idProjet, $idUtilisateur, $role)
    {
        // Chercheur : le projet est à lui. Gestionnaire : le projet et lui ont le même établissement.
        if ($role == 'porteur') {
            $condition = 'projet.id_porteur = utilisateur.id_utilisateur';
        } else {
            $condition = 'projet.id_etablissement = utilisateur.id_etablissement';
        }

        $sql = "SELECT COUNT(*)
                FROM projet
                JOIN utilisateur ON $condition
                WHERE projet.id_projet = ? AND utilisateur.id_utilisateur = ?
                  AND projet.supprime = 0
                  AND projet.etape_actuelle IN ('accepte', 'refuse')";

        return $this->lireValeur($sql, [$idProjet, $idUtilisateur]) == 1;
    }

    public function ajouter($idProjet, $categorie, $texte, $recommandation, $date)
    {
        $sql = "INSERT INTO commentaire_evaluateur (texte, recommandation, categorie, date_commentaire, id_projet)
                VALUES (?, ?, ?, ?, ?)";
        // Une recommandation vide devient NULL dans la base
        $this->executer($sql, [$texte, $recommandation != '' ? $recommandation : null, $categorie, $date, $idProjet]);
        return $this->dernierId();
    }

    // Suppression logique : la ligne reste dans la base, mais elle n'est plus affichée.
    // Renvoie true si un commentaire de CE projet a vraiment été retiré.
    public function retirer($idCommentaire, $idProjet)
    {
        $sql = "UPDATE commentaire_evaluateur SET supprime = 1
                WHERE id_commentaire = ? AND id_projet = ? AND supprime = 0";
        return $this->executer($sql, [$idCommentaire, $idProjet])->rowCount() == 1;
    }
}
