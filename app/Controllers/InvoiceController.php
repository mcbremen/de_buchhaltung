<?php
// app/Controllers/InvoiceController.php
require_once __DIR__ . '/../Helpers/Database.php';
require_once __DIR__ . '/../Helpers/Format.php';

class InvoiceController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * MONATSABRECHNUNG
     * - erzeugt pro aktivem Vertrag eine Monatsrechnung
     * - kopiert Zahlungsweg-Snapshot aus payment_methods in die Rechnung
     * - setzt UStG-19-Hinweis in tax_note
     */
    public function runBilling() {
        // prüfe, ob aktueller Lauf schon durchgeführt wurde (wie gehabt)
        $stmt = $this->db->query("SELECT MAX(CONCAT(billing_period, '-', LPAD(billing_month, 2, '0'))) AS last_billing FROM billing_runs");
        $lastBilling = $stmt->fetchColumn();

        $currentYear  = (int)date('Y');
        $currentMonth = (int)date('n') - 1;
        if ($currentMonth === 0) { $currentMonth = 12; $currentYear -= 1; }

        if ($lastBilling) {
            list($lastYear,$lastMonth) = array_map('intval', explode('-', $lastBilling));
            if ($lastYear > $currentYear || ($lastYear === $currentYear && $lastMonth >= $currentMonth)) {
                echo "Abrechnung für {$currentYear}-{$currentMonth} wurde bereits durchgeführt.";
                return;
            }
        }

        // Verträge + Zahlungsweg
        $stmt = $this->db->prepare("
            SELECT 
                c.id            AS contract_id,
                c.customer_id,
                c.tariff_id,
                c.payment_method_id,
                t.monthly_fee,
                t.name         AS tariff_name,
                pm.label       AS pm_label,
                pm.type        AS pm_type,
                pm.account_holder  AS pm_account_holder,
                pm.bank_name       AS pm_bank_name,
                pm.iban            AS pm_iban,
                pm.bic             AS pm_bic,
                pm.paypal_email    AS pm_paypal_email,
                pm.note_on_invoice AS pm_note_on_invoice
            FROM contracts c
            JOIN tariffs t            ON c.tariff_id = t.id
            LEFT JOIN payment_methods pm ON pm.id = c.payment_method_id
            WHERE c.status = 'active'
        ");
        $stmt->execute();
        $contracts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Insert mit Snapshot-Feldern + tax_note
        $insert = $this->db->prepare("
            INSERT INTO invoices 
            (contract_id, customer_id, kind, description,
             invoice_date, due_date,
             amount, base_net, discount_pct, discount_net, net_after_discount,
             vat_rate, vat_net, total_gross,
             status, origin, tax_note,
             payment_method_id,
             pm_label, pm_type, pm_account_holder, pm_bank_name, pm_iban, pm_bic,
             pm_paypal_email, pm_note_on_invoice)
            VALUES
            (:contract_id, :customer_id, 'contract', :description,
             :invoice_date, :due_date,
             :amount, :base_net, 0.00, 0.00, :net_after_discount,
             0.00, 0.00, :total_gross,
             'open', 'run', :tax_note,
             :payment_method_id,
             :pm_label, :pm_type, :pm_account_holder, :pm_bank_name, :pm_iban, :pm_bic,
             :pm_paypal_email, :pm_note_on_invoice)
        ");

        $invoiceDate = date("Y-m-d");
        $dueDate     = date('Y-m-d', strtotime($invoiceDate.' +14 days'));
        $TAX_NOTE    = 'Gemäß § 19 UStG enthält der Rechnungsbetrag keine Umsatzsteuer.';

        foreach ($contracts as $c) {
            $amount = (float)$c['monthly_fee'];
            $desc   = 'Tarif ' . ($c['tariff_name'] ?? ('#'.$c['tariff_id'])) . ' – Monatsgebühr';

            $insert->execute([
                ':contract_id'        => (int)$c['contract_id'],
                ':customer_id'        => (int)$c['customer_id'],
                ':description'        => $desc,
                ':invoice_date'       => $invoiceDate,
                ':due_date'           => $dueDate,
                ':amount'             => (string)$amount,
                ':base_net'           => (string)$amount,
                ':net_after_discount' => (string)$amount,
                ':total_gross'        => (string)$amount,
                ':tax_note'           => $TAX_NOTE,

                ':payment_method_id'  => $c['payment_method_id'] ?? null,
                ':pm_label'           => $c['pm_label'] ?? null,
                ':pm_type'            => $c['pm_type'] ?? null,
                ':pm_account_holder'  => $c['pm_account_holder'] ?? null,
                ':pm_bank_name'       => $c['pm_bank_name'] ?? null,
                ':pm_iban'            => $c['pm_iban'] ?? null,
                ':pm_bic'             => $c['pm_bic'] ?? null,
                ':pm_paypal_email'    => $c['pm_paypal_email'] ?? null,
                ':pm_note_on_invoice' => $c['pm_note_on_invoice'] ?? null,
            ]);
        }

        $stmt = $this->db->prepare("INSERT INTO billing_runs (billing_period, billing_month) VALUES (:year, :month)");
        $stmt->execute([':year'=>$currentYear, ':month'=>$currentMonth]);

        echo "Rechnungslauf für {$currentYear}-{$currentMonth} erfolgreich durchgeführt.";
    }

    /**
     * Einmalrechnung anlegen (Form)
     * GET: ?route=invoices&action=create_manual&customer_id=XX
     */
    public function create_manual($customer_id) {
        $customer_id = (int)$customer_id;
        if (!$customer_id) { header('Location: ?route=dashboard'); exit; }

        $st = $this->db->prepare("SELECT id, first_name, last_name FROM customers WHERE id = ?");
        $st->execute([$customer_id]);
        $customer = $st->fetch(PDO::FETCH_ASSOC);
        if (!$customer) { die('Kunde nicht gefunden.'); }

        include __DIR__ . '/../Views/invoices/manual_create.php';
    }

    /**
     * Einmalrechnung speichern
     * - nutzt, wenn vorhanden, den Zahlungsweg des aktuellsten aktiven Vertrags als Snapshot
     * POST: ?route=invoices&action=store_manual
     */
    public function store_manual() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ?route=dashboard'); exit; }

        $cid    = (int)($_POST['customer_id'] ?? 0);
        $date   = trim($_POST['invoice_date'] ?? '');
        $desc   = trim($_POST['description'] ?? '');
        $amount = (float)str_replace(',', '.', $_POST['amount'] ?? '0');

        if (!$cid || !$date || $amount <= 0) {
            http_response_code(400);
            echo "Bitte Datum und Betrag > 0 angeben."; return;
        }

        // Zahlungsweg vom neuesten aktiven Vertrag des Kunden ziehen (optional)
        $pm = [
            'payment_method_id'  => null,
            'pm_label'           => null,
            'pm_type'            => null,
            'pm_account_holder'  => null,
            'pm_bank_name'       => null,
            'pm_iban'            => null,
            'pm_bic'             => null,
            'pm_paypal_email'    => null,
            'pm_note_on_invoice' => null,
        ];
        $stPm = $this->db->prepare("
            SELECT c.payment_method_id,
                   pm.label AS pm_label, pm.type AS pm_type,
                   pm.account_holder AS pm_account_holder,
                   pm.bank_name AS pm_bank_name,
                   pm.iban AS pm_iban, pm.bic AS pm_bic,
                   pm.paypal_email AS pm_paypal_email,
                   pm.note_on_invoice AS pm_note_on_invoice
            FROM contracts c
            LEFT JOIN payment_methods pm ON pm.id = c.payment_method_id
            WHERE c.customer_id = :cid
              AND (c.end_date IS NULL OR c.end_date >= CURDATE())
            ORDER BY c.start_date DESC
            LIMIT 1
        ");
        $stPm->execute([':cid'=>$cid]);
        if ($row = $stPm->fetch(PDO::FETCH_ASSOC)) {
            foreach ($pm as $k => $v) {
                if (array_key_exists($k, $row)) $pm[$k] = $row[$k];
            }
        }

        $TAX_NOTE = 'Gemäß § 19 UStG enthält der Rechnungsbetrag keine Umsatzsteuer.';
        $dueDate  = date('Y-m-d', strtotime($date.' +14 days'));

        $sql = "INSERT INTO invoices 
                (contract_id, customer_id, kind, description, invoice_date, due_date,
                 amount, base_net, discount_pct, discount_net, net_after_discount,
                 vat_rate, vat_net, total_gross, status, origin, tax_note,
                 payment_method_id,
                 pm_label, pm_type, pm_account_holder, pm_bank_name, pm_iban, pm_bic,
                 pm_paypal_email, pm_note_on_invoice, created_at)
                VALUES 
                (NULL, :cid, 'manual', :descr, :idate, :ddate,
                 :amount, :base_net, 0.00, 0.00, :net_after_discount,
                 0.00, 0.00, :total_gross, 'open', 'manual', :tax_note,
                 :payment_method_id,
                 :pm_label, :pm_type, :pm_account_holder, :pm_bank_name, :pm_iban, :pm_bic,
                 :pm_paypal_email, :pm_note_on_invoice, CURRENT_TIMESTAMP)";
        $st = $this->db->prepare($sql);
        $ok = $st->execute([
            ':cid'   => $cid,
            ':descr' => $desc,
            ':idate' => $date,
            ':ddate' => $dueDate,
            ':amount'=> (string)$amount,
            ':base_net' => (string)$amount,
            ':net_after_discount' => (string)$amount,
            ':total_gross' => (string)$amount,
            ':tax_note' => $TAX_NOTE,

            ':payment_method_id'  => $pm['payment_method_id'],
            ':pm_label'           => $pm['pm_label'],
            ':pm_type'            => $pm['pm_type'],
            ':pm_account_holder'  => $pm['pm_account_holder'],
            ':pm_bank_name'       => $pm['pm_bank_name'],
            ':pm_iban'            => $pm['pm_iban'],
            ':pm_bic'             => $pm['pm_bic'],
            ':pm_paypal_email'    => $pm['pm_paypal_email'],
            ':pm_note_on_invoice' => $pm['pm_note_on_invoice'],
        ]);

        if (!$ok) {
            echo "Fehler beim Anlegen: "; print_r($st->errorInfo()); return;
        }

        header('Location: ?route=accountStatement&customer_id=' . $cid);
        exit;
    }

    // GET: ?route=invoices&action=edit&id=XX
    public function edit($id) {
        $id = (int)$id;
        if (!$id) { header('Location: ?route=dashboard'); exit; }

        $st = $this->db->prepare("
            SELECT i.*, c.first_name, c.last_name
            FROM invoices i
            JOIN customers c ON c.id = i.customer_id
            WHERE i.id = ?
        ");
        $st->execute([$id]);
        $invoice = $st->fetch(PDO::FETCH_ASSOC);
        if (!$invoice) { die('Rechnung nicht gefunden.'); }

        include __DIR__ . '/../Views/invoices/edit.php';
    }

    // POST: ?route=invoices&action=update&id=XX
    public function update($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ?route=dashboard'); exit; }

        $id      = (int)$id;
        $date    = trim($_POST['invoice_date'] ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $amount  = (float)str_replace(',', '.', $_POST['amount'] ?? '0');

        if (!$id || !$date || $amount <= 0) {
            http_response_code(400);
            echo "Bitte gültiges Datum und Betrag > 0 angeben."; return;
        }

        $st = $this->db->prepare("SELECT customer_id FROM invoices WHERE id=?");
        $st->execute([$id]);
        $customerId = (int)$st->fetchColumn();
        if (!$customerId) { die('Rechnung nicht gefunden.'); }

        $up = $this->db->prepare("
            UPDATE invoices
               SET invoice_date = :idate,
                   amount       = :amount,
                   description  = :descr
             WHERE id = :id
        ");
        $up->execute([
            ':idate'  => $date,
            ':amount' => (string)$amount,
            ':descr'  => $desc,
            ':id'     => $id,
        ]);

        require_once __DIR__ . '/../Helpers/Receivables.php';
        if (class_exists('Receivables')) {
            Receivables::recalcInvoiceStatus($this->db, $id);
            Receivables::rebuildStatuses($this->db, $customerId);
        }

        header('Location: ?route=accountStatement&customer_id=' . $customerId);
        exit;
    }

    // POST: ?route=invoices&action=delete&id=XX
    public function delete($id) {
        $id = (int)$id;
        if (!$id) { header('Location: ?route=dashboard'); exit; }

        $st = $this->db->prepare("SELECT customer_id FROM invoices WHERE id=?");
        $st->execute([$id]);
        $customerId = (int)$st->fetchColumn();
        if (!$customerId) { header('Location: ?route=dashboard'); exit; }

        $this->db->prepare("DELETE FROM invoices WHERE id=?")->execute([$id]);

        require_once __DIR__ . '/../Helpers/Receivables.php';
        if (class_exists('Receivables')) {
            Receivables::rebuildStatuses($this->db, $customerId);
        }

        header('Location: ?route=accountStatement&customer_id=' . $customerId);
        exit;
    }

    /* ===================== Vorschau & PDF ===================== */

    // HTML-Vorschau
    public function show(int $id) {
        if (!isset($_SESSION['user'])) { header('Location: ?route=login'); exit; }
        if ($id <= 0) { header('Location: ?route=dashboard'); exit; }

        $st = $this->db->prepare("
            SELECT 
                i.*,
                cu.first_name, cu.last_name, cu.street, cu.house_number,
                cu.postal_code, cu.city, cu.email, cu.phone,
                t.name AS tariff_name
            FROM invoices i
            JOIN customers cu      ON cu.id = i.customer_id
            LEFT JOIN contracts c  ON c.id  = i.contract_id
            LEFT JOIN tariffs   t  ON t.id  = c.tariff_id
            WHERE i.id = :id
        ");
        $st->execute([':id'=>$id]);
        $invoice = $st->fetch(PDO::FETCH_ASSOC);
        if (!$invoice) { header('Location: ?route=dashboard'); exit; }

        include __DIR__ . '/../Views/invoices/show.php';
    }

    /**
     * PDF – inline (dl=0/fehlend) oder Download (dl=1)
     * GET: ?route=invoices&action=pdf&id=XX[&dl=1]
     */
    public function pdf(int $id) {
        if (!isset($_SESSION['user'])) { header('Location: ?route=login'); exit; }
        if ($id <= 0) { header('Location: ?route=dashboard'); exit; }

        $st = $this->db->prepare("
            SELECT 
                i.*,
                cu.first_name, cu.last_name, cu.street, cu.house_number,
                cu.postal_code, cu.city, cu.email, cu.phone,
                t.name AS tariff_name
            FROM invoices i
            JOIN customers cu      ON cu.id = i.customer_id
            LEFT JOIN contracts c  ON c.id  = i.contract_id
            LEFT JOIN tariffs   t  ON t.id  = c.tariff_id
            WHERE i.id = :id
        ");
        $st->execute([':id'=>$id]);
        $inv = $st->fetch(PDO::FETCH_ASSOC);
        if (!$inv) { header('Location: ?route=dashboard'); exit; }

        // Absender/Firma (statisch, kann in config)
        $company = [
            'name'     => 'Tastenläufer – kreativer Musikunterricht',
            'street'   => 'Admiralstraße 100',
            'zip_city' => '28215 Bremen',
            'phone'    => '',
            'email'    => '',
            'iban'     => 'DE64290501010080115454',
            'bic'      => 'SBREDE22XXX',
            'tax_no'   => '74/135/02300',
            'court'    => 'Bremen',
            'website'  => '',
            'tax_note' => 'Gemäß § 19 UStG enthält der Rechnungsbetrag keine Umsatzsteuer.',
        ];

        $amount = (float)$inv['amount'];
        $items = [[
            'pos'        => 1,
            'qty'        => 1,
            'unit'       => 'Stk',
            'sku'        => ($inv['kind'] === 'contract' ? 'TARIF' : 'MANUAL'),
            'title'      => trim($inv['description'] ?: ($inv['kind']==='contract' ? 'Tarif – Monatsgebühr' : 'Einmalrechnung')),
            'unit_price' => $amount,
            'total'      => $amount,
        ]];

        // Zahlungsweg aus Snapshot (falls im Template genutzt)
        $payment = [
            'label'          => $inv['pm_label'] ?? null,
            'type'           => $inv['pm_type'] ?? null,          // bank|paypal|other
            'account_holder' => $inv['pm_account_holder'] ?? null,
            'bank_name'      => $inv['pm_bank_name'] ?? null,
            'iban'           => $inv['pm_iban'] ?? null,
            'bic'            => $inv['pm_bic'] ?? null,
            'paypal_email'   => $inv['pm_paypal_email'] ?? null,
            'note'           => $inv['pm_note_on_invoice'] ?? null,
        ];

        $vars = [
            'invoice'  => $inv,
            'company'  => $company,
            'customer' => [
                'name'  => trim(($inv['last_name'] ?? '').', '.($inv['first_name'] ?? '')),
                'addr1' => trim(($inv['street'] ?? '').' '.($inv['house_number'] ?? '')),
                'addr2' => trim(($inv['postal_code'] ?? '').' '.($inv['city'] ?? '')),
            ],
            'items'    => $items,
            'sum'      => $amount,
            'tax_note' => ($inv['tax_note'] ?? $company['tax_note']),
            'payment'  => $payment,
        ];

        $html = $this->renderTemplate(__DIR__ . '/../Views/invoices/pdf.php', $vars);

        try { while (ob_get_level() > 0) { ob_end_clean(); } } catch (\Throwable $__) {}
        $inline = !isset($_GET['dl']) || (int)$_GET['dl'] === 0;

        if ($this->tryRequireDompdf()) {
            $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => true]);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $fname = sprintf('Rechnung_%d.pdf', $id);
            $dompdf->stream($fname, ['Attachment' => !$inline]);
            exit;
        }

        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }

    /* ===================== Hilfen ===================== */

    private function renderTemplate(string $viewFile, array $vars): string {
        extract($vars, EXTR_SKIP);
        ob_start();
        include $viewFile;
        return ob_get_clean();
    }

    private function tryRequireDompdf(): bool {
        $candidates = [
            __DIR__ . '/../../vendor/autoload.php',
            __DIR__ . '/../ThirdParty/dompdf/autoload.inc.php'
        ];
        foreach ($candidates as $file) {
            if (is_file($file)) {
                @include_once $file;
                if (class_exists('\\Dompdf\\Dompdf')) return true;
            }
        }
        return class_exists('\\Dompdf\\Dompdf');
    }
}
