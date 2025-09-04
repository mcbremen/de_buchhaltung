<?php
// app/Views/contract/edit.php
if (!isset($_SESSION['user'])) { header("Location: ?route=login"); exit; }

// kleine Helfer
$show = function($v){ return ($v === null || $v === '') ? '–' : htmlspecialchars((string)$v); };
$showPct = function($v){
  if ($v === null || $v === '') return '–';
  $num = (float)$v;
  return number_format($num, 2, ',', '.') . ' %';
};
// $lastInvoiceDate kommt aus dem Controller (MAX(invoice_date) oder null)
?>
<div class="row justify-content-center">
  <div class="col-12 col-xl-10 col-xxl-8">
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
      <h2 class="mb-0">Vertrag bearbeiten</h2>
      <div class="d-flex gap-2">
        <a href="?route=contracts" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left"></i> Zur Vertragsverwaltung
        </a>
        <a class="btn btn-outline-secondary"
           href="?route=contracts&action=invoices&id=<?= (int)$contract['id'] ?>">
          Rechnungen / Rückwirkend abrechnen
        </a>
      </div>
    </div>

    <!-- Abrechnungs-Info (read-only) -->
    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-3">
          <div class="col-6 col-md-3">
            <label class="form-label">
              <abbr title="Abrechnungsintervall in Monaten">Intervall (Monate)</abbr>
            </label>
            <input type="text" class="form-control"
                   value="<?= $show($contract['billing_period_months'] ?? null) ?>" disabled>
          </div>

          <div class="col-6 col-md-3">
            <label class="form-label">Rabatt (%)</label>
            <input type="text" class="form-control"
                   value="<?= $showPct($contract['custom_discount_pct'] ?? null) ?>" disabled>
          </div>

          <div class="col-12 col-md-6">
            <label class="form-label">Rabattgrund</label>
            <input type="text" class="form-control"
                   value="<?= $show($contract['discount_reason'] ?? null) ?>" disabled>
          </div>

          <div class="col-6 col-md-3">
            <label class="form-label">Zuletzt abgerechnet bis</label>
            <input type="text" class="form-control"
                   value="<?= Format::dmy($contract['last_invoiced_to'] ?? null) ?>" disabled>
          </div>

          <div class="col-6 col-md-3">
            <label class="form-label">Nächste Abrechnung ab</label>
            <input type="text" class="form-control"
                   value="<?= Format::dmy($contract['next_invoice_date'] ?? null) ?>" disabled>
          </div>

          <div class="col-6 col-md-3">
            <label class="form-label">Letzte Rechnungsstellung</label>
            <input type="text" class="form-control"
                   value="<?= Format::dmy($lastInvoiceDate ?? null) ?>" disabled>
          </div>
        </div>
        <div class="text-muted small mt-2">
          Hinweis: Das Intervall ist unveränderlich. Für einen Wechsel bitte alten Vertrag beenden und einen neuen anlegen.
        </div>
      </div>
    </div>

    <?php if (isset($error)): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="?route=contracts&action=update&id=<?= (int)$contract['id'] ?>">
      <div class="form-group mb-3">
        <label for="customer_id">Kunde:</label>
        <select class="form-control" id="customer_id" name="customer_id" required>
          <option value="">Bitte wählen...</option>
          <?php foreach ($customers as $customer): ?>
            <option value="<?= htmlspecialchars($customer['id']) ?>"
              <?= ($customer['id'] == $contract['customer_id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($customer['last_name'] . ', ' . $customer['first_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group mb-3">
        <label for="tariff_id">Tarif:</label>
        <select class="form-control" id="tariff_id" name="tariff_id" required>
          <option value="">Bitte wählen...</option>
          <?php foreach ($tariffs as $tariff): ?>
            <option value="<?= isset($tariff['id']) ? htmlspecialchars($tariff['id']) : '' ?>"
              <?= (isset($contract['tariff_id']) && $tariff['id'] == $contract['tariff_id']) ? 'selected' : '' ?>>
              <?php
                echo isset($tariff['name']) ? htmlspecialchars($tariff['name']) : 'Unbekannter Tarif';
                echo isset($tariff['monthly_fee']) ? " (" . number_format($tariff['monthly_fee'], 2, ',', '.') . " EUR)" : " (Preis unbekannt)";
              ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group mb-3">
        <label for="start_date">Vertragsbeginn:</label>
        <input type="date" class="form-control" id="start_date" name="start_date"
               value="<?= htmlspecialchars($contract['start_date']) ?>" required>
      </div>

      <div class="form-group mb-3">
        <label for="end_date">Vertragsende (optional):</label>
        <input type="date" class="form-control" id="end_date" name="end_date"
               value="<?= htmlspecialchars($contract['end_date']) ?>">
      </div>

      <div class="form-group mb-4">
        <label for="notice">Notizen/Schülername:</label>
        <input type="text" class="form-control" id="notice" name="notice"
               value="<?= isset($contract['notices']) ? htmlspecialchars($contract['notices']) : '' ?>">
      </div>

      <div class="mb-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Änderungen speichern</button>
        <a href="?route=contracts" class="btn btn-secondary">Zurück zur Vertragsverwaltung</a>
      </div>
    </form>

    <?php
      if (!empty($contract['id'])) {
        $files = $files ?? [];
        include __DIR__ . '/files.php';
      } else {
        echo '<div class="text-muted mt-4">Dateiupload steht nach dem Speichern zur Verfügung.</div>';
      }
    ?>
  </div>
</div>
