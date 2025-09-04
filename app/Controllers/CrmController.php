<?php
// app/Controllers/CrmController.php
require_once __DIR__ . '/../Helpers/Database.php';
require_once __DIR__ . '/../Helpers/Format.php';

class CrmController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /* ===========================================================
     * GET /?route=crm[&action=...]
     *  - Standard: Kundenliste + rechter Detailbereich
     *  - action=new_customer|edit_customer -> Formular rechts
     *  - action=contract_new|contract_edit -> Vertrags-Formular rechts
     *  - action=invoice_edit|payment_edit|payment_new -> Formulare rechts
     * =========================================================== */
    public function index() {
        // ------ Filter/State (linke Liste)
        $q           = trim($_GET['q'] ?? '');
        $page        = max(1, (int)($_GET['page'] ?? 1));
        $perPage     = 25;
        $offset      = ($page - 1) * $perPage;
        $fActiveMode = $_GET['f_active_mode'] ?? 'all'; // 'all'|'with'|'without'
        if (!in_array($fActiveMode, ['all','with','without'], true)) $fActiveMode = 'all';
        $fOpen       = (int)($_GET['f_open'] ?? 0);

        // ------ Kundenliste (mit Balance, aktiven Verträgen, nächster Abrechnung)
        $whereParts = [];
        $params = [];
        if ($q !== '') {
            $whereParts[] = "(cu.last_name LIKE :q OR cu.first_name LIKE :q OR cu.email LIKE :q)";
            $params[':q'] = '%'.$q.'%';
        }
        if ($fActiveMode === 'with') {
            $whereParts[] =
                "EXISTS( SELECT 1 FROM contracts c
                         WHERE c.customer_id = cu.id
                           AND c.start_date <= CURDATE()
                           AND (c.end_date IS NULL OR c.end_date >= CURDATE()) )";
        } elseif ($fActiveMode === 'without') {
            $whereParts[] =
                "NOT EXISTS( SELECT 1 FROM contracts c
                             WHERE c.customer_id = cu.id
                               AND c.start_date <= CURDATE()
                               AND (c.end_date IS NULL OR c.end_date >= CURDATE()) )";
        }
        if ($fOpen === 1) {
            // Zahlungen - Rechnungen < 0
            $whereParts[] = "COALESCE(( SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.customer_id = cu.id ),0)
                             - COALESCE(( SELECT COALESCE(SUM(amount),0) FROM invoices i WHERE i.customer_id = cu.id ),0) < 0";
        }
        $where = $whereParts ? ('WHERE '.implode(' AND ', $whereParts)) : '';

        // Total
        $sqlCount = "SELECT COUNT(*) FROM customers cu $where";
        $stCount = $this->db->prepare($sqlCount);
        $stCount->execute($params);
        $totalCustomers = (int)$stCount->fetchColumn();

        // Daten
        $sqlList = "
            SELECT
              cu.id, cu.last_name, cu.first_name, cu.email, cu.city,
              -- aktive Verträge
              ( SELECT COUNT(*)
                FROM contracts c
                WHERE c.customer_id = cu.id
                  AND c.start_date <= CURDATE()
                  AND (c.end_date IS NULL OR c.end_date >= CURDATE())
              ) AS active_contracts,
              -- nächste Abrechnung
              ( SELECT MIN(next_invoice_date)
                FROM contracts c2
                WHERE c2.customer_id = cu.id
                  AND (c2.end_date IS NULL OR c2.end_date >= CURDATE())
              ) AS next_due,
              -- Saldo (Zahlungen - Rechnungen)
              ROUND(
                COALESCE((SELECT SUM(amount) FROM payments p WHERE p.customer_id = cu.id),0) -
                COALESCE((SELECT SUM(amount) FROM invoices i WHERE i.customer_id = cu.id),0)
              , 2) AS balance
            FROM customers cu
            $where
            ORDER BY cu.last_name, cu.first_name
            LIMIT ".(int)$perPage." OFFSET ".(int)$offset;
        $stList = $this->db->prepare($sqlList);
        $stList->execute($params);
        $customers = $stList->fetchAll(PDO::FETCH_ASSOC);

        // ------ rechter Bereich: Auswahl + Daten
        $selectedCustomer = null;
        $selectedCustomerId = (int)($_GET['customer_id'] ?? 0);
        $selectedCustomerBalance = 0.0;
        $contracts = [];
        $invoices = [];
        $payments = [];

        if ($selectedCustomerId > 0) {
            $stC = $this->db->prepare("SELECT * FROM customers WHERE id = :id");
            $stC->execute([':id'=>$selectedCustomerId]);
            $selectedCustomer = $stC->fetch(PDO::FETCH_ASSOC);

            if ($selectedCustomer) {
                // Saldo (Zahlungen - Rechnungen)
                $sumInv = (float)$this->scalar("SELECT COALESCE(SUM(amount),0) FROM invoices WHERE customer_id = ?", [$selectedCustomerId]);
                $sumPay = (float)$this->scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE customer_id = ?", [$selectedCustomerId]);
                $selectedCustomerBalance = round($sumPay - $sumInv, 2);

                // Verträge
                $stV = $this->db->prepare("
                    SELECT c.*, t.name AS tariff_name, t.monthly_fee
                    FROM contracts c
                    JOIN tariffs t ON t.id = c.tariff_id
                    WHERE c.customer_id = :cid
                    ORDER BY c.id DESC
                ");
                $stV->execute([':cid'=>$selectedCustomerId]);
                $contracts = $stV->fetchAll(PDO::FETCH_ASSOC);

                // ------ Keyset-Pagination: Invoices
                $invLimit = 10;
                $inv_before_id   = isset($_GET['inv_before_id'])   ? (int)$_GET['inv_before_id']   : 0;
                $inv_before_date = $_GET['inv_before_date'] ?? null;
                $inv_after_id    = isset($_GET['inv_after_id'])    ? (int)$_GET['inv_after_id']    : 0;
                $inv_after_date  = $_GET['inv_after_date']  ?? null;

                if ($inv_before_id && $inv_before_date) {
                    // Ältere
                    $sqlInv = "
                        SELECT id, invoice_date, due_date, amount, status, kind, origin,
                               invoice_month, period_start, period_end, customer_id, contract_id, description
                        FROM invoices
                        WHERE customer_id = :cid
                          AND (invoice_date < :dt OR (invoice_date = :dt AND id < :id))
                        ORDER BY invoice_date DESC, id DESC
                        LIMIT ".(int)$invLimit;
                    $stInv = $this->db->prepare($sqlInv);
                    $stInv->execute([':cid'=>$selectedCustomerId, ':dt'=>$inv_before_date, ':id'=>$inv_before_id]);
                } elseif ($inv_after_id && $inv_after_date) {
                    // Neuere
                    $sqlInv = "
                        SELECT id, invoice_date, due_date, amount, status, kind, origin,
                               invoice_month, period_start, period_end, customer_id, contract_id, description
                        FROM invoices
                        WHERE customer_id = :cid
                          AND (invoice_date > :dt OR (invoice_date = :dt AND id > :id))
                        ORDER BY invoice_date DESC, id DESC
                        LIMIT ".(int)$invLimit;
                    $stInv = $this->db->prepare($sqlInv);
                    $stInv->execute([':cid'=>$selectedCustomerId, ':dt'=>$inv_after_date, ':id'=>$inv_after_id]);
                } else {
                    // Jüngste
                    $sqlInv = "
                        SELECT id, invoice_date, due_date, amount, status, kind, origin,
                               invoice_month, period_start, period_end, customer_id, contract_id, description
                        FROM invoices
                        WHERE customer_id = :cid
                        ORDER BY invoice_date DESC, id DESC
                        LIMIT ".(int)$invLimit;
                    $stInv = $this->db->prepare($sqlInv);
                    $stInv->execute([':cid'=>$selectedCustomerId]);
                }
                $invoices = $stInv->fetchAll(PDO::FETCH_ASSOC);

                // Keys + hasPrev/hasNext
                $invHasPrev = $invHasNext = false; $invFirstKey = $invLastKey = null;
                if (!empty($invoices)) {
                    $first = $invoices[0];
                    $last  = $invoices[count($invoices)-1];
                    $invFirstKey = ['id'=>(int)$first['id'], 'date'=>substr((string)$first['invoice_date'],0,10)];
                    $invLastKey  = ['id'=>(int)$last['id'],  'date'=>substr((string)$last['invoice_date'],0,10)];

                    // Gibt es neuere als first?
                    $invHasPrev = (bool)$this->scalar("
                        SELECT EXISTS(
                          SELECT 1 FROM invoices
                           WHERE customer_id = ?
                             AND (invoice_date > ? OR (invoice_date = ? AND id > ?))
                        )", [$selectedCustomerId, $invFirstKey['date'], $invFirstKey['date'], $invFirstKey['id']]);

                    // Gibt es ältere als last?
                    $invHasNext = (bool)$this->scalar("
                        SELECT EXISTS(
                          SELECT 1 FROM invoices
                           WHERE customer_id = ?
                             AND (invoice_date < ? OR (invoice_date = ? AND id < ?))
                        )", [$selectedCustomerId, $invLastKey['date'], $invLastKey['date'], $invLastKey['id']]);
                }

                // ------ Keyset-Pagination: Payments
                $payLimit = 10;
                $pay_before_id   = isset($_GET['pay_before_id'])   ? (int)$_GET['pay_before_id']   : 0;
                $pay_before_date = $_GET['pay_before_date'] ?? null;
                $pay_after_id    = isset($_GET['pay_after_id'])    ? (int)$_GET['pay_after_id']    : 0;
                $pay_after_date  = $_GET['pay_after_date']  ?? null;

                if ($pay_before_id && $pay_before_date) {
                    // Ältere
                    $sqlPay = "
                        SELECT id, payment_date, amount, payment_method, customer_id
                        FROM payments
                        WHERE customer_id = :cid
                          AND (payment_date < :dt OR (payment_date = :dt AND id < :id))
                        ORDER BY payment_date DESC, id DESC
                        LIMIT ".(int)$payLimit;
                    $stPay = $this->db->prepare($sqlPay);
                    $stPay->execute([':cid'=>$selectedCustomerId, ':dt'=>$pay_before_date, ':id'=>$pay_before_id]);
                } elseif ($pay_after_id && $pay_after_date) {
                    // Neuere
                    $sqlPay = "
                        SELECT id, payment_date, amount, payment_method, customer_id
                        FROM payments
                        WHERE customer_id = :cid
                          AND (payment_date > :dt OR (payment_date = :dt AND id > :id))
                        ORDER BY payment_date DESC, id DESC
                        LIMIT ".(int)$payLimit;
                    $stPay = $this->db->prepare($sqlPay);
                    $stPay->execute([':cid'=>$selectedCustomerId, ':dt'=>$pay_after_date, ':id'=>$pay_after_id]);
                } else {
                    // Jüngste
                    $sqlPay = "
                        SELECT id, payment_date, amount, payment_method, customer_id
                        FROM payments
                        WHERE customer_id = :cid
                        ORDER BY payment_date DESC, id DESC
                        LIMIT ".(int)$payLimit;
                    $stPay = $this->db->prepare($sqlPay);
                    $stPay->execute([':cid'=>$selectedCustomerId]);
                }
                $payments = $stPay->fetchAll(PDO::FETCH_ASSOC);

                $payHasPrev = $payHasNext = false; $payFirstKey = $payLastKey = null;
                if (!empty($payments)) {
                    $first = $payments[0];
                    $last  = $payments[count($payments)-1];
                    $payFirstKey = ['id'=>(int)$first['id'], 'date'=>substr((string)$first['payment_date'],0,10)];
                    $payLastKey  = ['id'=>(int)$last['id'],  'date'=>substr((string)$last['payment_date'],0,10)];

                    $payHasPrev = (bool)$this->scalar("
                        SELECT EXISTS(
                          SELECT 1 FROM payments
                           WHERE customer_id = ?
                             AND (payment_date > ? OR (payment_date = ? AND id > ?))
                        )", [$selectedCustomerId, $payFirstKey['date'], $payFirstKey['date'], $payFirstKey['id']]);

                    $payHasNext = (bool)$this->scalar("
                        SELECT EXISTS(
                          SELECT 1 FROM payments
                           WHERE customer_id = ?
                             AND (payment_date < ? OR (payment_date = ? AND id < ?))
                        )", [$selectedCustomerId, $payLastKey['date'], $payLastKey['date'], $payLastKey['id']]);
                }

                // für View zugänglich machen
                $GLOBALS['invHasPrev'] = $invHasPrev;
                $GLOBALS['invHasNext'] = $invHasNext;
                $GLOBALS['invFirstKey'] = $invFirstKey;
                $GLOBALS['invLastKey']  = $invLastKey;

                $GLOBALS['payHasPrev'] = $payHasPrev;
                $GLOBALS['payHasNext'] = $payHasNext;
                $GLOBALS['payFirstKey'] = $payFirstKey;
                $GLOBALS['payLastKey']  = $payLastKey;
            }
        }

        // ------ Modi/Formulare rechts
        $mode = 'default';
        $formCustomer = null;
        $tariffs = [];
        $contract = null;
        $editInvoice = null;
        $editPayment = null;

        $action = $_GET['action'] ?? null;
        if ($action === 'new_customer') {
            $mode = 'new_customer';
        } elseif ($action === 'edit_customer' && $selectedCustomer) {
            $mode = 'edit_customer';
            $formCustomer = $selectedCustomer;
        } elseif ($action === 'contract_new' && $selectedCustomer) {
            $mode = 'contract_new';
            $tariffs = $this->listTariffs();
        } elseif ($action === 'contract_edit') {
            $cid = (int)($_GET['contract_id'] ?? 0);
            if ($cid > 0) {
                $st = $this->db->prepare("
                    SELECT c.*, t.name AS tariff_name, t.monthly_fee
                    FROM contracts c
                    JOIN tariffs t ON t.id = c.tariff_id
                    WHERE c.id = :id
                ");
                $st->execute([':id'=>$cid]);
                $contract = $st->fetch(PDO::FETCH_ASSOC);
                if ($contract) {
                    if ($selectedCustomerId <= 0) {
                        $selectedCustomerId = (int)$contract['customer_id'];
                        $_GET['customer_id'] = $selectedCustomerId;
                        $stC = $this->db->prepare("SELECT * FROM customers WHERE id = :id");
                        $stC->execute([':id'=>$selectedCustomerId]);
                        $selectedCustomer = $stC->fetch(PDO::FETCH_ASSOC);
                    }
                    $mode = 'contract_edit';
                    $tariffs = $this->listTariffs();
                }
            }
        } elseif ($action === 'invoice_edit') {
            $iid = (int)($_GET['invoice_id'] ?? 0);
            if ($iid > 0) {
                $st = $this->db->prepare("SELECT * FROM invoices WHERE id = :id");
                $st->execute([':id'=>$iid]);
                $editInvoice = $st->fetch(PDO::FETCH_ASSOC);
                if ($editInvoice) {
                    $mode = 'invoice_edit';
                }
            }
        } elseif ($action === 'payment_edit') {
            $pid = (int)($_GET['payment_id'] ?? 0);
            if ($pid > 0) {
                $st = $this->db->prepare("SELECT * FROM payments WHERE id = :id");
                $st->execute([':id'=>$pid]);
                $editPayment = $st->fetch(PDO::FETCH_ASSOC);
                if ($editPayment) $mode = 'payment_edit';
            }
        } elseif ($action === 'payment_new' && $selectedCustomer) {
            $editPayment = [
                'id' => null,
                'customer_id' => (int)$selectedCustomer['id'],
                'payment_date'=> date('Y-m-d'),
                'amount' => '',
                'payment_method' => '',
            ];
            $mode = 'payment_new';
        }

        // View
        include __DIR__ . '/../Views/crm/index.php';
    }

    /* ========================== Customer POST =========================== */
    public function customer_store() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ?route=crm'); exit; }
        $sql = "INSERT INTO customers
                   (first_name, last_name, street, house_number, postal_code, city, email, phone, notice)
                VALUES
                   (:first_name,:last_name,:street,:house_number,:postal_code,:city,:email,:phone,:notice)";
        $st = $this->db->prepare($sql);
        $ok = $st->execute([
            ':first_name'   => trim($_POST['first_name'] ?? ''),
            ':last_name'    => trim($_POST['last_name'] ?? ''),
            ':street'       => trim($_POST['street'] ?? ''),
            ':house_number' => trim($_POST['house_number'] ?? ''),
            ':postal_code'  => trim($_POST['postal_code'] ?? ''),
            ':city'         => trim($_POST['city'] ?? ''),
            ':email'        => trim($_POST['email'] ?? ''),
            ':phone'        => trim($_POST['phone'] ?? ''),
            ':notice'       => trim($_POST['notice'] ?? ''),
        ]);
        if (!$ok) {
            $err = implode(' | ', $st->errorInfo());
            header('Location: ?route=crm&err='.urlencode('Kunde konnte nicht angelegt werden: '.$err)); exit;
        }
        $newId = (int)$this->db->lastInsertId();
        header('Location: ?route=crm&customer_id='.$newId.'&created=1'); exit;
    }

    public function customer_update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ?route=crm'); exit; }
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header('Location: ?route=crm'); exit; }

        $sql = "UPDATE customers
                   SET first_name=:first_name, last_name=:last_name,
                       street=:street, house_number=:house_number,
                       postal_code=:postal_code, city=:city,
                       email=:email, phone=:phone, notice=:notice
                 WHERE id=:id";
        $st = $this->db->prepare($sql);
        $ok = $st->execute([
            ':first_name'   => trim($_POST['first_name'] ?? ''),
            ':last_name'    => trim($_POST['last_name'] ?? ''),
            ':street'       => trim($_POST['street'] ?? ''),
            ':house_number' => trim($_POST['house_number'] ?? ''),
            ':postal_code'  => trim($_POST['postal_code'] ?? ''),
            ':city'         => trim($_POST['city'] ?? ''),
            ':email'        => trim($_POST['email'] ?? ''),
            ':phone'        => trim($_POST['phone'] ?? ''),
            ':notice'       => trim($_POST['notice'] ?? ''),
            ':id'           => $id,
        ]);
        if (!$ok) {
            $err = implode(' | ', $st->errorInfo());
            header('Location: ?route=crm&customer_id='.$id.'&err='.urlencode('Kundendaten nicht gespeichert: '.$err)); exit;
        }
        header('Location: ?route=crm&customer_id='.$id.'&updated=1'); exit;
    }

    /* =========================== Contract POST ========================== */
    public function contract_store() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ?route=crm'); exit; }
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $tariffId   = (int)($_POST['tariff_id'] ?? 0);
        $startDate  = trim($_POST['start_date'] ?? '');
        $endDateRaw = trim($_POST['end_date'] ?? '');
        $billing    = (int)($_POST['billing_period_months'] ?? 1);
        if (!in_array($billing, [1,3,6,12], true)) $billing = 1;

        $discountPct   = isset($_POST['custom_discount_pct'])
            ? (float)str_replace(',', '.', $_POST['custom_discount_pct']) : 0.0;
        $discountPct   = max(0.0, min(100.0, $discountPct));
        $discountReason= trim($_POST['discount_reason'] ?? '');
        $notices       = trim($_POST['notices'] ?? '');

        if (!$customerId || !$tariffId || !$startDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            header('Location: ?route=crm&customer_id='.$customerId.'&err='.urlencode('Bitte Pflichtfelder prüfen.')); exit;
        }
        $day = (int)substr($startDate, 8, 2);
        if (!in_array($day, [1,15], true)) {
            header('Location: ?route=crm&customer_id='.$customerId.'&err='.urlencode('Vertragsbeginn muss am 1. oder 15. liegen.')); exit;
        }
        $prorateFirst = ($day === 15) ? 1 : 0;
        $endDate = ($endDateRaw !== '') ? $endDateRaw : null;

        $st = $this->db->prepare("
            INSERT INTO contracts
              (customer_id, tariff_id, start_date, end_date, notices,
               billing_period_months, custom_discount_pct, discount_reason,
               prorate_first_period, next_invoice_date)
            VALUES
              (:customer_id, :tariff_id, :start_date, :end_date, :notices,
               :billing, :disc, :reason, :prorata, :next_dt)
        ");
        $ok = $st->execute([
            ':customer_id' => $customerId,
            ':tariff_id'   => $tariffId,
            ':start_date'  => $startDate,
            ':end_date'    => $endDate,
            ':notices'     => $notices,
            ':billing'     => $billing,
            ':disc'        => $discountPct,
            ':reason'      => ($discountReason !== '' ? $discountReason : null),
            ':prorata'     => $prorateFirst,
            ':next_dt'     => $startDate,
        ]);
        if (!$ok) {
            $err = implode(' | ', $st->errorInfo());
            header('Location: ?route=crm&customer_id='.$customerId.'&err='.urlencode('Vertrag konnte nicht angelegt werden: '.$err)); exit;
        }
        header('Location: ?route=crm&customer_id='.$customerId.'&created_contract=1'); exit;
    }

    public function contract_update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ?route=crm'); exit; }
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header('Location: ?route=crm'); exit; }
        $cid = (int)$this->scalar("SELECT customer_id FROM contracts WHERE id = ?", [$id]);

        $sql = "UPDATE contracts
                   SET tariff_id = :tariff_id,
                       start_date = :start_date,
                       end_date   = :end_date,
                       notices    = :notices
                 WHERE id = :id";
        $st = $this->db->prepare($sql);
        $endDate = trim($_POST['end_date'] ?? '');
        $endVal  = ($endDate === '') ? null : $endDate;

        $ok = $st->execute([
            ':tariff_id' => (int)($_POST['tariff_id'] ?? 0),
            ':start_date'=> trim($_POST['start_date'] ?? ''),
            ':end_date'  => $endVal,
            ':notices'   => trim($_POST['notices'] ?? ($_POST['notice'] ?? '')),
            ':id'        => $id,
        ]);
        if (!$ok) {
            $err = implode(' | ', $st->errorInfo());
            header('Location: ?route=crm&customer_id='.$cid.'&err='.urlencode('Vertrag nicht gespeichert: '.$err)); exit;
        }
        header('Location: ?route=crm&customer_id='.$cid.'&updated_contract=1'); exit;
    }

    public function contract_delete() {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header('Location: ?route=crm'); exit; }
        $cid = (int)$this->scalar("SELECT customer_id FROM contracts WHERE id = ?", [$id]);

        $st = $this->db->prepare("DELETE FROM contracts WHERE id = :id");
        $ok = $st->execute([':id'=>$id]);
        if (!$ok) {
            $err = implode(' | ', $st->errorInfo());
            header('Location: ?route=crm&customer_id='.$cid.'&err='.urlencode('Vertrag konnte nicht gelöscht werden: '.$err)); exit;
        }
        header('Location: ?route=crm&customer_id='.$cid.'&deleted_contract=1'); exit;
    }

    /* =========================== Invoices im CRM ======================== */
    public function invoice_update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ?route=crm'); exit; }
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header('Location: ?route=crm'); exit; }

        $st = $this->db->prepare("SELECT customer_id FROM invoices WHERE id=?");
        $st->execute([$id]);
        $customerId = (int)$st->fetchColumn();
        if ($customerId <= 0) { header('Location: ?route=crm'); exit; }

        $date   = trim($_POST['invoice_date'] ?? '');
        $desc   = trim($_POST['description'] ?? '');
        $amount = (float)str_replace(',', '.', $_POST['amount'] ?? '0');

        if ($date === '' || $amount <= 0) {
            header('Location: ?route=crm&customer_id='.$customerId.'&err='.urlencode('Bitte gültiges Rechnungsdatum und Betrag > 0 angeben.')); exit;
        }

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

        // Status/Zuordnungen neu bewerten
        require_once __DIR__ . '/../Helpers/Receivables.php';
        if (class_exists('Receivables')) {
            Receivables::recalcInvoiceStatus($this->db, $id);
            Receivables::rebuildStatuses($this->db, $customerId);
        }

        header('Location: ?route=crm&customer_id='.$customerId.'&updated_invoice=1'); exit;
    }

    public function invoice_delete() {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header('Location: ?route=crm'); exit; }

        $st = $this->db->prepare("SELECT customer_id FROM invoices WHERE id=?");
        $st->execute([$id]);
        $customerId = (int)$st->fetchColumn();
        if ($customerId <= 0) { header('Location: ?route=crm'); exit; }

        $this->db->prepare("DELETE FROM invoices WHERE id=?")->execute([$id]);

        require_once __DIR__ . '/../Helpers/Receivables.php';
        if (class_exists('Receivables')) {
            Receivables::rebuildStatuses($this->db, $customerId);
        }

        header('Location: ?route=crm&customer_id='.$customerId.'&deleted_invoice=1'); exit;
    }

    /* =========================== Payments im CRM ======================== */
    public function payment_store() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ?route=crm'); exit; }

        $cid    = (int)($_POST['customer_id'] ?? 0);
        $date   = trim($_POST['payment_date'] ?? '');
        $amount = (float)str_replace(',', '.', ($_POST['amount'] ?? '0'));
        $method = trim($_POST['payment_method'] ?? '');

        if ($cid <= 0 || $date === '' || $amount <= 0) {
            header('Location: ?route=crm&customer_id='.$cid.'&err='.urlencode('Bitte gültiges Zahlungsdatum und Betrag > 0 angeben.')); exit;
        }

        $ins = $this->db->prepare("
            INSERT INTO payments (customer_id, payment_date, amount, payment_method)
            VALUES (:cid, :pdate, :amount, :pm)
        ");
        $ok = $ins->execute([
            ':cid'   => $cid,
            ':pdate' => $date,
            ':amount'=> (string)$amount,
            ':pm'    => ($method !== '' ? $method : null),
        ]);
        if (!$ok) {
            $err = implode(' | ', $ins->errorInfo());
            header('Location: ?route=crm&customer_id='.$cid.'&err='.urlencode('Zahlung konnte nicht angelegt werden: '.$err)); exit;
        }

        require_once __DIR__ . '/../Helpers/Receivables.php';
        if (class_exists('Receivables')) {
            Receivables::rebuildStatuses($this->db, $cid);
        }

        header('Location: ?route=crm&customer_id='.$cid.'&created_payment=1'); exit;
    }

    public function payment_update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ?route=crm'); exit; }

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header('Location: ?route=crm'); exit; }

        $st = $this->db->prepare("SELECT customer_id FROM payments WHERE id=?");
        $st->execute([$id]);
        $customerId = (int)$st->fetchColumn();
        if ($customerId <= 0) { header('Location: ?route=crm'); exit; }

        $date   = trim($_POST['payment_date'] ?? '');
        $amount = (float)str_replace(',', '.', $_POST['amount'] ?? '0');
        $method = trim($_POST['payment_method'] ?? '');

        if ($date === '' || $amount <= 0) {
            header('Location: ?route=crm&customer_id='.$customerId.'&err='.urlencode('Bitte gültiges Zahlungsdatum und Betrag > 0 angeben.')); exit;
        }

        $up = $this->db->prepare("
            UPDATE payments
               SET payment_date = :pdate,
                   amount       = :amount,
                   payment_method = :pm
             WHERE id = :id
        ");
        $up->execute([
            ':pdate'  => $date,
            ':amount' => (string)$amount,
            ':pm'     => ($method !== '' ? $method : null),
            ':id'     => $id,
        ]);

        require_once __DIR__ . '/../Helpers/Receivables.php';
        if (class_exists('Receivables')) {
            Receivables::rebuildStatuses($this->db, $customerId);
        }

        header('Location: ?route=crm&customer_id='.$customerId.'&updated_payment=1'); exit;
    }

    public function payment_delete() {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { header('Location: ?route=crm'); exit; }

        $st = $this->db->prepare("SELECT customer_id FROM payments WHERE id=?");
        $st->execute([$id]);
        $customerId = (int)$st->fetchColumn();
        if ($customerId <= 0) { header('Location: ?route=crm'); exit; }

        $this->db->prepare("DELETE FROM payments WHERE id=?")->execute([$id]);

        require_once __DIR__ . '/../Helpers/Receivables.php';
        if (class_exists('Receivables')) {
            Receivables::rebuildStatuses($this->db, $customerId);
        }

        header('Location: ?route=crm&customer_id='.$customerId.'&deleted_payment=1'); exit;
    }

    /* =============================== Helpers =============================== */
    private function scalar(string $sql, array $params = []) {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchColumn();
    }

    private function listTariffs(): array {
        $st = $this->db->query("SELECT id, name, description, monthly_fee FROM tariffs ORDER BY name");
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}
