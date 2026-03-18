<?php
// ============================================================
//  SOLDYMEG — Helpers globales
//  Archivo: config/helpers.php
// ============================================================

// ── CORS ────────────────────────────────────────────────────
// Cambiar '*' por el dominio real en producción, ej: 'https://soldymeg.com'
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    http_response_code(204);
    exit;
}

// ── JSON helper ─────────────────────────────────────────────
function jsonResponse(mixed $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonError(string $mensaje, int $status = 400): void {
    jsonResponse(['success' => false, 'error' => $mensaje], $status);
}

function jsonSuccess(mixed $data = null, string $mensaje = 'OK'): void {
    jsonResponse(['success' => true, 'mensaje' => $mensaje, 'data' => $data]);
}

// ── Sanitización ─────────────────────────────────────────────
function clean(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}

function getBody(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

// ── IP del visitante ─────────────────────────────────────────
function getClientIP(): string {
    foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            return explode(',', $_SERVER[$key])[0];
        }
    }
    return '0.0.0.0';
}

// ── Detectar dispositivo ─────────────────────────────────────
function detectDevice(): string {
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (str_contains($ua, 'tablet') || str_contains($ua, 'ipad')) return 'tablet';
    if (preg_match('/mobile|android|iphone|ipod/', $ua))            return 'mobile';
    if ($ua === '')                                                  return 'unknown';
    return 'desktop';
}
