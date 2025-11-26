<?php
// api/workers_disponibles.php — Compatible con esquema GoodSPA
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

$pdo = \Database::connection();

$date = limpiar($_GET['date'] ?? ''); // YYYY-MM-DD
$service_id = isset($_GET['service_id']) ? (int)$_GET['service_id'] : 0;

try {
    // Trabajadoras activas
    $workers = $pdo->query("SELECT id, code, full_name, status, capacity_per_hour FROM workers WHERE status = 'ACTIVE' ORDER BY code ASC")
                   ->fetchAll(PDO::FETCH_ASSOC);

    if (!$date) {
        json_ok(['workers' => $workers]);
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        json_error('Formato de fecha inválido (YYYY-MM-DD).');
    }

    // Determinar duración del slot en minutos
    $slot_minutes = 30; // por defecto 30 min
    $requires_spec = 0; $required_specialty_id = null;
    if ($service_id > 0) {
        $sv = $pdo->prepare("SELECT duration_minutes, requires_specialist, required_specialty_id, status FROM services WHERE id = ? LIMIT 1");
        $sv->execute([$service_id]);
        $service = $sv->fetch(PDO::FETCH_ASSOC);
        if (!$service || $service['status'] !== 'ACTIVE') {
            json_error('Servicio no disponible.');
        }
        $slot_minutes = max(15, (int)$service['duration_minutes']);
        $requires_spec = (int)$service['requires_specialist'];
        $required_specialty_id = $service['required_specialty_id'];
    }

    // Filtrar por especialidad si aplica
    $allowedWorkerIds = null;
    if ($requires_spec === 1 && !empty($required_specialty_id)) {
        $wq = $pdo->prepare("SELECT worker_id FROM worker_specialties WHERE specialty_id = ?");
        $wq->execute([$required_specialty_id]);
        $allowedWorkerIds = array_map('intval', $wq->fetchAll(PDO::FETCH_COLUMN));
        if (!$allowedWorkerIds) {
            // nadie cumple; devolver sin disponibilidad
            json_ok(['date' => $date, 'slot_duration_minutes' => $slot_minutes, 'workers' => [], 'disponibilidad' => []]);
        }
    }

    // Working hours del día
    $dayObj = new DateTime($date . ' 00:00:00');
    $dw = (int)$dayObj->format('N'); // 1..7
    $wh = $pdo->prepare('SELECT closed, open_time, close_time FROM working_hours WHERE day_of_week = ? LIMIT 1');
    $wh->execute([$dw]);
    $whRow = $wh->fetch(PDO::FETCH_ASSOC);
    if ($whRow && (int)$whRow['closed'] === 1) {
        json_ok(['date' => $date, 'slot_duration_minutes' => $slot_minutes, 'workers' => $workers, 'disponibilidad' => []]);
    }
    // Si no hay working_hours registrado, asumimos sin límite en este endpoint (el trigger lo validará),
    // pero preferimos devolver disponible vacío si no hay datos para evitar falsas expectativas.
    if (!$whRow) {
        json_ok(['date' => $date, 'slot_duration_minutes' => $slot_minutes, 'workers' => $workers, 'disponibilidad' => []]);
    }

    $openTime = $whRow['open_time'];
    $closeTime = $whRow['close_time'];

    $disponibilidad = [];

    foreach ($workers as $w) {
        $wid = (int)$w['id'];
        if ($allowedWorkerIds !== null && !in_array($wid, $allowedWorkerIds, true)) {
            // no cumple especialidad requerida
            continue;
        }

        // Disponibilidad base del trabajador ese día
        $wa = $pdo->prepare('SELECT start_time, end_time FROM worker_availability WHERE worker_id = ? AND day_of_week = ? AND active = 1 ORDER BY start_time');
        $wa->execute([$wid, $dw]);
        $windows = $wa->fetchAll(PDO::FETCH_ASSOC);
        if (!$windows) {
            continue;
        }

        // Reservas existentes para el día (PENDING/CONFIRMED)
        $rs = $pdo->prepare("SELECT start_datetime, end_datetime FROM reservations WHERE worker_id = ? AND status IN ('PENDING','CONFIRMED') AND DATE(start_datetime) = ?");
        $rs->execute([$wid, $date]);
        $bookings = $rs->fetchAll(PDO::FETCH_ASSOC);

        // Generar slots disponibles intersectando: working_hours + availability windows, evitando solapes
        $workerSlots = [];
        foreach ($windows as $win) {
            // Intersección con working_hours
            $winStart = max($openTime, $win['start_time']);
            $winEnd   = min($closeTime, $win['end_time']);
            if ($winStart >= $winEnd) continue;

            $slotStartObj = new DateTime($date . ' ' . $winStart);
            $limitEndObj  = new DateTime($date . ' ' . $winEnd);
            $interval     = new DateInterval('PT' . max(5, min(60, 30)) . 'M'); // paso de 30 minutos para iterar
            $durInterval  = new DateInterval('PT' . $slot_minutes . 'M');

            for ($cur = clone $slotStartObj; $cur < $limitEndObj; $cur->add($interval)) {
                $slotEnd = (clone $cur)->add($durInterval);
                if ($slotEnd > $limitEndObj) break; // slot debe caber completo

                // Verificar solape con reservas
                $overlap = false;
                $curStr = $cur->format('Y-m-d H:i:s');
                $endStr = $slotEnd->format('Y-m-d H:i:s');
                foreach ($bookings as $b) {
                    if ($curStr < $b['end_datetime'] && $endStr > $b['start_datetime']) {
                        $overlap = true; break;
                    }
                }
                if (!$overlap) {
                    $workerSlots[] = [
                        'start' => $cur->format('H:i'),
                        'end'   => $slotEnd->format('H:i'),
                        'label' => $cur->format('H:i') . ' - ' . $slotEnd->format('H:i'),
                        'available' => true
                    ];
                }
            }
        }

        if (!empty($workerSlots)) {
            $disponibilidad[] = [
                'worker_id' => $wid,
                'worker_code' => $w['code'],
                'worker_name' => $w['full_name'],
                'slots' => $workerSlots
            ];
        }
    }

    json_ok([
        'date' => $date,
        'slot_duration_minutes' => $slot_minutes,
        'workers' => $workers,
        'disponibilidad' => $disponibilidad
    ]);

} catch (Throwable $e) {
    json_error('Error al obtener trabajadoras: ' . $e->getMessage(), 500);
}
