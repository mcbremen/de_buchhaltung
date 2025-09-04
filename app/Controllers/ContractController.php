<?php
// app/Controllers/ContractController.php
require_once __DIR__ . '/../Helpers/Database.php';
require_once __DIR__ . '/../Helpers/Files.php';
require_once __DIR__ . '/../Models/ContractFile.php';
require_once __DIR__ . '/../Helpers/Receivables.php';
require_once __DIR__ . '/../Helpers/Format.php';

class ContractController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /* ===================== Liste (mit Suche) ===================== */
    public function index() {
        $q = trim($_GET['q'] ?? '');

        $sql = "
            SELECT
                c.id,
                cu.last_name,
                cu.first_name,
                t.name        AS tariff_name,
                t.description AS tariff_description,
                c.start_date,
                c.end_date,
                c.notices,
                c.billing_period_months
            FROM contracts c
            JOIN customers cu ON c.customer_id = cu.id
            JOIN tariffs   t  ON c.tariff_id   = t.id
            /**WHERE**/
            ORDER BY cu.last_name, cu.first_name, c.id
        ";

        $params = [];
        if ($q !== '') {
            $where = "WHERE (
                cu.last_name LIKE :q1
                OR cu.first_name LIKE :q2
                OR CONCAT(cu.last_name,' ',cu.first_name) LIKE :q3
                OR t.name LIKE :q4
                OR t.description LIKE :q5
                OR c.notices LIKE :q6
                OR c.id = :qid
                OR CAST(c.billing_period_months AS CHAR) LIKE :q7
            )";
            $sql = str_replace('/**WHERE**/', $where, $sql);

            $like = '%'.$q.'%';
            $params = [
                ':q1'  => $like,
                ':q2'  => $like,
                ':q3'  => $like,
                ':q4'  => $like,
                ':q5'  => $like,
                ':q6'  => $like,
                ':qid' => (ctype_digit($q) ? (int)$q : -1),
                ':q7'  => $like,
            ];
        } else {
            $sql = str_replace('/**WHERE**/', '', $sql);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $contracts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        include __DIR__ . '/../Views/contract/index.php';
    }

    public function search() { $this->index(); }

    /* ===================== Create ===================== */
    public function create() {
        $customers = $this->db->query("
            SELECT id, last_name, first_name 
            FROM customers 
            ORDER BY last_name, first_name
        ")->fetchAll(PDO::FETCH_ASSOC);

        $tariffs = $this->db->query("
            SELECT id, name, description, monthly_fee 
            FROM tariffs 
            ORDER BY name
        ")->fetchAll(PDO::FETCH_ASSOC);

        include __DIR__ . '/../Views/contract/create.php';
    }

    public function store() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ?route=contracts&action=create"); exit;
        }

        $customerId = (int)($_POST['customer_id'] ?? 0);
        $tariffId   = (int)($_POST['tariff_id'] ?? 0);
        $paymentMethodId = (int)($_POST['payment_method_id'] ?? 0) ?: null;

        $startDate  = trim($_POST['start_date'] ?? '');
        $endDateRaw = trim($_POST['end_date'] ?? '');
        $notices    = $_POST['notices'] ?? ($_POST['notice'] ?? '');

        $billing    = (int)($_POST['billing_period_months'] ?? 1);
        if (!in_array($billing, [1,3,6,12], true)) $billing = 1;

        $discountPct = isset($_POST['custom_discount_pct']) ? (float)str_replace(',', '.', $_POST['custom_discount_pct']) : 0.0;
        if ($discountPct < 0)   $discountPct = 0.0;
        if ($discountPct > 100) $discountPct = 100.0;
        $discountReason = trim($_POST['discount_reason'] ?? '');

        if (!$startDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $error = 'Bitte ein gültiges Startdatum wählen.'; $this->createWithError($error); return;
        }
        $day = (int)substr($startDate, 8, 2);
        if (!in_array($day, [1,15], true)) {
            $error = 'Der Vertragsbeginn muss am 1. oder 15. eines Monats liegen.'; $this->createWithError($error); return;
        }

        $endDate = $endDateRaw !== '' ? $endDateRaw : null;
        $prorateFirst = ($day === 15) ? 1 : 0;

        $stmt = $this->db->prepare("
            INSERT INTO contracts
              (customer_id, tariff_id, payment_method_id, start_date, end_date, notices,
               billing_period_months, custom_discount_pct, discount_reason,
               prorate_first_period, next_invoice_date)
            VALUES
              (:customer_id, :tariff_id, :payment_method_id, :start_date, :end_date, :notices,
               :billing_period_months, :custom_discount_pct, :discount_reason,
               :prorate_first_period, :next_invoice_date)
        ");

        $stmt->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->bindValue(':tariff_id',   $tariffId,   PDO::PARAM_INT);
        if ($paymentMethodId === null) $stmt->bindValue(':payment_method_id', null, PDO::PARAM_NULL);
        else                            $stmt->bindValue(':payment_method_id', $paymentMethodId, PDO::PARAM_INT);
        $stmt->bindValue(':start_date',  $startDate,  PDO::PARAM_STR);
        if ($endDate === null) $stmt->bindValue(':end_date', null, PDO::PARAM_NULL);
        else                   $stmt->bindValue(':end_date', $endDate, PDO::PARAM_STR);
        $stmt->bindValue(':notices', $notices, PDO::PARAM_STR);
        $stmt->bindValue(':billing_period_months', $billing, PDO::PARAM_INT);
        $stmt->bindValue(':custom_discount_pct',   $discountPct);
        $stmt->bindValue(':discount_reason', $discountReason !== '' ? $discountReason : null, $discountReason !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':prorate_first_period', $prorateFirst, PDO::PARAM_INT);
        $stmt->bindValue(':next_invoice_date',    $startDate, PDO::PARAM_STR);

        if ($stmt->execute()) {
            $newId = (int)$this->db->lastInsertId();
            header("Location: ?route=contracts&action=edit&id=".$newId); exit;
        } else {
            $error = 'Fehler beim Speichern: '.implode(' | ', $stmt->errorInfo());
            $this->createWithError($error); return;
        }
    }

    private function createWithError(string $error) {
        $customers = $this->db->query("SELECT id, last_name, first_name FROM customers ORDER BY last_name, first_name")->fetchAll(PDO::FETCH_ASSOC);
        $tariffs   = $this->db->query("SELECT id, name, description, monthly_fee FROM tariffs ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
        include __DIR__ . '/../Views/contract/create.php';
    }

    /* ===================== Edit/Update ===================== */
    public function edit($id) {
        $stmt = $this->db->prepare("SELECT * FROM contracts WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $contract = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$contract) { die("Fehler: Vertrag nicht gefunden."); }

        $st2 = $this->db->prepare("SELECT MAX(invoice_date) AS last_invoice_date FROM invoices WHERE contract_id = :cid");
        $st2->execute([':cid' => (int)$id]);
        $lastInvoiceDateRow = $st2->fetch(PDO::FETCH_ASSOC);
        $lastInvoiceDate    = $lastInvoiceDateRow['last_invoice_date'] ?? null;

        $customers = $this->db->query("SELECT id, last_name, first_name FROM customers ORDER BY last_name, first_name")->fetchAll(PDO::FETCH_ASSOC);
        $tariffs   = $this->db->query("SELECT id, name, monthly_fee FROM tariffs ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

        $filesModel = new ContractFile($this->db);
        $files = $filesModel->listByContract((int)$id);

        include __DIR__ . '/../Views/contract/edit.php';
    }

    public function update($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $stmt = $this->db->prepare("
                UPDATE contracts 
                SET customer_id = :customer_id, 
                    tariff_id   = :tariff_id,
                    payment_method_id = :payment_method_id,
                    start_date  = :start_date, 
                    end_date    = :end_date, 
                    notices     = :notices  
                WHERE id = :id
            ");

            $endDate = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
            $paymentMethodId = (int)($_POST['payment_method_id'] ?? 0) ?: null;

            $stmt->bindValue(':customer_id', $_POST['customer_id'], PDO::PARAM_INT);
            $stmt->bindValue(':tariff_id',   $_POST['tariff_id'],   PDO::PARAM_INT);
            if ($paymentMethodId === null) $stmt->bindValue(':payment_method_id', null, PDO::PARAM_NULL);
            else                            $stmt->bindValue(':payment_method_id', $paymentMethodId, PDO::PARAM_INT);
            $stmt->bindValue(':start_date',  $_POST['start_date'],  PDO::PARAM_STR);
            if ($endDate === null) $stmt->bindValue(':end_date', null, PDO::PARAM_NULL);
            else                   $stmt->bindValue(':end_date', $endDate, PDO::PARAM_STR);
            $stmt->bindValue(':notices', $_POST['notices'] ?? ($_POST['notice'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
        }
        header("Location: ?route=contracts&action=edit&id=".$id); exit;
    }

    /* ===================== Delete ===================== */
    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM contracts WHERE id = :id");
        $stmt->execute([':id' => $id]);
        header("Location: ?route=contracts"); exit;
    }

    /* ===================== Dateien ===================== */
    public function file_upload($contractId) {
        $filesModel = new ContractFile($this->db);
        try {
            if (!isset($_FILES['files'])) { header("Location: ?route=contracts&action=edit&id=".$contractId."&upload=none"); exit; }
            $f = $_FILES['files'];
            $count = is_array($f['name']) ? count($f['name']) : 1;

            for ($i=0; $i<$count; $i++) {
                $file = [
                    'name'     => is_array($f['name']) ? $f['name'][$i] : $f['name'],
                    'type'     => is_array($f['type']) ? $f['type'][$i] : $f['type'],
                    'tmp_name' => is_array($f['tmp_name']) ? $f['tmp_name'][$i] : $f['tmp_name'],
                    'error'    => is_array($f['error']) ? $f['error'][$i] : $f['error'],
                    'size'     => is_array($f['size']) ? $f['size'][$i] : $f['size'],
                ];
                $stored = Files::storeUploaded((int)$contractId, $file);
                $filesModel->create(
                    (int)$contractId,
                    $stored['stored_name'],
                    $stored['original_name'],
                    $stored['mime'],
                    (int)$stored['size'],
                    $stored['checksum'],
                    isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null
                );
            }
            header("Location: ?route=contracts&action=edit&id=".$contractId."&upload=ok"); exit;
        } catch (Throwable $e) {
            header("Location: ?route=contracts&action=edit&id=".$contractId."&upload=err&msg=".urlencode($e->getMessage())); exit;
        }
    }

    public function file($fileId) {
        $filesModel = new ContractFile($this->db);
        $f = $filesModel->find((int)$fileId);
        if (!$f) { http_response_code(404); exit('Not found'); }
        $abs = Files::absolutePath((int)$f['contract_id'], $f['stored_name']);
        if (!is_file($abs)) { http_response_code(404); exit('File missing'); }

        $isInline = (strpos($f['mime_type'], 'image/') === 0) || ($f['mime_type'] === 'application/pdf');

        if (function_exists('ob_get_level')) { while (ob_get_level() > 0) { ob_end_clean(); } }
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');

        header('Content-Type: '.$f['mime_type']);
        header('Content-Length: '.filesize($abs));
        header('Content-Disposition: '.($isInline ? 'inline' : 'attachment').'; filename="'.basename($f['original_name']).'"');
        header('Content-Transfer-Encoding: binary');
        header('Accept-Ranges: none');

        $fp = fopen($abs, 'rb'); fpassthru($fp); fclose($fp); exit;
    }

    public function file_delete($fileId) {
        $filesModel = new ContractFile($this->db);
        $f = $filesModel->find((int)$fileId);
        if ($f) {
            Files::deleteFile((int)$f['contract_id'], $f['stored_name']);
            $filesModel->delete((int)$fileId);
            header('Location: ?route=contracts&action=edit&id='.$f['contract_id'].'&del=ok'); exit;
        }
        header('Location: ?route=contracts'); exit;
    }

    /* ===================== Utils (Monats-Helfer) ===================== */
    private function ymFirst(string $ym): string { return $ym . '-01'; }
    private function ymLast(string $ym): string {
        $dt = \DateTime::createFromFormat('Y-m-d', $ym . '-01') ?: new \DateTime('first day of this month');
        $dt->modify('last day of this month');
        return $dt->format('Y-m-d');
    }
    private function ymAdd(string $ym, int $n): string {
        $dt = \DateTime::createFromFormat('Y-m', $ym) ?: new \DateTime();
        $dt->modify(($n>=0?'+':'') . $n . ' months');
        return $dt->format('Y-m');
    }
    private function ymDiffInclusive(string $fromYm, string $toYm): int {
        $a = \DateTime::createFromFormat('Y-m', $fromYm);
        $b = \DateTime::createFromFormat('Y-m', $toYm);
        $diff = ((int)$b->format('Y') - (int)$a->format('Y'))*12 + ((int)$b->format('m') - (int)$a->format('m'));
        return $diff + 1;
    }
    private function nextCyclicStart(string $contractStart, string $lastEnd, int $cycle): string {
        $start = new \DateTime($contractStart);
        $next  = clone $start;
        $endDt = new \DateTime($lastEnd);
        while ($next <= $endDt) $next->modify('+' . $cycle . ' months');
        return $next->format('Y-m-d');
    }

    /* ===================== Rechnungen / Backfill ===================== */

    public function invoices(int $id) {
        if (!$id) { http_response_code(400); exit('Contract ID missing'); }

        $stmt = $this->db->prepare("
            SELECT c.*, cu.first_name, cu.last_name, cu.id AS customer_id,
                   t.name AS tariff_name, t.monthly_fee
            FROM contracts c
            JOIN customers cu ON cu.id = c.customer_id
            JOIN tariffs   t  ON t.id  = c.tariff_id
            WHERE c.id = :id
        ");
        $stmt->execute([':id'=>$id]);
        $contract = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$contract) { http_response_code(404); exit('Vertrag nicht gefunden'); }

        $inv = $this->db->prepare("
            SELECT id, invoice_date, due_date, amount, status, kind, origin,
                   description, invoice_month, period_start, period_end
            FROM invoices
            WHERE contract_id = :cid
            ORDER BY invoice_date ASC, id ASC
        ");
        $inv->execute([':cid' => $id]);
        $invoices = $inv->fetchAll(\PDO::FETCH_ASSOC);

        $startYm = (new \DateTime($contract['start_date']))->format('Y-m');
        $toYm = (new \DateTime('first day of this month'))->format('Y-m');
        if (!empty($contract['end_date'])) {
            $endYm = (new \DateTime($contract['end_date']))->format('Y-m');
            if ($endYm < $toYm) $toYm = $endYm;
        }

        include __DIR__ . '/../Views/contract/invoices.php';
    }

    public function backfill($id) {
        $cid = (int)$id;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: ?route=contracts&action=invoices&id=".$cid); exit;
        }

        // Vertrag + Tarif + Zahlungsweg (Snapshot-Quelle)
        $st = $this->db->prepare("
            SELECT c.*,
                   t.monthly_fee, t.name AS tariff_name,
                   c.payment_method_id,
                   pm.label           AS pm_label,
                   pm.type            AS pm_type,
                   pm.account_holder  AS pm_account_holder,
                   pm.bank_name       AS pm_bank_name,
                   pm.iban            AS pm_iban,
                   pm.bic             AS pm_bic,
                   pm.paypal_email    AS pm_paypal_email,
                   pm.note_on_invoice AS pm_note_on_invoice
            FROM contracts c
            JOIN tariffs t           ON t.id = c.tariff_id
            LEFT JOIN payment_methods pm ON pm.id = c.payment_method_id
            WHERE c.id = ?
        ");
        $st->execute([$cid]);
        $contract = $st->fetch(PDO::FETCH_ASSOC);
        if (!$contract) { http_response_code(404); exit('Vertrag nicht gefunden'); }

        $from = $_POST['from_ym'] ?? '';
        $to   = $_POST['to_ym']   ?? '';
        $mode = $_POST['mode']    ?? 'monthly'; // 'monthly' | 'interval'

        // ✅ Validierung
        if (!preg_match('/^\d{4}-\d{2}$/', $from)) {
            header("Location: ?route=contracts&action=invoices&id=".$cid."&err=Ungültiger+Monatsbereich"); exit;
        }
        if ($mode !== 'interval' && !preg_match('/^\d{4}-\d{2}$/', $to)) {
            header("Location: ?route=contracts&action=invoices&id=".$cid."&err=Ungültiger+Monatsbereich"); exit;
        }

        // Zeitraum trimmen
        $fromYm  = $from;
        $toYm    = ($mode === 'interval') ? $from : $to;
        $startYm = substr($contract['start_date'], 0, 7);
        if ($fromYm < $startYm) $fromYm = $startYm;
        if (!empty($contract['end_date']) && $mode !== 'interval') {
            $endYm = substr($contract['end_date'], 0, 7);
            if ($toYm > $endYm) $toYm = $endYm;
        }
        if ($mode !== 'interval' && $fromYm > $toYm) {
            header("Location: ?route=contracts&action=invoices&id=".$cid."&err=Zeitraum+leer"); exit;
        }

        // Duplikat-Checks & Insert-Stmt
        $existsPeriod = $this->db->prepare("SELECT COUNT(*) FROM invoices WHERE contract_id = ? AND period_start = ? AND period_end = ?");
        $existsMonth  = $this->db->prepare("SELECT COUNT(*) FROM invoices WHERE contract_id = ? AND invoice_month = ?");

        // Steuerhinweis
        $TAX_NOTE = 'Gemäß § 19 UStG enthält der Rechnungsbetrag keine Umsatzsteuer.';

        // Insert mit Zahlungsweg-Snapshot + tax_note
        $ins = $this->db->prepare("
            INSERT INTO invoices
            (contract_id, customer_id, kind, description,
             period_start, period_end, invoice_date, due_date, amount,
             base_net, discount_pct, discount_net, net_after_discount,
             vat_rate, vat_net, total_gross, status, origin,
             payment_method_id,
             pm_label, pm_type, pm_account_holder, pm_bank_name, pm_iban, pm_bic,
             pm_paypal_email, pm_note_on_invoice,
             tax_note)
            VALUES
            (:contract_id, :customer_id, 'contract', :description,
             :period_start, :period_end, :invoice_date, :due_date, :amount,
             :base_net, :discount_pct, :discount_net, :net_after_discount,
             0.00, 0.00, :total_gross, 'open', :origin,
             :payment_method_id,
             :pm_label, :pm_type, :pm_account_holder, :pm_bank_name, :pm_iban, :pm_bic,
             :pm_paypal_email, :pm_note_on_invoice,
             :tax_note)
        ");

        $created = 0; $appliedProrata = false; $maxPeriodEnd = null;
        $disc  = max(0.0, min(100.0, (float)($contract['custom_discount_pct'] ?? 0)));
        $cycle = in_array((int)($contract['billing_period_months'] ?? 1), [1,3,6,12], true)
                ? (int)$contract['billing_period_months'] : 1;
        $startDay = (int)substr($contract['start_date'], 8, 2);

        $ym = $fromYm;

        if ($mode === 'interval') {
            // ---- EIN Intervallblock ab fromYm
            if ($ym < $startYm) $ym = $startYm;

            $diffFromStart = $this->ymDiffInclusive($startYm, $ym) - 1; // 0-based
            $offsetInCycle = $diffFromStart % $cycle;
            $chunkLen      = $cycle - $offsetInCycle;

            if (!empty($contract['end_date'])) {
                $endLimitYm = substr($contract['end_date'], 0, 7);
                $monthsLeft = $this->ymDiffInclusive($ym, $endLimitYm);
                if ($monthsLeft < $chunkLen) $chunkLen = $monthsLeft;
                if ($chunkLen <= 0) { header("Location: ?route=contracts&action=invoices&id=".$cid."&created=0"); exit; }
            }

            $pStart = $this->ymFirst($ym);
            $pEnd   = $this->ymLast($this->ymAdd($ym, $chunkLen - 1));

            $factor = 1.0;
            if ($ym === $startYm && $startDay === 15 && (int)$contract['prorate_first_period'] === 1) {
                $factor = 0.5; $appliedProrata = true;
            }

            $units   = $chunkLen - ($factor < 1 ? 0.5 : 0.0);
            $base    = (float)$contract['monthly_fee'] * $units;
            $discAmt = round($base * ($disc/100), 2);
            $amount  = round($base - $discAmt, 2);

            $existsPeriod->execute([$cid, $pStart, $pEnd]);
            if ((int)$existsPeriod->fetchColumn() === 0) {
                $invoiceDate = $pStart;
                $dueDate     = date('Y-m-d', strtotime($invoiceDate.' +14 days'));
                $desc = sprintf('Vertrag Nr. %d; Tarif %s; %s – %s%s%s',
                    $cid, (string)$contract['tariff_name'],
                    date('Y-m-d', strtotime($pStart)), date('Y-m-d', strtotime($pEnd)),
                    ($factor < 1 ? ' (Pro Rata 50%)' : ''),
                    ($disc > 0 ? sprintf('; Rabatt %.2f%%', $disc) : '')
                );
                if (!empty($contract['discount_reason'])) $desc .= ' – '.(string)$contract['discount_reason'];

                $ins->execute([
                    ':contract_id'        => $cid,
                    ':customer_id'        => (int)$contract['customer_id'],
                    ':description'        => $desc,
                    ':period_start'       => $pStart,
                    ':period_end'         => $pEnd,
                    ':invoice_date'       => $invoiceDate,
                    ':due_date'           => $dueDate,
                    ':amount'             => $amount,
                    ':base_net'           => round($base, 2),
                    ':discount_pct'       => $disc,
                    ':discount_net'       => $discAmt,
                    ':net_after_discount' => $amount,
                    ':total_gross'        => $amount,
                    ':origin'             => 'backfill-int',
                    // Snapshot Zahlungsweg
                    ':payment_method_id'  => $contract['payment_method_id'] ?? null,
                    ':pm_label'           => $contract['pm_label'] ?? null,
                    ':pm_type'            => $contract['pm_type'] ?? null,
                    ':pm_account_holder'  => $contract['pm_account_holder'] ?? null,
                    ':pm_bank_name'       => $contract['pm_bank_name'] ?? null,
                    ':pm_iban'            => $contract['pm_iban'] ?? null,
                    ':pm_bic'             => $contract['pm_bic'] ?? null,
                    ':pm_paypal_email'    => $contract['pm_paypal_email'] ?? null,
                    ':pm_note_on_invoice' => $contract['pm_note_on_invoice'] ?? null,
                    ':tax_note'           => $TAX_NOTE,
                ]);
                $created++; $maxPeriodEnd = $pEnd;
            }

        } else {
            // ---- MONATSWEISE von fromYm..toYm
            while (true) {
                $pStart = $this->ymFirst($ym);
                $pEnd   = $this->ymLast($ym);

                $factor = 1.0;
                if ($ym === $startYm && $startDay === 15 && (int)$contract['prorate_first_period'] === 1) {
                    $factor = 0.5; $appliedProrata = true;
                }

                $base   = (float)$contract['monthly_fee'] * $factor;
                $discAmt= round($base * ($disc/100), 2);
                $amount = round($base - $discAmt, 2);

                $existsPeriod->execute([$cid, $pStart, $pEnd]);
                $dup = (int)$existsPeriod->fetchColumn();
                if ($dup === 0) { $existsMonth->execute([$cid, $pStart]); $dup = (int)$existsMonth->fetchColumn(); }

                if ($dup === 0) {
                    $invoiceDate = $pStart;
                    $dueDate     = date('Y-m-d', strtotime($invoiceDate.' +14 days'));
                    $desc = sprintf('Vertrag Nr. %d; Tarif %s; %s%s%s',
                        $cid, (string)$contract['tariff_name'], $ym,
                        ($factor < 1 ? ' (Pro Rata 50%)' : ''),
                        ($disc > 0 ? sprintf('; Rabatt %.2f%%', $disc) : '')
                    );
                    if (!empty($contract['discount_reason'])) $desc .= ' – '.(string)$contract['discount_reason'];

                    $ins->execute([
                        ':contract_id'        => $cid,
                        ':customer_id'        => (int)$contract['customer_id'],
                        ':description'        => $desc,
                        ':period_start'       => $pStart,
                        ':period_end'         => $pEnd,
                        ':invoice_date'       => $invoiceDate,
                        ':due_date'           => $dueDate,
                        ':amount'             => $amount,
                        ':base_net'           => round($base, 2),
                        ':discount_pct'       => $disc,
                        ':discount_net'       => $discAmt,
                        ':net_after_discount' => $amount,
                        ':total_gross'        => $amount,
                        ':origin'             => 'backfill',
                        // Snapshot Zahlungsweg
                        ':payment_method_id'  => $contract['payment_method_id'] ?? null,
                        ':pm_label'           => $contract['pm_label'] ?? null,
                        ':pm_type'            => $contract['pm_type'] ?? null,
                        ':pm_account_holder'  => $contract['pm_account_holder'] ?? null,
                        ':pm_bank_name'       => $contract['pm_bank_name'] ?? null,
                        ':pm_iban'            => $contract['pm_iban'] ?? null,
                        ':pm_bic'             => $contract['pm_bic'] ?? null,
                        ':pm_paypal_email'    => $contract['pm_paypal_email'] ?? null,
                        ':pm_note_on_invoice' => $contract['pm_note_on_invoice'] ?? null,
                        ':tax_note'           => $TAX_NOTE,
                    ]);
                    $created++; $maxPeriodEnd = max($maxPeriodEnd ?? $pEnd, $pEnd);
                }

                if ($ym === $toYm) break;
                $ym = $this->ymAdd($ym, 1);
            }
        }

        if ($created > 0 && $maxPeriodEnd) {
            $nextStart = $this->nextCyclicStart($contract['start_date'], $maxPeriodEnd, $cycle);
            $updSql = "
                UPDATE contracts
                SET last_invoiced_to = GREATEST(COALESCE(last_invoiced_to, '0001-01-01'), :last_end),
                    next_invoice_date = :next_start" . ($appliedProrata ? ", prorate_first_period = 0" : "") . "
                WHERE id = :cid
            ";
            $upd = $this->db->prepare($updSql);
            $upd->execute([
                ':last_end'   => $maxPeriodEnd,
                ':next_start' => $nextStart,
                ':cid'        => $cid,
            ]);
        }

        header("Location: ?route=contracts&action=invoices&id=".$cid."&created=".$created);
        exit;
    }

}
