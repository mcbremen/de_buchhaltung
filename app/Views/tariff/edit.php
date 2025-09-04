<?php
// app/Views/tariff/edit.php
// Stelle sicher, dass der Benutzer angemeldet ist
if (!isset($_SESSION['user'])) {
    header("Location: ?route=login");
    exit;
}
?>
<div class="container mt-4">
    <h1 class="mb-4">Tarif bearbeiten</h1>
    <form method="POST" action="?route=tariffs&action=update&id=<?= htmlspecialchars($tariff['id']) ?>" class="needs-validation" novalidate>
        <div class="form-group">
            <label for="name">Name:</label>
            <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($tariff['name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="description">Beschreibung:</label>
            <textarea class="form-control" id="description" name="description" rows="3" required><?= htmlspecialchars($tariff['description']) ?></textarea>
        </div>
        <div class="form-group">
            <label for="monthly_fee">Monatliche Gebühr (€):</label>
            <input type="number" class="form-control" id="monthly_fee" name="monthly_fee" value="<?= htmlspecialchars($tariff['monthly_fee']) ?>" step="0.01" required>
        </div>
        <button type="submit" class="btn btn-success">Speichern</button>
        <a href="?route=tariffs" class="btn btn-secondary">Abbrechen</a>
    </form>
</div>
