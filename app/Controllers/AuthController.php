<?php
// app/Controllers/AuthController.php

require_once __DIR__ . '/../Helpers/Database.php';

class AuthController {
    public function loginProcess() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Eingaben validieren
            $username = trim($_POST['username']);
            $password = $_POST['password'];

            // Datenbankverbindung
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM users WHERE username = :username");
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();
            $user = $stmt->fetch();

            // Passwort prüfen
            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'role' => $user['role']
                ];
                session_regenerate_id(true);

                header("Location: ?route=dashboard");
                exit;
            } else {
                $error = "Falscher Benutzername oder Passwort.";
            }
        }

        include __DIR__ . '/../Views/auth/login.php';
    }

    public function logout() {
        session_start();
        session_unset();
        session_destroy();

        setcookie(session_name(), '', time() - 3600, '/');

        header("Location: ?route=login");
        exit;
    }
}
