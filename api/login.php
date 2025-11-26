<?php
// login.php (API)
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

$pdo = \Database::connection();

iniciar_sesion();

$email = limpiar($_POST['email'] ?? '');
$pass  = $_POST['password'] ?? '';

if (!$email || !$pass) {
    json_error('Faltan credenciales.');
}

if (!validar_email($email)) {
    json_error('Formato de correo no válido.');
}

try {
    $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$u || $u['status'] !== 'ACTIVE' || !password_verify($pass, $u['password_hash'])) {
        json_error('Credenciales inválidas o usuario inactivo.');
    }

    // crear sesión
    $_SESSION['user'] = [
        'id' => $u['id'],
        'name' => $u['name'],
        'email' => $u['email'],
        'role' => $u['role']
    ];

    json_ok(['message' => 'Inicio de sesión correcto', 'user' => $_SESSION['user']]);
} catch (Exception $e) {
    json_error('Error interno al autenticar: ' . $e->getMessage(), 500);
}
