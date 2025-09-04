<?php
// Erwartet: $invoice, $company, $customer, $items, $sum
function dmy($d){ return $d ? date('d.m.Y', strtotime($d)) : ''; }
function eur($v){ return number_format((float)$v, 2, ',', '.').' €'; }
$nr   = (string)($invoice['id'] ?? '');
$kdnr = (int)($invoice['customer_id'] ?? 0);
$datum= dmy($invoice['invoice_date'] ?? date('Y-m-d'));
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>Rechnung <?= htmlspecialchars($nr) ?></title>
<style>
  @page { margin: 20mm 15mm; }
  * { box-sizing: border-box; }
  body { font-family: DejaVu Sans, Arial, sans-serif; color:#222; font-size:12px; }
  .clearfix:after { content:""; display:block; clear:both; }
  .head {
    margin-bottom: 10mm;
  }
  .head-left {
    float:left; width:60%;
  }
  .head-right {
    float:right; width:40%; text-align:right; font-size:12px; color:#444;
  }
  .brand {
    font-size:20px; font-weight:600; margin:0 0 6px 0;
  }
  .brand-small { color:#555; }

  /* Empfängerblock + Metadaten */
  .row { display:flex; gap:10mm; }
  .col { flex:1; }
  .address {
    border:1px solid #bbb; border-radius:6px; padding:8px 10px; min-height:32mm;
  }
  .meta table { width:100%; border-collapse:collapse; }
  .meta th, .meta td {
    text-align:left; padding:4px 0;
    border-bottom:1px solid #eee;
  }
  .meta th { width:34%; color:#555; font-weight:600; }

  /* Titel */
  h1 { font-size:22px; margin:0 0 6px 0; }
  .muted { color:#666; }

  /* Tabelle */
  table.items { width:100%; border-collapse:collapse; margin-top:6mm; }
  .items th, .items td { border:1px solid #999; padding:6px 8px; vertical-align:top; }
  .items thead th { background:#f2f2f2; }
  .right{ text-align:right; }
  .center{ text-align:center; }
  .small{ font-size:11px; color:#555; }

  /* Summen */
  .totals { width:100%; border-collapse:collapse; margin-top:4mm; }
  .totals td { padding:4px 8px; }
  .totals tr td:first-child { width:70%; }
  .totals .sum { border-top:2px solid #333; font-weight:600; }

  /* Hinweise / Footer */
  .note, .bank, .legal { margin-top:6mm; }
  .bank th, .bank td { padding:2px 6px; text-align:left; }
  .signature { margin-top:10mm; }
</style>
</head>
<body>

<div class="head clearfix">
  <div class="head-left">
    <div class="brand">Rechnung</div>
    <div class="brand-small"><?= htmlspecialchars($company['name']) ?></div>
  </div>
  <div class="head-right">
    <?= htmlspecialchars($company['street']) ?><br>
    <?= htmlspecialchars($company['zip_city']) ?><br>
    <?php if(!empty($company['phone'])): ?>Tel. <?= htmlspecialchars($company['phone']) ?><br><?php endif; ?>
    <?php if(!empty($company['email'])): ?>E-Mail: <?= htmlspecialchars($company['email']) ?><br><?php endif; ?>
    <?php if(!empty($company['website'])): ?><?= htmlspecialchars($company['website']) ?><br><?php endif; ?>
  </div>
</div>

<div class="row">
  <div class="col">
    <div class="address">
      <strong><?= htmlspecialchars($customer['name'] ?? '') ?></strong><br>
      <?= htmlspecialchars($customer['addr1'] ?? '') ?><br>
      <?= htmlspecialchars($customer['addr2'] ?? '') ?>
    </div>
  </div>
  <div class="col meta">
    <table>
      <tr><th>Rechnungs-Nr.:</th><td><?= htmlspecialchars($nr) ?></td></tr>
      <tr><th>Datum:</th>       <td><?= htmlspecialchars($datum) ?></td></tr>
      <tr><th>Kunden-Nr.:</th>  <td><?= htmlspecialchars($kdnr) ?></td></tr>
    </table>
  </div>
</div>

<!-- optionaler Einleitungstext -->
<p class="small" style="margin-top:6mm">
  Vielen Dank für die gute Zusammenarbeit. Nachstehend berechnen wir Ihnen folgende Position(en):
</p>

<table class="items">
  <thead>
    <tr>
      <th style="width:32px">Pos.</th>
      <th>Bezeichnung</th>
      <th style="width:70px" class="center">Art.-Nr.</th>
      <th style="width:60px" class="center">Einheit</th>
      <th style="width:70px" class="right">Menge</th>
      <th style="width:90px" class="right">Einzelpreis</th>
      <th style="width:90px" class="right">Gesamt</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($items as $it): ?>
    <tr>
      <td class="center"><?= (int)$it['pos'] ?></td>
      <td><?= htmlspecialchars($it['title']) ?></td>
      <td class="center"><?= htmlspecialchars($it['sku']) ?></td>
      <td class="center"><?= htmlspecialchars($it['unit']) ?></td>
      <td class="right"><?= number_format((float)$it['qty'], 2, ',', '.') ?></td>
      <td class="right"><?= eur($it['unit_price']) ?></td>
      <td class="right"><?= eur($it['total']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<table class="totals">
  <tr>
    <td></td>
    <td class="right">Summe</td>
    <td class="right"><?= eur($sum) ?></td>
  </tr>
  <tr class="sum">
    <td></td>
    <td class="right">Gesamtbetrag</td>
    <td class="right"><?= eur($sum) ?></td>
  </tr>
</table>

<div class="note small">
  <?= htmlspecialchars($company['tax_note']) ?>
</div>

<div class="bank small">
  <table>
    <tr><th>Bankverbindung:</th><td>IBAN: <?= htmlspecialchars($company['iban']) ?>, BIC: <?= htmlspecialchars($company['bic']) ?></td></tr>
  </table>
  <div>Bitte bei Überweisung (auch im Dauerauftrag) die Kundennummer angeben.</div>
</div>

<div class="signature small">
  Mit freundlichen Grüßen<br><br>
  <strong>Anja Dunse</strong>
</div>

<div class="legal small" style="margin-top:8mm; color:#555">
  Steuer-Nr.: <?= htmlspecialchars($company['tax_no']) ?> · Gerichtsstand <?= htmlspecialchars($company['court']) ?><br>
  <?= htmlspecialchars($company['name']) ?> – <?= htmlspecialchars($company['street']) ?> – <?= htmlspecialchars($company['zip_city']) ?>
</div>

</body>
</html>
