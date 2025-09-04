<?php
// app/Helpers/Receivables.php
require_once __DIR__ . '/Database.php';

class Receivables
{
    /** Offene Rechnungen eines Kunden (Restbetrag > 0), FIFO sortiert */
    public static function fetchOpenInvoices(PDO $pdo, int $customerId): array {
        $sql = "
          SELECT
            i.id,
            i.amount,
            i.invoice_date,
            i.status,
            COALESCE(paid.sum_paid,0) AS paid,
            (i.amount - COALESCE(paid.sum_paid,0)) AS outstanding
          FROM invoices i
          LEFT JOIN (
            SELECT invoice_id, SUM(amount) AS sum_paid
            FROM invoice_payments
            GROUP BY invoice_id
          ) paid ON paid.invoice_id = i.id
          WHERE i.customer_id = :cid
            AND (i.amount - COALESCE(paid.sum_paid,0)) > 0
            AND i.status IN ('open','partial','overdue')
          ORDER BY i.invoice_date ASC, i.id ASC
        ";
        $st = $pdo->prepare($sql);
        $st->execute([':cid' => $customerId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Status einer Rechnung aus den Zuordnungen neu bestimmen */
    public static function recalcInvoiceStatus(PDO $pdo, int $invoiceId, ?string $paidAt = null): void {
        $st = $pdo->prepare("
          SELECT
            i.id,
            i.amount,
            i.invoice_date,
            COALESCE(paid.sum_paid,0) AS paid
          FROM invoices i
          LEFT JOIN (
            SELECT invoice_id, SUM(amount) AS sum_paid
            FROM invoice_payments
            GROUP BY invoice_id
          ) paid ON paid.invoice_id = i.id
          WHERE i.id = :iid
        ");
        $st->execute([':iid' => $invoiceId]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) return;

        $amount = (float)$r['amount'];
        $paid   = (float)$r['paid'];

        // letztes Zahlungsdatum zu dieser Rechnung
        $st2 = $pdo->prepare("
            SELECT MAX(p.payment_date) AS last_date
            FROM invoice_payments ip
            JOIN payments p ON p.id = ip.payment_id
            WHERE ip.invoice_id = :iid
        ");
        $st2->execute([':iid' => $invoiceId]);
        $lastDate = $st2->fetchColumn() ?: null;

        $status = 'open';
        $paid_at_val = null;

        if ($paid >= $amount - 0.005) {
            $status = 'paid';
            $paid_at_val = $paidAt ?: ($lastDate ?: date('Y-m-d H:i:s'));
        } elseif ($paid > 0) {
            $status = 'partial';
        } else {
            $invDate = new DateTime($r['invoice_date']);
            $due = (clone $invDate)->modify('last day of this month')->modify('+14 days');
            if (new DateTime() > $due) $status = 'overdue';
        }

        // falls es keine Spalte paid_at geben soll, den Teil mit paid_at rausnehmen
        $u = $pdo->prepare("UPDATE invoices SET status = :s, paid_at = :pa WHERE id = :iid");
        $u->execute([
            ':s'   => $status,
            ':pa'  => $paid_at_val,
            ':iid' => $invoiceId
        ]);
    }

    /** Zahlung auf offene Rechnungen (FIFO) anwenden */
    public static function allocatePayment(PDO $pdo, int $paymentId): void {
        $st = $pdo->prepare("SELECT id, customer_id, amount, payment_date FROM payments WHERE id = :pid");
        $st->execute([':pid' => $paymentId]);
        $p = $st->fetch(PDO::FETCH_ASSOC);
        if (!$p) return;

        $total = (float)$p['amount'];
        if ($total <= 0) return;

        $customerId = (int)$p['customer_id'];
        $paidAt     = $p['payment_date'] ?: date('Y-m-d');

        // wieviel dieser Zahlung ist bereits zugeordnet?
        $st2 = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM invoice_payments WHERE payment_id = :pid");
        $st2->execute([':pid' => $paymentId]);
        $already = (float)$st2->fetchColumn();

        $remaining = $total - $already;
        if ($remaining <= 0) return;

        $invoices = self::fetchOpenInvoices($pdo, $customerId);

        foreach ($invoices as $inv) {
            if ($remaining <= 0) break;
            $out = (float)$inv['outstanding'];
            if ($out <= 0) continue;

            $apply = min($remaining, $out);

            $ins = $pdo->prepare("INSERT INTO invoice_payments (invoice_id, payment_id, amount) VALUES (?,?,?)");
            $ins->execute([(int)$inv['id'], $paymentId, $apply]);

            $remaining -= $apply;

            self::recalcInvoiceStatus($pdo, (int)$inv['id'], $paidAt);
        }
        // Rest bleibt als Guthaben (später nutzbar)
    }

    /** Alle oder kundenweise: Zuordnungen neu aufbauen und Status setzen */
    public static function rebuildStatuses(PDO $pdo, int $customerId = 0): void {
        $pdo->beginTransaction();
        try {
            // betroffene Kunden bestimmen
            if ($customerId > 0) {
                $customers = [ $customerId ];
            } else {
                $customers = $pdo->query("
                    SELECT DISTINCT customer_id FROM invoices
                    UNION
                    SELECT DISTINCT customer_id FROM payments
                ")->fetchAll(PDO::FETCH_COLUMN);
            }

            foreach ($customers as $cid) {
                $cid = (int)$cid;

                // 1) alte Zuordnungen dieses Kunden verwerfen
                $del = $pdo->prepare("
                    DELETE ip FROM invoice_payments ip
                    JOIN invoices i ON i.id = ip.invoice_id
                    WHERE i.customer_id = :cid
                ");
                $del->execute([':cid' => $cid]);

                // 2) Zahlungen chronologisch erneut anwenden (FIFO)
                $pays = $pdo->prepare("
                    SELECT id
                    FROM payments
                    WHERE customer_id = :cid
                    ORDER BY payment_date ASC, id ASC
                ");
                $pays->execute([':cid' => $cid]);
                $ids = $pays->fetchAll(PDO::FETCH_COLUMN);

                foreach ($ids as $pid) {
                    self::allocatePayment($pdo, (int)$pid);
                }

                // 3) Status für ALLE Rechnungen des Kunden sicher setzen
                $inv = $pdo->prepare("SELECT id FROM invoices WHERE customer_id = :cid");
                $inv->execute([':cid' => $cid]);
                foreach ($inv->fetchAll(PDO::FETCH_COLUMN) as $iid) {
                    self::recalcInvoiceStatus($pdo, (int)$iid);
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
