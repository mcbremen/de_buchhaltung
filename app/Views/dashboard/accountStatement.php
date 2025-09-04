<?php
// app/Views/dashboard/accountStatement.php
if (!isset($_SESSION['user'])) { header("Location: ?route=login"); exit; }

$customerName = trim(($customer['first_name'] ?? '').' '.($customer['last_name'] ?? ''));
if ($customerName === '') $customerName = $customer['name'] ?? 'Unbekannter Kunde';

$sumInv = isset($totalInvoices) ? (float)$totalInvoices : array_sum(array_map('floatval', array_column($invoices ?? [], 'amount')));
$sumPay = isset($totalPayments) ? (float)$totalPayments : array_sum(array_map('floatval', array_column($payments ?? [], 'amount')));
$balance      = $sumPay - $sumInv;
$today        = date('d.m.Y');
$balanceColor = ($balance >= 0) ? 'text-success' : 'text-danger';

function badge_status($s){
  $s = strtolower((string)$s);
  switch ($s) {
    case 'paid':    return '<span class="badge bg-success">bezahlt</span>';
    case 'partial': return '<span class="badge bg-warning text-dark">teilbezahlt</span>';
    case 'overdue': return '<span class="badge bg-danger">überfällig</span>';
    default:        return '<span class="badge bg-secondary">offen</span>';
  }
}
function type_badge($inv){
  $kind = strtolower($inv['kind'] ?? '');
  if ($kind === 'manual') return '<span class="badge bg-info text-dark">Einmal</span>';
  if (!empty($inv['contract_id'])) return '<span class="badge bg-secondary">Vertrag</span>';
  return '<span class="badge bg-info text-dark">Einmal</span>';
}
?>
<style>
  /* freundlichere Headline statt hartem Schwarz */
  .page-title{
    font-size: 1.75rem;
    font-weight: 600;
    color: #334155; /* softes dunkelgrau/blau */
  }
</style>
<div class="container-xxl">
	<div class="d-flex justify-content-between align-items-center mb-3">
		<h1 class="page-title mb-0">Übersicht für <?= htmlspecialchars($customerName) ?></h1>
	</div>


  <?php if (isset($_GET['rebuild'])): ?>
    <?php if ($_GET['rebuild'] === 'ok'): ?>
      <div class="alert alert-success">Rechnungsstatus wurde neu berechnet.</div>
    <?php elseif ($_GET['rebuild'] === 'err'): ?>
      <div class="alert alert-danger">Fehler bei der Neuberechnung<?= isset($_GET['msg']) ? ': '.htmlspecialchars($_GET['msg']) : '' ?>.</div>
    <?php endif; ?>
  <?php endif; ?>

	<div class="d-flex justify-content-between align-items-center mb-3">
	  <h5 page-title mb-0">
		Kontostand am <?= $today ?>:
		  <span class="<?= $balanceColor ?>"><?= number_format($balance, 2, ',', '.') ?> €</span>
	  </h5>
	</div>

  <!-- Aktionen: Reihenfolge + Farben + Abstände -->
  <div class="mb-3">
	  <!-- PDF Export -->
	  <a class="btn btn-primary" 
		 href="?route=accountStatement&action=pdf&customer_id=<?= (int)$customer['id'] ?>" target="kontoauszug">
		 PDF
	  </a>
  
    <a href="?route=invoices&action=create_manual&customer_id=<?= (int)$customer['id'] ?>"
       class="btn btn-primary mr-2">Einmalrechnung erfassen</a>

    <form method="POST" action="?route=payments&action=add" class="d-inline mr-2">
      <input type="hidden" name="customer_id" value="<?= (int)$customer['id'] ?>">
      <button type="submit" class="btn btn-success">Zahlung hinzufügen</button>
    </form>

    <form method="POST" action="?route=receivables.rebuild" class="d-inline mr-2"
          onsubmit="return confirm('Status der Rechnungen für diesen Kunden neu berechnen?');">
      <input type="hidden" name="customer_id" value="<?= (int)$customer['id'] ?>">
      <button type="submit" class="btn btn-info text-white">Status neu berechnen</button>
    </form>

    <a href="?route=dashboard" class="btn btn-secondary">Zurück</a>
  </div>
	<div class="table-responsive">
	  <table class="table table-striped table-bordered table-sm">
		<thead>
		  <tr class="table-active">
			<th colspan="5">Rechnungen</th>
			<th colspan="5">Zahlungen</th>
		  </tr>
		  <tr class="thead-dark">
			<th >Datum</th>
			<th class="text-nowrap">Betrag</th>
			<th>Typ</th>
			<th>Beschreibung</th>
			<th style="width:120px">Aktionen</th>

			<th>ID</th>
			<th class="text-nowrap">Datum</th>
			<th class="text-nowrap">Betrag</th>
			<th>Zahlungsmethode</th>
			<th style="width:140px">Aktionen</th>
		  </tr>
		</thead>
		<tbody>
		  <?php
		  $invList = $invoices ?? [];
		  $payList = $payments ?? [];
		  $maxRows = max(count($invList), count($payList));

		  for ($i=0; $i<$maxRows; $i++):
			echo '<tr>';

			/* ---- RECHNUNGEN ---- */
			if (isset($invList[$i])) {
			  $inv   = $invList[$i];
			  $iid   = (int)($inv['id'] ?? 0);
			  $amt   = isset($inv['amount']) ? (float)$inv['amount'] : 0.0;
			  $date  = $inv['invoice_date'] ?? '';
			  $desc  = trim($inv['description'] ?? '');
			  $cId   = $inv['contract_id'] ?? null;
			  $per   = $inv['invoice_period'] ?? (substr($date,0,7) ?: '');
			  $tname = $inv['tariff_name'] ?? '';

			  // Beschreibung:
			  $label = !empty($cId)
				? ('Vertrag Nr. '.(int)$cId.'; '.($tname !== '' ? $tname : 'Tarif unbekannt').'; '.$per)
				: ($desc !== '' ? $desc : '-');

			  echo '<td class="text-nowrap">'.htmlspecialchars($date).'</td>';
			  echo '<td class="text-nowrap">'.number_format($amt, 2, ',', '.').' €</td>';
			  echo '<td>'.badge_status($inv['status'] ?? '').' '.type_badge($inv).'</td>';
			  echo '<td>'.htmlspecialchars($label).'</td>';

			  echo '<td class="text-nowrap">
					  <a href="?route=invoices&action=edit&id='.$iid.'" class="btn btn-sm btn-outline-primary mr-2" title="Bearbeiten">
						<i class="bi bi-pencil"></i>
					  </a>
					  <form method="post" action="?route=invoices&action=delete&id='.$iid.'" class="d-inline"
							onsubmit="return confirm(\'Rechnung wirklich löschen? Zugeordnete Teilzahlungen werden freigegeben und ggf. neu verteilt.\');">
						<button class="btn btn-sm btn-outline-danger" title="Löschen">
						  <i class="bi bi-trash"></i>
						</button>
					  </form>
					</td>';
			} else {
			  echo '<td></td><td></td><td></td><td></td><td></td>';
			}

			/* ---- ZAHLUNGEN ---- */
			if (isset($payList[$i])) {
			  $pay    = $payList[$i];
			  $pid    = (int)($pay['id'] ?? 0);
			  $pDate  = $pay['payment_date'] ?? '';
			  $pAmt   = isset($pay['amount']) ? (float)$pay['amount'] : 0.0;
			  $method = $pay['payment_method'] ?? '-';

			  echo '<td>'.$pid.'</td>';
			  echo '<td class="text-nowrap">'.htmlspecialchars($pDate).'</td>';
			  echo '<td class="text-nowrap">'.number_format($pAmt, 2, ',', '.').' €</td>';
			  echo '<td>'.htmlspecialchars($method).'</td>';
			  echo '<td class="text-nowrap">
					  <a href="?route=payments&action=edit&id='.$pid.'" class="btn btn-warning btn-sm mr-2" title="Bearbeiten">
						<i class="bi bi-pencil"></i>
					  </a>
					  <form method="post" action="?route=payments&action=delete" class="d-inline"
							onsubmit="return confirm(\'Diese Zahlung wirklich löschen? Die Zuordnung zu Rechnungen wird rückgängig gemacht.\');">
						<input type="hidden" name="id" value="'.$pid.'">
						<button type="submit" class="btn btn-danger btn-sm" title="Löschen">
						  <i class="bi bi-trash"></i>
						</button>
					  </form>
					</td>';
			} else {
			  echo '<td></td><td></td><td></td><td></td><td></td>';
			}

			echo '</tr>';
		  endfor;
		  ?>
		</tbody>
	  </table>
	</div>
</div>
