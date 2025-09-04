<?php
// app/Views/crm/_contract_form.php
// Erwartet: $isEdit(bool), $selectedCustomer (bei create), $contract (bei edit), $tariffs (Liste)
// Optional: $paymentMethods (Liste aktiver Zahlwege)
// nutzt Bootstrap 4.6.x

$cid = $isEdit ? (int)$contract['customer_id'] : (int)$selectedCustomer['id'];
$actionUrl = $isEdit
  ? ('?route=crm&action=contract_update&id='.(int)$contract['id'])
  : ('?route=crm&action=contract_store');

$title = $isEdit ? 'Vertrag bearbeiten' : 'Neuen Vertrag anlegen';
$tariffId   = $isEdit ? (int)$contract['tariff_id'] : 0;
$startDate  = $isEdit ? ($contract['start_date'] ?? '') : '';
$endDate    = $isEdit ? ($contract['end_date']   ?? '') : '';
$notices    = $isEdit ? ($contract['notices']    ?? '') : '';
$interval   = $isEdit ? (int)($contract['billing_period_months'] ?? 1) : 1;
$discPct    = (float)($isEdit ? ($contract['custom_discount_pct'] ?? 0) : 0);
$discReason = (string)($isEdit ? ($contract['discount_reason'] ?? '') : '');

// Payment Method (optional, falls Controller es liefert)
$paymentMethods = $paymentMethods ?? [];
$pmId = $isEdit ? (int)($contract['payment_method_id'] ?? 0) : 0;

// Hilfsfunktion zum sicheren Feldzugriff in JS-Daten
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<div class="card small">
  <div class="card-header bg-light font-weight-bold py-2"><?= htmlspecialchars($title) ?></div>
  <div class="card-body">
    <form method="post" action="<?= htmlspecialchars($actionUrl) ?>">
      <input type="hidden" name="customer_id" value="<?= $cid ?>">

      <div class="form-row">
        <div class="form-group col-md-8">
          <label>Tarif</label>
          <select class="form-control form-control-sm" name="tariff_id" required>
            <option value="">Bitte wählen…</option>
            <?php foreach ($tariffs as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= ($tariffId==(int)$t['id'])?'selected':'' ?>>
                <?= htmlspecialchars($t['name']) ?>
                <?= !empty($t['description']) ? ' – '.htmlspecialchars($t['description']) : '' ?>
                (<?= number_format((float)$t['monthly_fee'],2,',','.') ?> €)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group col-md-4">
          <label><abbr title="Abrechnungsintervall in Monaten">Intervall (Monate)</abbr></label>
          <?php if ($isEdit): ?>
            <input class="form-control form-control-sm" value="<?= (int)$interval ?>" disabled>
            <small class="text-muted">Intervall ist unveränderlich.</small>
          <?php else: ?>
            <select class="form-control form-control-sm" name="billing_period_months" required>
              <option value="1"  <?= $interval===1?'selected':''  ?>>1</option>
              <option value="3"  <?= $interval===3?'selected':''  ?>>3</option>
              <option value="6"  <?= $interval===6?'selected':''  ?>>6</option>
              <option value="12" <?= $interval===12?'selected':'' ?>>12</option>
            </select>
          <?php endif; ?>
        </div>
      </div>

      <!-- NEU: Zahlungsweg -->
      <div class="form-row">
        <div class="form-group col-md-6">
          <label>Zahlungsweg</label>
          <select class="form-control form-control-sm" name="payment_method_id" id="payment_method_id">
            <option value="0">– Kein Zahlungsweg hinterlegt –</option>
            <?php foreach ($paymentMethods as $pm): ?>
              <?php
                $isSel = ($pmId === (int)$pm['id']);
                // Daten für Live-Vorschau ins option-Tag legen
                $data = [
                  'type'   => strtolower((string)($pm['type'] ?? '')),
                  'label'  => (string)($pm['label'] ?? ''),
                  'holder' => (string)($pm['account_holder'] ?? ''),
                  'bank'   => (string)($pm['bank_name'] ?? ''),
                  'iban'   => (string)($pm['iban'] ?? ''),
                  'bic'    => (string)($pm['bic'] ?? ''),
                  'paypal' => (string)($pm['paypal_email'] ?? ''),
                  'note'   => (string)($pm['note_on_invoice'] ?? ''),
                ];
              ?>
              <option
                value="<?= (int)$pm['id'] ?>"
                <?= $isSel ? 'selected' : '' ?>
                data-type="<?= h($data['type']) ?>"
                data-label="<?= h($data['label']) ?>"
                data-holder="<?= h($data['holder']) ?>"
                data-bank="<?= h($data['bank']) ?>"
                data-iban="<?= h($data['iban']) ?>"
                data-bic="<?= h($data['bic']) ?>"
                data-paypal="<?= h($data['paypal']) ?>"
                data-note="<?= h($data['note']) ?>"
              >
                <?= htmlspecialchars(($pm['label'] ?? 'Zahlungsweg #'.(int)$pm['id'])) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small class="form-text text-muted">
            Der gewählte Zahlungsweg erscheint auf der Rechnung und wird beim Erfassen einer Zahlung vorbelegt.
          </small>
        </div>

        <div class="form-group col-md-6">
          <label>Vorschau Zahlungsweg</label>
          <div id="pmPreview" class="border rounded p-2 small" style="min-height: 84px; background:#f9fafb;">
            <?php if ($pmId && !empty($paymentMethods)): ?>
              <?php
                $sel = null;
                foreach ($paymentMethods as $p) { if ((int)$p['id'] === $pmId) { $sel = $p; break; } }
                if ($sel):
              ?>
                <div><strong><?= htmlspecialchars($sel['label'] ?? '') ?></strong></div>
                <?php if (($sel['type'] ?? '') === 'bank' || !empty($sel['iban']) || !empty($sel['bic'])): ?>
                  <?php if (!empty($sel['account_holder'])): ?><div>Kontoinhaber: <?= htmlspecialchars($sel['account_holder']) ?></div><?php endif; ?>
                  <?php if (!empty($sel['bank_name'])): ?><div>Bank: <?= htmlspecialchars($sel['bank_name']) ?></div><?php endif; ?>
                  <?php if (!empty($sel['iban'])): ?><div>IBAN: <code><?= htmlspecialchars($sel['iban']) ?></code></div><?php endif; ?>
                  <?php if (!empty($sel['bic'])): ?><div>BIC: <code><?= htmlspecialchars($sel['bic']) ?></code></div><?php endif; ?>
                <?php endif; ?>
                <?php if (($sel['type'] ?? '') === 'paypal' || !empty($sel['paypal_email'])): ?>
                  <div>PayPal: <code><?= htmlspecialchars($sel['paypal_email']) ?></code></div>
                <?php endif; ?>
                <?php if (!empty($sel['note_on_invoice'])): ?>
                  <div class="text-muted mt-1"><?= htmlspecialchars($sel['note_on_invoice']) ?></div>
                <?php endif; ?>
              <?php else: ?>
                <span class="text-muted">Kein Zahlungsweg ausgewählt.</span>
              <?php endif; ?>
            <?php else: ?>
              <span class="text-muted">Kein Zahlungsweg ausgewählt.</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <!-- Ende Zahlungsweg -->

      <div class="form-row">
        <div class="form-group col-md-4">
          <label>Vertragsbeginn</label>
          <input type="date" class="form-control form-control-sm" name="start_date"
                 value="<?= htmlspecialchars($startDate) ?>" required>
          <small class="form-text text-muted">Muss am <strong>1.</strong> oder <strong>15.</strong> liegen.</small>
        </div>
        <div class="form-group col-md-4">
          <label>Vertragsende (optional)</label>
          <input type="date" class="form-control form-control-sm" name="end_date"
                 value="<?= htmlspecialchars($endDate) ?>">
        </div>
        <div class="form-group col-md-2">
          <label>Rabatt (%)</label>
          <input type="number" step="0.01" min="0" max="100"
                 class="form-control form-control-sm" name="custom_discount_pct"
                 value="<?= htmlspecialchars(number_format($discPct,2,'.','')) ?>" <?= $isEdit?'disabled':'' ?>>
        </div>
        <div class="form-group col-md-2">
          <label>&nbsp;</label>
          <input type="text" class="form-control form-control-sm" name="discount_reason"
                 placeholder="Grund" value="<?= htmlspecialchars($discReason) ?>" <?= $isEdit?'disabled':'' ?>>
        </div>
      </div>

      <div class="form-group">
        <label>Notizen / Schülername</label>
        <textarea class="form-control form-control-sm" name="notices" rows="2"><?= htmlspecialchars($notices) ?></textarea>
      </div>

      <div class="d-flex justify-content-between">
        <a class="btn btn-outline-secondary btn-sm" href="?route=crm&customer_id=<?= $cid ?>" data-keep-scroll>Abbrechen</a>
        <button class="btn btn-success btn-sm"><?= $isEdit ? 'Änderungen speichern' : 'Vertrag anlegen' ?></button>
      </div>
    </form>
  </div>
</div>

<?php if (!$isEdit): ?>
<script>
// UX: Startdatum auf nächsten 1. oder 15. vorbelegen
(function(){
  var inp = document.querySelector('form[action*="contract_store"] input[name="start_date"]');
  if (!inp || inp.value) return;
  var d = new Date(), y = d.getFullYear(), m = d.getMonth(), day = d.getDate();
  var target = (day <= 1) ? 1 : (day <= 15 ? 15 : 1);
  if (day > 15) { m++; if (m>11){m=0; y++;} }
  var mm=('0'+(m+1)).slice(-2), dd=('0'+target).slice(-2);
  inp.value = y+'-'+mm+'-'+dd;
})();
</script>
<?php endif; ?>

<script>
// Live-Vorschau für Zahlungsweg
(function(){
  var sel = document.getElementById('payment_method_id');
  var box = document.getElementById('pmPreview');
  if (!sel || !box) return;

  function render(){
    var opt = sel.options[sel.selectedIndex];
    if (!opt || opt.value === "0") {
      box.innerHTML = '<span class="text-muted">Kein Zahlungsweg ausgewählt.</span>';
      return;
    }
    var t   = opt.getAttribute('data-type')   || '';
    var lbl = opt.getAttribute('data-label')  || '';
    var h   = opt.getAttribute('data-holder') || '';
    var b   = opt.getAttribute('data-bank')   || '';
    var iban= opt.getAttribute('data-iban')   || '';
    var bic = opt.getAttribute('data-bic')    || '';
    var pp  = opt.getAttribute('data-paypal') || '';
    var note= opt.getAttribute('data-note')   || '';

    var html = '';
    if (lbl) html += '<div><strong>'+lbl+'</strong></div>';

    if (t === 'paypal' || pp) {
      html += '<div>PayPal: <code>'+pp+'</code></div>';
    } else {
      if (h) html += '<div>Kontoinhaber: '+h+'</div>';
      if (b) html += '<div>Bank: '+b+'</div>';
      if (iban) html += '<div>IBAN: <code>'+iban+'</code></div>';
      if (bic)  html += '<div>BIC: <code>'+bic+'</code></div>';
    }
    if (note) html += '<div class="text-muted mt-1">'+note+'</div>';

    box.innerHTML = html || '<span class="text-muted">Keine Details vorhanden.</span>';
  }

  sel.addEventListener('change', render);
})();
</script>
