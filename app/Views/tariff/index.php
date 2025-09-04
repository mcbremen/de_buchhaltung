<?php
// app/Views/tariff/index.php
// Stelle sicher, dass der Benutzer angemeldet ist
if (!isset($_SESSION['user'])) {
    header("Location: ?route=login");
    exit;
}

if (!isset($tariffs) || !is_array($tariffs)) { $tariffs = []; } ?>

<div class="container mt-4">
    <h1 class="mb-4">Tarifverwaltung</h1>
    <a href="?route=tariffs&action=create" class="btn btn-primary mb-3">Neuen Tarif hinzufügen</a>
    <table class="table table-striped table-bordered">
        <thead class="thead-dark">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Beschreibung</th>
                <th>Monatliche Gebühr</th>
                <th>Aktionen</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tariffs as $tariff): ?>
            <tr>
                <td><?= htmlspecialchars($tariff['id']) ?></td>
                <td><?= htmlspecialchars($tariff['name']) ?></td>
                <td><?= htmlspecialchars($tariff['description']) ?></td>
                <td><?= htmlspecialchars($tariff['monthly_fee']) ?> €</td>
                <td>
                    <a href="?route=tariffs&action=edit&id=<?= $tariff['id'] ?>" class="btn btn-warning btn-sm">Bearbeiten</a>
                    <a href="?route=tariffs&action=delete&id=<?= $tariff['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Wirklich löschen?');">Löschen</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
