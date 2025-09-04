<?php
// app/Views/customer/edit.php
if (!isset($_SESSION['user'])) {
    header("Location: ?route=login");
    exit;
}
?>

<div class="container mt-4">
    <h1 class="mb-4 text-center">Kunde bearbeiten</h1>

    <form method="POST" action="?route=customers&action=update&id=<?= htmlspecialchars($customer['id']) ?>" class="needs-validation bg-light p-4 rounded shadow-sm" novalidate>
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="last_name" class="form-label">Nachname:</label>
                    <input type="text" class="form-control" id="last_name" name="last_name" value="<?= htmlspecialchars($customer['last_name'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="first_name" class="form-label">Vorname:</label>
                    <input type="text" class="form-control" id="first_name" name="first_name" value="<?= htmlspecialchars($customer['first_name'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="street" class="form-label">Straße:</label>
                    <input type="text" class="form-control" id="street" name="street" value="<?= htmlspecialchars($customer['street'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="house_number" class="form-label">Hausnummer:</label>
                    <input type="text" class="form-control" id="house_number" name="house_number" value="<?= htmlspecialchars($customer['house_number'] ?? '') ?>" required>
                </div>
            </div>

            <div class="col-md-6">
                <div class="mb-3">
                    <label for="postal_code" class="form-label">PLZ:</label>
                    <input type="text" class="form-control" id="postal_code" name="postal_code" value="<?= htmlspecialchars($customer['postal_code'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="city" class="form-label">Ort:</label>
                    <input type="text" class="form-control" id="city" name="city" value="<?= htmlspecialchars($customer['city'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">E-Mail:</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($customer['email'] ?? '') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">Telefon:</label>
                    <input type="text" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>">
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label for="notice" class="form-label">Notiz:</label>
            <textarea class="form-control" id="notice" name="notice" rows="3"><?= htmlspecialchars($customer['notice'] ?? '') ?></textarea>
        </div>

        <div class="text-center">
            <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-lg"></i> Änderungen speichern</button>
            <a href="?route=customers" class="btn btn-secondary px-4"><i class="bi bi-arrow-left"></i> Abbrechen</a>
        </div>
    </form>
</div>
