<?php
require_once 'models/Modele.php';

class EtablissementModel extends Modele
{
    public $table = 'etablissement';

    // Toutes les wilayas, pour la première liste déroulante
    public function getWilayas()
    {
        return $this->lireTout("SELECT id_wilaya, nom FROM wilaya ORDER BY id_wilaya");
    }

    // Tous les établissements non supprimés, avec leur wilaya et leur domaine e-mail
    public function getEtablissements()
    {
        return $this->lireTout("SELECT id_etablissement, nom, id_wilaya, domaine_email
                            FROM etablissement
                            WHERE supprime = 0
                            ORDER BY nom");
    }

    public function trouver($id)
    {
        $sql = "SELECT id_etablissement, nom, ville, id_wilaya, domaine_email
                FROM etablissement
                WHERE id_etablissement = ? AND supprime = 0";
        return $this->lireUn($sql, [$id]);
    }

    // ==================== La page « Établissements » du ministère ====================

    public function lister($f)
    {
        // GROUP_CONCAT met plusieurs noms dans une seule case : « Salima Kaci, Karima Ziani »
        $sql = "SELECT etablissement.id_etablissement AS id, etablissement.nom, etablissement.ville,
                       etablissement.domaine_email, etablissement.logo IS NOT NULL AS a_logo,
                       wilaya.nom AS wilaya, region.nom AS region,
                       (SELECT GROUP_CONCAT(CONCAT(utilisateur.prenom, ' ', utilisateur.nom) SEPARATOR ', ')
                        FROM utilisateur
                        WHERE utilisateur.id_etablissement = etablissement.id_etablissement
                          AND utilisateur.role = 'gestionnaire' AND utilisateur.statut = 'valide') AS gestionnaires,
                       (SELECT COUNT(*) FROM projet
                        WHERE projet.id_etablissement = etablissement.id_etablissement AND projet.supprime = 0) AS nb_projets
                FROM etablissement
                JOIN wilaya ON etablissement.id_wilaya = wilaya.id_wilaya
                JOIN region ON wilaya.id_region = region.id_region
                WHERE etablissement.supprime = 0 AND (:region = '' OR region.id_region = :region)
                ORDER BY etablissement.nom";
        return $this->lireTout($sql, $f);
    }

    // Les établissements sans gestionnaire actif : [id => nom]
    public function getSansGestionnaire()
    {
        $sql = "SELECT id_etablissement, nom FROM etablissement
                WHERE supprime = 0 AND id_etablissement NOT IN
                    (SELECT id_etablissement FROM utilisateur
                     WHERE role = 'gestionnaire' AND statut = 'valide' AND id_etablissement IS NOT NULL)
                ORDER BY nom";
        return array_column($this->lireTout($sql), 'nom', 'id_etablissement');
    }

    public function existe($nom, $id)
    {
        $sql = "SELECT COUNT(*) FROM etablissement WHERE nom COLLATE utf8mb4_general_ci = ? AND id_etablissement <> ?";
        return $this->lireValeur($sql, [$nom, $id]) > 0;
    }

    // Ajoute (id = 0) ou modifie. Renvoie l'identifiant.
    public function enregistrer($s, $id)
    {
        $valeurs = [$s['nom'], $s['ville'], $s['id_wilaya'], $s['domaine_email']];
        if ($id > 0) {
            $this->executer("UPDATE etablissement SET nom = ?, ville = ?, id_wilaya = ?, domaine_email = ?
                             WHERE id_etablissement = ?", array_merge($valeurs, [$id]));
            return $id;
        }
        $this->executer("INSERT INTO etablissement (nom, ville, id_wilaya, domaine_email) VALUES (?, ?, ?, ?)", $valeurs);
        return $this->dernierId();
    }

    public function changerLogo($id, $contenu, $type)
    {
        $this->executer("UPDATE etablissement SET logo = ?, logo_type = ? WHERE id_etablissement = ?", [$contenu, $type, $id]);
    }

    public function getLogo($id)
    {
        return $this->lireUn("SELECT logo, logo_type FROM etablissement WHERE id_etablissement = ? AND logo IS NOT NULL", [$id]);
    }

    // Suppression logique : la ligne reste dans la base
    public function supprimer($id)
    {
        $this->executer("UPDATE etablissement SET supprime = 1 WHERE id_etablissement = ?", [$id]);
    }
}
