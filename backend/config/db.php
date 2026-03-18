<?php
// ============================================================
//  SOLDYMEG — Configuración de Base de Datos (XAMPP)
// ============================================================

define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'soldymeg_db');
define('DB_USER',    'root');   // XAMPP default
define('DB_PASS',    '');       // XAMPP default (sin password)
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT .
           ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // Limpiar cualquier output previo
        if (ob_get_level()) ob_clean();
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        echo json_encode([
            'success' => false,
            'error'   => 'Error de conexión a la base de datos: ' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    return $pdo;
}
