<?php
// app/Views/dashboard/index.php
if (!isset($_SESSION['user'])) { header("Location: ?route=login"); exit; }

/** Erwartet: $balances = [customer_id, last_name, first_name, balance] */
$rows = isset($balances) ? $balances : [];

// Helpers
function row_name($r){ return trim(($r['last_name'] ?? '').', '.($r['first_name'] ?? '')); }
function row_last($r){ return $r['last_name']  ?? ''; }
function row_first($r){ return $r['first_name'] ?? ''; }
function row_balance($r){ return isset($r['balance']) ? (float)$r['balance'] : 0.0; }

$offen=$ueber=$gleich=[];
foreach ($rows as $r) {
  $b = row_balance($r);
  if ($b < 0)      $offen[] = $r;
  elseif ($b > 0)  $ueber[] = $r;
  else             $gleich[] = $r;
}
// Sortierung
usort($offen, function($a,$b){ $cmp=(row_balance($b)<=>row_balance($a)); if($cmp)return $cmp; $ln=strcasecmp(row_last($a),row_last($b)); return $ln?:strcasecmp(row_first($a),row_first($b)); });
usort($ueber, function($a,$b){ $cmp=(row_balance($b)<=>row_balance($a)); if($cmp)return $cmp; $ln=strcasecmp(row_last($a),row_last($b)); return $ln?:strcasecmp(row_first($a),row_first($b)); });
usort($gleich, function($a,$b){ $ln=strcasecmp(row_last($a),row_last($b)); return $ln?:strcasecmp(row_first($a),row_first($b)); });

function fmt_amount($v){ $abs=number_format(abs($v),2,',','.'); $sign=$v<0?'-':($v>0?'+':''); return $sign.$abs.' €'; }
function cls_amount($v){ if($v<0)return'text-danger fw-semibold'; if($v>0)return'text-success fw-semibold'; return'text-muted'; }
?>
<style>
  /* freundlichere Headline statt hartem Schwarz */
  .page-title{
    font-size: 1.75rem;
    font-weight: 600;
    color: #334155; /* softes dunkelgrau/blau */
  }
</style>

<div class="container mt-4">
	<div class="d-flex justify-content-between align-items-center mb-3">
	  <h1 class="page-title mb-0">Buchhaltung</h1>
	</div>

	<!-- Suche -->
	<div class="mb-4">
	  <label for="accSearch" class="form-label">Suche (Name, Vorname)</label>
	  <input id="accSearch" class="form-control" type="text" placeholder="z. B. Müller">
	</div>

	<div class="d-flex align-items-center justify-content-between mb-3">
	  <h2 class="mb-0"></h2>
	  <form method="POST" action="?route=receivables.rebuild"
			onsubmit="return confirm('Status aller Rechnungen für alle Kunden neu berechnen?');">
		<button class="btn btn-outline-info btn-sm">Status aller Rechnungen neu berechnen</button>
	  </form>
	</div>

	<!-- 1) Offene Kundenkonten -->
	<div class="border rounded mb-4">
	  <div class="p-3 bg-light fw-bold"><center><h5>Offene Kundenkonten</h5></center></div>
	  <div class="table-responsive">
		<table class="table table-sm table-striped mb-0" id="tbl-open">
			<thead>
			  <tr>
				<th style="width:65%">Kunde</th>
				<th class="text-end" style="width:35%">Betrag</th>
			  </tr>
			</thead>
			<tbody>
			  <?php if (empty($offen)): ?>
				<tr class="text-muted"><td colspan="2" class="px-3">Keine offenen Konten.</td></tr>
			  <?php else: foreach ($offen as $r): $b=row_balance($r); ?>
				<tr data-name="<?= htmlspecialchars(row_name($r)) ?>">
				  <td class="px-3">
					<a href="?route=accountStatement&customer_id=<?= (int)($r['customer_id'] ?? 0) ?>">
					  <?= htmlspecialchars(row_name($r)) ?>
					</a>
				  </td>
				  <td class="text-end <?= cls_amount($b) ?> px-3"><?= fmt_amount($b) ?></td>
				</tr>
			  <?php endforeach; endif; ?>
			</tbody>
		  </table>
	  </div>
	</div>

	<!-- Überzahlte Kundenkonten -->
	<div class="border rounded mb-4">
	  <div class="p-3 bg-light fw-bold"><center><h5>Überzahlte Kundenkonten</h5></center></div>
	  <div class="table-responsive">
		<table class="table table-sm table-striped mb-0" id="tbl-over">
		  <thead>
			<tr>
			  <th style="width:65%">Kunde</th>
			  <th class="text-end" style="width:35%">Betrag</th>
			</tr>
		  </thead>
		  <tbody>
			<?php if (empty($ueber)): ?>
			  <tr class="text-muted"><td colspan="2" class="px-3">Keine überzahlten Konten.</td></tr>
			<?php else: foreach ($ueber as $r): $b=row_balance($r); ?>
			  <tr data-name="<?= htmlspecialchars(row_name($r)) ?>">
				<td class="px-3">
				  <a href="?route=accountStatement&customer_id=<?= (int)($r['customer_id'] ?? 0) ?>">
					<?= htmlspecialchars(row_name($r)) ?>
				  </a>
				</td>
				<td class="text-end <?= cls_amount($b) ?> px-3"><?= fmt_amount($b) ?></td>
			  </tr>
			<?php endforeach; endif; ?>
		  </tbody>
		</table>
	  </div>
	</div>

	<!-- Ausgeglichene Kundenkonten
	<div class="border rounded mb-4">
	  <div class="p-3 bg-light fw-bold">Ausgeglichene Kundenkonten</div>
	  <div class="table-responsive">
		<table class="table table-sm table-striped mb-0" id="tbl-zero">
		  <thead>
			<tr>
			  <th style="width:65%">Kunde</th>
			  <th class="text-end" style="width:35%">Betrag</th>
			</tr>
		  </thead>
		  <tbody>
			<?php if (empty($gleich)): ?>
			  <tr class="text-muted"><td colspan="2" class="px-3">Keine ausgeglichenen Konten.</td></tr>
			<?php else: foreach ($gleich as $r): $b=row_balance($r); ?>
			  <tr data-name="<?= htmlspecialchars(row_name($r)) ?>">
				<td class="px-3">
				  <a href="?route=accountStatement&customer_id=<?= (int)($r['customer_id'] ?? 0) ?>">
					<?= htmlspecialchars(row_name($r)) ?>
				  </a>
				</td>
				<td class="text-end <?= cls_amount($b) ?> px-3"><?= fmt_amount($b) ?></td>
			  </tr>
			<?php endforeach; endif; ?>
		  </tbody>
		</table>
	  </div>
	</div> -->
</div>

<script>
// Live-Suche über alle 3 Tabellen
(function(){
  var inp = document.getElementById('accSearch');
  function norm(s){ return (s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,''); }
  function filter(){
    var q = norm(inp.value);
    ['tbl-open','tbl-over','tbl-zero'].forEach(function(id){
      var tbody = document.querySelector('#'+id+' tbody');
      if (!tbody) return;
      var rows = tbody.querySelectorAll('tr');
      var any = false;
      rows.forEach(function(tr){
        if (!tr.hasAttribute('data-name')) { tr.style.display = (q==='' ? '' : 'none'); return; }
        var dn = norm(tr.getAttribute('data-name') || '');
        var hit = q==='' || dn.indexOf(q) !== -1;
        tr.style.display = hit ? '' : 'none';
        if (hit) any = true;
      });
      var emptyRow = tbody.querySelector('tr.__nohits');
      if (!any) {
        if (!emptyRow) {
          var tr = document.createElement('tr'); tr.className='__nohits';
          var td = document.createElement('td'); td.colSpan=2; td.className='text-muted px-3';
          td.textContent = 'Keine Treffer.'; tr.appendChild(td); tbody.appendChild(tr);
        }
      } else if (emptyRow) {
        emptyRow.remove();
      }
    });
  }
  if (inp) inp.addEventListener('input', filter);
})();
</script>
