<?php
require_once "../../includes/auth_admin.php";
require_once "../../includes/db.php";

$id = $_POST["id"] ?? 0;

$stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
$stmt->execute([$id]);

echo "OK";
