<?php
// app/Views/contract/invoices.php
if (!isset($_SESSION['user'])) { header("Location: ?route=login"); exit; }

function ym($date){ $ts = strtotime((string)$date); return $ts ? date('Y-m', $ts) : ''; }
function euro($v){ return number_format((float)$v, 2, ',', '.').' €'; }

$startYm   = ym($contract['start_date']);
$currentYm = date('Y-m');
$toYm      = $currentYm;
if (!empty($contract['end_date'])) {
    $endYm = ym($contract['end_date']);
    if ($endYm && $endYm < $toYm) $toYm = $endYm;
}
$minYm = $startYm;
$maxYm = $toYm;

$created = isset($_GET['created']) ? (int)$_GET['created'] : null;
$err     = $_GET['err'] ?? null;
?>
<div class="container-xxl mt-4">

  <div class="d-flex justify-content-between align-items-end mb-3">
    <div>
      <h1 class="mb-1">Rechnungen für Vertrag #<?= (int)$contract['id'] ?></h1>
      <div class="text-muted">
        Kunde: <?= htmlspecialchars(($contract['first_name'] ?? '').' '.($contract['last_name'] ?? '')) ?> &middot;
        Tarif: <?= htmlspecialchars($contract['tariff_name'] ?? '') ?>
        (<?= euro($contract['monthly_fee'] ?? 0) ?>/Monat) &middot;
        Intervall: <?= (int)($contract['billing_period_months'] ?? 1) ?> Monate &middot;
        Rabatt: <?= number_format((float)($contract['custom_discount_pct'] ?? 0), 2, ',', '.') ?> %
        <?php if (!empty($contract['discount_reason'])): ?>
          (<?= htmlspecialchars($contract['discount_reason']) ?>)
        <?php endif; ?>
        <br>
        Laufzeit: <?= htmlspecialchars($contract['start_date']) ?>
        <?php if (!empty($contract['end_date'])): ?>– <?= htmlspecialchars($contract['end_date']) ?><?php endif; ?>
      </div>
    </div>
    <div>
      <a href="?route=contracts&action=edit&id=<?= (int)$contract['id'] ?>" class="btn btn-secondary">Zurück</a>
    </div>
  </div>

  <?php if ($created !== null): ?>
    <div class="alert alert-success mb-3"><?= $created ?> Rechnung<?= $created===1?'':'en' ?> erzeugt.</div>
  <?php endif; ?>
  <?php if (!empty($err)): ?>
    <div class="alert alert-danger mb-3">Fehler: <?= htmlspecialchars($err) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-header bg-light fw-bold">Rechnungen erzeugen (Backfill)</div>
    <div class="card-body">
      <form method="post" action="?route=contracts&action=backfill&id=<?= (int)$contract['id'] ?>" class="row g-3" id="backfillForm">
        <div class="col-12 col-md-3">
          <label class="form-label">Von Monat</label>
          <input type="month" name="from_ym" id="fromYm" class="form-control"
                 value="<?= htmlspecialchars($minYm) ?>"
                 min="<?= htmlspecialchars($minYm) ?>">
        </div>
        <div class="col-12 col-md-3">
          <label class="form-label">Bis Monat</label>
          <input type="month" name="to_ym" id="toYm" class="form-control"
                 value="<?= htmlspecialchars($maxYm) ?>"
                 min="<?= htmlspecialchars($minYm) ?>">
          <div class="form-text" id="toHint"></div>
        </div>

        <div class="col-12 col-md-3">
          <label class="form-label">Gruppierung</label>
          <select class="form-control" name="mode" id="modeSel">
            <option value="monthly" selected>Monatsweise</option>
            <option value="interval">Intervallweise (<?= (int)$contract['billing_period_months'] ?> Monate)</option>
          </select>
        </div>

        <div class="col-12 col-md-3 d-flex align-items-end">
          <button type="submit" class="btn btn-primary w-100">Rechnungen erzeugen</button>
        </div>
      </form>
      <div class="form-text mt-2">
        Monatsweise: erzeugt für jeden Monat eine Rechnung. <br>
        Intervallweise: erzeugt <strong>genau einen</strong> kompletten Intervall ab „Von Monat“
        (z.&nbsp;B. 12 Monate), ggf. am Vertragsende gekürzt. „Bis Monat“ wird ignoriert.
        Fälligkeit = 14 Tage nach Rechnungsdatum.
      </div>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-header bg-light fw-bold">Vorhandene Rechnungen</div>
    <div class="table-responsive">
      <table class="table table-bordered table-striped align-middle mb-0">
        <thead class="table-dark">
          <tr>
            <th style="width:110px">Monat</th>
            <th style="width:110px">Rechn.-Datum</th>
            <th style="width:110px">Fällig</th>
            <th style="width:120px" class="text-end">Betrag</th>
            <th style="width:110px">Status</th>
            <th style="width:110px">Typ</th>
            <th style="width:110px">Herkunft</th>
            <th>Beschreibung</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($invoices)): ?>
          <tr><td colspan="8" class="text-muted">Keine Rechnungen vorhanden.</td></tr>
        <?php else: foreach ($invoices as $i): ?>
          <tr>
            <td>
              <?php
                if (!empty($i['period_start']) && !empty($i['period_end'])) {
                  echo htmlspecialchars(substr($i['period_start'],0,7) . '–' . substr($i['period_end'],0,7));
                } else {
                  echo htmlspecialchars(!empty($i['invoice_month']) ? substr($i['invoice_month'],0,7) : substr((string)$i['invoice_date'],0,7));
                }
              ?>
            </td>
            <td><?= htmlspecialchars($i['invoice_date'] ?? '') ?></td>
            <td><?= htmlspecialchars($i['due_date'] ?? '') ?></td>
            <td class="text-end"><?= euro($i['amount'] ?? 0) ?></td>
            <td>
              <?php $st = strtolower((string)($i['status'] ?? 'open')); ?>
              <?php if ($st==='paid'): ?>
                <span class="badge bg-success">bezahlt</span>
              <?php elseif ($st==='partial'): ?>
                <span class="badge bg-warning text-dark">teilbezahlt</span>
              <?php elseif ($st==='overdue'): ?>
                <span class="badge bg-danger">überfällig</span>
              <?php else: ?>
                <span class="badge bg-secondary">offen</span>
              <?php endif; ?>
            </td>
            <td><span class="badge bg-info text-dark"><?= htmlspecialchars($i['kind']   ?? 'contract') ?></span></td>
            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($i['origin'] ?? '-') ?></span></td>
            <td><?= htmlspecialchars($i['description'] ?? '') ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script>
(function(){
  var mode = document.getElementById('modeSel');
  var from = document.getElementById('fromYm');
  var to   = document.getElementById('toYm');
  var hint = document.getElementById('toHint');
  var cycle = <?= (int)($contract['billing_period_months'] ?? 1) ?>;

  function endYmFrom(startYm, len){
    if(!startYm) return '';
    var y = parseInt(startYm.slice(0,4),10);
    var m = parseInt(startYm.slice(5,7),10);
    m += (len-1);
    y += Math.floor((m-1)/12);
    m = ((m-1)%12)+1;
    return y.toString().padStart(4,'0') + '-' + m.toString().padStart(2,'0');
  }

  function update(){
    if (mode.value === 'interval') {
      to.disabled = true;
      var start = from.value || '<?= htmlspecialchars($minYm) ?>';
      var endComputed = endYmFrom(start, cycle);
      hint.textContent = 'Wird automatisch: ' + start + ' bis ' + endComputed + ' (Intervall '+cycle+' Monate)';
    } else {
      to.disabled = false;
      hint.textContent = '';
    }
  }
  mode.addEventListener('change', update);
  from.addEventListener('input', update);
  update();
})();
</script>
