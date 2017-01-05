<?php

class Connexion {
    
    public static function init() {
        /* connect to the application database */

        try {
            $host = "localhost";
            $user = "***REMOVED***";
            $pass = "***REMOVED***";
            $base = "id463720_acorp";

            $connection = new PDO("mysql:host=".$host.";dbname=".$base, $user, $pass, array( PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"));
            $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $connection;
            
        } catch (PDOException $e) {
            print "Erreur : " . $e->getMessage() . "<br/>";
            die();
        }
    }
}

