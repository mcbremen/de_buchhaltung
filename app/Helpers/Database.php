<?php
// app/Helpers/Database.php

class Database {
    private static $instance = null;
    private $pdo;

    // Der Konstruktor ist privat, um die Instanziierung von außerhalb zu verhindern.
    private function __construct() {
        // Lade die Konfiguration
        $config = require __DIR__ . '/../../config/config.php';
        $db = $config['db'];

        // Erstelle den DSN (Data Source Name)
        $dsn = "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}";
        
        try {
            // Erstelle die PDO-Instanz mit sicheren Optionen
            $this->pdo = new PDO($dsn, $db['user'], $db['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Fehler als Exception ausgeben
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Standard Fetch-Modus: assoziatives Array
                PDO::ATTR_EMULATE_PREPARES   => false,                  // Native Prepared Statements verwenden
            ]);
        } catch (PDOException $e) {
            // In einer Produktionsumgebung solltest du hier nur in ein Logfile schreiben
            die("Datenbankverbindung fehlgeschlagen: " . $e->getMessage());
        }
    }

    // Methode, um die einzige Instanz zu erhalten
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    // Methode, um die PDO-Verbindung zurückzugeben
    public function getConnection() {
        return $this->pdo;
    }
}
