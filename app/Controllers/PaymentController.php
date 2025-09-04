<?php
// app/Controllers/PaymentController.php
require_once __DIR__ . '/../Helpers/Database.php';
require_once __DIR__ . '/../Helpers/Receivables.php';

class PaymentController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function store() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->db->beginTransaction();

                $stmt = $this->db->prepare("
                    INSERT INTO payments (customer_id, payment_date, amount, payment_method)
                    VALUES (:customer_id, :payment_date, :amount, :payment_method)
                ");
                $stmt->bindParam(':customer_id', $_POST['customer_id'], PDO::PARAM_INT);
                $stmt->bindParam(':payment_date', $_POST['payment_date'], PDO::PARAM_STR);
                $stmt->bindParam(':amount', $_POST['amount'], PDO::PARAM_STR);
                $stmt->bindParam(':payment_method', $_POST['payment_method'], PDO::PARAM_STR);

                if (!$stmt->execute()) {
                    $this->db->rollBack();
                    echo "Fehler beim Speichern: ";
                    print_r($stmt->errorInfo());
                    return;
                }

                $paymentId = (int)$this->db->lastInsertId();

                // Neu eingegangene Zahlung sofort FIFO auf offene Rechnungen verteilen
                Receivables::allocatePayment($this->db, $paymentId);

                $this->db->commit();
                header("Location: ?route=accountStatement&customer_id=" . (int)$_POST['customer_id']);
                exit;
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                http_response_code(500);
                echo "Fehler beim Verbuchen der Zahlung: " . htmlspecialchars($e->getMessage());
            }
        }
    }

    public function add($customer_id) {
        if (!$customer_id) { die("Fehler: Keine Kunden-ID übergeben."); }

        $stmt = $this->db->prepare("SELECT first_name, last_name FROM customers WHERE id = :customer_id");
        $stmt->bindParam(':customer_id', $customer_id, PDO::PARAM_INT);
        $stmt->execute();
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$customer) { die("Fehler: Kunde nicht gefunden."); }
        include __DIR__ . '/../Views/payments/add.php';
    }

    public function edit($id) {
        if (!$id) { die("Fehler: Keine Zahlungs-ID übergeben."); }

        $stmt = $this->db->prepare("SELECT * FROM payments WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$payment) { die("Fehler: Zahlung nicht gefunden."); }

        $stmt = $this->db->prepare("SELECT id, first_name, last_name FROM customers WHERE id = :customer_id");
        $stmt->bindParam(':customer_id', $payment['customer_id'], PDO::PARAM_INT);
        $stmt->execute();
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        include __DIR__ . '/../Views/payments/edit.php';
    }

    public function update($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->db->beginTransaction();

                $stmt = $this->db->prepare("
                    UPDATE payments 
                    SET payment_date   = :payment_date, 
                        amount         = :amount, 
                        payment_method = :payment_method
                    WHERE id = :id
                ");
                $stmt->bindParam(':payment_date', $_POST['payment_date'], PDO::PARAM_STR);
                $stmt->bindParam(':amount', $_POST['amount'], PDO::PARAM_STR);
                $stmt->bindParam(':payment_method', $_POST['payment_method'], PDO::PARAM_STR);
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);

                if (!$stmt->execute()) {
                    $this->db->rollBack();
                    echo "Fehler beim Aktualisieren: ";
                    print_r($stmt->errorInfo());
                    return;
                }

                // Bisherige Rechnungen, die von dieser Zahlung betroffen waren
                $idsStmt = $this->db->prepare("SELECT DISTINCT invoice_id FROM invoice_payments WHERE payment_id = ?");
                $idsStmt->execute([(int)$id]);
                $previousInvoices = $idsStmt->fetchAll(PDO::FETCH_COLUMN);

                // Zuordnungen für diese Zahlung neu aufbauen
                $this->db->prepare("DELETE FROM invoice_payments WHERE payment_id = ?")->execute([(int)$id]);
                Receivables::allocatePayment($this->db, (int)$id);

                // Status für vormals betroffene Rechnungen sicher neu berechnen
                foreach ($previousInvoices as $iid) {
                    Receivables::recalcInvoiceStatus($this->db, (int)$iid);
                }

                $this->db->commit();
                header("Location: ?route=accountStatement&customer_id=" . (int)$_POST['customer_id']);
                exit;
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                http_response_code(500);
                echo "Fehler beim Aktualisieren der Zahlung: " . htmlspecialchars($e->getMessage());
            }
        }
    }

    public function delete($id) {
        if (!$id) { header("Location: ?route=payments"); exit; }
        try {
            $this->db->beginTransaction();

            // Kunde für Redirect
            $st = $this->db->prepare("SELECT customer_id FROM payments WHERE id = ?");
            $st->execute([(int)$id]);
            $customerId = (int)$st->fetchColumn();

            // Betroffene Rechnungen (für Status-Refresh)
            $idsStmt = $this->db->prepare("SELECT DISTINCT invoice_id FROM invoice_payments WHERE payment_id = ?");
            $idsStmt->execute([(int)$id]);
            $affected = $idsStmt->fetchAll(PDO::FETCH_COLUMN);

            // Payment löschen (invoice_payments via FK CASCADE)
            $this->db->prepare("DELETE FROM payments WHERE id = ?")->execute([(int)$id]);

            // Status neu berechnen
            foreach ($affected as $iid) {
                Receivables::recalcInvoiceStatus($this->db, (int)$iid);
            }

            $this->db->commit();
            $target = $customerId ? ("?route=accountStatement&customer_id=".$customerId) : "?route=payments";
            header("Location: ".$target);
            exit;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            http_response_code(500);
            echo "Fehler beim Löschen der Zahlung: " . htmlspecialchars($e->getMessage());
        }
    }
}
