<?php
// app/Views/customers/create.php
if (!isset($_SESSION['user'])) {
    header("Location: ?route=login");
    exit;
}
?>

<div class="container mt-4">
    <h1 class="mb-4 text-center">Neuen Kunden hinzufügen</h1>

    <form method="POST" action="?route=customers&action=store" class="needs-validation bg-light p-4 rounded shadow-sm" novalidate>
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="last_name" class="form-label">Nachname:</label>
                    <input type="text" class="form-control" id="last_name" name="last_name" required>
                </div>

                <div class="mb-3">
                    <label for="first_name" class="form-label">Vorname:</label>
                    <input type="text" class="form-control" id="first_name" name="first_name" required>
                </div>

                <div class="mb-3">
                    <label for="street" class="form-label">Straße:</label>
                    <input type="text" class="form-control" id="street" name="street" required>
                </div>

                <div class="mb-3">
                    <label for="house_number" class="form-label">Hausnummer:</label>
                    <input type="text" class="form-control" id="house_number" name="house_number" required>
                </div>
            </div>

            <div class="col-md-6">
                <div class="mb-3">
                    <label for="postal_code" class="form-label">PLZ:</label>
                    <input type="text" class="form-control" id="postal_code" name="postal_code" required>
                </div>

                <div class="mb-3">
                    <label for="city" class="form-label">Ort:</label>
                    <input type="text" class="form-control" id="city" name="city" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">E-Mail:</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">Telefon:</label>
                    <input type="text" class="form-control" id="phone" name="phone">
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label for="notice" class="form-label">Notiz:</label>
            <textarea class="form-control" id="notice" name="notice" rows="3"></textarea>
        </div>

        <div class="text-center">
            <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-lg"></i> Speichern</button>
            <a href="?route=customers" class="btn btn-secondary px-4"><i class="bi bi-arrow-left"></i> Abbrechen</a>
        </div>
    </form>
</div>
