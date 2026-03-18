<?php
ob_start();
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';
// ============================================================
//  SOLDYMEG — API Clientes
//  Archivo: api/clientes.php
//  Rutas:
//    GET  /api/clientes.php          → Listar clientes (admin)
//    GET  /api/clientes.php?id=X     → Detalle + cotizaciones
//    PUT  /api/clientes.php?id=X     → Actualizar cliente
// ============================================================




$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$db     = getDB();

// ────────────────────────────────────────────────
//  GET — Listar
// ────────────────────────────────────────────────
if ($method === 'GET' && !$id) {
    $limit  = min((int)($_GET['limit'] ?? 20), 100);
    $offset = (int)($_GET['offset'] ?? 0);
    $buscar = clean($_GET['q'] ?? '');

    $where  = $buscar ? 'WHERE nombre LIKE ? OR email LIKE ? OR empresa LIKE ?' : '';
    $params = $buscar ? ["%$buscar%", "%$buscar%", "%$buscar%"] : [];
    $params[] = $limit;
    $params[] = $offset;

    $stmt = $db->prepare("
        SELECT c.*, COUNT(cot.id) AS total_cotizaciones
        FROM clientes c
        LEFT JOIN cotizaciones cot ON cot.cliente_id = c.id
        $where
        GROUP BY c.id
        ORDER BY c.creado_en DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute($params);
    jsonSuccess($stmt->fetchAll());
}

// ────────────────────────────────────────────────
//  GET ?id=X — Detalle con historial de cotizaciones
// ────────────────────────────────────────────────
if ($method === 'GET' && $id) {
    $stmt = $db->prepare('SELECT * FROM clientes WHERE id = ?');
    $stmt->execute([$id]);
    $cliente = $stmt->fetch();
    if (!$cliente) jsonError('Cliente no encontrado', 404);

    $stmt = $db->prepare('
        SELECT id, servicio, descripcion, estado, presupuesto, creado_en
        FROM cotizaciones WHERE cliente_id = ? ORDER BY creado_en DESC
    ');
    $stmt->execute([$id]);
    $cliente['cotizaciones'] = $stmt->fetchAll();

    jsonSuccess($cliente);
}

// ────────────────────────────────────────────────
//  PUT ?id=X — Actualizar cliente
// ────────────────────────────────────────────────
if ($method === 'PUT' && $id) {
    $body   = getBody();
    $campos = ['nombre','empresa','telefono','ciudad','activo'];
    $sets = []; $params = [];
    foreach ($campos as $campo) {
        if (array_key_exists($campo, $body)) {
            $sets[]   = "$campo = ?";
            $params[] = clean((string)$body[$campo]);
        }
    }
    if (empty($sets)) jsonError('Nada que actualizar');
    $params[] = $id;
    $db->prepare('UPDATE clientes SET ' . implode(', ', $sets) . ' WHERE id = ?')
       ->execute($params);
    jsonSuccess(null, 'Cliente actualizado');
}

jsonError('Método no permitido', 405);
