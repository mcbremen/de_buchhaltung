<?php
// app/Views/crm/_invoice_form.php
if (!isset($editInvoice) || !$editInvoice) { echo '<div class="alert alert-danger">Rechnung nicht gefunden.</div>'; return; }
$cid = isset($selectedCustomer['id']) ? (int)$selectedCustomer['id'] : (int)($editInvoice['customer_id'] ?? 0);
?>
<div class="card small">
  <div class="card-header bg-light font-weight-bold py-2">Rechnung bearbeiten #<?= (int)$editInvoice['id'] ?></div>
  <div class="card-body">
    <form method="post" action="?route=crm&action=invoice_update&id=<?= (int)$editInvoice['id'] ?>&customer_id=<?= $cid ?>">
      <div class="form-row">
        <div class="form-group col-md-4">
          <label>Rechnungsdatum</label>
          <input type="date" class="form-control form-control-sm" name="invoice_date" value="<?= htmlspecialchars(substr((string)($editInvoice['invoice_date'] ?? ''),0,10)) ?>" required>
        </div>
        <div class="form-group col-md-4">
          <label>Betrag</label>
          <input type="number" step="0.01" min="0.01" class="form-control form-control-sm" name="amount" value="<?= htmlspecialchars(number_format((float)($editInvoice['amount'] ?? 0), 2, '.', '')) ?>" required>
        </div>
        <div class="form-group col-md-4">
          <label>Status (Info)</label>
          <input class="form-control form-control-sm" value="<?= htmlspecialchars($editInvoice['status'] ?? '-') ?>" disabled>
        </div>
      </div>
      <div class="form-group">
        <label>Beschreibung</label>
        <input class="form-control form-control-sm" name="description" value="<?= htmlspecialchars($editInvoice['description'] ?? '') ?>">
      </div>
      <div class="d-flex justify-content-between">
        <a class="btn btn-outline-secondary btn-sm" href="?route=crm&customer_id=<?= $cid ?>" data-keep-scroll>Abbrechen</a>
        <button class="btn btn-success btn-sm">Änderungen speichern</button>
      </div>
    </form>
  </div>
</div>
