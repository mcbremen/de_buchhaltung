<?php if (!isset($_SESSION['user'])) { header("Location: ?route=login"); exit; } ?>
<div class="container mt-4">
  <h2>Vertrag #<?= (int)$contract['id'] ?> – Rechnungen & Backfill</h2>
  <div class="text-muted mb-3">
    Kunde: <?= htmlspecialchars(($contract['last_name'] ?? '').', '.($contract['first_name'] ?? '')) ?> ·
    Tarif: <?= htmlspecialchars($contract['tariff_name'] ?? '') ?> (<?= number_format((float)$contract['monthly_fee'],2,',','.') ?> €)
  </div>

  <?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-success">
      <?= (int)$_GET['ok'] ?> Rechnung(en) erzeugt.
      <?php if (isset($_GET['warn']) && $_GET['warn']==='rebuild'): ?>
        <br>Hinweis: Status konnte nicht neu berechnet werden. Bitte manuell ausführen.
      <?php endif; ?>
    </div>
  <?php elseif (isset($_GET['err']) && $_GET['err']==='range'): ?>
    <div class="alert alert-danger">Bitte einen gültigen Zeitraum wählen.</div>
  <?php endif; ?>

  <div class="card border rounded mb-4">
    <div class="card-header bg-light fw-bold">Fehlende Monatsrechnungen erzeugen</div>
    <div class="card-body">
      <form method="post" action="?route=contracts&action=backfill&id=<?= (int)$contract['id'] ?>" class="row g-3 align-items-end">
        <div class="col-sm-3">
          <label class="form-label">Von (YYYY-MM)</label>
          <input type="month" name="from_ym" class="form-control" value="<?= htmlspecialchars($startYm) ?>" required>
        </div>
        <div class="col-sm-3">
          <label class="form-label">Bis (YYYY-MM)</label>
          <input type="month" name="to_ym" class="form-control" value="<?= htmlspecialchars($toYm) ?>" required>
        </div>
        <div class="col-sm-6">
          <div class="form-text">
            Pro-Rata 50 % wird automatisch für den ersten Vertragsmonat angewendet.
          </div>
        </div>
        <div class="col-12">
          <button class="btn btn-primary">Fehlende Rechnungen erzeugen</button>
          <a class="btn btn-outline-secondary" href="?route=contracts&action=edit&id=<?= (int)$contract['id'] ?>">Zurück zum Vertrag</a>
          <a class="btn btn-outline-info" href="?route=accountStatement&customer_id=<?= (int)$contract['customer_id'] ?>">Zum Kontoauszug</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card border rounded">
    <div class="card-header bg-light fw-bold">Vorhandene Rechnungen</div>
    <div class="table-responsive">
      <table class="table table-sm table-striped mb-0 align-middle">
        <thead>
          <tr>
            <th style="width:18%">Rechnungsmonat</th>
            <th style="width:18%">Betrag</th>
            <th style="width:18%">Status</th>
            <th>Quelle</th>
            <th style="width:14%">Aktion</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($invoices)): ?>
          <tr><td colspan="5" class="text-muted">Noch keine Rechnungen.</td></tr>
        <?php else: foreach ($invoices as $r): ?>
          <tr>
            <td><?= htmlspecialchars(date('Y-m', strtotime($r['invoice_date']))) ?></td>
            <td><?= number_format((float)$r['amount'], 2, ',', '.') ?> €</td>
            <td>
              <?php
                $s = strtolower($r['status'] ?? '');
                $badge = $s==='paid' ? 'success' : ($s==='partial' ? 'warning text-dark' : ($s==='overdue'?'danger':'secondary'));
              ?>
              <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars($r['status'] ?? 'open') ?></span>
            </td>
            <td><?= htmlspecialchars($r['origin'] ?? '') ?></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="?route=invoices&action=edit&id=<?= (int)$r['id'] ?>">
                <i class="bi bi-pencil"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
