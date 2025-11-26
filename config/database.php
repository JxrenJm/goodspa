<?php
/**
 * GoodSPA — Configuración de conexión PDO
 * Autor: ChatGPT
 */

if (!defined('GOODSPA_SECURE')) {
    define('GOODSPA_SECURE', true);
}

class Database {
    private static $instance = null;

    private const DB_HOST = "localhost";
    private const DB_NAME = "goodspa";
    private const DB_USER = "root";
    private const DB_PASS = "";
    private const DB_CHARSET = "utf8mb4";

    /**
     * Retorna instancia PDO única (Singleton)
     */
    public static function connection() {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . self::DB_HOST .
                       ";dbname=" . self::DB_NAME .
                       ";charset=" . self::DB_CHARSET;

                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_TIMEOUT            => 5,
                ];

                self::$instance = new PDO($dsn, self::DB_USER, self::DB_PASS, $options);

            } catch (PDOException $e) {
                self::logError("DATABASE ERROR", $e->getMessage());
                http_response_code(500);
                die(json_encode([
                    "ok" => false,
                    "error" => "Error interno de conexión a la base de datos."
                ]));
            }
        }

        return self::$instance;
    }

    /**
     * Registrar errores en logs/local
     */
    private static function logError($type, $message) {
        $dir = __DIR__ . "/../logs";
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        $file = $dir . "/error_log.txt";
        $time = date("Y-m-d H:i:s");

        file_put_contents($file, "[$time][$type] $message\n", FILE_APPEND);
    }
}

// --- Compatibilidad retroactiva ---
// Proveer variables y objetos que el código existente espera: $pdo, $db->getConnection(), $config->pdo
try {
    $pdo = Database::connection();
} catch (Exception $e) {
    // Si la conexión falla, dejamos $pdo indefinido para que el código anterior maneje el error
}

class DBWrapper {
    public function getConnection() {
        return Database::connection();
    }
}

$db = new DBWrapper();
$config = new stdClass();
$config->pdo = isset($pdo) ? $pdo : null;
