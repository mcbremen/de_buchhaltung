<?php
// app/Views/payments/add.php

// Sicherstellen, dass der Benutzer eingeloggt ist
if (!isset($_SESSION['user'])) {
    header("Location: ?route=login");
    exit;
}

// Kundendaten abrufen
$customer_id = $_POST['customer_id'] ?? null;

if (!$customer_id) {
    die("Fehler: Keine Kunden-ID angegeben.");
}
?>

<div class="container mt-4">
    <h1 class="mb-4">Neue Zahlung hinzufügen</h1>
    <form method="POST" action="?route=payments&action=store">
        <input type="hidden" name="customer_id" value="<?= htmlspecialchars($customer_id) ?>">

        <div class="form-group">
            <label>Kunde:</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($customer['last_name'] . ', ' . $customer['first_name']) ?>" disabled>
        </div>

        <div class="form-group">
            <label for="payment_date">Zahlungsdatum:</label>
            <input type="date" class="form-control" id="payment_date" name="payment_date" required autofocus>
        </div>

        <div class="form-group">
            <label for="amount">Betrag (€):</label>
            <input type="number" step="0.01" class="form-control" id="amount" name="amount" required>
        </div>

        <div class="form-group">
            <label for="payment_method">Zahlungsmethode:</label>
            <input type="text" class="form-control" id="payment_method" name="payment_method">
        </div>

        <button type="submit" class="btn btn-success">Speichern</button>
        <a href="?route=accountStatement&customer_id=<?= htmlspecialchars($customer_id) ?>" class="btn btn-secondary">Abbrechen</a>
    </form>
</div>


