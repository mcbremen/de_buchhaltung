<?php
// app/Views/invoices/show.php
if (!isset($invoice)) { http_response_code(500); exit('Invoice missing'); }
if (!class_exists('Format')) { require_once __DIR__ . '/../../Helpers/Format.php'; }

// --- Felder aufbereiten ---
$cid = (int)($invoice['customer_id'] ?? 0);
$iid = (int)($invoice['id'] ?? 0);

$customerName = trim(($invoice['last_name'] ?? '').', '.($invoice['first_name'] ?? ''));
$addr1 = trim(($invoice['street'] ?? '') . (empty($invoice['house_number']) ? '' : ' ' . $invoice['house_number']));
$addr2 = trim(($invoice['postal_code'] ?? '') . ' ' . ($invoice['city'] ?? ''));

$period = '-';
if (!empty($invoice['period_start']) && !empty($invoice['period_end'])) {
    $period = Format::dmy($invoice['period_start']).' – '.Format::dmy($invoice['period_end']);
} elseif (!empty($invoice['invoice_month'])) {
    $period = substr($invoice['invoice_month'],0,7);
} else {
    $period = substr((string)$invoice['invoice_date'],0,7);
}

$base    = (float)($invoice['base_net']            ?? $invoice['amount'] ?? 0);
$discPct = (float)($invoice['discount_pct']        ?? 0);
$discNet = (float)($invoice['discount_net']        ?? 0);
$net     = (float)($invoice['net_after_discount']  ?? ($base - $discNet));
$vatRate = (float)($invoice['vat_rate']            ?? 0);
$vatNet  = (float)($invoice['vat_net']             ?? 0);
$total   = (float)($invoice['total_gross']         ?? $invoice['amount'] ?? 0);

$desc   = $invoice['description']  ?? '';
$tariff = $invoice['tariff_name']  ?? '';
$today  = date('d.m.Y');

$hideButtons = !empty($asPdf);

// Zahlungsweg-Snapshot (falls vorhanden)
$pm = [
    'label'          => $invoice['pm_label'] ?? null,
    'type'           => strtolower((string)($invoice['pm_type'] ?? '')),
    'holder'         => $invoice['pm_account_holder'] ?? null,
    'bank'           => $invoice['pm_bank_name'] ?? null,
    'iban'           => $invoice['pm_iban'] ?? null,
    'bic'            => $invoice['pm_bic'] ?? null,
    'paypal'         => $invoice['pm_paypal_email'] ?? null,
    'note'           => $invoice['pm_note_on_invoice'] ?? null,
];
$taxNote = trim((string)($invoice['tax_note'] ?? ''));
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>Rechnung #<?= $iid ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{ --ink:#111; --muted:#6c757d; --line:#e5e7eb; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; }
  body{ color:var(--ink); margin:0; background:#fff; }
  .wrap{ max-width:900px; margin:24px auto; padding:0 16px; }
  .actions{ display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px; }
  .btn{ display:inline-block; padding:6px 12px; border-radius:6px; border:1px solid #ccc; text-decoration:none; color:#0d6efd; background:#fff; }
  .btn-primary{ background:#0d6efd; color:#fff; border-color:#0d6efd; }
  .card{ border:1px solid var(--line); border-radius:12px; padding:20px; }
  .grid{ display:grid; grid-template-columns:1fr 1fr; gap:16px; }
  h1{ font-size:22px; margin:0 0 8px; }
  h2{ font-size:16px; margin:16px 0 8px; color:var(--muted);}
  table{ width:100%; border-collapse:collapse; }
  th,td{ padding:10px 8px; border-bottom:1px solid var(--line); vertical-align:top; }
  th{ text-align:left; color:#333; background:#f8f9fa; }
  tfoot td{ border-top:2px solid var(--line); font-weight:600; }
  .right{text-align:right;}
  .small{ color:var(--muted); font-size:12px;}
  .box{ background:#f9fafb; border:1px solid var(--line); border-radius:8px; padding:10px; }
  .mono{ font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace; }
  @media print{
    .actions{ display:none !important; }
    .wrap{ margin:0; max-width:none; }
    body{ -webkit-print-color-adjust:exact; print-color-adjust:exact; }
  }
</style>
</head>
<body>
<div class="wrap">

  <?php if (!$hideButtons): ?>
    <div class="actions">
      <a class="btn" href="?route=invoices&action=pdf&id=<?= $iid ?>&dl=0" target="pdf">PDF ansehen</a>
      <a class="btn" href="?route=invoices&action=pdf&id=<?= $iid ?>&dl=1">PDF herunterladen</a>
      <a class="btn btn-primary" href="#" onclick="window.print();return false;">Drucken</a>
      <a class="btn" href="?route=accountStatement&customer_id=<?= $cid ?>">Zum Kontoauszug</a>
    </div>
  <?php endif; ?>

  <div class="card">
    <div class="grid">
      <div>
        <h1>Rechnung #<?= $iid ?></h1>
        <div class="small">Rechnungsdatum: <?= Format::dmy($invoice['invoice_date'] ?? null) ?></div>
        <div class="small">Fällig bis: <?= Format::dmy($invoice['due_date'] ?? null) ?></div>
        <?php if (!empty($invoice['status'])): ?>
          <div class="small">Status: <?= htmlspecialchars($invoice['status']) ?></div>
        <?php endif; ?>
      </div>
      <div class="right">
        <strong>Tastenläufer – Buchhaltung</strong><br>
        <span class="small">Erstellt am <?= $today ?></span>
      </div>
    </div>

    <h2>Rechnungsempfänger</h2>
    <div>
      <strong><?= htmlspecialchars($customerName) ?></strong><br>
      <?php if ($addr1 !== ''): ?><?= htmlspecialchars($addr1) ?><br><?php endif; ?>
      <?php if ($addr2 !== ''): ?><?= htmlspecialchars($addr2) ?><br><?php endif; ?>
      <?php if (!empty($invoice['email'])): ?><span class="small"><?= htmlspecialchars($invoice['email']) ?></span><br><?php endif; ?>
      <?php if (!empty($invoice['phone'])): ?><span class="small"><?= htmlspecialchars($invoice['phone']) ?></span><?php endif; ?>
    </div>

    <h2>Leistung</h2>
    <table>
      <thead>
        <tr>
          <th>Beschreibung</th>
          <th>Zeitraum</th>
          <th class="right">Betrag</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>
            <?= htmlspecialchars($desc !== '' ? $desc : ('Tarif '.$tariff)) ?>
            <?php if ($discPct > 0): ?>
              <div class="small">Rabatt: <?= number_format($discPct,2,',','.') ?> % (−<?= number_format($discNet,2,',','.') ?> €)</div>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($period) ?></td>
          <td class="right"><?= number_format($total, 2, ',', '.') ?> €</td>
        </tr>
      </tbody>
      <tfoot>
        <?php if ($vatRate > 0): ?>
          <tr><td></td><td class="right">Netto</td><td class="right"><?= number_format($net, 2, ',', '.') ?> €</td></tr>
          <tr><td></td><td class="right">MwSt (<?= number_format($vatRate,2,',','.') ?> %)</td><td class="right"><?= number_format($vatNet, 2, ',', '.') ?> €</td></tr>
        <?php endif; ?>
        <tr><td></td><td class="right">Gesamt</td><td class="right"><?= number_format($total, 2, ',', '.') ?> €</td></tr>
      </tfoot>
    </table>

    <?php if ($pm['label'] || $pm['type'] || $pm['iban'] || $pm['paypal']): ?>
      <h2>Zahlungsweg</h2>
      <div class="box small">
        <?php if ($pm['label']): ?><div><strong><?= htmlspecialchars($pm['label']) ?></strong></div><?php endif; ?>

        <?php if ($pm['type'] === 'bank' || $pm['iban'] || $pm['bic']): ?>
          <?php if ($pm['holder']): ?><div>Kontoinhaber: <?= htmlspecialchars($pm['holder']) ?></div><?php endif; ?>
          <?php if ($pm['bank']): ?><div>Bank: <?= htmlspecialchars($pm['bank']) ?></div><?php endif; ?>
          <?php if ($pm['iban']): ?><div>IBAN: <span class="mono"><?= htmlspecialchars($pm['iban']) ?></span></div><?php endif; ?>
          <?php if ($pm['bic']): ?><div>BIC: <span class="mono"><?= htmlspecialchars($pm['bic']) ?></span></div><?php endif; ?>
        <?php endif; ?>

        <?php if ($pm['type'] === 'paypal' || $pm['paypal']): ?>
          <div>PayPal: <span class="mono"><?= htmlspecialchars($pm['paypal']) ?></span></div>
        <?php endif; ?>

        <?php if ($pm['note']): ?>
          <div class="small" style="margin-top:6px;"><?= htmlspecialchars($pm['note']) ?></div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <p class="small" style="margin-top:14px">
      Zahlungsziel: 14 Tage ab Rechnungsdatum. Bitte unter Angabe der Rechnungsnummer #<?= $iid ?> überweisen.
    </p>

    <?php if ($taxNote !== ''): ?>
      <p class="small" style="margin-top:8px"><em><?= htmlspecialchars($taxNote) ?></em></p>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
