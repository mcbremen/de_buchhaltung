<?php
// app/Views/invoices/manual_create.php
if (!isset($_SESSION['user'])) {
    header("Location: ?route=login");
    exit;
}

$cid = (int)($customer['id'] ?? ($_GET['customer_id'] ?? 0));
$customerName = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
?>
<div class="container mt-4">
    <h2>Einmalrechnung erfassen</h2>
    <p class="text-muted">Kunde: <strong><?= htmlspecialchars($customerName) ?></strong></p>

    <?php if (!empty($_GET['err'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_GET['err']) ?></div>
    <?php endif; ?>

    <form method="post" action="?route=invoices&action=store_manual" class="card p-3">
        <input type="hidden" name="customer_id" value="<?= $cid ?>">

        <div class="form-group mb-3">
            <label for="invoice_date">Rechnungsdatum</label>
            <input type="date" class="form-control" id="invoice_date" name="invoice_date"
                   required value="<?= date('Y-m-d') ?>">
        </div>

        <div class="form-group mb-3">
            <label for="amount">Betrag (EUR)</label>
            <div class="input-group">
                <input type="text" class="form-control" id="amount" name="amount"
                       placeholder="z. B. 25,00" required inputmode="decimal" autocomplete="off">
                <div class="input-group-append">
                    <span class="input-group-text">€</span>
                </div>
            </div>
            <small class="form-text text-muted">
                Komma oder Punkt möglich (25,00 oder 25.00).
            </small>
        </div>

        <div class="form-group mb-3">
            <label for="description">Beschreibung (optional)</label>
            <input type="text" class="form-control" id="description" name="description"
                   maxlength="255" placeholder="z. B. Notenheft, Aufnahmegebühr …">
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Speichern</button>
            <a href="?route=accountStatement&customer_id=<?= $cid ?>" class="btn btn-secondary">Abbrechen</a>
        </div>
    </form>
</div>
