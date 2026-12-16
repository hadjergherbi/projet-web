<?php
class Database
{
    private static $connexion = null;

    public static function getConnexion()
    {
        if (self::$connexion === null) {
            self::$connexion = new PDO(
                'mysql:host=localhost;dbname=TDW;charset=utf8mb4',
                'root',
                ''
            );
            self::$connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }
        return self::$connexion;
    }
     // Ferme la connexion à la base
    public static function deconnecter()
    {
        self::$connexion = null;
    }
}