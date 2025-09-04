<?php
// app/Views/crm/_payment_form.php
if (!isset($editPayment) || !$editPayment) { echo '<div class="alert alert-danger">Zahlung nicht gefunden.</div>'; return; }
$cid = isset($selectedCustomer['id']) ? (int)$selectedCustomer['id'] : (int)($editPayment['customer_id'] ?? 0);
?>
<div class="card small">
  <div class="card-header bg-light font-weight-bold py-2">Zahlung bearbeiten #<?= (int)$editPayment['id'] ?></div>
  <div class="card-body">
    <form method="post" action="?route=crm&action=payment_update&id=<?= (int)$editPayment['id'] ?>&customer_id=<?= $cid ?>">
      <div class="form-row">
        <div class="form-group col-md-4">
          <label>Zahlungsdatum</label>
          <input type="date" class="form-control form-control-sm" name="payment_date" value="<?= htmlspecialchars(substr((string)($editPayment['payment_date'] ?? ''),0,10)) ?>" required>
        </div>
        <div class="form-group col-md-4">
          <label>Betrag</label>
          <input type="number" step="0.01" min="0.01" class="form-control form-control-sm" name="amount" value="<?= htmlspecialchars(number_format((float)($editPayment['amount'] ?? 0), 2, '.', '')) ?>" required>
        </div>
        <div class="form-group col-md-4">
          <label>Methode</label>
          <input class="form-control form-control-sm" name="payment_method" value="<?= htmlspecialchars($editPayment['payment_method'] ?? '') ?>">
        </div>
      </div>
      <div class="form-group">
        <label>Notiz</label>
        <input class="form-control form-control-sm" name="note" value="<?= htmlspecialchars($editPayment['note'] ?? '') ?>">
      </div>
      <div class="d-flex justify-content-between">
        <a class="btn btn-outline-secondary btn-sm" href="?route=crm&customer_id=<?= $cid ?>" data-keep-scroll>Abbrechen</a>
        <button class="btn btn-success btn-sm">Änderungen speichern</button>
      </div>
    </form>
  </div>
</div>
