<?php
// app/Views/contract/create.php
if (!isset($_SESSION['user'])) { header("Location: ?route=login"); exit; }
?>
<div class="row justify-content-center">
  <div class="col-12 col-xl-8">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="mb-0">Neuen Vertrag anlegen</h2>
      <a href="?route=contracts" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Zur Vertragsverwaltung
      </a>
    </div>

    <?php if (isset($error)): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="?route=contracts&action=store">
      <div class="form-group mb-3">
        <label for="customer_id">Kunde:</label>
        <select class="form-control" id="customer_id" name="customer_id" required autofocus>
          <option value="">Bitte wählen...</option>
          <?php foreach ($customers as $customer): ?>
            <option value="<?= htmlspecialchars($customer['id']) ?>">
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
            <option value="<?= htmlspecialchars($tariff['id']) ?>">
              <?= htmlspecialchars($tariff['name']) ?>
              <?= $tariff['description'] ? ' – '.htmlspecialchars($tariff['description']) : '' ?>
              (<?= number_format((float)$tariff['monthly_fee'], 2, ',', '.') ?> EUR)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="row">
        <div class="col-md-4">
          <!-- Intervall (Monate) -->
          <div class="form-group mb-3">
            <label for="billing_period_months">
              <abbr title="Abrechnungsintervall in Monaten">Intervall (Monate)</abbr>
            </label>
            <select class="form-control" id="billing_period_months" name="billing_period_months" required>
              <option value="1" selected>1</option>
              <option value="3">3</option>
              <option value="6">6</option>
              <option value="12">12</option>
            </select>
          </div>
        </div>

        <div class="col-md-4">
          <!-- Rabatt (%) -->
          <div class="form-group mb-3">
            <label for="custom_discount_pct">Rabatt (%)</label>
            <input type="number" step="0.01" min="0" max="100"
                   class="form-control" id="custom_discount_pct" name="custom_discount_pct"
                   placeholder="z. Bsp. 2">
            <div class="form-text">0–100, optional</div>
          </div>
        </div>

        <div class="col-md-4">
          <!-- Rabattgrund -->
          <div class="form-group mb-3">
            <label for="discount_reason">Rabattgrund (optional)</label>
            <input type="text" class="form-control" id="discount_reason" name="discount_reason"
                   placeholder="z. Bsp. Vorauszahlung XX Monate">
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-md-6">
          <!-- Startdatum -->
          <div class="form-group mb-3">
            <label for="start_date">Vertragsbeginn</label>
            <input type="date" class="form-control" id="start_date" name="start_date" required>
            <div class="form-text">Muss am <strong>1.</strong> oder <strong>15.</strong> eines Monats liegen.</div>
          </div>
        </div>

        <div class="col-md-6">
          <!-- Enddatum -->
          <div class="form-group mb-3">
            <label for="end_date">Vertragsende (optional)</label>
            <input type="date" class="form-control" id="end_date" name="end_date">
          </div>
        </div>
      </div>

      <div class="form-group mb-4">
        <label for="notices">Notizen/Schülername</label>
        <textarea class="form-control" id="notices" name="notices" rows="3"></textarea>
      </div>

      <button type="submit" class="btn btn-primary">Vertrag anlegen</button>
    </form>
  </div>
</div>

<script>
// UX-Helfer (optional): setzt beim Öffnen ein sinnvolles Startdatum (nächster 1. oder 15.)
(function(){
  var inp = document.getElementById('start_date');
  if (!inp) return;
  try {
    var today = new Date();
    var y = today.getFullYear(), m = today.getMonth(); // 0-based
    var d = today.getDate();
    var targetDay;
    if (d <= 1) { targetDay = 1; }
    else if (d <= 15) { targetDay = 15; }
    else { targetDay = 1; m += 1; if (m > 11) { m = 0; y += 1; } }
    var mm = ('0'+(m+1)).slice(-2);
    var dd = ('0'+targetDay).slice(-2);
    inp.value = y + '-' + mm + '-' + dd;
  } catch(e){}
})();
</script>
