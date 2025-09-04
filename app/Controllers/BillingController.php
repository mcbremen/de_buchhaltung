<?php
// app/Controllers/BillingController.php
require_once __DIR__ . '/../Helpers/Database.php';

class BillingController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /* ===== Übersicht ===== */
    public function index() {
        $billing_runs = $this->getBillingRuns();
        include __DIR__ . '/../Views/billing/index.php';
    }

    public function getBillingRuns() {
        // Falls dein Table einen Unique-Key (billing_year,billing_month) hat: perfekt.
        $st = $this->db->query("
            SELECT billing_year, billing_month, created_at
            FROM billing_runs
            ORDER BY billing_year DESC, billing_month DESC
        ");
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ===== Manueller Lauf für einen Monat ===== */
    public function runManualBilling($year, $month) {
        $year  = (int)$year;
        $month = (int)$month;
        if ($year < 2000 || $month < 1 || $month > 12) {
            header('Location: ?route=billing'); exit;
        }

        // Wenn schon gelaufen: nicht doppelt eintragen
        $already = $this->db->prepare("
            SELECT COUNT(*) FROM billing_runs WHERE billing_year = ? AND billing_month = ?
        ");
        $already->execute([$year, $month]);
        if ((int)$already->fetchColumn() === 0) {
            $this->processBilling($year, $month);
        }

        header("Location: ?route=billing");
        exit;
    }

    /**
     * Erzeugt Rechnungen für alle im Monat aktiven Verträge.
     * Befüllt: customer_id, kind='contract', origin='run', due_date=+14 Tage,
     *          description='Vertrag Nr. X; Tarif Y; YYYY-MM'
     * NICHT befüllen: invoice_month (wird generiert aus invoice_date!).
     */
    private function processBilling(int $year, int $month): void {
        $firstDay = sprintf('%04d-%02d-01', $year, $month);            // Rechnungsdatum
        $dueDate  = date('Y-m-d', strtotime($firstDay . ' +14 days')); // Fälligkeit
        $lastDay  = date('Y-m-t', strtotime($firstDay));               // Monatsende (für Intervall-Check)

        $this->db->beginTransaction();

        // Alle in diesem Monat aktiven Verträge laden
        $st = $this->db->prepare("
            SELECT c.id AS contract_id,
                   c.customer_id,
                   t.name       AS tariff_name,
                   t.monthly_fee
            FROM contracts c
            JOIN tariffs t ON t.id = c.tariff_id
            WHERE c.start_date <= :last_day
              AND (c.end_date IS NULL OR c.end_date >= :first_day)
        ");
        $st->execute([':last_day' => $lastDay, ':first_day' => $firstDay]);
        $contracts = $st->fetchAll(PDO::FETCH_ASSOC);

        // Dubletten-Schutz pro (contract_id, Monat)
        $exists = $this->db->prepare("
            SELECT COUNT(*) FROM invoices
            WHERE contract_id = ? AND invoice_month = ?
        ");

        $ins = $this->db->prepare("
            INSERT INTO invoices
                (contract_id, customer_id, kind, description, invoice_date, due_date, amount, status, origin)
            VALUES
                (:contract_id, :customer_id, 'contract', :description, :invoice_date, :due_date, :amount, 'open', 'run')
        ");

        $created = 0;
        foreach ($contracts as $c) {
            $exists->execute([(int)$c['contract_id'], $firstDay]);
            if ((int)$exists->fetchColumn() > 0) {
                continue; // bereits eine Rechnung für diesen Vertrag in diesem Monat
            }

            $desc = sprintf(
                'Vertrag Nr. %d; Tarif %s; %04d-%02d',
                (int)$c['contract_id'],
                (string)$c['tariff_name'],
                $year, $month
            );

            $ins->execute([
                ':contract_id'  => (int)$c['contract_id'],
                ':customer_id'  => (int)$c['customer_id'],
                ':description'  => $desc,
                ':invoice_date' => $firstDay,
                ':due_date'     => $dueDate,
                ':amount'       => (float)$c['monthly_fee'],
            ]);
            $created++;
        }

        // Lauf protokollieren
        $run = $this->db->prepare("
            INSERT INTO billing_runs (billing_year, billing_month, created_at)
            VALUES (:y, :m, NOW())
        ");
        $run->execute([':y' => $year, ':m' => $month]);

        $this->db->commit();
        // Optional: Flash/Message könnte hier gesetzt werden
    }
}
