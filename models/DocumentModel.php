<?php
require_once 'models/Modele.php';

// Les documents d'un projet. Le fichier lui-même est rangé dans la base (colonne fichier, LONGBLOB).
class DocumentModel extends Modele
{
    // La liste des documents d'un projet, sans le contenu (on ne charge le fichier que pour le télécharger)
    public function getDuProjet($idProjet)
    {
        // LENGTH(fichier) donne la taille du fichier en octets
        $sql = "SELECT id_document, nom_fichier, type_fichier, categorie, LENGTH(fichier) AS taille
                FROM document
                WHERE id_projet = ? AND supprime = 0
                ORDER BY id_document DESC";

        return $this->lireTout($sql, [$idProjet]);
    }

    // Un document, seulement s'il appartient bien à ce projet
    public function getUn($idDocument, $idProjet)
    {
        $sql = "SELECT nom_fichier, type_fichier, fichier
                FROM document
                WHERE id_document = ? AND id_projet = ? AND supprime = 0";

        return $this->lireUn($sql, [$idDocument, $idProjet]);
    }

    // Ajoute un document (le contenu du fichier est passé tel quel)
    public function ajouter($idProjet, $nomFichier, $typeFichier, $contenu)
    {
        $sql = "INSERT INTO document (nom_fichier, type_fichier, categorie, fichier, id_projet)
                VALUES (?, ?, 'dossier', ?, ?)";

        $this->executer($sql, [$nomFichier, $typeFichier, $contenu, $idProjet]);
    }

    // Suppression logique : le document est caché, pas effacé
    public function supprimer($idDocument, $idProjet)
    {
        $this->executer("UPDATE document SET supprime = 1 WHERE id_document = ? AND id_projet = ?", [$idDocument, $idProjet]);
    }
}