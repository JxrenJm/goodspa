<?php
// api/cancelar_reserva.php — Compatible con esquema GoodSPA
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

$pdo = \Database::connection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método inválido', 405);
}

$reservation_id = isset($_POST['reserva_id']) ? (int)$_POST['reserva_id'] : (int)($_POST['reservation_id'] ?? 0);
$uuid           = isset($_POST['uuid']) ? trim((string)$_POST['uuid']) : '';
$reason         = isset($_POST['motivo']) ? trim((string)$_POST['motivo']) : trim((string)($_POST['reason'] ?? 'Cancelled'));

if ($reservation_id <= 0 && $uuid === '') {
    json_error('Falta identificador de reserva (id o uuid).');
}

try {
    // Buscar reserva
    if ($reservation_id > 0) {
        $st = $pdo->prepare('SELECT id, uuid, status FROM reservations WHERE id = ? LIMIT 1');
        $st->execute([$reservation_id]);
    } else {
        $st = $pdo->prepare('SELECT id, uuid, status FROM reservations WHERE uuid = ? LIMIT 1');
        $st->execute([$uuid]);
    }

    $res = $st->fetch(PDO::FETCH_ASSOC);
    if (!$res) {
        json_error('Reserva no encontrada.');
    }

    $rid  = (int)$res['id'];
    $ruuid = $res['uuid'];

    // Actualizar estado a CANCELLED
    $up = $pdo->prepare("UPDATE reservations SET status = 'CANCELLED', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $up->execute([$rid]);

    // Notificación
    $payload = json_encode([
        'reservation_id' => $rid,
        'uuid' => $ruuid,
        'type' => 'CANCELLATION',
        'reason' => $reason
    ]);
    $pdo->prepare("INSERT INTO notifications (type, payload) VALUES ('CANCELLATION', ?)")->execute([$payload]);

    json_ok(['message' => 'Reserva cancelada', 'id' => $rid, 'uuid' => $ruuid]);

} catch (Throwable $e) {
    json_error('Error al cancelar reserva: ' . $e->getMessage(), 500);
}
