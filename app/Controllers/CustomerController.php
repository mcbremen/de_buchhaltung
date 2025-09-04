<?php
// app/Controllers/CustomerController.php
require_once __DIR__ . '/../Helpers/Database.php';

class CustomerController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function index() {
        // Clientseitige Live-Suche ist im View; hier optional serverseitige Suche zulassen (?q= oder ?query=)
        $q = trim($_GET['q'] ?? ($_GET['query'] ?? ''));

        if ($q !== '') {
            // Suche über Name + Notiz (gerne erweitern)
            $stmt = $this->db->prepare("
                SELECT *
                FROM customers
                WHERE last_name  LIKE :q
                   OR first_name LIKE :q
                   OR notice     LIKE :q
                ORDER BY last_name, first_name
            ");
            $like = '%'.$q.'%';
            $stmt->execute([':q' => $like]);
            $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmt = $this->db->query("SELECT * FROM customers ORDER BY last_name, first_name");
            $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        // Verträge + Tarifnamen laden und pro Kunde gruppieren (für Badges im View)
        $st = $this->db->query("
            SELECT 
                c.id,
                c.customer_id,
                c.start_date,
                c.end_date,
                t.name AS tariff_name
            FROM contracts c
            JOIN tariffs t ON t.id = c.tariff_id
            ORDER BY c.customer_id, c.id
        ");
        $contracts = $st->fetchAll(PDO::FETCH_ASSOC);

        $contractsByCustomer = [];
        foreach ($contracts as $c) {
            $contractsByCustomer[(int)$c['customer_id']][] = $c;
        }

        // View
        include __DIR__ . '/../Views/customer/index.php';
    }

    public function create() {
        include __DIR__ . '/../Views/customer/create.php';
    }

    public function store() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $this->db->prepare("
                INSERT INTO customers 
                    (first_name, last_name, street, house_number, postal_code, city, email, phone, notice) 
                VALUES 
                    (:first_name, :last_name, :street, :house_number, :postal_code, :city, :email, :phone, :notice)
            ");
            $stmt->bindParam(':first_name',   $_POST['first_name'],   PDO::PARAM_STR);
            $stmt->bindParam(':last_name',    $_POST['last_name'],    PDO::PARAM_STR);
            $stmt->bindParam(':street',       $_POST['street'],       PDO::PARAM_STR);
            $stmt->bindParam(':house_number', $_POST['house_number'], PDO::PARAM_STR);
            $stmt->bindParam(':postal_code',  $_POST['postal_code'],  PDO::PARAM_STR);
            $stmt->bindParam(':city',         $_POST['city'],         PDO::PARAM_STR);
            $stmt->bindParam(':email',        $_POST['email'],        PDO::PARAM_STR);
            $stmt->bindParam(':phone',        $_POST['phone'],        PDO::PARAM_STR);
            $stmt->bindParam(':notice',       $_POST['notice'],       PDO::PARAM_STR);
            $stmt->execute();
        }
        header("Location: ?route=customers");
        exit;
    }

    public function edit($id) {
        $stmt = $this->db->prepare("SELECT * FROM customers WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        include __DIR__ . '/../Views/customer/edit.php';
    }

    public function update($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $this->db->prepare("
                UPDATE customers 
                SET first_name   = :first_name,
                    last_name    = :last_name,
                    street       = :street,
                    house_number = :house_number,
                    postal_code  = :postal_code,
                    city         = :city,
                    email        = :email,
                    phone        = :phone,
                    notice       = :notice
                WHERE id = :id
            ");
            $stmt->bindParam(':first_name',   $_POST['first_name'],   PDO::PARAM_STR);
            $stmt->bindParam(':last_name',    $_POST['last_name'],    PDO::PARAM_STR);
            $stmt->bindParam(':street',       $_POST['street'],       PDO::PARAM_STR);
            $stmt->bindParam(':house_number', $_POST['house_number'], PDO::PARAM_STR);
            $stmt->bindParam(':postal_code',  $_POST['postal_code'],  PDO::PARAM_STR);
            $stmt->bindParam(':city',         $_POST['city'],         PDO::PARAM_STR);
            $stmt->bindParam(':email',        $_POST['email'],        PDO::PARAM_STR);
            $stmt->bindParam(':phone',        $_POST['phone'],        PDO::PARAM_STR);
            $stmt->bindParam(':notice',       $_POST['notice'],       PDO::PARAM_STR);
            $stmt->bindParam(':id',           $id,                    PDO::PARAM_INT);
            $stmt->execute();
        }
        header("Location: ?route=customers");
        exit;
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM customers WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        header("Location: ?route=customers");
        exit;
    }

    /**
     * Saldo des Kunden (einfach): Zahlungen - Rechnungen
     * Hinweis: Wenn Teilzahlungen auf Rechnungen abgebildet werden sollen, nutzt ihr invoice_payments;
     * für den Gesamtsaldo reicht die Aggregation auf Kundenebene.
     */
    public function getCustomerBalance($customer_id) {
        $cid = (int)$customer_id;

        $stInv = $this->db->prepare("SELECT COALESCE(SUM(amount), 0) FROM invoices WHERE customer_id = :cid");
        $stInv->execute([':cid' => $cid]);
        $sumInv = (float)$stInv->fetchColumn();

        $stPay = $this->db->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE customer_id = :cid");
        $stPay->execute([':cid' => $cid]);
        $sumPay = (float)$stPay->fetchColumn();

        // Positiv = Guthaben, Negativ = offen (wie in euren Dashboards)
        return $sumPay - $sumInv;
    }
}
