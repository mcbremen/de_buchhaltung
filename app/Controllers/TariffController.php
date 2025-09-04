<?php
require_once __DIR__ . '/../Helpers/Database.php';

class TariffController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    // Alle Tarife anzeigen
    public function index() {
        $stmt = $this->db->query("SELECT * FROM tariffs");
        $tariffs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        include __DIR__ . '/../Views/tariff/index.php';
    }

    // Neuen Tarif speichern
    public function store() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $monthly_fee = floatval($_POST['monthly_fee']);

            $stmt = $this->db->prepare("INSERT INTO tariffs (name, description, monthly_fee) VALUES (:name, :description, :monthly_fee)");
            $stmt->execute(['name' => $name, 'description' => $description, 'monthly_fee' => $monthly_fee]);
            
            header("Location: ?route=tariffs");
            exit;
        }
    }

    // Tarif bearbeiten
    public function edit($id) {
        $stmt = $this->db->prepare("SELECT * FROM tariffs WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $tariff = $stmt->fetch(PDO::FETCH_ASSOC);
        include __DIR__ . '/../Views/tariff/edit.php';
    }

    // Tarif aktualisieren
    public function update($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $monthly_fee = floatval($_POST['monthly_fee']);

            $stmt = $this->db->prepare("UPDATE tariffs SET name = :name, description = :description, monthly_fee = :monthly_fee WHERE id = :id");
            $stmt->execute(['name' => $name, 'description' => $description, 'monthly_fee' => $monthly_fee, 'id' => $id]);
            
            header("Location: ?route=tariffs");
            exit;
        }
    }

    // Tarif löschen
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM tariffs WHERE id = :id");
        $stmt->execute(['id' => $id]);
        header("Location: ?route=tariffs");
        exit;
    }
}
