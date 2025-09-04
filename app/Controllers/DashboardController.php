<?php
// app/Controllers/DashboardController.php
require_once __DIR__ . '/../Helpers/Database.php';

class DashboardController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /* ===================== Dashboard ===================== */

    public function index() {
        $balances = $this->listBalances(true);
        include __DIR__ . '/../Views/dashboard/index.php';
    }

    public function listBalances($onlyActive = true) {
        $db = Database::getInstance()->getConnection();

        $sql = "
            SELECT
                cu.id         AS customer_id,
                cu.last_name,
                cu.first_name,
                ROUND(COALESCE(p.sum_pay, 0) - COALESCE(i.sum_inv, 0), 2) AS balance
            FROM customers cu
            LEFT JOIN (
                SELECT customer_id, SUM(amount) AS sum_pay
                FROM payments
                GROUP BY customer_id
            ) p ON p.customer_id = cu.id
            LEFT JOIN (
                SELECT customer_id, SUM(amount) AS sum_inv
                FROM invoices
                GROUP BY customer_id
            ) i ON i.customer_id = cu.id
            " . (
                $onlyActive
                    ? "WHERE
                        EXISTS (
                          SELECT 1 FROM contracts c
                          WHERE c.customer_id = cu.id
                            AND c.start_date <= CURDATE()
                            AND (c.end_date IS NULL OR c.end_date >= CURDATE())
                        )
                        OR i.sum_inv IS NOT NULL
                        OR p.sum_pay IS NOT NULL"
                    : ""
            ) . "
            ORDER BY cu.last_name, cu.first_name
        ";

        $st = $db->query($sql);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ===================== Hilfen ===================== */

    /** View als String rendern (für PDF) */
    private function renderTemplate(string $viewFile, array $vars): string {
        extract($vars, EXTR_SKIP);
        ob_start();
        include $viewFile;
        return ob_get_clean();
    }

    /** Dompdf laden (Composer oder ThirdParty-Fallback) */
    private function tryRequireDompdf(): bool {
        // 1) Projekt-Composer (falls vorhanden)
        $candidates = [
            __DIR__ . '/../../vendor/autoload.php',
            __DIR__ . '/../ThirdParty/dompdf/autoload.inc.php', // dein manuelles Dompdf 3.1.0
        ];
        foreach ($candidates as $file) {
            if (is_file($file)) {
                @include_once $file;
                if (class_exists('\\Dompdf\\Dompdf')) return true;
            }
        }
        return class_exists('\\Dompdf\\Dompdf');
    }

    /* ===================== Bestehende Funktionen ===================== */

    public function getContractCount($customerId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM contracts WHERE customer_id = :customer_id");
        $stmt->bindParam(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn();
    }

    public function getCustomerBalance($customerId) {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(amount), 0) AS total_invoices 
            FROM invoices 
            WHERE customer_id = :customer_id
        ");
        $stmt->bindParam(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->execute();
        $totalInvoices = $stmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(amount), 0) AS total_payments 
            FROM payments 
            WHERE customer_id = :customer_id
        ");
        $stmt->bindParam(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->execute();
        $totalPayments = $stmt->fetchColumn();

        return $totalInvoices - $totalPayments;
    }

    public function accountBalance($customerId) {
        $stmt = $this->db->prepare("SELECT id, CONCAT(last_name, ' ', first_name) AS name FROM customers WHERE id = :customer_id");
        $stmt->bindParam(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->execute();
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$customer) { header("Location: ?route=dashboard"); exit; }

        $stmt = $this->db->prepare("
            SELECT amount, DATE_FORMAT(invoice_date, '%m.%Y') AS invoice_period, contract_id 
            FROM invoices WHERE customer_id = :customer_id ORDER BY invoice_date DESC
        ");
        $stmt->bindParam(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->execute();
        $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare("
            SELECT amount, DATE_FORMAT(payment_date, '%d.%m.%Y') AS payment_date 
            FROM payments WHERE customer_id = :customer_id ORDER BY payment_date DESC
        ");
        $stmt->bindParam(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->execute();
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        include __DIR__ . '/../Views/dashboard/accountBalance.php';
    }

    public function accountStatement($customer_id) {
        $cid = (int)$customer_id;

        // Kunde
        $stmt = $this->db->prepare("
            SELECT id, first_name, last_name, CONCAT(first_name,' ',last_name) AS name
            FROM customers
            WHERE id = :cid
        ");
        $stmt->execute([':cid'=>$cid]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$customer) { die('Kunde nicht gefunden.'); }

        // Rechnungen inkl. Felder
        $stmt = $this->db->prepare("
            SELECT  i.id,
                    i.amount,
                    i.invoice_date,
                    i.contract_id,
                    i.status,
                    i.kind,
                    i.description,
                    DATE_FORMAT(i.invoice_date, '%Y-%m') AS invoice_period,
                    t.name AS tariff_name
            FROM invoices i
            LEFT JOIN contracts c ON c.id = i.contract_id
            LEFT JOIN tariffs   t ON t.id = c.tariff_id
            WHERE i.customer_id = :cid
            ORDER BY i.invoice_date DESC, i.id DESC
        ");
        $stmt->execute([':cid'=>$cid]);
        $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Zahlungen
        $stmt = $this->db->prepare("
            SELECT id, amount, payment_date, payment_method
            FROM payments
            WHERE customer_id = :cid
            ORDER BY payment_date DESC, id DESC
        ");
        $stmt->execute([':cid'=>$cid]);
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        include __DIR__ . '/../Views/dashboard/accountStatement.php';
    }

    /* ===================== PDF: Kontoauszug ===================== */

    public function accountStatementPdf(int $customerId) {
        if ($customerId <= 0) { header('Location: ?route=dashboard'); exit; }

        // Kunde
        $stmt = $this->db->prepare("SELECT id, first_name, last_name FROM customers WHERE id = :cid");
        $stmt->execute([':cid' => $customerId]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$customer) { header('Location: ?route=dashboard'); exit; }

        // Tarife je Vertrag (für PDF-Beschreibung)
        $stMap = $this->db->prepare("
            SELECT c.id AS contract_id, t.name AS tariff
            FROM contracts c
            JOIN tariffs t ON t.id = c.tariff_id
            WHERE c.customer_id = :cid
        ");
        $stMap->execute([':cid'=>$customerId]);
        $tariffByContract = [];
        foreach ($stMap->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $tariffByContract[(int)$r['contract_id']] = $r['tariff'];
        }

        // Rechnungen (ASC fürs Kontoauszug-Feeling)
        $stI = $this->db->prepare("
            SELECT id, contract_id, description, kind, invoice_date, amount, status
            FROM invoices
            WHERE customer_id = :cid
            ORDER BY invoice_date ASC, id ASC
        ");
        $stI->execute([':cid' => $customerId]);
        $invoices = $stI->fetchAll(PDO::FETCH_ASSOC);

        // Zahlungen
        $stP = $this->db->prepare("
            SELECT id, payment_date, amount, payment_method
            FROM payments
            WHERE customer_id = :cid
            ORDER BY payment_date ASC, id ASC
        ");
        $stP->execute([':cid' => $customerId]);
        $payments = $stP->fetchAll(PDO::FETCH_ASSOC);

        // Summen
        $totalInvoices = 0.0;
        foreach ($invoices as $i) { $totalInvoices += (float)$i['amount']; }
        $totalPayments = 0.0;
        foreach ($payments as $p) { $totalPayments += (float)$p['amount']; }
        $closing = $totalPayments - $totalInvoices;
        $asOf = date('Y-m-d');

        // HTML rendern
        $html = $this->renderTemplate(
            __DIR__ . '/../Views/dashboard/accountStatement_pdf.php',
            [
                'customer'         => $customer,
                'invoices'         => $invoices,
                'payments'         => $payments,
                'tariffByContract' => $tariffByContract,
                'totalInvoices'    => $totalInvoices,
                'totalPayments'    => $totalPayments,
                'closing'          => $closing,
                'asOf'             => $asOf,
            ]
        );

        // Ausgabe als PDF (Dompdf 3.1.0), sonst HTML-Fallback
        try { while (ob_get_level() > 0) { ob_end_clean(); } } catch (Throwable $__) {}

		if ($this->tryRequireDompdf()) {
			$dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => true]);
			$dompdf->loadHtml($html, 'UTF-8');
			$dompdf->setPaper('A4', 'portrait');
			$dompdf->render();

			$fname = sprintf('Kontoauszug_Kd%s_%s.pdf', $customerId, str_replace('-', '', $asOf));

			// Alle Puffer leeren, damit keine Bytes vor den Headers gesendet werden
			try { while (ob_get_level() > 0) { ob_end_clean(); } } catch (\Throwable $__) {}
			header('Content-Type: application/pdf');
			header('Content-Disposition: inline; filename="'.$fname.'"');
			echo $dompdf->output();

			$usedPdf = true;
		}
    }

    /* ===================== Status-Rebuild ===================== */

    public function rebuildReceivables(int $customerId = 0) {
        require_once __DIR__ . '/../Helpers/Receivables.php';
        try {
            Receivables::rebuildStatuses($this->db, $customerId);
            if ($customerId > 0) {
                header('Location: ?route=accountStatement&customer_id='.$customerId.'&rebuild=ok');
            } else {
                header('Location: ?route=dashboard&rebuild=ok');
            }
            exit;
        } catch (Throwable $e) {
            $msg = urlencode($e->getMessage());
            if ($customerId > 0) {
                header('Location: ?route=accountStatement&customer_id='.$customerId.'&rebuild=err&msg='.$msg);
            } else {
                header('Location: ?route=dashboard&rebuild=err&msg='.$msg);
            }
            exit;
        }
    }
}
