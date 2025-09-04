<?php
// app/Views/reports/receivables.php
if (!isset($_SESSION['user'])) { header("Location: ?route=login"); exit; }

// Helper in der View
if (!function_exists('eur')) {
    function eur($v){ return number_format((float)$v, 2, ',', '.').' €'; }
}
if (!function_exists('ym_human')) {
    function ym_human($ym){
        // "YYYY-MM" -> "MM/YYYY"
        if (preg_match('~^(\d{4})-(\d{2})$~', $ym, $m)) return $m[2].'/'.$m[1];
        return htmlspecialchars($ym);
    }
}

// Eingabewerte für Formular (kommen aus Controller)
$yearFrom = isset($_REQUEST['year_from']) ? (int)$_REQUEST['year_from'] : (int)date('Y');
$yearTo   = isset($_REQUEST['year_to'])   ? (int)$_REQUEST['year_to']   : (int)date('Y');
$onlyOpen = !empty($_REQUEST['only_open']);

// $overview: [ym, contracts, count, sum, income]
// $detailYm
// $detailTariffs: [tariff, cnt, sum]
// $detailManual:  ['cnt','sum']
// $detailPaysByMethod: [method, cnt, sum]
// $detailPaysTotal: ['cnt','sum']
?>
<style>
  /* Kartenrahmen mit runden Ecken */
  .table-card { border:1px solid #dee2e6; border-radius:.5rem; overflow:hidden; margin-bottom:1rem; }
  .table-card .card-head { background:#f8f9fa; border-bottom:1px solid #dee2e6; }
  .table-card .table { margin-bottom:0; }
</style>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h2 class="mb-0">Monatsübersicht</h2>
  <div class="text-muted">Angemeldet: <?= htmlspecialchars($_SESSION['user']['username'] ?? '') ?></div>
</div>

<form class="row g-2 mb-3" method="get">
  <input type="hidden" name="route" value="reports">
  <div class="col-auto">
    <label class="form-label">Von Jahr</label>
    <input type="number" class="form-control" name="year_from" value="<?= (int)$yearFrom ?>" min="1900" max="2100" step="1">
  </div>
  <div class="col-auto">
    <label class="form-label">Bis Jahr</label>
    <input type="number" class="form-control" name="year_to" value="<?= (int)$yearTo ?>" min="1900" max="2100" step="1">
  </div>
  <div class="col-auto d-flex align-items-end">
    <div class="form-check">
      <input class="form-check-input" type="checkbox" id="only_open" name="only_open" <?= $onlyOpen?'checked':'' ?>>
      <label class="form-check-label" for="only_open">nur offene/überfällige</label>
    </div>
  </div>
  <div class="col-auto d-flex align-items-end">
    <button class="btn btn-primary">Anwenden</button>
  </div>
  <div class="col-auto d-flex align-items-end">
    <a class="btn btn-outline-secondary" href="?route=reports">Zurücksetzen</a>
  </div>
</form>

<!-- Monatsübersicht -->
<div class="table-card">
  <div class="card-head p-3 fw-bold">Monatsübersicht</div>
  <div class="table-responsive">
    <table class="table table-striped align-middle">
      <thead>
        <tr>
          <th>Monat</th>
          <th>Verträge</th>
          <th>Anzahl</th>
          <th class="text-end">Forderungen</th>
          <th class="text-end">Einnahmen</th>
          <th style="width:100px"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($overview)): ?>
          <tr><td colspan="6" class="text-muted">Keine Daten.</td></tr>
        <?php else: foreach ($overview as $row): ?>
          <tr>
            <td><?= ym_human($row['ym']) ?></td>
            <td><?= (int)$row['contracts'] ?></td>
            <td><?= (int)$row['count'] ?></td>
            <td class="text-end"><?= eur($row['sum']) ?></td>
            <td class="text-end"><?= eur($row['income']) ?></td>
            <td class="text-end">
              <a class="btn btn-outline-secondary btn-sm"
                 href="?route=reports&year_from=<?= (int)$yearFrom ?>&year_to=<?= (int)$yearTo ?>&only_open=<?= $onlyOpen?'1':'0' ?>&detail=<?= urlencode($row['ym']) ?>">
                Details
              </a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Detailbereich: Rechnungen -->
<div class="table-card">
  <div class="card-head p-3 fw-bold">
    Forderungen für <?= $detailYm ? htmlspecialchars(ym_human($detailYm)) : '…' ?>
  </div>
  <div class="table-responsive">
    <table class="table table-striped align-middle">
      <thead>
        <tr>
          <th>Tarif</th>
          <th class="text-end">Anzahl</th>
          <th class="text-end">Summe</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$detailYm): ?>
          <tr><td colspan="3" class="text-muted">Kein Monat ausgewählt.</td></tr>
        <?php else: ?>
          <?php if (empty($detailTariffs) && (int)$detailManual['cnt'] === 0): ?>
            <tr><td colspan="3" class="text-muted">Keine Daten für diesen Monat.</td></tr>
          <?php else: ?>
            <?php foreach ($detailTariffs as $t): ?>
              <tr>
                <td><?= htmlspecialchars($t['tariff']) ?></td>
                <td class="text-end"><?= (int)$t['cnt'] ?></td>
                <td class="text-end"><?= eur($t['sum']) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if ((int)$detailManual['cnt'] > 0): ?>
              <tr class="table-active">
                <td><em>Einmalrechnungen</em></td>
                <td class="text-end"><?= (int)$detailManual['cnt'] ?></td>
                <td class="text-end"><?= eur($detailManual['sum']) ?></td>
              </tr>
            <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Detailbereich: Zahlungen im Monat (nach Zahldatum) -->
<?php if (!empty($detailYm)): ?>
  <div class="table-card">
    <div class="card-head p-3 fw-bold">
      Zahlungen für <?= htmlspecialchars(ym_human($detailYm)) ?>
    </div>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>Methode</th>
            <th class="text-end">Anzahl</th>
            <th class="text-end">Summe</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($detailPaysByMethod)): ?>
            <tr><td colspan="3" class="text-muted">Keine Zahlungen in diesem Monat.</td></tr>
          <?php else: foreach ($detailPaysByMethod as $p): ?>
            <tr>
              <td><?= htmlspecialchars($p['method']) ?></td>
              <td class="text-end"><?= (int)$p['cnt'] ?></td>
              <td class="text-end"><?= eur($p['sum']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
        <tfoot>
          <tr class="table-active">
            <th>Gesamt</th>
            <th class="text-end"><?= (int)$detailPaysTotal['cnt'] ?></th>
            <th class="text-end"><?= eur($detailPaysTotal['sum']) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
<?php endif; ?>
