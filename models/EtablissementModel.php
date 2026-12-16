<?php
require_once 'config/Database.php';

class EtablissementModel
{
    // Toutes les wilayas, pour la première liste déroulante
    public function getWilayas()
    {
        $pdo = Database::getConnexion();
        return $pdo->query("SELECT id_wilaya, nom FROM wilaya ORDER BY id_wilaya")->fetchAll();
    }

    // Tous les établissements non supprimés, avec leur wilaya et leur domaine e-mail
    public function getEtablissements()
    {
        $pdo = Database::getConnexion();
        return $pdo->query("SELECT id_etablissement, nom, id_wilaya, domaine_email
                            FROM etablissement
                            WHERE supprime = 0
                            ORDER BY nom")->fetchAll();
    }
      public function trouver($id)
    {
        $pdo = Database::getConnexion();
        $requete = $pdo->prepare("SELECT id_etablissement, nom, id_wilaya, domaine_email
                                  FROM etablissement
                                  WHERE id_etablissement = ? AND supprime = 0");
        $requete->execute([$id]);
        return $requete->fetch();
    }
}