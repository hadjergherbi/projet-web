<?php
require_once 'config/Database.php';

class ProjetModel
{
    public function getAcceptes()
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT projet.id_projet, projet.titre, projet.type,
                       etablissement.nom AS etablissement, etablissement.ville,
                       programme.nom AS programme, programme.annee
                FROM projet
                JOIN etablissement ON projet.id_etablissement = etablissement.id_etablissement
                JOIN programme ON projet.id_programme = programme.id_programme
                WHERE projet.supprime = 0
                  AND projet.etape_actuelle = 'accepte'
                ORDER BY programme.annee DESC, projet.titre
                LIMIT 6";

        return $pdo->query($sql)->fetchAll();
    }
        public function getTopPays()
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT pays.nom, COUNT(DISTINCT projet.id_projet) AS nb_projets
                FROM pays
                JOIN partenaire ON partenaire.id_pays = pays.id_pays
                JOIN projet_partenaire ON projet_partenaire.id_partenaire = partenaire.id_partenaire
                JOIN projet ON projet.id_projet = projet_partenaire.id_projet
                WHERE projet.supprime = 0
                  AND projet.etape_actuelle = 'accepte'
                GROUP BY pays.id_pays, pays.nom
                ORDER BY nb_projets DESC, pays.nom
                LIMIT 5";

        return $pdo->query($sql)->fetchAll();
    }
    public function getChiffres()  {
        $pdo=Database::getConnexion();
        $sql="SELECT
         (SELECT COUNT(*)
                     FROM projet
                     WHERE supprime = 0 AND etape_actuelle = 'accepte') AS nb_projets,

                    (SELECT COUNT(*)
                     FROM etablissement
                     WHERE supprime = 0) AS nb_etablissements,

                    (SELECT COUNT(DISTINCT partenaire.id_pays)
                     FROM partenaire
                     JOIN projet_partenaire ON projet_partenaire.id_partenaire = partenaire.id_partenaire
                     JOIN projet ON projet.id_projet = projet_partenaire.id_projet
                     WHERE projet.supprime = 0 AND projet.etape_actuelle = 'accepte') AS nb_pays";

                return $pdo->query($sql)->fetch();

    }
}