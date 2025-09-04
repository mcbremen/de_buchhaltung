<?php
// app/Views/contract/index.php
if (!isset($_SESSION['user'])) { header("Location: ?route=login"); exit; }
?>
<style>
  .page-title{
    font-size: 1.75rem;
    font-weight: 600;
    color: #334155; /* softes dunkelgrau/blau */
  }
</style>

<div class="container-xxl mt-4"><!-- breiter als .container -->
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="page-title mb-0">Vertragsverwaltung</h1>
    <a href="?route=contracts&action=create" class="btn btn-primary">Neuen Vertrag hinzufügen</a>
  </div>

  <!-- Live-Suche (ohne Form, filtert clientseitig) -->
  <div class="mb-2">
    <label for="contractSearch" class="form-label">Suche (Kunde, Tarif, Beschreibung, Notiz, ID)</label>
    <input id="contractSearch" type="search" class="form-control"
           placeholder="z. B. Müller, Klavier, #12 …">
  </div>
  <div class="text-muted small mb-3" id="searchMeta"></div>

  <div class="table-responsive">
    <table class="table table-striped table-bordered table-sm" id="contractsTable">
      <thead class="thead-dark">
        <tr>
          <th style="width:60px">ID</th>
          <th style="min-width:200px">Kunde</th>
          <th style="min-width:160px">Tarif</th>
          <th>Beschreibung</th>
          <th style="min-width:90px">
            <abbr title="Abrechnungsintervall (Monate)">Int.</abbr>
          </th>
          <th style="min-width:120px">Beginn</th>
          <th style="min-width:120px">Ende</th>
          <th>Notizen</th>
          <th style="width:160px">Aktionen</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($contracts)): ?>
        <tr><td colspan="9" class="text-muted">Keine Verträge gefunden.</td></tr>
      <?php else: ?>
        <?php foreach ($contracts as $c):
          $kunde = trim(($c['last_name'] ?? '').', '.($c['first_name'] ?? ''));
          $intervalMonths = (string)($c['billing_period_months'] ?? '');
          $filterIndex = implode(' ', [
            '#'.($c['id'] ?? ''),
            $kunde,
            ($c['tariff_name'] ?? ''),
            ($c['tariff_description'] ?? ''),
            $intervalMonths,                 // Intervallzahl in der Suche
            ($c['notices'] ?? '')
          ]);
        ?>
        <tr data-index="<?= htmlspecialchars($filterIndex) ?>">
          <td><?= htmlspecialchars($c['id']) ?></td>
          <td><?= htmlspecialchars($kunde) ?></td>
          <td><?= htmlspecialchars($c['tariff_name']) ?></td>
          <td><?= htmlspecialchars($c['tariff_description']) ?></td>
          <td><?= htmlspecialchars($intervalMonths) ?></td>
          <td><?= htmlspecialchars($c['start_date']) ?></td>
          <td><?= htmlspecialchars($c['end_date'] ?? '-') ?></td>
          <td><?= htmlspecialchars($c['notices'] ?? '-') ?></td>
          <td class="text-nowrap">
            <!-- Bearbeiten (grün) -->
            <a href="?route=contracts&action=edit&id=<?= (int)$c['id'] ?>"
               class="btn btn-outline-success btn-sm me-1" title="Bearbeiten">
              <i class="bi bi-pencil"></i>
            </a>
            <!-- Abrechnen / Rückwirkend (blau) -->
            <a href="?route=contracts&action=invoices&id=<?= (int)$c['id'] ?>"
               class="btn btn-outline-primary btn-sm me-1" title="Rechnungen / Rückwirkend abrechnen">
              <i class="bi bi-receipt"></i>
            </a>
            <!-- Löschen (rot) -->
            <a href="?route=contracts&action=delete&id=<?= (int)$c['id'] ?>"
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
// Reusable Live-Search für Tabellenzeilen mit data-index
(function(){
  var input  = document.getElementById('contractSearch');
  var table  = document.getElementById('contractsTable');
  var tbody  = table ? table.querySelector('tbody') : null;
  var meta   = document.getElementById('searchMeta');
  if (!input || !tbody) return;

  function getParam(name){
    var m = new RegExp('[?&]'+name+'=([^&]*)').exec(location.search);
    return m ? decodeURIComponent(m[1].replace(/\+/g,'%20')) : '';
  }
  function setParam(name, value){
    var url = new URL(window.location.href);
    if (value) url.searchParams.set(name, value); else url.searchParams.delete(name);
    if (!url.searchParams.get('route')) url.searchParams.set('route','contracts');
    history.replaceState(null, '', url.toString());
  }
  function norm(s){ return (s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,''); }

  function filter(){
    var q = norm(input.value);
    var rows = tbody.querySelectorAll('tr');
    var total = 0, visible = 0;

    rows.forEach(function(tr){
      var idx = tr.getAttribute('data-index');
      if (!idx) { tr.style.display = (q==='' ? '' : 'none'); return; }
      total++;
      var hit = (q === '') || norm(idx).indexOf(q) !== -1;
      tr.style.display = hit ? '' : 'none';
      if (hit) visible++;
    });

    meta.textContent = (q === '')
      ? (total ? (total + ' Verträge') : '')
      : (visible + ' Treffer für „' + input.value + '“');

    setParam('q', input.value.trim());
  }

  // Initial aus URL ?q= lesen
  var initial = getParam('q');
  if (initial) { input.value = initial; }

  // Sofort filtern (auch wenn q leer ist, damit Zähler gesetzt wird)
  filter();

  // Live filtern beim Tippen
  input.addEventListener('input', filter);
})();
</script>
