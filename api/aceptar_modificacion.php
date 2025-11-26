<?php
// api/aceptar_modificacion.php — Compatible con esquema GoodSPA
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

$pdo = \Database::connection();

function validar_modificacion($pdo, $reservationId, $workerId, $serviceId, $startDt, $durationMin) {
    // Obtener servicio
    $sv = $pdo->prepare('SELECT id, duration_minutes, requires_specialist, required_specialty_id, status FROM services WHERE id = ? LIMIT 1');
    $sv->execute([$serviceId]);
    $service = $sv->fetch(PDO::FETCH_ASSOC);
    if (!$service || $service['status'] !== 'ACTIVE') {
        return 'Servicio no disponible.';
    }
    if ($durationMin < 1) {
        $durationMin = (int)$service['duration_minutes'];
    }
    if ($durationMin < 1) {
        return 'Duración inválida.';
    }

    $start = new DateTime($startDt);
    $end = (clone $start)->add(new DateInterval('PT' . $durationMin . 'M'));

    // Working hours
    $dw = (int)$start->format('N');
    $wh = $pdo->prepare('SELECT closed, open_time, close_time FROM working_hours WHERE day_of_week = ? LIMIT 1');
    $wh->execute([$dw]);
    $whRow = $wh->fetch(PDO::FETCH_ASSOC);
    if ($whRow && (int)$whRow['closed'] === 1) return 'Spa cerrado en ese día.';
    if ($whRow) {
        $st = $start->format('H:i:s');
        if ($st < $whRow['open_time'] || $end->format('H:i:s') > $whRow['close_time']) return 'Reserva fuera del horario de atención.';
    }

    // Disponibilidad del worker
    $wa = $pdo->prepare('SELECT COUNT(*) FROM worker_availability WHERE worker_id = ? AND day_of_week = ? AND active = 1 AND TIME(?) >= start_time AND TIME(?) <= end_time');
    $wa->execute([$workerId, $dw, $start->format('H:i:s'), $end->format('H:i:s')]);
    if ((int)$wa->fetchColumn() === 0) return 'Trabajadora no disponible en ese horario.';

    // Especialidad
    if ((int)$service['requires_specialist'] === 1 && !empty($service['required_specialty_id'])) {
        $chk = $pdo->prepare('SELECT 1 FROM worker_specialties WHERE worker_id = ? AND specialty_id = ? LIMIT 1');
        $chk->execute([$workerId, $service['required_specialty_id']]);
        if (!$chk->fetch()) return 'La trabajadora no posee la especialidad requerida.';
    }

    // Solape (excluye la misma reserva)
    $ov = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE worker_id = ? AND status IN ('PENDING','CONFIRMED') AND id <> ? AND (? < end_datetime AND ? > start_datetime)");
    $ov->execute([$workerId, $reservationId, $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')]);
    if ((int)$ov->fetchColumn() > 0) return 'Existe solapamiento con otra reserva.';

    return true;
}

try {
    // Modo admin_direct: edición directa por uuid
    if (isset($_GET['admin_direct']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $uuid = trim((string)($_POST['uuid'] ?? ''));
        $worker_id = (int)($_POST['worker_id'] ?? 0);
        $service_id = (int)($_POST['service_id'] ?? 0);
        $date = trim((string)($_POST['date'] ?? ''));
        $time = trim((string)($_POST['time'] ?? ''));
        $duration = (int)($_POST['duration_minutes'] ?? 0);
        if (!$uuid || !$worker_id || !$service_id || !$date || !$time) {
            echo json_encode(['ok'=>false,'message'=>'Faltan datos']);
            exit;
        }
        $st = $pdo->prepare('SELECT id FROM reservations WHERE uuid = ? LIMIT 1');
        $st->execute([$uuid]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) { echo json_encode(['ok'=>false,'message'=>'Reserva no encontrada']); exit; }

        $startDt = $date . ' ' . $time . ':00';
        $valid = validar_modificacion($pdo, (int)$r['id'], $worker_id, $service_id, $startDt, $duration);
        if ($valid !== true) { echo json_encode(['ok'=>false,'message'=>$valid]); exit; }

        $upd = $pdo->prepare('UPDATE reservations SET worker_id = ?, service_id = ?, start_datetime = ?, duration_minutes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $upd->execute([$worker_id, $service_id, $startDt, $duration > 0 ? $duration : null, (int)$r['id']]);

        $payload = json_encode(['reservation_id'=>(int)$r['id'],'uuid'=>$uuid,'action'=>'modificacion_admin','type'=>'MODIFICATION']);
        $pdo->prepare("INSERT INTO notifications (type,payload) VALUES ('MODIFICATION', ?)")->execute([$payload]);

        echo json_encode(['ok'=>true,'message'=>'Reserva modificada por admin.']);
        exit;
    }

    // Aprobación por id de modification_request
    if (isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $id = (int)$_GET['id'];
        $mr = $pdo->prepare('SELECT * FROM modification_requests WHERE id = ? LIMIT 1');
        $mr->execute([$id]);
        $req = $mr->fetch(PDO::FETCH_ASSOC);
        if (!$req) { echo json_encode(['ok'=>false,'message'=>'Solicitud no encontrada']); exit; }

        $resSt = $pdo->prepare('SELECT id, worker_id, service_id, duration_minutes FROM reservations WHERE id = ? LIMIT 1');
        $resSt->execute([(int)$req['reservation_id']]);
        $res = $resSt->fetch(PDO::FETCH_ASSOC);
        if (!$res) { echo json_encode(['ok'=>false,'message'=>'Reserva no existe']); exit; }

        $duration = (int)$res['duration_minutes'];
        $startDt = $req['requested_start_datetime'];
        $valid = validar_modificacion($pdo, (int)$res['id'], (int)$res['worker_id'], (int)$res['service_id'], $startDt, $duration);
        if ($valid !== true) { echo json_encode(['ok'=>false,'message'=>$valid]); exit; }

        $upd = $pdo->prepare('UPDATE reservations SET start_datetime = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $upd->execute([$startDt, (int)$res['id']]);
        $pdo->prepare("UPDATE modification_requests SET status = 'APPROVED' WHERE id = ?")->execute([$id]);

        $payload = json_encode(['modification_id'=>$id,'reservation_id'=>(int)$res['id'],'status'=>'APPROVED','type'=>'MODIFICATION']);
        $pdo->prepare("INSERT INTO notifications (type,payload) VALUES ('MODIFICATION', ?)")->execute([$payload]);

        echo json_encode(['ok'=>true,'message'=>'Solicitud aprobada y reserva actualizada.']);
        exit;
    }

    echo json_encode(['ok'=>false,'message'=>'Parámetros inválidos']);
} catch (Throwable $e) {
    echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}
