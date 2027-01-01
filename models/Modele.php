<?php
require_once 'config/Database.php';

// La classe mère de tous les modèles : elle envoie les requêtes SQL.
// $valeurs remplace les « ? » de la requête (requête préparée : pas d'injection SQL).
class Modele
{
    // Prépare et exécute une requête (INSERT, UPDATE, SELECT...)
    public function executer($sql, $valeurs = [])
    {
        $requete = Database::getConnexion()->prepare($sql);
        $requete->execute($valeurs);
        return $requete;
    }

    // Toutes les lignes du résultat
    public function lireTout($sql, $valeurs = [])
    {
        return $this->executer($sql, $valeurs)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Une seule ligne (ou false si elle n'existe pas)
    public function lireUn($sql, $valeurs = [])
    {
        return $this->executer($sql, $valeurs)->fetch(PDO::FETCH_ASSOC);
    }

    // Une seule valeur, par exemple un COUNT(*)
    public function lireValeur($sql, $valeurs = [])
    {
        return $this->executer($sql, $valeurs)->fetchColumn();
    }

    // Une ligne de chiffres. Sans aucun projet, SUM renvoie NULL : intval() le remplace par 0
    public function lireChiffres($sql, $valeurs = [])
    {
        return array_map('intval', $this->lireUn($sql, $valeurs));
    }

    // L'identifiant de la dernière ligne ajoutée
    public function dernierId()
    {
        return Database::getConnexion()->lastInsertId();
    }

    // Une transaction : toutes les requêtes entre commencer() et terminer() réussissent, ou aucune.
    // En cas d'erreur, PHP s'arrête avant terminer() et MySQL annule tout.
    public function commencer()
    {
        Database::getConnexion()->beginTransaction();
    }

    public function terminer()
    {
        Database::getConnexion()->commit();
    }
}
