<?php
ob_start();
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';
// ============================================================
//  SOLDYMEG — API Visitas (Analítica básica)
//  Archivo: api/visitas.php
//  Rutas:
//    POST /api/visitas.php          → Registrar visita
//    GET  /api/visitas.php          → Resumen analítico (admin)
//    GET  /api/visitas.php?detalle=1 → Visitas raw
// ============================================================




$method = $_SERVER['REQUEST_METHOD'];
$db     = getDB();

// ────────────────────────────────────────────────
//  POST — Registrar visita desde el frontend
// ────────────────────────────────────────────────
if ($method === 'POST') {
    $body     = getBody();
    $pagina   = clean($body['pagina']    ?? '/');
    $referrer = clean($body['referrer']  ?? '');
    $sesion   = clean($body['sesion_id'] ?? '');

    $db->prepare('
        INSERT INTO visitas (ip, pagina, referrer, user_agent, dispositivo, sesion_id)
        VALUES (?,?,?,?,?,?)
    ')->execute([
        getClientIP(),
        $pagina,
        $referrer ?: null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        detectDevice(),
        $sesion ?: null
    ]);

    jsonSuccess(null, 'Visita registrada');
}

// ────────────────────────────────────────────────
//  GET — Resumen analítico
// ────────────────────────────────────────────────
if ($method === 'GET') {
    $detalle = isset($_GET['detalle']);
    $dias    = max(1, min((int)($_GET['dias'] ?? 30), 365));

    if ($detalle) {
        // Visitas raw paginadas
        $limit  = min((int)($_GET['limit'] ?? 50), 200);
        $offset = (int)($_GET['offset'] ?? 0);
        $stmt = $db->prepare('
            SELECT * FROM visitas
            WHERE creado_en >= DATE_SUB(NOW(), INTERVAL ? DAY)
            ORDER BY creado_en DESC
            LIMIT ? OFFSET ?
        ');
        $stmt->execute([$dias, $limit, $offset]);
        jsonSuccess($stmt->fetchAll());
    }

    // Totales
    $stmt = $db->prepare('
        SELECT COUNT(*)              AS total_visitas,
               COUNT(DISTINCT ip)   AS visitantes_unicos,
               COUNT(DISTINCT sesion_id) AS sesiones
        FROM visitas
        WHERE creado_en >= DATE_SUB(NOW(), INTERVAL ? DAY)
    ');
    $stmt->execute([$dias]);
    $totales = $stmt->fetch();

    // Por dispositivo
    $stmt = $db->prepare('
        SELECT dispositivo, COUNT(*) AS visitas
        FROM visitas
        WHERE creado_en >= DATE_SUB(NOW(), INTERVAL ? DAY)
        GROUP BY dispositivo
    ');
    $stmt->execute([$dias]);
    $dispositivos = $stmt->fetchAll();

    // Por página
    $stmt = $db->prepare('
        SELECT pagina, COUNT(*) AS visitas
        FROM visitas
        WHERE creado_en >= DATE_SUB(NOW(), INTERVAL ? DAY)
        GROUP BY pagina ORDER BY visitas DESC LIMIT 10
    ');
    $stmt->execute([$dias]);
    $paginas = $stmt->fetchAll();

    // Visitas por día (últimos N días)
    $stmt = $db->prepare('
        SELECT DATE(creado_en) AS dia, COUNT(*) AS visitas
        FROM visitas
        WHERE creado_en >= DATE_SUB(NOW(), INTERVAL ? DAY)
        GROUP BY dia ORDER BY dia ASC
    ');
    $stmt->execute([$dias]);
    $porDia = $stmt->fetchAll();

    jsonSuccess([
        'periodo_dias' => $dias,
        'totales'      => $totales,
        'dispositivos' => $dispositivos,
        'paginas_top'  => $paginas,
        'por_dia'      => $porDia,
    ]);
}

jsonError('Método no permitido', 405);
