<?php
require_once "../../includes/auth_admin.php";
require_once "../../includes/db.php";

$id = 1;
$fields = [
    "spa_name", "email", "phone", "address",
    "open_hour", "close_hour", "max_reservas_dia",
    "auto_message"
];

// Obtener valores
$data = [];
foreach ($fields as $f) {
    $data[$f] = $_POST[$f] ?? null;
}

$data["notifications_enabled"] = isset($_POST["notifications_enabled"]) ? 1 : 0;
$data["maintenance_mode"] = isset($_POST["maintenance_mode"]) ? 1 : 0;

// Manejo del logo
$logoPath = null;

if (!empty($_FILES["logo"]["name"])) {
    $dir = "../../uploads/logo/";
    if (!is_dir($dir)) mkdir($dir, 0777, true);

    $ext = pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION);
    $fileName = "logo_" . time() . "." . $ext;

    $logoPath = "uploads/logo/" . $fileName;

    move_uploaded_file($_FILES["logo"]["tmp_name"], "../../" . $logoPath);

    $data["logo"] = $logoPath;
}

$sql = "UPDATE settings SET
    spa_name = :spa_name,
    email = :email,
    phone = :phone,
    address = :address,
    open_hour = :open_hour,
    close_hour = :close_hour,
    max_reservas_dia = :max_reservas_dia,
    auto_message = :auto_message,
    notifications_enabled = :notifications_enabled,
    maintenance_mode = :maintenance_mode";

if ($logoPath) {
    $sql .= ", logo = :logo";
}

$sql .= " WHERE id = $id";

$stmt = $pdo->prepare($sql);
$stmt->execute($data);

echo "Ajustes guardados correctamente.";
