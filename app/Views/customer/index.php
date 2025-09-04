<?php
// app/Views/customer/index.php
if (!isset($_SESSION['user'])) { header("Location: ?route=login"); exit; }

// $customers -> Kundenliste
$rows = isset($customers) ? $customers : [];
// Optional: vom Controller geliefert (siehe Hinweis oben)
$contractsByCustomer = $contractsByCustomer ?? [];

// kleine Helper
function tel_href($phone) {
    $raw = trim((string)$phone);
    if ($raw === '') return '';
    $href = preg_replace('/[^0-9+]/', '', $raw);
    return $href ? ('tel:' . $href) : '';
}
function is_active_contract(?string $start, ?string $end): bool {
    $today = date('Y-m-d');
    if (!$start) return false;
    if ($start > $today) return false;
    if ($end && $end < $today) return false;
    return true;
}
?>
<style>
  /* freundlichere Headline statt hartem Schwarz */
  .page-title{
    font-size: 1.75rem;
    font-weight: 600;
    color: #334155; /* softes dunkelgrau/blau */
  }
  /* kleine, luftige Badges für Verträge */
  .chip {
    display:inline-block; padding:.15rem .4rem; border-radius:.5rem;
    border:1px solid #dee2e6; font-size:.8rem; margin:.1rem .2rem .1rem 0;
    background:#f8f9fa;
  }
  .chip .state { margin-left:.25rem; }
  .chip .state.active { color:#0f5132; background:#d1e7dd; border-radius:.35rem; padding:.05rem .25rem; }
  .chip .state.inactive { color:#664d03; background:#fff3cd; border-radius:.35rem; padding:.05rem .25rem; }
  /* Spalte Aktionen: Buttons minimal enger */
  .table .btn { padding: .25rem .45rem; }
</style>

<div class="container-xxl">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="page-title mb-0">Kundenverwaltung</h1>
    <a href="?route=customers&action=create" class="btn btn-primary">
      Neuen Kunden hinzufügen
    </a>
  </div>

  <!-- Suche -->
  <div class="mb-2">
    <label for="customerSearch" class="form-label">Suche (Name, E-Mail, Telefon, IBAN, Adresse, ID)</label>
    <input id="customerSearch" type="search" class="form-control"
           placeholder="z. B. Müller, anna@example.com, 0151…">
  </div>
  <div class="text-muted small mb-3" id="customerMeta"></div>

  <div class="table-responsive">
    <table class="table table-striped table-bordered align-middle table-sm" id="customersTable">
      <thead class="table-dark">
        <tr>
          <th style="width:60px">#</th>
          <th style="min-width:220px">Kunde</th>
          <th style="min-width:220px">E-Mail</th>
          <th style="min-width:140px">Telefon</th>
          <th style="min-width:260px">Verträge</th>
          <th style="width:180px">Aktionen</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="6" class="text-muted">Keine Kunden gefunden.</td></tr>
      <?php else: ?>
        <?php foreach ($rows as $i => $c):
          $first  = $c['first_name'] ?? $c['vorname'] ?? '';
          $last   = $c['last_name']  ?? $c['nachname'] ?? '';
          $name   = trim($last . ', ' . $first);
          $email  = $c['email']  ?? '';
          $phone  = $c['phone']  ?? ($c['telefon'] ?? '');
          $iban   = $c['iban']   ?? '';
          $street = $c['street'] ?? ($c['strasse'] ?? '');
          $zip    = $c['zip']    ?? ($c['plz'] ?? '');
          $city   = $c['city']   ?? ($c['ort'] ?? '');
          $custId = (int)($c['id'] ?? 0);

          $telLink = tel_href($phone);

          // Verträge dieses Kunden
          $cContracts = $contractsByCustomer[$custId] ?? [];
          // Für die Suche: Tarife / IDs mit in den Index
          $contractsIndexBits = [];
          foreach ($cContracts as $cc) {
            $contractsIndexBits[] = 'V#'.$cc['id'].' '.$cc['tariff_name'].' '.$cc['start_date'].' '.$cc['end_date'];
          }

          $idx = implode(' ', array_filter([
            '#'.$custId, $name, $email, $phone, $iban, $street, $zip, $city, implode(' ', $contractsIndexBits)
          ]));
        ?>
        <tr data-index="<?= htmlspecialchars($idx) ?>">
          <td class="__rowno"><?= $i+1 ?></td>

          <td><?= htmlspecialchars($name) ?></td>

          <td>
            <?php if ($email): ?>
              <a href="mailto:<?= htmlspecialchars($email) ?>"><?= htmlspecialchars($email) ?></a>
            <?php else: ?>
              <span class="text-muted">–</span>
            <?php endif; ?>
          </td>

          <td>
            <?php if ($telLink): ?>
              <a href="<?= htmlspecialchars($telLink) ?>"><?= htmlspecialchars($phone) ?></a>
            <?php else: ?>
              <span class="text-muted">–</span>
            <?php endif; ?>
          </td>

          <td>
            <?php if (empty($cContracts)): ?>
              <span class="text-muted">–</span>
            <?php else: ?>
              <?php foreach ($cContracts as $cc):
                $active = is_active_contract($cc['start_date'] ?? null, $cc['end_date'] ?? null);
              ?>
                <span class="chip" title="ID <?= (int)$cc['id'] ?>, Laufzeit: <?= htmlspecialchars(($cc['start_date'] ?? '–').' – '.($cc['end_date'] ?? '')) ?>">
                  V#<?= (int)$cc['id'] ?> · <?= htmlspecialchars($cc['tariff_name'] ?? 'Tarif') ?>
                  <span class="state <?= $active ? 'active' : 'inactive' ?>">
                    <?= $active ? 'aktiv' : 'inaktiv' ?>
                  </span>
                </span>
              <?php endforeach; ?>
            <?php endif; ?>
          </td>

          <td class="text-nowrap">
            <!-- Buchhaltung -->
            <a href="?route=accountStatement&customer_id=<?= $custId ?>"
               class="btn btn-outline-primary btn-sm me-1" title="Buchhaltung">
              <i class="bi bi-journal-text"></i>
            </a>
            <!-- Bearbeiten -->
            <a href="?route=customers&action=edit&id=<?= $custId ?>"
               class="btn btn-outline-success btn-sm me-1" title="Bearbeiten">
              <i class="bi bi-pencil"></i>
            </a>
            <!-- Löschen -->
            <a href="?route=customers&action=delete&id=<?= $custId ?>"
               class="btn btn-outline-danger btn-sm"
               onclick="return confirm('Wirklich löschen?');" title="Löschen">
              <i class="bi bi-trash"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
// Live-Suche + dynamische Neunummerierung der sichtbaren Zeilen
(function(){
  var input = document.getElementById('customerSearch');
  var meta  = document.getElementById('customerMeta');
  var tbody = document.querySelector('#customersTable tbody');
  if (!input || !tbody) return;

  function norm(s){ return (s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,''); }
  function getParam(name){
    var m = new RegExp('[?&]'+name+'=([^&]*)').exec(location.search);
    return m ? decodeURIComponent(m[1].replace(/\+/g,'%20')) : '';
  }
  function setParam(value){
    try {
      var url = new URL(window.location.href);
      if (value) url.searchParams.set('q', value); else url.searchParams.delete('q');
      if (!url.searchParams.get('route')) url.searchParams.set('route','customers');
      history.replaceState(null, '', url.toString());
    } catch(e){}
  }

  function renumberVisible(){
    var n = 1;
    tbody.querySelectorAll('tr').forEach(function(tr){
      if (tr.style.display !== 'none') {
        var cell = tr.querySelector('td.__rowno');
        if (cell) cell.textContent = n++;
      }
    });
  }

  function filter(){
    var q = norm(input.value);
    var rows = tbody.querySelectorAll('tr');
    var total=0, visible=0;

    rows.forEach(function(tr){
      var idx = tr.getAttribute('data-index');
      if (!idx) { tr.style.display = (q==='' ? '' : 'none'); return; }
      total++;
      var hit = (q==='') || norm(idx).indexOf(q) !== -1;
      tr.style.display = hit ? '' : 'none';
      if (hit) visible++;
    });

    renumberVisible();

    if (meta) {
      meta.textContent = (q==='')
        ? (total ? (total+' Einträge') : '')
        : (visible+' Treffer für „'+input.value+'“');
    }
    setParam(input.value.trim());
  }

  // Initial aus URL ?q= übernehmen
  var initial = getParam('q');
  if (initial) input.value = initial;

  filter();                    // initial
  input.addEventListener('input', filter);
})();
</script>
