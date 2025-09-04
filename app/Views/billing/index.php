<?php
// Sicherstellen, dass der Benutzer eingeloggt ist
if (!isset($_SESSION['user'])) {
    header("Location: ?route=login");
    exit;
}

// Aktuelles und vorheriges Jahr berechnen
$currentYear = date("Y");
$previousYear = $currentYear - 1;

// Rechnungsläufe aus der Datenbank abrufen
$billingRunMap = [];
foreach ($billing_runs as $run) {
    $billingRunMap[$run['billing_year']][$run['billing_month']] = true;
}

// Funktionsweise für das Anzeigen von Rechnungsmonaten
function renderBillingTable($year, $billingRunMap) {
    echo "<table class='table table-bordered text-center'>";
    echo "<thead><tr><th>$year</th><th>Status</th></tr></thead><tbody>";

    $months = [
        1 => "Januar", 2 => "Februar", 3 => "März",
        4 => "April", 5 => "Mai", 6 => "Juni",
        7 => "Juli", 8 => "August", 9 => "September",
        10 => "Oktober", 11 => "November", 12 => "Dezember"
    ];

    foreach ($months as $monthNum => $monthName) {
        echo "<tr><td>$monthName</td><td>";

        if (isset($billingRunMap[$year][$monthNum])) {
            // Falls Rechnungslauf existiert, ✅ anzeigen
            echo "<span style='color: green;'>✅</span>";
        } else {
            // Falls Rechnungslauf fehlt, ❌ mit Link anzeigen
            echo "<a href='?route=run_manual_billing&year=$year&month=$monthNum' style='color: red; text-decoration: none;'>❌</a>";
        }

        echo "</td></tr>";
    }

    echo "</tbody></table>";
}
?>

<div class="container mt-4">
    <h1 class="mb-4">Übersicht Rechnungsmonate</h1>
    <p>Klicke auf <span style='color: red;'>❌</span>, um den fehlenden Rechnungslauf durchzuführen.</p>

    <div class="row">
        <div class="col-md-6">
            <?php renderBillingTable($previousYear, $billingRunMap); ?>
        </div>
        <div class="col-md-6">
            <?php renderBillingTable($currentYear, $billingRunMap); ?>
        </div>
    </div>
</div>
