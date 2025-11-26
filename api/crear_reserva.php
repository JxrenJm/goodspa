<?php
// api/crear_reserva.php — Compatible con esquema GoodSPA
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

$pdo = \Database::connection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido', 405);
}

// Datos de entrada
$client_name   = limpiar($_POST['client_name'] ?? '');
$client_doc    = limpiar($_POST['client_document'] ?? ($_POST['client_doc'] ?? ''));
$client_email  = limpiar($_POST['client_email'] ?? '');
$client_phone  = limpiar($_POST['client_phone'] ?? '');
$worker_id     = (int)($_POST['worker_id'] ?? 0);
$service_id    = (int)($_POST['service_id'] ?? 0);
$date          = limpiar($_POST['date'] ?? ''); // YYYY-MM-DD
$time          = limpiar($_POST['time'] ?? ''); // HH:MM
$duration_min  = (int)($_POST['duration_minutes'] ?? 0);

if (!$client_name || !$worker_id || !$service_id || !$date || !$time) {
    json_error('Faltan campos obligatorios: nombre, fecha, hora, trabajadora y servicio.');
}

// Validaciones simples de formato
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    json_error('Formato de fecha inválido (YYYY-MM-DD).');
}
if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
    json_error('Formato de hora inválido (HH:MM).');
}
if (!fecha_futura($date)) {
    json_error('La fecha debe ser hoy o una fecha futura.');
}

try {
    // 1) Validar trabajadora
    $st = $pdo->prepare('SELECT id, status FROM workers WHERE id = ? LIMIT 1');
    $st->execute([$worker_id]);
    $worker = $st->fetch(PDO::FETCH_ASSOC);
    if (!$worker || $worker['status'] !== 'ACTIVE') {
        json_error('Trabajadora no encontrada o inactiva.');
    }

    // 2) Validar servicio
    $sv = $pdo->prepare('SELECT id, duration_minutes, requires_specialist, required_specialty_id, status FROM services WHERE id = ? LIMIT 1');
    $sv->execute([$service_id]);
    $service = $sv->fetch(PDO::FETCH_ASSOC);
    if (!$service || $service['status'] !== 'ACTIVE') {
        json_error('Servicio no disponible.');
    }
    if ($duration_min < 1) {
        $duration_min = (int)$service['duration_minutes'];
    }
    if ($duration_min < 1) {
        json_error('Duración inválida.');
    }

    // 3) Construir fechas de reserva
    $start_datetime = $date . ' ' . $time . ':00';
    $start_obj = new DateTime($start_datetime);
    $end_obj = (clone $start_obj)->add(new DateInterval('PT' . $duration_min . 'M'));
    $end_datetime = $end_obj->format('Y-m-d H:i:s');

    // 4) Validar horario general (working_hours)
    // El trigger usa WEEKDAY(start_datetime)+1 (1..7). En PHP: date('N') va 1..7 (Lunes=1)
    $dw = (int)$start_obj->format('N');
    $wh = $pdo->prepare('SELECT closed, open_time, close_time FROM working_hours WHERE day_of_week = ? LIMIT 1');
    $wh->execute([$dw]);
    $whRow = $wh->fetch(PDO::FETCH_ASSOC);
    if ($whRow && (int)$whRow['closed'] === 1) {
        json_error('Spa cerrado en este día.');
    }
    if ($whRow) {
        $start_t = $start_obj->format('H:i:s');
        if ($start_t < $whRow['open_time'] || $end_obj->format('H:i:s') > $whRow['close_time']) {
            json_error('Reserva fuera del horario de atención.');
        }
    }

    // 5) Validar disponibilidad específica del trabajador (worker_availability)
    $wa = $pdo->prepare('SELECT COUNT(*) FROM worker_availability WHERE worker_id = ? AND day_of_week = ? AND active = 1 AND TIME(?) >= start_time AND TIME(?) <= end_time');
    $wa->execute([$worker_id, $dw, $start_obj->format('H:i:s'), $end_obj->format('H:i:s')]);
    if ((int)$wa->fetchColumn() === 0) {
        json_error('Trabajadora no disponible en ese horario.');
    }

    // 6) Validar especialidad requerida (si aplica)
    if ((int)$service['requires_specialist'] === 1 && !empty($service['required_specialty_id'])) {
        $chk = $pdo->prepare('SELECT 1 FROM worker_specialties WHERE worker_id = ? AND specialty_id = ? LIMIT 1');
        $chk->execute([$worker_id, $service['required_specialty_id']]);
        if (!$chk->fetch()) {
            json_error('La trabajadora no posee la especialidad requerida para este servicio.');
        }
    }

    // 7) Validar solape con otras reservas
    $ov = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE worker_id = ? AND status IN ('PENDING','CONFIRMED') AND (? < end_datetime AND ? > start_datetime)");
    $ov->execute([$worker_id, $start_datetime, $end_datetime]);
    if ((int)$ov->fetchColumn() > 0) {
        json_error('Existe solapamiento con otra reserva.');
    }

    // 8) Subir comprobante si viene
    $payment_path = null;
    if (isset($_FILES['payment_receipt']) && $_FILES['payment_receipt']['error'] === UPLOAD_ERR_OK) {
        $payment_path = guardar_archivo($_FILES['payment_receipt'], 'pago_');
    }

    // 9) Crear reserva
    $uuid = generar_uuid();
    $ins = $pdo->prepare('INSERT INTO reservations (uuid, customer_id, client_name, client_document, client_phone, client_email, worker_id, service_id, start_datetime, duration_minutes, payment_receipt_path, status) VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')');
    $ins->execute([$uuid, $client_name, $client_doc ?: null, $client_phone ?: null, $client_email ?: null, $worker_id, $service_id, $start_datetime, $duration_min, $payment_path]);
    $reservation_id = (int)$pdo->lastInsertId();

    // 10) Notificación
    $payload = json_encode([
        'reservation_id'   => $reservation_id,
        'uuid'             => $uuid,
        'type'             => 'NEW_RESERVATION',
        'client_name'      => $client_name,
        'start_datetime'   => $start_datetime,
        'duration_minutes' => $duration_min
    ]);
    $pdo->prepare("INSERT INTO notifications (type, payload) VALUES ('NEW_RESERVATION', ?)")->execute([$payload]);

    json_ok(['message' => 'Reserva creada', 'id' => $reservation_id, 'uuid' => $uuid]);

} catch (Throwable $e) {
    json_error('Error interno al crear reserva: ' . $e->getMessage(), 500);
}
