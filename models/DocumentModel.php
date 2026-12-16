<?php
require_once 'config/Database.php';

// Les documents d'un projet. Le fichier lui-même est rangé dans la base (colonne fichier, LONGBLOB).
class DocumentModel
{
    // La liste des documents d'un projet, sans le contenu (on ne charge le fichier que pour le télécharger)
    public function getDuProjet($idProjet)
    {
        $pdo = Database::getConnexion();

        // LENGTH(fichier) donne la taille du fichier en octets
        $sql = "SELECT id_document, nom_fichier, type_fichier, categorie, LENGTH(fichier) AS taille
                FROM document
                WHERE id_projet = ? AND supprime = 0
                ORDER BY id_document DESC";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idProjet]);

        return $requete->fetchAll();
    }

    // Un document, seulement s'il appartient bien à ce projet
    public function getUn($idDocument, $idProjet)
    {
        $pdo = Database::getConnexion();

        $sql = "SELECT nom_fichier, type_fichier, fichier
                FROM document
                WHERE id_document = ? AND id_projet = ? AND supprime = 0";

        $requete = $pdo->prepare($sql);
        $requete->execute([$idDocument, $idProjet]);

        return $requete->fetch();
    }

    // Ajoute un document (le contenu du fichier est passé tel quel)
    public function ajouter($idProjet, $nomFichier, $typeFichier, $contenu)
    {
        $pdo = Database::getConnexion();

        $sql = "INSERT INTO document (nom_fichier, type_fichier, categorie, fichier, id_projet)
                VALUES (?, ?, 'dossier', ?, ?)";

        $requete = $pdo->prepare($sql);
        $requete->execute([$nomFichier, $typeFichier, $contenu, $idProjet]);
    }

    // Suppression logique : le document est caché, pas effacé
    public function supprimer($idDocument, $idProjet)
    {
        $pdo = Database::getConnexion();

        $requete = $pdo->prepare("UPDATE document SET supprime = 1 WHERE id_document = ? AND id_projet = ?");
        $requete->execute([$idDocument, $idProjet]);
    }
}