<?php
header('Content-Type: application/json');
require_once "../config/database.php";
require_once "../config/funciones.php";

$pdo = Database::connection();

$admin_mode = isset($_GET['admin_mode']) ? (int)$_GET['admin_mode'] : 0;
$estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$worker = isset($_GET['worker']) ? $_GET['worker'] : '';
$date = isset($_GET['date']) ? $_GET['date'] : '';
$cliente = isset($_GET['cliente']) ? $_GET['cliente'] : '';

$sql = "SELECT r.*, w.name as worker_name, c.name as client_name, c.email as client_email
        FROM reservas r
        LEFT JOIN workers w ON r.worker_id = w.id
        LEFT JOIN clients c ON r.client_id = c.id
        WHERE 1=1";

if ($admin_mode) {
    if ($estado) $sql .= " AND r.status = :estado";
    if ($worker) $sql .= " AND r.worker_id = :worker";
    if ($date) $sql .= " AND r.date = :date";
    if ($cliente) $sql .= " AND (c.name LIKE :cliente OR c.email LIKE :cliente)";
} else {
    $sql .= " AND r.client_id = :client_id";
}

$sql .= " ORDER BY r.date DESC, r.hour DESC";

$stmt = $pdo->prepare($sql);

if ($admin_mode) {
    if ($estado) $stmt->bindValue(':estado', $estado);
    if ($worker) $stmt->bindValue(':worker', $worker);
    if ($date) $stmt->bindValue(':date', $date);
    if ($cliente) $stmt->bindValue(':cliente', "%$cliente%");
} else {
    $stmt->bindValue(':client_id', $_SESSION['user_id']);
}

$stmt->execute();
$reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['reservas' => $reservas]);
?>
