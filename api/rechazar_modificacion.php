<?php
// rechazar_modificacion.php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/funciones.php';

$id = (int)($_POST['id'] ?? 0);
$comment = substr(trim((string)($_POST['admin_comment'] ?? 'Rejected by admin')), 0, 255);

if ($id <= 0) {
    echo json_encode(['ok'=>false,'error'=>'Falta id']);
    exit;
}
try {
    $stmt = $pdo->prepare("UPDATE modification_requests SET status = 'REJECTED', admin_comment = ? WHERE id = ?");
    $stmt->execute([$comment, $id]);

    // notificar
    $payload = json_encode(['modification_id'=>$id,'status'=>'REJECTED','type'=>'MODIFICATION']);
    $pdo->prepare("INSERT INTO notifications (type,payload) VALUES ('MODIFICATION', ?)")->execute([$payload]);

    echo json_encode(['ok'=>true,'message'=>'Solicitud rechazada']);
} catch (Exception $e) {
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
