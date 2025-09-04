<?php
// public/index.php 2025-09-04
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Konfiguration laden (DB, Pfade usw.)
$config = require __DIR__ . '/../config/config.php';

// Route (Default: dashboard)
$route = isset($_GET['route']) ? $_GET['route'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Buchhaltung - Tastenläufer</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=yes">
    <!-- Bootstrap 4.6.2 + Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css"
          integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <!-- Eigene Styles -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Menü umschalten">
        <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
        <?php if (isset($_SESSION['user'])): ?>
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="?route=dashboard">Buchhaltung</a></li>
                <li class="nav-item"><a class="nav-link" href="?route=crm">CRM</a></li>
                <li class="nav-item"><a class="nav-link" href="?route=customers">Kundenverwaltung</a></li>
                <li class="nav-item"><a class="nav-link" href="?route=contracts">Vertragsverwaltung</a></li>
                <li class="nav-item"><a class="nav-link" href="?route=tariffs">Tarifverwaltung</a></li>
                <li class="nav-item"><a class="nav-link" href="?route=billing">Rechnungslauf</a></li>
                <li class="nav-item"><a class="nav-link" href="?route=reports">Bericht</a></li>
            </ul>
        <?php endif; ?>
        <ul class="navbar-nav ml-auto">
            <?php if (isset($_SESSION['user'])): ?>
                <li class="nav-item"><a class="nav-link" href="?route=logout">Logout</a></li>
            <?php else: ?>
                <li class="nav-item"><a class="nav-link" href="?route=login">Login</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<div class="container-fluid">
<?php
switch ($route) {

    /* ======================== Auth ======================== */
    case 'login':
    case 'login_process':
        require_once __DIR__ . '/../app/Controllers/AuthController.php';
        (new AuthController())->loginProcess();
        break;

    case 'logout':
        require_once __DIR__ . '/../app/Controllers/AuthController.php';
        (new AuthController())->logout();
        break;

    /* ======================== Dashboard ======================== */
    case 'dashboard':
        require_once __DIR__ . '/../app/Controllers/DashboardController.php';
        (new DashboardController())->index();
        break;

    /* ======================== CRM ======================== */
    case 'crm':
        // WICHTIG: Controller einbinden
        require_once __DIR__ . '/../app/Controllers/CrmController.php';
        $crm = new CrmController();

        // Action bestimmen (GET oder POST)
        $a = $_GET['action'] ?? ($_POST['action'] ?? null);

        switch ($a) {
            /* --- Kunden --- */
            case 'customer_store':   $crm->customer_store();  break;
            case 'customer_update':  $crm->customer_update(); break;

            /* --- Verträge --- */
            case 'contract_store':   $crm->contract_store();  break;
            case 'contract_update':  $crm->contract_update(); break;
            case 'contract_delete':  $crm->contract_delete(); break;

            /* --- Rechnungen im CRM --- */
            case 'invoice_update':   $crm->invoice_update();  break;
            case 'invoice_delete':   $crm->invoice_delete();  break;

            /* --- Zahlungen im CRM --- */
            case 'payment_store':    $crm->payment_store();   break;
            case 'payment_update':   $crm->payment_update();  break;
            case 'payment_delete':   $crm->payment_delete();  break;

            /* --- Ansichts-Modi (werden alle im index gerendert) --- */
            case 'new_customer':
            case 'edit_customer':
            case 'contract_new':
            case 'contract_edit':
            case 'invoice_edit':
            case 'payment_new':
            case 'payment_edit':
            default:
                $crm->index();
                break;
        }
        break;

    /* ======================== Billing / Kontoauszug ======================== */
    case 'run_billing':
        require_once __DIR__ . '/../app/Controllers/DashboardController.php';
        (new DashboardController())->runBilling();
        break;

    case 'accountStatement':
        require_once __DIR__ . '/../app/Controllers/DashboardController.php';
        $dashboardCtrl = new DashboardController();
        $action = $_GET['action'] ?? 'index';
        switch ($action) {
            case 'pdf':            $dashboardCtrl->accountStatementPdf((int)$_GET['customer_id']); break;
            case 'add_payment':    $dashboardCtrl->addPayment($_GET['customer_id']);               break;
            case 'edit_payment':   $dashboardCtrl->editPayment($_GET['id']);                       break;
            case 'delete_payment': $dashboardCtrl->deletePayment($_GET['id']);                     break;
            default:               $dashboardCtrl->accountStatement($_GET['customer_id']);         break;
        }
        break;

    case 'accountBalance':
        require_once __DIR__ . '/../app/Controllers/DashboardController.php';
        $dashboardCtrl = new DashboardController();
        if (isset($_GET['customer_id'])) {
            $dashboardCtrl->accountBalance($_GET['customer_id']);
        } else {
            header("Location: ?route=dashboard");
        }
        break;

    /* ======================== Billing (UI) ======================== */
    case 'billing':
        require_once __DIR__ . '/../app/Controllers/BillingController.php';
        (new BillingController())->index();
        break;

    case 'run_manual_billing':
        require_once __DIR__ . '/../app/Controllers/BillingController.php';
        if (isset($_GET['year'], $_GET['month'])) {
            (new BillingController())->runManualBilling($_GET['year'], $_GET['month']);
        } else {
            header("Location: ?route=billing");
        }
        break;

    /* ======================== Tariffs ======================== */
    case 'tariffs':
        require_once __DIR__ . '/../app/Controllers/TariffController.php';
        $tariffController = new TariffController();
        $action = $_GET['action'] ?? 'index';
        switch ($action) {
            case 'create': include __DIR__ . '/../app/Views/tariff/create.php'; break;
            case 'store':  $tariffController->store();  break;
            case 'edit':   $tariffController->edit($_GET['id']);   break;
            case 'update': $tariffController->update($_GET['id']); break;
            case 'delete': $tariffController->delete($_GET['id']); break;
            default:       $tariffController->index();  break;
        }
        break;

    /* ======================== Customers ======================== */
    case 'customers':
        require_once __DIR__ . '/../app/Controllers/CustomerController.php';
        $customerCtrl = new CustomerController();
        $action = $_GET['action'] ?? 'index';
        switch ($action) {
            case 'create': $customerCtrl->create();                 break;
            case 'store':  $customerCtrl->store();                  break;
            case 'edit':   $customerCtrl->edit($_GET['id']);        break;
            case 'update': $customerCtrl->update($_GET['id']);      break;
            case 'delete': $customerCtrl->delete($_GET['id']);      break;
            default:       $customerCtrl->index();                  break;
        }
        break;

    /* ======================== Contracts – File Endpoints ======================== */
    case 'contracts.upload':
        require_once __DIR__ . '/../app/Controllers/ContractController.php';
        (new ContractController())->file_upload((int)($_GET['id'] ?? 0));
        break;

    case 'contracts.file':
        require_once __DIR__ . '/../app/Controllers/ContractController.php';
        (new ContractController())->file((int)($_GET['id'] ?? 0));
        break;

    case 'contracts.file.delete':
        require_once __DIR__ . '/../app/Controllers/ContractController.php';
        (new ContractController())->file_delete((int)($_GET['id'] ?? 0));
        break;

    /* ======================== Contracts – Haupt-Router ======================== */
    case 'contracts':
        require_once __DIR__ . '/../app/Controllers/ContractController.php';
        $contractCtrl = new ContractController();
        $action = $_GET['action'] ?? 'index';
        switch ($action) {
            case 'create':      $contractCtrl->create();               break;
            case 'store':       $contractCtrl->store();                break;
            case 'edit':        $contractCtrl->edit($_GET['id']);      break;
            case 'update':      $contractCtrl->update($_GET['id']);    break;
            case 'delete':      $contractCtrl->delete($_GET['id']);    break;
            case 'search':      $contractCtrl->search();               break;

            case 'file_upload': $contractCtrl->file_upload((int)($_GET['id'] ?? 0)); break;
            case 'file':        $contractCtrl->file((int)($_GET['id'] ?? 0));        break;
            case 'file_delete': $contractCtrl->file_delete((int)($_GET['id'] ?? 0)); break;

            case 'invoices':    $contractCtrl->invoices((int)($_GET['id'] ?? 0));    break;
            case 'backfill':    $contractCtrl->backfill((int)($_GET['id'] ?? 0));    break;

            default:            $contractCtrl->index();                break;
        }
        break;

    /* ======================== Payments ======================== */
    case 'payments':
        require_once __DIR__ . '/../app/Controllers/PaymentController.php';
        $paymentCtrl = new PaymentController();
        $action = $_GET['action'] ?? 'index';
        switch ($action) {
            case 'add':    $paymentCtrl->add($_POST['customer_id'] ?? null); break;
            case 'store':  $paymentCtrl->store();                             break;
            case 'edit':   $paymentCtrl->edit($_GET['id']);                   break;
            case 'update': $paymentCtrl->update($_GET['id']);                 break;
            case 'delete':
                $id = $_POST['id'] ?? $_GET['id'] ?? null;
                $paymentCtrl->delete($id);
                break;
            default:
                $paymentCtrl->index();
                break;
        }
        break;

    /* ======================== Reports ======================== */
    case 'reports.receivables':
        require_once __DIR__ . '/../app/Controllers/ReportsController.php';
        (new ReportsController())->receivables();
        break;

    case 'reports':
        require_once __DIR__ . '/../app/Controllers/ReportsController.php';
        $action = $_GET['action'] ?? 'receivables';
        switch ($action) {
            case 'receivables':
            default:
                (new ReportsController())->receivables();
                break;
        }
        break;

    /* ======================== Receivables (Rebuild) ======================== */
    case 'receivables.rebuild':
        require_once __DIR__ . '/../app/Controllers/DashboardController.php';
        $cid = (int)($_POST['customer_id'] ?? $_GET['customer_id'] ?? 0);
        (new DashboardController())->rebuildReceivables($cid);
        break;

    /* ======================== Invoices ======================== */
    case 'invoices':
        require_once __DIR__ . '/../app/Controllers/InvoiceController.php';
        $inv = new InvoiceController();
        $action = $_GET['action'] ?? 'index';
        switch ($action) {
            case 'create_manual': $inv->create_manual($_GET['customer_id'] ?? 0); break;
            case 'store_manual':  $inv->store_manual();                           break;
            case 'edit':          $inv->edit($_GET['id'] ?? 0);                   break;
            case 'update':        $inv->update($_GET['id'] ?? 0);                 break;
            case 'delete':        $inv->delete($_GET['id'] ?? 0);                 break;
            case 'show':          $inv->show((int)($_GET['id'] ?? 0));            break; // HTML Vorschau
            case 'pdf':           $inv->pdf((int)($_GET['id'] ?? 0));             break; // PDF via Dompdf
            default:              header('Location: ?route=dashboard');           break;
        }
        break;

    /* ======================== Default ======================== */
    default:
        require_once __DIR__ . '/../app/Controllers/DashboardController.php';
        (new DashboardController())->index();
        break;
}
?>
</div>

<!-- JS (lokal/CDN) -->
<script src="js/jquery-3.5.1.slim.min.js"></script>
<script src="js/popper.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/script.js"></script>

<?php ob_end_flush(); ?>
</body>
</html>
