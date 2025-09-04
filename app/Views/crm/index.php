<?php
// app/Views/crm/index.php
if (!isset($_SESSION['user'])) { header("Location: ?route=login"); exit; }

function fmt_eur($v){ return number_format((float)$v, 2, ',', '.') . ' €'; }
function bal_class($v){
  if ($v < 0) return 'text-danger font-weight-semibold';
  if ($v > 0) return 'text-success font-weight-semibold';
  return 'text-muted';
}

$fActiveMode = $_GET['f_active_mode'] ?? 'all';
$fOpen = (int)($_GET['f_open'] ?? 0);
$q = $_GET['q'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$total = (int)($totalCustomers ?? 0);
$pages = max(1, ceil($total / 25));

// Für Keyset-Links (Rechnungen/Zahlungen) Helper:
$cidSel = isset($selectedCustomer['id']) ? (int)$selectedCustomer['id'] : 0;

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES,'UTF-8'); }
?>
<div class="container-xxl py-3">

  <div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
    <h1 class="mb-0">CRM – Kunden &amp; Verträge</h1>
    <div class="text-muted small">
      <?= (int)$total ?> Kunde<?= $total===1?'':'n' ?> insgesamt
    </div>
  </div>

  <div class="row">
    <!-- linke Spalte -->
    <div class="col-12 col-lg-5 col-xl-4 mb-3">
      <div class="card">
        <div class="card-body pb-2 small">
          <form method="get" class="form">
            <input type="hidden" name="route" value="crm">
            <input type="hidden" name="page" value="1">
            <div class="form-group mb-3">
              <input class="form-control" type="search" name="q" placeholder="Suche: Name, E-Mail …" value="<?= h($q) ?>">
            </div>
            <div class="d-flex flex-wrap align-items-center mb-2">
              <div class="d-flex align-items-center pr-3 mr-3" style="border-right:1px solid #e5e5e5">
                <label class="mb-0 mr-2">Kunden:</label>
                <select class="custom-select custom-select-sm" name="f_active_mode" style="width:auto">
                  <option value="all" <?= $fActiveMode==='all'?'selected':'' ?>>Alle</option>
                  <option value="with" <?= $fActiveMode==='with'?'selected':'' ?>>Mit aktivem Vertrag</option>
                  <option value="without" <?= $fActiveMode==='without'?'selected':'' ?>>Ohne aktiven Vertrag</option>
                </select>
              </div>
              <div class="form-check ml-3">
                <input class="form-check-input" type="checkbox" id="f_open" name="f_open" value="1" <?= $fOpen?'checked':'' ?>>
                <label class="form-check-label" for="f_open">Offene Zahlungen</label>
              </div>
              <div class="ml-auto">
                <a class="btn btn-outline-secondary btn-sm mr-2" href="?route=crm" data-keep-scroll>Reset</a>
                <button class="btn btn-primary btn-sm mr-2" data-keep-scroll>Anwenden</button>
                <a class="btn btn-success btn-sm" href="?route=crm&action=new_customer" data-keep-scroll>Neuer Kunde</a>
              </div>
            </div>
            <div class="text-muted mt-2">Seite <?= (int)($page ?: 1) ?> / <?= (int)$pages ?></div>
          </form>
        </div>

        <div class="table-responsive">
          <table class="table table-hover table-sm align-middle mb-0">
            <thead class="thead-light">
              <tr class="small">
                <th>Kunde</th>
                <th class="text-center">Aktiv</th>
                <th class="text-nowrap">Nächste FA</th>
                <th class="text-right text-nowrap">Kontostand</th>
              </tr>
            </thead>
            <tbody class="small">
            <?php if (empty($customers)): ?>
              <tr><td colspan="4" class="text-muted">Keine Kunden gefunden.</td></tr>
            <?php else: foreach ($customers as $cu): ?>
              <?php
                $isSel = isset($selectedCustomer['id']) && (int)$selectedCustomer['id'] === (int)$cu['id'];
                $link  = '?route=crm'
                       . '&customer_id='.(int)$cu['id']
                       . '&q='.urlencode($q)
                       . '&page='.(int)$page
                       . '&f_active_mode='.urlencode($fActiveMode)
                       . '&f_open='.(int)$fOpen;
                $bal   = (float)($cu['balance'] ?? 0);
                $acc   = '?route=accountStatement&customer_id='.(int)$cu['id'];
              ?>
              <tr class="<?= $isSel ? 'table-primary' : '' ?>">
                <td>
                  <a href="<?= h($link) ?>" class="text-decoration-none" data-keep-scroll>
                    <?= h(($cu['last_name'] ?? '').', '.($cu['first_name'] ?? '')) ?>
                  </a><br>
                  <span class="text-muted">
                    <?= h($cu['email'] ?? '') ?>
                    <?php if (!empty($cu['city'])): ?> · <?= h($cu['city']) ?><?php endif; ?>
                  </span>
                </td>
                <td class="text-center">
                  <span class="badge badge-<?= ((int)$cu['active_contracts']>0)?'success':'secondary' ?>">
                    <?= (int)$cu['active_contracts'] ?>
                  </span>
                </td>
                <td class="text-nowrap">
                  <?= !empty($cu['next_due']) ? Format::dmy($cu['next_due']) : '–' ?>
                </td>
                <td class="text-right">
                  <a class="<?= bal_class($bal) ?> text-decoration-none" href="<?= h($acc) ?>" title="Zum Kontoauszug">
                    <?= ($bal<0?'-':($bal>0?'+':'')) . number_format(abs($bal), 2, ',', '.') ?> €
                  </a>
                </td>
              </tr>
            <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>

        <?php
          $base = '?route=crm'
                . '&q='.urlencode($q)
                . '&f_active_mode='.urlencode($fActiveMode)
                . '&f_open='.(int)$fOpen
                . '&page=';
        ?>
        <div class="card-footer d-flex justify-content-between">
          <a class="btn btn-outline-secondary btn-sm<?= $page<=1?' disabled':'' ?>" href="<?= $base.($page-1) ?>" data-keep-scroll>« Zurück</a>
          <a class="btn btn-outline-secondary btn-sm<?= $page>=$pages?' disabled':'' ?>" href="<?= $base.($page+1) ?>" data-keep-scroll>Weiter »</a>
        </div>
      </div>
    </div>

    <!-- rechte Spalte -->
    <div class="col-12 col-lg-7 col-xl-8">
      <?php if (!empty($_GET['created'])): ?><div class="alert alert-success small">Kunde wurde erfolgreich angelegt.</div><?php endif; ?>
      <?php if (!empty($_GET['updated'])): ?><div class="alert alert-success small">Kundendaten wurden gespeichert.</div><?php endif; ?>
      <?php if (!empty($_GET['created_contract'])): ?><div class="alert alert-success small">Vertrag wurde angelegt.</div><?php endif; ?>
      <?php if (!empty($_GET['updated_contract'])): ?><div class="alert alert-success small">Vertrag wurde gespeichert.</div><?php endif; ?>
      <?php if (!empty($_GET['deleted_contract'])): ?><div class="alert alert-success small">Vertrag wurde gelöscht.</div><?php endif; ?>
      <?php if (!empty($_GET['updated_invoice'])): ?><div class="alert alert-success small">Rechnung wurde gespeichert.</div><?php endif; ?>
      <?php if (!empty($_GET['deleted_invoice'])): ?><div class="alert alert-success small">Rechnung wurde gelöscht.</div><?php endif; ?>
      <?php if (!empty($_GET['updated_payment'])): ?><div class="alert alert-success small">Zahlung wurde gespeichert.</div><?php endif; ?>
      <?php if (!empty($_GET['deleted_payment'])): ?><div class="alert alert-success small">Zahlung wurde gelöscht.</div><?php endif; ?>
      <?php if (!empty($_GET['err'])): ?><div class="alert alert-danger small"><?= h($_GET['err']) ?></div><?php endif; ?>

      <?php if ($mode === 'new_customer' || $mode === 'edit_customer'): ?>
        <?php
          $isEdit = ($mode === 'edit_customer');
          $cu = $formCustomer ?? ['first_name'=>'','last_name'=>'','street'=>'','house_number'=>'','postal_code'=>'','city'=>'','email'=>'','phone'=>'','notice'=>''];
          $actionUrl = $isEdit ? ('?route=crm&action=customer_update&id='.(int)($cu['id'] ?? 0)) : ('?route=crm&action=customer_store');
          $title = $isEdit ? 'Kunde bearbeiten' : 'Neuen Kunden anlegen';
        ?>
        <div class="card small">
          <div class="card-header bg-light font-weight-bold py-2"><?= h($title) ?></div>
          <div class="card-body">
            <form method="post" action="<?= h($actionUrl) ?>">
              <div class="form-row">
                <div class="form-group col-md-6"><label>Nachname</label><input class="form-control form-control-sm" name="last_name" required value="<?= h($cu['last_name']) ?>"></div>
                <div class="form-group col-md-6"><label>Vorname</label><input class="form-control form-control-sm" name="first_name" required value="<?= h($cu['first_name']) ?>"></div>
              </div>
              <div class="form-row">
                <div class="form-group col-md-8"><label>Straße</label><input class="form-control form-control-sm" name="street" value="<?= h($cu['street']) ?>"></div>
                <div class="form-group col-md-4"><label>Nr.</label><input class="form-control form-control-sm" name="house_number" value="<?= h($cu['house_number']) ?>"></div>
              </div>
              <div class="form-row">
                <div class="form-group col-md-3"><label>PLZ</label><input class="form-control form-control-sm" name="postal_code" value="<?= h($cu['postal_code']) ?>"></div>
                <div class="form-group col-md-9"><label>Ort</label><input class="form-control form-control-sm" name="city" value="<?= h($cu['city']) ?>"></div>
              </div>
              <div class="form-row">
                <div class="form-group col-md-6"><label>E-Mail</label><input type="email" class="form-control form-control-sm" name="email" value="<?= h($cu['email']) ?>"></div>
                <div class="form-group col-md-6"><label>Telefon</label><input class="form-control form-control-sm" name="phone" value="<?= h($cu['phone']) ?>"></div>
              </div>
              <div class="form-group"><label>Notiz</label><textarea class="form-control form-control-sm" name="notice" rows="2"><?= h($cu['notice']) ?></textarea></div>
              <div class="d-flex justify-content-between">
                <a class="btn btn-outline-secondary btn-sm" href="?route=crm" data-keep-scroll>Abbrechen</a>
                <button class="btn btn-success btn-sm"><?= $isEdit ? 'Änderungen speichern' : 'Kunde anlegen' ?></button>
              </div>
            </form>
          </div>
        </div>

      <?php elseif ($mode === 'contract_new' || $mode === 'contract_edit'): ?>
        <?php $isEdit = ($mode === 'contract_edit'); include __DIR__ . '/_contract_form.php'; ?>

      <?php elseif ($mode === 'invoice_edit'): ?>
        <?php include __DIR__ . '/_invoice_form.php'; ?>

      <?php elseif ($mode === 'payment_edit'): ?>
        <?php include __DIR__ . '/_payment_form.php'; ?>

      <?php else: ?>
        <?php if (empty($selectedCustomer)): ?>
          <div class="alert alert-info">Wähle links einen Kunden aus, um Details anzuzeigen oder lege <a href="?route=crm&action=new_customer" data-keep-scroll>hier</a> einen neuen Kunden an.</div>
        <?php else: ?>
          <!-- Kundenkopf -->
          <div class="card small mb-3">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-start">
              <?php
                $ln  = trim((string)($selectedCustomer['last_name'] ?? ''));
                $fn  = trim((string)($selectedCustomer['first_name'] ?? ''));
                $em  = trim((string)($selectedCustomer['email'] ?? ''));
                $ph  = trim((string)($selectedCustomer['phone'] ?? ''));
                $st  = trim((string)($selectedCustomer['street'] ?? ''));
                $hn  = trim((string)($selectedCustomer['house_number'] ?? ''));
                $pc  = trim((string)($selectedCustomer['postal_code'] ?? ''));
                $ct  = trim((string)($selectedCustomer['city'] ?? ''));
                $nt  = trim((string)($selectedCustomer['notice'] ?? ''));
                $addrParts = [];
                $line1 = trim($st . ($hn ? ' ' . $hn : '')); if ($line1 !== '') $addrParts[] = $line1;
                $line2 = trim($pc . ($ct ? ' ' . $ct : '')); if ($line2 !== '') $addrParts[] = $line2;
                $address = implode(' · ', $addrParts);
                $cid = (int)$selectedCustomer['id'];
                $balanceVal = (float)($selectedCustomerBalance ?? 0.0);
              ?>
              <div class="mr-3">
                <h2 class="h5 mb-1"><?= h($ln . ', ' . $fn) ?></h2>
                <div class="text-muted">
                  <?php if ($em !== ''): ?><a class="text-muted" href="mailto:<?= h($em) ?>"><?= h($em) ?></a><?php endif; ?>
                  <?php if ($ph !== ''): ?><?= $em!=='' ? ' · ' : '' ?><a class="text-muted" href="tel:<?= h(preg_replace('/\s+/', '', $ph)) ?>"><?= h($ph) ?></a><?php endif; ?>
                  <?php if ($address !== ''): ?><?= ($em!=='' || $ph!=='') ? ' · ' : '' ?><?= h($address) ?><?php endif; ?>
                </div>
                <?php if ($nt !== ''): ?><div class="small text-muted mt-1"><em><?= h($nt) ?></em></div><?php endif; ?>
              </div>
              <div class="text-right ml-auto">
                <div class="text-muted small mb-1">Kontostand</div>
                <a class="<?= ($balanceVal<0?'text-danger font-weight-semibold':($balanceVal>0?'text-success font-weight-semibold':'text-muted')) ?> h5 text-decoration-none d-inline-block mb-2"
                   href="?route=accountStatement&customer_id=<?= $cid ?>" title="Zum Kontoauszug">
                  <?= ($balanceVal<0?'-':($balanceVal>0?'+':'')) . number_format(abs($balanceVal), 2, ',', '.') ?> €
                </a>
                <div class="mt-1">
                  <a class="btn btn-sm btn-outline-success mr-2" href="?route=crm&action=edit_customer&customer_id=<?= $cid ?>" data-keep-scroll>Bearbeiten</a>
                  <a class="btn btn-sm btn-primary mr-2" href="?route=crm&action=contract_new&customer_id=<?= $cid ?>" data-keep-scroll>Neuen Vertrag anlegen</a>
                  <a class="btn btn-sm btn-outline-secondary" href="?route=accountStatement&action=pdf&customer_id=<?= $cid ?>" target="kontoauszug">Kontoauszug (PDF)</a>
                </div>
              </div>
            </div>
          </div>

          <!-- Verträge -->
          <div class="card small mb-3">
            <div class="card-header bg-light font-weight-bold py-2">Verträge (<?= count($contracts) ?>)</div>
            <div class="table-responsive">
              <table class="table table-bordered table-striped table-sm align-middle mb-0">
                <thead class="thead-light">
                  <tr>
                    <th style="width:70px">ID</th>
                    <th>Tarif</th>
                    <th class="text-center">Intervall</th>
                    <th class="text-right">Gebühr</th>
                    <th>Rabatt</th>
                    <th>Beginn–Ende</th>
                    <th>Zuletzt / Nächste</th>
                    <th style="width:220px">Aktionen</th>
                  </tr>
                </thead>
                <tbody>
                <?php if (empty($contracts)): ?>
                  <tr>
                    <td colspan="8">
                      <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Keine Verträge vorhanden.</span>
                        <a class="btn btn-sm btn-primary" href="?route=crm&action=contract_new&customer_id=<?= (int)$selectedCustomer['id'] ?>" data-keep-scroll>Vertrag jetzt anlegen</a>
                      </div>
                    </td>
                  </tr>
                <?php else: foreach ($contracts as $c): ?>
                  <?php
                    $badge = 'secondary';
                    if (($c['status'] ?? '') === 'active') $badge = 'success';
                    elseif (($c['status'] ?? '') === 'terminated') $badge = 'danger';
                    $disc = (float)($c['custom_discount_pct'] ?? 0);
                  ?>
                  <tr>
                    <td>#<?= (int)$c['id'] ?><br><span class="badge badge-<?= $badge ?>"><?= h($c['status'] ?? '-') ?></span></td>
                    <td><?= h($c['tariff_name'] ?? '') ?></td>
                    <td class="text-center"><?= (int)($c['billing_period_months'] ?? 1) ?></td>
                    <td class="text-right"><?= number_format((float)($c['monthly_fee'] ?? 0), 2, ',', '.') ?> €</td>
                    <td><?= $disc > 0 ? (number_format($disc, 2, ',', '.').'%'.(!empty($c['discount_reason']) ? ' · '.h($c['discount_reason']) : '')) : '–' ?></td>
                    <td class="text-nowrap"><?= Format::dmy($c['start_date'] ?? null) ?> – <?= Format::dmy($c['end_date'] ?? null) ?></td>
                    <td class="text-nowrap"><?= Format::dmy($c['last_invoiced_to'] ?? null) ?><?php if (!empty($c['last_invoiced_to'])): ?> / <?php endif; ?><?= Format::dmy($c['next_invoice_date'] ?? null) ?></td>
                    <td class="text-nowrap">
                      <a class="btn btn-sm btn-outline-primary" href="?route=contracts&action=invoices&id=<?= (int)$c['id'] ?>">man. RG-Lauf</a>
                      <a class="btn btn-sm btn-outline-success" href="?route=crm&action=contract_edit&contract_id=<?= (int)$c['id'] ?>&customer_id=<?= (int)$selectedCustomer['id'] ?>" data-keep-scroll>Bearbeiten</a>
                      <a class="btn btn-sm btn-outline-danger" href="?route=crm&action=contract_delete&id=<?= (int)$c['id'] ?>" onclick="return confirm('Vertrag wirklich löschen?');">Löschen</a>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Letzte Rechnungen (Keyset) -->
          <div class="card small mb-3">
            <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
              <span class="font-weight-bold">Letzte Rechnungen</span>
              <span>
                <?php
                  // Links bauen
                  $qsBase = 'route=crm&customer_id='.$cidSel.'&q='.urlencode($q).'&f_active_mode='.urlencode($fActiveMode).'&f_open='.(int)$fOpen.'&page='.$page;
                  if (!empty($invFirst)) {
                    $prevLink = '?'.$qsBase.'&inv_after_date='.urlencode($invFirst['invoice_date']).'&inv_after_id='.(int)$invFirst['id'];
                  }
                  if (!empty($invLast)) {
                    $nextLink = '?'.$qsBase.'&inv_before_date='.urlencode($invLast['invoice_date']).'&inv_before_id='.(int)$invLast['id'];
                  }
                ?>
                <a class="btn btn-outline-secondary btn-sm mr-1<?= !($invHasPrev??false)?' disabled':'' ?>" href="<?= !empty($prevLink)?h($prevLink):'#' ?>" data-keep-scroll>« Neuer</a>
                <a class="btn btn-outline-secondary btn-sm<?= !($invHasNext??false)?' disabled':'' ?>" href="<?= !empty($nextLink)?h($nextLink):'#' ?>" data-keep-scroll>Älter »</a>
              </span>
            </div>
            <div class="table-responsive">
              <table class="table table-bordered table-striped table-sm align-middle mb-0">
                <thead class="thead-light">
                  <tr>
                    <th>Zeitraum</th>
                    <th>Rechn.-Datum</th>
                    <th>Fällig</th>
                    <th class="text-right">Betrag</th>
                    <th>Status</th>
                    <th>Typ</th>
                    <th>Herkunft</th>
                    <th style="width:140px">Aktionen</th>
                  </tr>
                </thead>
                <tbody>
                <?php if (empty($invoices)): ?>
                  <tr><td colspan="8" class="text-muted">Keine Rechnungen vorhanden.</td></tr>
                <?php else: foreach ($invoices as $i): ?>
                  <tr>
                    <td>
                      <a href="?route=invoices&action=pdf&id=<?= (int)$i['id'] ?>&dl=0" class="text-decoration-none" target="pdf">
                        <?php
                          if (!empty($i['period_start']) && !empty($i['period_end'])) {
                              echo h(substr($i['period_start'],0,7).'–'.substr($i['period_end'],0,7));
                          } else {
                              echo h(!empty($i['invoice_month']) ? substr($i['invoice_month'],0,7) : substr((string)$i['invoice_date'],0,7));
                          }
                        ?>
                      </a>
                    </td>
                    <td><?= Format::dmy($i['invoice_date'] ?? '') ?></td>
                    <td><?= Format::dmy($i['due_date'] ?? '') ?></td>
                    <td class="text-right"><?= fmt_eur($i['amount'] ?? 0) ?></td>
                    <td>
                      <?php $st = strtolower((string)($i['status'] ?? 'open')); ?>
                      <?php if ($st==='paid'): ?>
                        <span class="badge badge-success">bezahlt</span>
                      <?php elseif ($st==='partial'): ?>
                        <span class="badge badge-warning text-dark">teilbezahlt</span>
                      <?php elseif ($st==='overdue'): ?>
                        <span class="badge badge-danger">überfällig</span>
                      <?php else: ?>
                        <span class="badge badge-secondary">offen</span>
                      <?php endif; ?>
                    </td>
                    <td><span class="badge badge-info"><?= h($i['kind'] ?? '-') ?></span></td>
                    <td><span class="badge badge-light border"><?= h($i['origin'] ?? '-') ?></span></td>
                    <td class="text-nowrap">
                      <a class="btn btn-sm btn-outline-success mr-1" href="?route=crm&action=invoice_edit&customer_id=<?= $cidSel ?>&id=<?= (int)$i['id'] ?>" data-keep-scroll>Bearbeiten</a>
                      <a class="btn btn-sm btn-outline-danger" href="?route=crm&action=invoice_delete&customer_id=<?= $cidSel ?>&id=<?= (int)$i['id'] ?>" onclick="return confirm('Rechnung wirklich löschen?');">Löschen</a>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Letzte Zahlungen (Keyset) -->
          <div class="card small">
            <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
              <span class="font-weight-bold">Letzte Zahlungen</span>
              <span>
                <?php
                  $qsBase = 'route=crm&customer_id='.$cidSel.'&q='.urlencode($q).'&f_active_mode='.urlencode($fActiveMode).'&f_open='.(int)$fOpen.'&page='.$page;
                  if (!empty($payFirst)) {
                    $prevLink = '?'.$qsBase.'&pay_after_date='.urlencode($payFirst['payment_date']).'&pay_after_id='.(int)$payFirst['id'];
                  }
                  if (!empty($payLast)) {
                    $nextLink = '?'.$qsBase.'&pay_before_date='.urlencode($payLast['payment_date']).'&pay_before_id='.(int)$payLast['id'];
                  }
                ?>
                <a class="btn btn-outline-secondary btn-sm mr-1<?= !($payHasPrev??false)?' disabled':'' ?>" href="<?= !empty($prevLink)?h($prevLink):'#' ?>" data-keep-scroll>« Neuer</a>
                <a class="btn btn-outline-secondary btn-sm<?= !($payHasNext??false)?' disabled':'' ?>" href="<?= !empty($nextLink)?h($nextLink):'#' ?>" data-keep-scroll>Älter »</a>
              </span>
            </div>
            <div class="table-responsive">
              <table class="table table-bordered table-striped table-sm align-middle mb-0">
                <thead class="thead-light">
                  <tr>
                    <th>Zahl.-Datum</th>
                    <th class="text-right">Betrag</th>
                    <th>Methode</th>
                    <th>Notiz</th>
                    <th style="width:140px">Aktionen</th>
                  </tr>
                </thead>
                <tbody>
                <?php if (empty($payments)): ?>
                  <tr><td colspan="5" class="text-muted">Keine Zahlungen vorhanden.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                  <tr>
                    <td><?= Format::dmy($p['payment_date'] ?? '') ?></td>
                    <td class="text-right"><?= fmt_eur($p['amount'] ?? 0) ?></td>
                    <td><?= h($p['payment_method'] ?? '-') ?></td>
                    <td><?= h($p['note'] ?? '') ?></td>
                    <td class="text-nowrap">
                      <a class="btn btn-sm btn-outline-success mr-1" href="?route=crm&action=payment_edit&customer_id=<?= $cidSel ?>&id=<?= (int)$p['id'] ?>" data-keep-scroll>Bearbeiten</a>
                      <a class="btn btn-sm btn-outline-danger" href="?route=crm&action=payment_delete&customer_id=<?= $cidSel ?>&id=<?= (int)$p['id'] ?>" onclick="return confirm('Zahlung wirklich löschen?');">Löschen</a>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>

        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
// Scroll-Position für CRM merken (einfach)
(function(){
  var KEY = 'crmScrollY';
  if (sessionStorage.getItem(KEY)) {
    try { window.scrollTo(0, parseInt(sessionStorage.getItem(KEY),10) || 0); } catch(e){}
  }
  function save(){ try { sessionStorage.setItem(KEY, String(window.scrollY||window.pageYOffset||0)); } catch(e){} }
  window.addEventListener('beforeunload', save);
  document.querySelectorAll('a[data-keep-scroll],button[data-keep-scroll]').forEach(function(el){ el.addEventListener('click', save); });
})();
</script>
