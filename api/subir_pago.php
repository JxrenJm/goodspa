<?php
// subir_pago.php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . '/../config/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método no permitido', 405);
}

if (!isset($_FILES['payment']) || $_FILES['payment']['error'] !== UPLOAD_ERR_OK) {
    json_error('No se recibió archivo de pago.');
}

try {
    $public = guardar_archivo($_FILES['payment'], 'pago_');
    json_ok(['file' => $public]);
} catch (Exception $e) {
    json_error('Error al guardar archivo: ' . $e->getMessage(), 500);
}
