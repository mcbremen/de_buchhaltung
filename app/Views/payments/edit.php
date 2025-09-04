<div class="container mt-4">
    <h1 class="mb-4">Zahlung bearbeiten</h1>
    <form method="POST" action="?route=payments&action=update&id=<?= htmlspecialchars($payment['id']) ?>">
        <input type="hidden" name="customer_id" value="<?= htmlspecialchars($payment['customer_id']) ?>">

        <div class="form-group">
            <label>Kunde:</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($customer['last_name'] . ', ' . $customer['first_name']) ?>" disabled>
        </div>

        <div class="form-group">
            <label for="payment_date">Zahlungsdatum:</label>
            <input type="date" class="form-control" id="payment_date" name="payment_date" value="<?= htmlspecialchars($payment['payment_date']) ?>" required autofocus>
        </div>

        <div class="form-group">
            <label for="amount">Betrag (€):</label>
            <input type="number" step="0.01" class="form-control" id="amount" name="amount" value="<?= htmlspecialchars($payment['amount']) ?>" required>
        </div>

        <div class="form-group">
            <label for="payment_method">Zahlungsmethode:</label>
            <input type="text" class="form-control" id="payment_method" name="payment_method" value="<?= htmlspecialchars($payment['payment_method'] ?? '') ?>">
        </div>

        <button type="submit" class="btn btn-success">Änderungen speichern</button>
        <a href="?route=accountStatement&customer_id=<?= htmlspecialchars($payment['customer_id']) ?>" class="btn btn-secondary">Abbrechen</a>
    </form>
</div>
