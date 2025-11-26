<?php
// api/register_user.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

$pdo = \Database::connection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Método no permitido', 405);

iniciar_sesion();

$name = limpiar($_POST['name'] ?? '');
$email = limpiar($_POST['email'] ?? '');
$pass = $_POST['password'] ?? '';
$role = strtoupper(limpiar($_POST['role'] ?? 'CUSTOMER'));
$allowed = ['ADMIN','RECEPTIONIST','CUSTOMER'];
if (!in_array($role, $allowed)) { $role = 'CUSTOMER'; }

if (!$name || !$email || !$pass) json_error('Faltan campos obligatorios.');
if (!validar_email($email)) json_error('Correo inválido.');

try {
    // si se intenta crear admin, sólo si no existe admin o si quien crea es admin
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'ADMIN'");
    $stmt->execute();
    $adminCount = (int)$stmt->fetchColumn();

    if ($role === 'ADMIN') {
        if ($adminCount > 0) {
            // requerir sesión admin
            if (!isset($_SESSION['user']) || strtoupper(($_SESSION['user']['role'] ?? '')) !== 'ADMIN') {
                json_error('Solo un administrador puede crear otro administrador.', 403);
            }
        }
    }

    // evitar duplicados
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) json_error('Ya existe un usuario con ese correo.');

    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $ins = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status, created_at) VALUES (?, ?, ?, ?, 'ACTIVE', NOW())");
    $ins->execute([$name, $email, $hash, $role]);
    $id = $pdo->lastInsertId();

    json_ok(['message' => 'Usuario creado correctamente.', 'id' => $id]);

} catch (Exception $e) {
    json_error('Error interno: ' . $e->getMessage(), 500);
}
