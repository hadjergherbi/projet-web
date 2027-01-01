<?php
require_once 'models/Modele.php';
require_once 'models/UtilisateurModel.php';

// Les comptes d'un rôle : 'gestionnaire' ou 'admin'.
// Le rôle est dans chaque requête : depuis « Gestionnaires », on ne peut pas toucher un administrateur.
class ComptesModel extends Modele
{
    public $table = 'utilisateur';
    public $role;

    // « invite » : le compte est créé, mais la personne n'a pas encore choisi son mot de passe
    public $etat = "IF(utilisateur.statut = 'valide' AND utilisateur.mot_de_passe = '', 'invite', utilisateur.statut)";

    public function __construct($role)
    {
        $this->role = $role;
    }

    public function lister($f)
    {
        $sql = "SELECT utilisateur.id_utilisateur AS id, utilisateur.prenom, utilisateur.nom, utilisateur.email,
                       utilisateur.login, $this->etat AS etat, utilisateur.date_validation,
                       etablissement.nom AS etablissement
                FROM utilisateur
                LEFT JOIN etablissement ON utilisateur.id_etablissement = etablissement.id_etablissement
                WHERE utilisateur.role = :role AND utilisateur.statut IN ('valide', 'desactive')
                  AND (:statut = '' OR $this->etat = :statut)
                ORDER BY utilisateur.statut = 'desactive', utilisateur.nom, utilisateur.prenom";
        return $this->lireTout($sql, ['role' => $this->role, 'statut' => $f['statut']]);
    }

    public function trouver($id)
    {
        $sql = "SELECT prenom, nom, email, id_etablissement, statut FROM utilisateur
                WHERE id_utilisateur = ? AND role = ? AND statut IN ('valide', 'desactive')";
        return $this->lireUn($sql, [$id, $this->role]);
    }

    public function modifier($s, $id)
    {
        $sql = "UPDATE utilisateur SET prenom = ?, nom = ?, email = ?, id_etablissement = ?
                WHERE id_utilisateur = ? AND role = ?";
        $this->executer($sql, [$s['prenom'], $s['nom'], $s['email'], $s['id_etablissement'] ?? null, $id, $this->role]);
    }

    public function changerStatut($id, $statut)
    {
        $this->executer("UPDATE utilisateur SET statut = ? WHERE id_utilisateur = ? AND role = ?", [$statut, $id, $this->role]);
    }
}
