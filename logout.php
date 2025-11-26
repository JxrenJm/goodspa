<?php
// logout.php — cerrar sesión GoodSPA
session_start();

// Elimina todas las variables de sesión
$_SESSION = [];

// Destruye la sesión
session_destroy();

// Redirige al login
header("Location: login.php");
exit;
