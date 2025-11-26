<?php
// obtener_reservas.php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

$pdo = \Database::connection();

// Parámetros:
// ?date=YYYY-MM-DD           -> devuelve reservas de ese día
// ?start=YYYY-MM-DD&end=YYYY-MM-DD -> rango (opcional)
// ?admin_mode=1 & estado & worker & cliente -> filtros para admin

$date = limpiar($_GET['date'] ?? '');
$start = limpiar($_GET['start'] ?? '');
$end = limpiar($_GET['end'] ?? '');
$admin_mode = isset($_GET['admin_mode']);
$estado = limpiar($_GET['estado'] ?? '');
$worker = intval($_GET['worker'] ?? 0);
$cliente = limpiar($_GET['cliente'] ?? '');

try {
    $params = [];
    
    // Si es admin_mode y no hay filtros específicos, mostrar TODAS las reservas
    if ($admin_mode) {
        $sql = "SELECT r.*, w.name AS worker_name, u.name AS client_name, u.email AS client_email FROM reservations r 
                JOIN workers w ON w.id = r.worker_id 
                LEFT JOIN users u ON u.id = r.client_id";
        
        $conditions = [];
        if ($estado) { 
            $conditions[] = "r.status = ?"; 
            $params[] = $estado; 
        }
        if ($worker) { 
            $conditions[] = "r.worker_id = ?"; 
            $params[] = $worker; 
        }
        if ($date) { 
            $conditions[] = "r.date = ?"; 
            $params[] = $date; 
        }
        if ($cliente) { 
            $conditions[] = "(r.client_name LIKE ? OR r.client_email LIKE ? OR r.client_doc LIKE ?)"; 
            $params[] = "%$cliente%"; 
            $params[] = "%$cliente%"; 
            $params[] = "%$cliente%"; 
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }
        $sql .= " ORDER BY r.date DESC, r.hour ASC";
    } else {
        // Modo normal: solo reservas de hoy o de la fecha especificada
        if ($date) {
            $sql = "SELECT r.*, w.name AS worker_name FROM reservations r JOIN workers w ON w.id = r.worker_id WHERE r.date = ?";
            $params[] = $date;
        } elseif ($start && $end) {
            $sql = "SELECT r.*, w.name AS worker_name FROM reservations r JOIN workers w ON w.id = r.worker_id WHERE r.date BETWEEN ? AND ?";
            $params[] = $start; 
            $params[] = $end;
        } else {
            // default: hoy
            $sql = "SELECT r.*, w.name AS worker_name FROM reservations r JOIN workers w ON w.id = r.worker_id WHERE r.date = CURDATE()";
        }
        $sql .= " ORDER BY r.date ASC, r.hour ASC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    json_ok(['reservas' => $reservas]);
} catch (Exception $e) {
    json_error('Error al obtener reservas: ' . $e->getMessage(), 500);
}
