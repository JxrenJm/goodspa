<?php
// api/create_worker.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

$pdo = \Database::connection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Método no permitido', 405);

iniciar_sesion();
if (!isset($_SESSION['user']) || strtoupper(($_SESSION['user']['role'] ?? '')) !== 'ADMIN') json_error('Acceso denegado', 403);

$code = limpiar($_POST['code'] ?? '');
$full_name = limpiar($_POST['full_name'] ?? ($_POST['name'] ?? ''));
$capacity_per_hour = (int)($_POST['capacity_per_hour'] ?? 1);
$status = strtoupper(limpiar($_POST['status'] ?? 'ACTIVE'));
if (!in_array($status, ['ACTIVE','INACTIVE'])) $status = 'ACTIVE';
if ($capacity_per_hour < 1 || $capacity_per_hour > 10) $capacity_per_hour = 1;

if (!$code || !$full_name) json_error('Faltan campos.');

try {
    $stmt = $pdo->prepare('SELECT id FROM workers WHERE code = ? LIMIT 1');
    $stmt->execute([$code]);
    if ($stmt->fetch()) json_error('Código ya existe');

    $ins = $pdo->prepare('INSERT INTO workers (code, full_name, status, capacity_per_hour) VALUES (?, ?, ?, ?)');
    $ins->execute([$code, $full_name, $status, $capacity_per_hour]);
    json_ok(['message' => 'Trabajadora creada correctamente']);
} catch (Exception $e) {
    json_error('Error interno: ' . $e->getMessage(), 500);
}
