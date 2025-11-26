<?php
// api/enviar_modificacion.php — Compatible con esquema GoodSPA
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

$pdo = \Database::connection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido', 405);
}

$reservation_id = (int)($_POST['reservation_id'] ?? 0);
$requested_dt   = trim((string)($_POST['requested_start_datetime'] ?? ''));
// compat: aceptar new_date + new_time
if ($requested_dt === '') {
    $new_date = trim((string)($_POST['new_date'] ?? ''));
    $new_time = trim((string)($_POST['new_time'] ?? ''));
    if ($new_date && $new_time) {
        $requested_dt = $new_date . ' ' . $new_time . ':00';
    }
}
$reason = substr(trim((string)($_POST['reason'] ?? 'Cambio de horario solicitado')), 0, 255);

if ($reservation_id <= 0 || $requested_dt === '') {
    json_error('Faltan datos: reservation_id y requested_start_datetime (o new_date + new_time).');
}

// Validar formato datetime simple
if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $requested_dt)) {
    json_error('Formato de fecha/hora inválido. Use YYYY-MM-DD HH:MM:SS');
}

try {
    // Verificar existencia de la reserva
    $st = $pdo->prepare('SELECT id, uuid, worker_id, service_id, start_datetime, duration_minutes, status FROM reservations WHERE id = ? LIMIT 1');
    $st->execute([$reservation_id]);
    $res = $st->fetch(PDO::FETCH_ASSOC);
    if (!$res) {
        json_error('Reserva no encontrada.');
    }

    // Insertar solicitud de modificación
    $ins = $pdo->prepare("INSERT INTO modification_requests (reservation_id, requested_start_datetime, reason, status) VALUES (?, ?, ?, 'PENDING')");
    $ins->execute([$reservation_id, $requested_dt, $reason]);
    $reqId = (int)$pdo->lastInsertId();

    // Notificar al admin
    $payload = json_encode([
        'modification_id' => $reqId,
        'reservation_id' => (int)$reservation_id,
        'requested_start_datetime' => $requested_dt,
        'status' => 'PENDING',
        'type' => 'MODIFICATION'
    ]);
    $pdo->prepare("INSERT INTO notifications (type, payload) VALUES ('MODIFICATION', ?)")->execute([$payload]);

    json_ok(['message' => 'Solicitud enviada', 'modification_id' => $reqId]);

} catch (Throwable $e) {
    json_error('Error al enviar modificación: ' . $e->getMessage(), 500);
}
