<?php
ob_start();
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';
// ============================================================
//  SOLDYMEG — API Contenido (CMS básico)
//  Archivo: api/contenido.php
//  Rutas:
//    GET  /api/contenido.php?seccion=hero
//    GET  /api/contenido.php?seccion=servicios
//    GET  /api/contenido.php?seccion=nosotros
//    GET  /api/contenido.php?seccion=proceso
//    GET  /api/contenido.php?seccion=contacto
//    GET  /api/contenido.php?seccion=all   → Todo de una vez
//    PUT  /api/contenido.php?seccion=X     → Actualizar (admin)
// ============================================================




$method  = $_SERVER['REQUEST_METHOD'];
$seccion = clean($_GET['seccion'] ?? 'all');
$db      = getDB();

$seccionesValidas = ['hero','servicios','nosotros','proceso','contacto','all'];
if (!in_array($seccion, $seccionesValidas)) jsonError('Sección inválida');

// ────────────────────────────────────────────────
//  GET — Obtener contenido
// ────────────────────────────────────────────────
if ($method === 'GET') {

    $resultado = [];

    if ($seccion === 'hero' || $seccion === 'all') {
        $stmt = $db->query('SELECT * FROM contenido_hero LIMIT 1');
        $resultado['hero'] = $stmt->fetch();
    }

    if ($seccion === 'servicios' || $seccion === 'all') {
        $stmt = $db->query('SELECT * FROM contenido_servicios WHERE activo=1 ORDER BY orden ASC');
        $rows = $stmt->fetchAll();
        // Convertir tags a array
        foreach ($rows as &$row) {
            $row['tags_array'] = $row['tags'] ? explode(',', $row['tags']) : [];
        }
        $resultado['servicios'] = $rows;
    }

    if ($seccion === 'nosotros' || $seccion === 'all') {
        $stmt = $db->query('SELECT * FROM contenido_nosotros LIMIT 1');
        $resultado['nosotros'] = $stmt->fetch();
    }

    if ($seccion === 'proceso' || $seccion === 'all') {
        $stmt = $db->query('SELECT * FROM contenido_proceso WHERE activo=1 ORDER BY orden ASC');
        $resultado['proceso'] = $stmt->fetchAll();
    }

    if ($seccion === 'contacto' || $seccion === 'all') {
        $stmt = $db->query('SELECT * FROM contenido_contacto LIMIT 1');
        $resultado['contacto'] = $stmt->fetch();
    }

    if ($seccion === 'all') {
        jsonSuccess($resultado);
    } else {
        jsonSuccess($resultado[$seccion] ?? null);
    }
}

// ────────────────────────────────────────────────
//  PUT — Actualizar contenido (admin)
// ────────────────────────────────────────────────
if ($method === 'PUT') {
    $body = getBody();
    if (empty($body)) jsonError('Sin datos para actualizar');

    switch ($seccion) {

        case 'hero':
            $campos = ['badge_texto','titulo_linea1','titulo_linea2','subtitulo','descripcion',
                       'stat1_numero','stat1_label','stat2_numero','stat2_label',
                       'stat3_numero','stat3_label'];
            actualizarTabla($db, 'contenido_hero', $campos, $body);
            break;

        case 'nosotros':
            $campos = ['seccion_label','titulo_linea1','titulo_linea2','descripcion',
                       'cert_numero','cert_label',
                       'item1_icono','item1_titulo','item1_texto',
                       'item2_icono','item2_titulo','item2_texto',
                       'item3_icono','item3_titulo','item3_texto',
                       'item4_icono','item4_titulo','item4_texto'];
            actualizarTabla($db, 'contenido_nosotros', $campos, $body);
            break;

        case 'contacto':
            $campos = ['cta_titulo1','cta_titulo2','cta_descripcion','telefono',
                       'whatsapp','email','horario','emergencias','direccion'];
            actualizarTabla($db, 'contenido_contacto', $campos, $body);
            break;

        case 'servicios':
            // Actualizar servicio por ID
            $sid = (int)($body['id'] ?? 0);
            if (!$sid) jsonError('ID de servicio requerido');
            $campos = ['titulo','descripcion','tags','orden','activo','destacado'];
            $sets = []; $params = [];
            foreach ($campos as $campo) {
                if (array_key_exists($campo, $body)) {
                    $sets[]   = "$campo = ?";
                    $params[] = clean((string)$body[$campo]);
                }
            }
            if (empty($sets)) jsonError('Nada que actualizar');
            $params[] = $sid;
            $db->prepare('UPDATE contenido_servicios SET ' . implode(', ', $sets) . ' WHERE id = ?')
               ->execute($params);
            break;

        case 'proceso':
            // Actualizar paso por ID
            $pid = (int)($body['id'] ?? 0);
            if (!$pid) jsonError('ID de paso requerido');
            $campos = ['titulo','descripcion','icono','orden','activo'];
            $sets = []; $params = [];
            foreach ($campos as $campo) {
                if (array_key_exists($campo, $body)) {
                    $sets[]   = "$campo = ?";
                    $params[] = clean((string)$body[$campo]);
                }
            }
            if (empty($sets)) jsonError('Nada que actualizar');
            $params[] = $pid;
            $db->prepare('UPDATE contenido_proceso SET ' . implode(', ', $sets) . ' WHERE id = ?')
               ->execute($params);
            break;

        default:
            jsonError('Sección no editable');
    }

    jsonSuccess(null, 'Contenido actualizado correctamente');
}

jsonError('Método no permitido', 405);

// ── Helper para tablas de una sola fila ──────────
function actualizarTabla(PDO $db, string $tabla, array $campos, array $body): void {
    $sets = []; $params = [];
    foreach ($campos as $campo) {
        if (array_key_exists($campo, $body)) {
            $sets[]   = "$campo = ?";
            $params[] = clean((string)$body[$campo]);
        }
    }
    if (empty($sets)) jsonError('Nada que actualizar');

    $db->prepare("UPDATE $tabla SET " . implode(', ', $sets) . ' LIMIT 1')
       ->execute($params);
}
