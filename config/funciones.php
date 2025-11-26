<?php
/**
 * GoodSPA — Funciones globales del sistema
 * Nivel profesional
 */
if (!defined('GOODSPA_SECURE')) {
    define('GOODSPA_SECURE', true);
}

require_once __DIR__ . "/database.php";

/* ============================================================
   UTILIDADES BÁSICAS
   ============================================================ */
function generar_uuid() {
    // UUID v4 formato 36 chars
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // version 4
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // variant
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function limpiar($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function validar_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validar_telefono($t) {
    return preg_match('/^[0-9+\-\s()]{6,20}$/', $t);
}

/* ============================================================
   RESPUESTAS JSON ESTÁNDAR (API nivel profesional)
   ============================================================ */
function json_ok($data = []) {
    $data["ok"] = true;
    header("Content-Type: application/json");
    echo json_encode($data);
    exit;
}

function json_error($msg, $code = 400) {
    http_response_code($code);
    header("Content-Type: application/json");
    echo json_encode(["ok" => false, "error" => $msg]);
    exit;
}

/* ============================================================
   SESIÓN Y AUTH
   ============================================================ */
function iniciar_sesion() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function require_admin() {
    iniciar_sesion();
    $role = strtoupper($_SESSION["user"]["role"] ?? ($_SESSION["user_role"] ?? ''));
    if ($role !== 'ADMIN') {
        header("Location: ../login.php");
        exit;
    }
}

function require_admin_or_receptionist() {
    iniciar_sesion();
    $role = strtoupper($_SESSION["user"]["role"] ?? ($_SESSION["user_role"] ?? ''));
    if (!in_array($role, ["ADMIN", "RECEPTIONIST"])) {
        header("Location: ../login.php");
        exit;
    }
}

/* ============================================================
   LOGGING ESPECIAL PARA OPERACIONES DEL SPA
   ============================================================ */
function escribir_log($categoria, $texto) {
    $dir = __DIR__ . "/../logs";
    if (!is_dir($dir)) mkdir($dir, 0777, true);

    $file = $dir . "/spa_log.txt";
    $time = date("Y-m-d H:i:s");

    file_put_contents($file, "[$time][$categoria] $texto\n", FILE_APPEND);
}

/* ============================================================
   VALIDACIONES EXTRA PARA RESERVAS
   ============================================================ */
function hora_valida($h) {
    $h = intval($h);
    return $h >= 6 && $h <= 22; // validación amplia; la verificación real se hace con working_hours y worker_availability
}

function fecha_futura($date) {
    return strtotime($date) >= strtotime(date("Y-m-d"));
}

/* ============================================================
   MANEJO DE ARCHIVOS SEGURO
   ============================================================ */
function guardar_archivo($file, $prefix = "pago_") {
    $permitidos = ["jpg","jpeg","png","webp","pdf"];
    $maxSize = 5 * 1024 * 1024;

    if ($file["error"] !== 0) json_error("Error al subir archivo.");

    if ($file["size"] > $maxSize) json_error("Archivo supera 5 MB.");

    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

    if (!in_array($ext, $permitidos)) {
        json_error("Formato no permitido. JPG, PNG, WEBP o PDF.");
    }

    $folder = __DIR__ . "/../uploads/pagos";
    if (!is_dir($folder)) mkdir($folder, 0755, true);

    $name = $prefix . str_replace('-', '', generar_uuid()) . "." . $ext;
    $path = $folder . "/" . $name;

    if (!move_uploaded_file($file["tmp_name"], $path)) {
        json_error("No se pudo guardar el archivo.");
    }

    return "uploads/pagos/" . $name;
}

/* ============================================================
   FORMATEADORES
   ============================================================ */
function hora_legible($h) {
    return str_pad($h, 2, "0", STR_PAD_LEFT) . ":00";
}

function fecha_legible($d) {
    return date("d/m/Y", strtotime($d));
}

/* ============================================================
   NOTIFICACIONES (helper)
   Devuelve las últimas notificaciones para el admin
   Parametros: $pdo (opcional) y $limit
   Retorna array de notificaciones con keys: id,type,payload,is_read,created_at
   ============================================================ */
function obtenerNotificacionesAdmin($pdo = null, $limit = 10) {
    try {
        if ($pdo === null) {
            $pdo = \Database::connection();
        }
        $stmt = $pdo->prepare("SELECT id, type, payload, is_read, created_at FROM notifications ORDER BY is_read ASC, created_at DESC LIMIT ?");
        $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // decodificar payload cuando sea JSON
        foreach ($rows as &$r) {
            if (is_string($r['payload'])) {
                $decoded = json_decode($r['payload'], true);
                $r['payload'] = $decoded === null ? $r['payload'] : $decoded;
            }
        }
        return $rows ?: [];
    } catch (Exception $e) {
        // en caso de error, escribir en log y devolver array vacío
        escribir_log('notificaciones', 'Error al obtener notificaciones: ' . $e->getMessage());
        return [];
    }
}
