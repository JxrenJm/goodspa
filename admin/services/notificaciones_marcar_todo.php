<?php
require_once "../../includes/auth_admin.php";
require_once "../../includes/db.php";

$pdo->query("UPDATE notifications SET is_read = 1");

echo "OK";
