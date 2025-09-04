<?php
// Erwartet: $customer, $invoices, $payments, $tariffByContract, $totalInvoices, $totalPayments, $closing, $asOf

$invoices         = isset($invoices) ? $invoices : [];
$payments         = isset($payments) ? $payments : [];
$tariffByContract = isset($tariffByContract) ? $tariffByContract : [];

if (!isset($totalInvoices)) { $totalInvoices = 0.0; foreach ($invoices as $i) $totalInvoices += (float)$i['amount']; }
if (!isset($totalPayments)) { $totalPayments = 0.0; foreach ($payments as $p) $totalPayments += (float)$p['amount']; }
if (!isset($closing))       { $closing = $totalPayments - $totalInvoices; }
$asOf = isset($asOf) ? $asOf : date('Y-m-d');

function ddmmyyyy($d, $fallback = '–') {
    if (!$d) return $fallback;
    $ts = strtotime($d);
    return $ts ? date('d.m.Y', $ts) : $fallback;
}
function fmt_eur($v) { return number_format(round((float)$v, 2), 2, ',', '.') . ' €'; }
function period_text(array $i): string {
    if (!empty($i['period_start']) && !empty($i['period_end'])) {
        return ddmmyyyy($i['period_start']) . ' – ' . ddmmyyyy($i['period_end']);
    }
    if (!empty($i['invoice_month'])) {
        return substr((string)$i['invoice_month'], 0, 7);
    }
    if (!empty($i['invoice_date'])) {
        return substr((string)$i['invoice_date'], 0, 7);
    }
    return '–';
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<title>Kontoauszug</title>
<style>
  @page { margin: 20mm 15mm; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #222; }
  h1 { font-size: 20px; margin: 0 0 8px 0; }
  h3 { font-size: 14px; margin: 0 0 6px 0; }
  .muted { color:#666; }
  .box { border:1px solid #666; border-radius:6px; padding:10px; margin-top:8px; }
  table { width:100%; border-collapse: collapse; }
  th, td { border:1px solid #999; padding:6px 8px; vertical-align: top; }
  th { background:#f2f2f2; }
  .nowrap { white-space: nowrap; }
  .right { text-align:right; }
  .small { font-size: 11px; color:#555; }
  .section { margin-top:16px; }
  .green { color:#106b21; }
  .red   { color:#9b1c1c; }
  #footer { position: fixed; left: 0; right: 0; bottom: -10mm; text-align: center; font-size: 10px; color:#777; }
  #footer .p { display:inline-block; }
  #footer .p:after { content: "Seite " counter(page) " / " counter(pages); }
</style>
</head>
<body>

<h1>Kontoauszug</h1>
<div class="muted">
  Kunde: <?= htmlspecialchars(($customer['first_name'] ?? '').' '.($customer['last_name'] ?? '')) ?><br>
  Stichtag: <?= ddmmyyyy($asOf) ?>
</div>

<div class="box">
  <?php
    $isCredit = $closing >= 0;
    $balClass = $isCredit ? 'green' : 'red';
    $balLabel = $isCredit ? 'Guthaben (zu Ihren Gunsten)' : 'Offen (zu unseren Gunsten)';
  ?>
  <table>
    <tr>
      <th style="width:40%">Summe Rechnungen</th>
      <td class="right"><?= fmt_eur($totalInvoices) ?></td>
    </tr>
    <tr>
      <th>Summe Zahlungen</th>
      <td class="right"><?= fmt_eur($totalPayments) ?></td>
    </tr>
    <tr>
      <th><?= $balLabel ?></th>
      <td class="right <?= $balClass ?>"><?= ($closing > 0 ? '+' : ($closing < 0 ? '' : '')) . fmt_eur($closing) ?></td>
    </tr>
  </table>
  <div class="small muted" style="margin-top:6px">
    Positiver Betrag = Guthaben. Negativer Betrag = noch offen.
  </div>
</div>

<div class="section">
  <h3>Rechnungen</h3>
  <table>
    <thead>
      <tr>
        <th class="nowrap" style="width:22%">Rechnungsdatum</th>
        <th class="nowrap" style="width:18%">Betrag</th>
        <th class="nowrap" style="width:60%">Beschreibung</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($invoices)): ?>
      <tr><td colspan="3" class="small">Keine Rechnungen vorhanden.</td></tr>
    <?php else: foreach ($invoices as $i):
        $isManual = (isset($i['kind']) && $i['kind'] === 'manual') || empty($i['contract_id']);
        if ($isManual) {
            $desc = trim((string)($i['description'] ?? 'Einmalrechnung'));
        } else {
            $cid = (int)$i['contract_id'];
            $tar = $tariffByContract[$cid] ?? 'Tarif';
            $desc = "Vertrag Nr. {$cid}; {$tar}; Zeitraum: " . period_text($i);
        }
    ?>
      <tr>
        <td class="nowrap"><?= ddmmyyyy($i['invoice_date']) ?></td>
        <td class="nowrap right"><?= fmt_eur($i['amount']) ?></td>
        <td><?= htmlspecialchars($desc) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<div class="section">
  <h3>Zahlungen</h3>
  <table>
    <thead>
      <tr>
        <th class="nowrap" style="width:22%">Zahlungsdatum</th>
        <th class="nowrap" style="width:18%">Betrag</th>
        <th class="nowrap" style="width:60%">Zahlungsmethode</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($payments)): ?>
      <tr><td colspan="3" class="small">Keine Zahlungen vorhanden.</td></tr>
    <?php else: foreach ($payments as $p): ?>
      <tr>
        <td class="nowrap"><?= ddmmyyyy($p['payment_date']) ?></td>
        <td class="nowrap right"><?= fmt_eur($p['amount']) ?></td>
        <td><?= htmlspecialchars($p['payment_method'] ?? '-') ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<div class="section small muted">
  Hinweis: Dieser Kontoauszug dient Ihrer Information. Er wurde maschinell erstellt und ist ohne Unterschrift gültig.
  <br>
  Gemäß § 19 UStG (Kleinunternehmerregelung) enthalten die ausgewiesenen Beträge keine Umsatzsteuer.
</div>

<div id="footer"><span class="p"></span></div>
</body>
</html>
