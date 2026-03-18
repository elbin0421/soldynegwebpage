<?php
ob_start();
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';
// ============================================================
//  SOLDYMEG — API Cotizaciones
//  Archivo: api/cotizaciones.php
//  Rutas:
//    POST   /api/cotizaciones.php          → Nueva cotización
//    GET    /api/cotizaciones.php          → Listar (admin)
//    GET    /api/cotizaciones.php?id=X     → Detalle
//    PUT    /api/cotizaciones.php?id=X     → Actualizar estado
// ============================================================




$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$db     = getDB();

// ────────────────────────────────────────────────
//  POST — Crear nueva cotización (formulario público)
// ────────────────────────────────────────────────
if ($method === 'POST') {
    $body = getBody();

    // Validaciones
    $nombre      = clean($body['nombre']      ?? '');
    $email       = filter_var($body['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $telefono    = clean($body['telefono']    ?? '');
    $empresa     = clean($body['empresa']     ?? '');
    $servicio    = clean($body['servicio']    ?? 'otro');
    $descripcion = clean($body['descripcion'] ?? '');
    $presupuesto = clean($body['presupuesto'] ?? 'no_definido');

    if (empty($nombre))      jsonError('El nombre es requerido');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonError('Email inválido');
    if (empty($descripcion)) jsonError('La descripción es requerida');

    $serviciosValidos = [
        'soldadura_especializada','reparacion_tanques','mantenimiento_contenedores',
        'fabricacion_aluminio','corte_doblez_cnc','acabados_tratamientos',
        'asesoria_proyectos','otro'
    ];
    if (!in_array($servicio, $serviciosValidos)) $servicio = 'otro';

    // Buscar o crear cliente
    $clienteId = null;
    $stmt = $db->prepare('SELECT id FROM clientes WHERE email = ?');
    $stmt->execute([$email]);
    $cliente = $stmt->fetch();

    if ($cliente) {
        $clienteId = $cliente['id'];
        // Actualizar datos si cambió el teléfono/empresa
        $db->prepare('UPDATE clientes SET nombre=?, empresa=?, telefono=? WHERE id=?')
           ->execute([$nombre, $empresa ?: null, $telefono ?: null, $clienteId]);
    } else {
        $db->prepare('INSERT INTO clientes (nombre, empresa, email, telefono) VALUES (?,?,?,?)')
           ->execute([$nombre, $empresa ?: null, $email, $telefono ?: null]);
        $clienteId = $db->lastInsertId();
    }

    // Insertar cotización
    $stmt = $db->prepare('
        INSERT INTO cotizaciones
          (cliente_id, nombre, empresa, email, telefono, servicio, descripcion, presupuesto, ip_origen)
        VALUES (?,?,?,?,?,?,?,?,?)
    ');
    $stmt->execute([
        $clienteId, $nombre, $empresa ?: null, $email,
        $telefono ?: null, $servicio, $descripcion, $presupuesto, getClientIP()
    ]);
    $cotizacionId = $db->lastInsertId();

    // Registrar visita/conversión
    $db->prepare('
        INSERT INTO visitas (ip, pagina, referrer, user_agent, dispositivo, sesion_id)
        VALUES (?,?,?,?,?,?)
    ')->execute([
        getClientIP(), '/cotizacion-enviada',
        $_SERVER['HTTP_REFERER'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        detectDevice(),
        $body['sesion_id'] ?? null
    ]);

    jsonSuccess(['cotizacion_id' => $cotizacionId], '¡Cotización recibida! Te contactaremos pronto.');
}

// ────────────────────────────────────────────────
//  GET — Listar cotizaciones (uso admin)
// ────────────────────────────────────────────────
if ($method === 'GET' && !$id) {
    $estado = clean($_GET['estado'] ?? '');
    $limit  = min((int)($_GET['limit'] ?? 20), 100);
    $offset = (int)($_GET['offset'] ?? 0);

    $where  = $estado ? 'WHERE c.estado = ?' : '';
    $params = $estado ? [$estado] : [];
    $params[] = $limit;
    $params[] = $offset;

    $rows = $db->prepare("
        SELECT c.id, c.nombre, c.empresa, c.email, c.telefono,
               c.servicio, c.estado, c.presupuesto,
               c.creado_en, cl.ciudad
        FROM   cotizaciones c
        LEFT   JOIN clientes cl ON cl.id = c.cliente_id
        $where
        ORDER  BY c.creado_en DESC
        LIMIT  ? OFFSET ?
    ");
    $rows->execute($params);

    jsonSuccess($rows->fetchAll());
}

// ────────────────────────────────────────────────
//  GET ?id=X — Detalle de cotización
// ────────────────────────────────────────────────
if ($method === 'GET' && $id) {
    $stmt = $db->prepare('
        SELECT c.*, cl.ciudad, cl.creado_en AS cliente_desde
        FROM   cotizaciones c
        LEFT   JOIN clientes cl ON cl.id = c.cliente_id
        WHERE  c.id = ?
    ');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) jsonError('Cotización no encontrada', 404);
    jsonSuccess($row);
}

// ────────────────────────────────────────────────
//  PUT ?id=X — Actualizar estado / notas
// ────────────────────────────────────────────────
if ($method === 'PUT' && $id) {
    $body = getBody();

    $estadosValidos = ['nueva','en_revision','cotizada','aprobada','rechazada','completada'];
    $estado = clean($body['estado'] ?? '');
    $notas  = clean($body['notas_internas'] ?? '');

    if ($estado && !in_array($estado, $estadosValidos)) jsonError('Estado inválido');

    $sets = [];
    $params = [];
    if ($estado) { $sets[] = 'estado = ?';          $params[] = $estado; }
    if ($notas)  { $sets[] = 'notas_internas = ?';  $params[] = $notas; }

    if (empty($sets)) jsonError('Nada que actualizar');

    $params[] = $id;
    $db->prepare('UPDATE cotizaciones SET ' . implode(', ', $sets) . ' WHERE id = ?')
       ->execute($params);

    jsonSuccess(null, 'Cotización actualizada');
}

jsonError('Método no permitido', 405);
