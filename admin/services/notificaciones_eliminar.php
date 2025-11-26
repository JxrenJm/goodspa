<?php
require_once "../../includes/auth_admin.php";
require_once "../../includes/db.php";

$id = $_POST["id"] ?? 0;

$stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
$stmt->execute([$id]);

echo "OK";
