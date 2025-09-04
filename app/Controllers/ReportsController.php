<?php
// app/Controllers/ReportsController.php
require_once __DIR__ . '/../Helpers/Database.php';

class ReportsController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Forderungen – Monatsübersicht (Rechnungen & Zahlungen)
     *
     * GET/POST Parameter:
     *   year_from (int, default: aktuelles Jahr)
     *   year_to   (int, default: aktuelles Jahr)
     *   only_open (on/off)  -> nur offene/überfällige/teilbezahlt
     *   detail    (YYYY-MM) -> ausgewählter Monat für Detailbereich
     */
    public function receivables() {
        // Filter einlesen
        $yearFrom = (int)($_REQUEST['year_from'] ?? date('Y'));
        $yearTo   = (int)($_REQUEST['year_to']   ?? date('Y'));
        if ($yearFrom <= 0) $yearFrom = (int)date('Y');
        if ($yearTo   <= 0) $yearTo   = (int)date('Y');
        if ($yearFrom > $yearTo) { $t=$yearFrom; $yearFrom=$yearTo; $yearTo=$t; }

        $onlyOpen = !empty($_REQUEST['only_open']);

        $dateFrom = sprintf('%04d-01-01', $yearFrom);
        $dateTo   = sprintf('%04d-12-31', $yearTo);

        // WHERE-Teil für "nur offene/überfällige/teilbezahlt"
        $statusWhere = $onlyOpen ? " AND i.status IN ('open','overdue','partial')" : "";

        // -----------------------------
        // Übersicht: Rechnungen je Monat
        // -----------------------------
        $sqlInv = "
            SELECT
              DATE_FORMAT(i.invoice_date, '%Y-%m') AS ym,
              COUNT(*)                                      AS inv_count,              -- Anzahl (alle)
              COUNT(DISTINCT CASE WHEN i.contract_id IS NOT NULL THEN i.contract_id END) AS contracts, -- Verträge
              ROUND(SUM(i.amount), 2)                      AS inv_sum
            FROM invoices i
            WHERE i.invoice_date BETWEEN :d1 AND :d2
            $statusWhere
            GROUP BY ym
            ORDER BY ym DESC
        ";
        $stInv = $this->db->prepare($sqlInv);
        $stInv->execute([':d1' => $dateFrom, ':d2' => $dateTo]);
        $invRows = $stInv->fetchAll(PDO::FETCH_ASSOC);

        // -----------------------------
        // Übersicht: Zahlungen je Monat
        // -----------------------------
        $sqlPay = "
            SELECT DATE_FORMAT(payment_date, '%Y-%m') AS ym,
                   ROUND(SUM(amount), 2) AS pay_sum
            FROM payments
            WHERE payment_date BETWEEN :d1 AND :d2
            GROUP BY ym
            ORDER BY ym DESC
        ";
        $stPay = $this->db->prepare($sqlPay);
        $stPay->execute([':d1' => $dateFrom, ':d2' => $dateTo]);
        $payRows = $stPay->fetchAll(PDO::FETCH_ASSOC);

        // Map Zahlungen
        $payMap = [];
        foreach ($payRows as $p) {
            $payMap[$p['ym']] = (float)$p['pay_sum'];
        }

        // Monate vereinigen (Monate aus Rechnungen ODER Zahlungen)
        $months = [];
        foreach ($invRows as $r) $months[$r['ym']] = true;
        foreach ($payMap as $ym => $_) $months[$ym] = true;
        $months = array_keys($months);
        rsort($months); // absteigend

        // Übersichtzeilen bauen
        $overview = [];
        $invMap = [];
        foreach ($invRows as $r) { $invMap[$r['ym']] = $r; }

        foreach ($months as $ym) {
            $r = $invMap[$ym] ?? ['ym'=>$ym,'inv_count'=>0,'contracts'=>0,'inv_sum'=>0.0];
            $overview[] = [
                'ym'        => $ym,
                'contracts' => (int)$r['contracts'],
                'count'     => (int)$r['inv_count'],     // „Anzahl“
                'sum'       => (float)$r['inv_sum'],     // „Forderungen“
                'income'    => (float)($payMap[$ym] ?? 0.0), // „Einnahmen“
            ];
        }

        // -----------------------------
        // Detailbereich (optional)
        // -----------------------------
        $detailYm = isset($_REQUEST['detail']) ? preg_replace('~[^0-9\-]~', '', $_REQUEST['detail']) : '';
        $detailTariffs = [];
        $detailManual  = ['cnt' => 0, 'sum' => 0.0];

        if ($detailYm) {
            // Tarife (Vertragsrechnungen) im Detailmonat
            $sqlTar = "
                SELECT t.name AS tariff,
                       COUNT(*) AS cnt,
                       ROUND(SUM(i.amount), 2) AS sum
                FROM invoices i
                JOIN contracts c ON i.contract_id = c.id
                JOIN tariffs   t ON c.tariff_id   = t.id
                WHERE DATE_FORMAT(i.invoice_date, '%Y-%m') = :ym
                $statusWhere
                GROUP BY t.name
                ORDER BY t.name
            ";
            $stTar = $this->db->prepare($sqlTar);
            $stTar->execute([':ym' => $detailYm]);
            $detailTariffs = $stTar->fetchAll(PDO::FETCH_ASSOC);

            // Einmalrechnungen (kind='manual' ODER contract_id IS NULL)
            $sqlMan = "
                SELECT COUNT(*) AS cnt, ROUND(SUM(amount),2) AS sum
                FROM invoices i
                WHERE DATE_FORMAT(i.invoice_date, '%Y-%m') = :ym
                  AND (i.kind = 'manual' OR i.contract_id IS NULL)
                $statusWhere
            ";
            $stMan = $this->db->prepare($sqlMan);
            $stMan->execute([':ym' => $detailYm]);
            $detailManual = $stMan->fetch(PDO::FETCH_ASSOC) ?: ['cnt'=>0,'sum'=>0.0];
            $detailManual['cnt'] = (int)($detailManual['cnt'] ?? 0);
            $detailManual['sum'] = (float)($detailManual['sum'] ?? 0.0);

            // ---- Zahlungen im Detailmonat (nach Zahldatum) ----
            $sqlPM = "
                SELECT COALESCE(payment_method,'(ohne Angabe)') AS method,
                       COUNT(*) AS cnt,
                       ROUND(SUM(amount),2) AS sum
                FROM payments
                WHERE DATE_FORMAT(payment_date, '%Y-%m') = :ym
                GROUP BY method
                ORDER BY method
            ";
            $spm = $this->db->prepare($sqlPM);
            $spm->execute([':ym' => $detailYm]);
            $detailPaysByMethod = $spm->fetchAll(PDO::FETCH_ASSOC);

            $sqlPT = "
                SELECT COUNT(*) AS cnt, ROUND(SUM(amount),2) AS sum
                FROM payments
                WHERE DATE_FORMAT(payment_date, '%Y-%m') = :ym
            ";
            $spt = $this->db->prepare($sqlPT);
            $spt->execute([':ym' => $detailYm]);
            $detailPaysTotal = $spt->fetch(PDO::FETCH_ASSOC) ?: ['cnt'=>0,'sum'=>0.0];
            $detailPaysTotal['cnt'] = (int)($detailPaysTotal['cnt'] ?? 0);
            $detailPaysTotal['sum'] = (float)($detailPaysTotal['sum'] ?? 0.0);
        } else {
            $detailPaysByMethod = [];
            $detailPaysTotal = ['cnt'=>0,'sum'=>0.0];
        }

        // View
        include __DIR__ . '/../Views/reports/receivables.php';
    }
}
