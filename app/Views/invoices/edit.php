<?php
// app/Views/invoices/edit.php
if (!isset($_SESSION['user'])) { header("Location: ?route=login"); exit; }

$cid   = (int)$invoice['customer_id'];
$cname = trim(($invoice['first_name'] ?? '').' '.($invoice['last_name'] ?? ''));
?>
<div class="container mt-4">
  <h2>Rechnung bearbeiten</h2>
  <p class="text-muted mb-3">
    Kunde: <strong><?= htmlspecialchars($cname) ?></strong>
    <?php if (!empty($invoice['kind'])): ?>
      <span class="badge bg-<?= $invoice['kind']==='manual' ? 'info text-dark' : 'secondary' ?>">
        <?= $invoice['kind']==='manual' ? 'Einmal' : 'Vertrag' ?>
      </span>
    <?php endif; ?>
    <?php if (!empty($invoice['contract_id'])): ?>
      · Vertrag #<?= (int)$invoice['contract_id'] ?>
    <?php endif; ?>
  </p>

  <form method="post" action="?route=invoices&action=update&id=<?= (int)$invoice['id'] ?>" class="card p-3">
    <div class="form-group mb-3">
      <label>Rechnungsdatum</label>
      <input type="date" name="invoice_date" class="form-control" required
             value="<?= htmlspecialchars(substr($invoice['invoice_date'],0,10)) ?>">
    </div>

    <div class="form-group mb-3">
      <label>Betrag (EUR)</label>
      <div class="input-group">
        <input type="text" name="amount" class="form-control" required
               value="<?= htmlspecialchars(number_format((float)$invoice['amount'], 2, ',', '')) ?>">
        <div class="input-group-append"><span class="input-group-text">€</span></div>
      </div>
    </div>

    <div class="form-group mb-3">
      <label>Beschreibung (optional)</label>
      <input type="text" name="description" class="form-control" maxlength="255"
             value="<?= htmlspecialchars($invoice['description'] ?? '') ?>">
    </div>

    <div class="d-flex gap-2">
      <button class="btn btn-primary">Speichern</button>
      <a href="?route=accountStatement&customer_id=<?= $cid ?>" class="btn btn-secondary">Abbrechen</a>
    </div>
  </form>

  <form method="post" action="?route=invoices&action=delete&id=<?= (int)$invoice['id'] ?>" class="mt-3"
        onsubmit="return confirm('Rechnung wirklich löschen? Zugeordnete Teilzahlungen werden freigegeben und neu verteilt.');">
    <button class="btn btn-outline-danger">Rechnung löschen</button>
  </form>
</div>
