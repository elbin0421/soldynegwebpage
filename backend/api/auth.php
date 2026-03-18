<?php
ob_start();
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';
// ============================================================
//  SOLDYMEG — API Autenticación
//  Archivo: backend/api/auth.php
//  Rutas:
//    POST /api/auth.php          → Login (email + password)
//    GET  /api/auth.php          → Verificar token
//    DELETE /api/auth.php        → Logout (invalidar token)
// ============================================================




$method = $_SERVER['REQUEST_METHOD'];
$db     = getDB();

// ────────────────────────────────────────────────
//  POST — Login
// ────────────────────────────────────────────────
if ($method === 'POST') {
    $body     = getBody();
    $email    = filter_var($body['email']    ?? '', FILTER_SANITIZE_EMAIL);
    $password = $body['password'] ?? '';
    $remember = !empty($body['remember']);

    if (empty($email) || empty($password)) {
        jsonError('Email y contraseña son requeridos');
    }

    // Buscar usuario
    $stmt = $db->prepare('SELECT * FROM usuarios_admin WHERE email = ? AND activo = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        // Pequeño delay para evitar timing attacks
        usleep(500000); // 0.5s
        jsonError('Credenciales incorrectas', 401);
    }

    // Generar token seguro
    $token     = bin2hex(random_bytes(32));
    $expiresAt = $remember
        ? date('Y-m-d H:i:s', strtotime('+30 days'))
        : date('Y-m-d H:i:s', strtotime('+8 hours'));

    // Guardar token en BD (tabla sesiones)
    // Crear tabla si no existe (primera vez)
    $db->exec("
        CREATE TABLE IF NOT EXISTS sesiones_admin (
            id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT UNSIGNED NOT NULL,
            token      CHAR(64) NOT NULL,
            ip         VARCHAR(45),
            user_agent VARCHAR(500),
            expira_en  DATETIME NOT NULL,
            creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uk_token (token),
            FOREIGN KEY (usuario_id) REFERENCES usuarios_admin(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");

    // Limpiar tokens expirados del usuario
    $db->prepare('DELETE FROM sesiones_admin WHERE usuario_id = ? AND expira_en < NOW()')
       ->execute([$user['id']]);

    // Insertar nueva sesión
    $db->prepare('
        INSERT INTO sesiones_admin (usuario_id, token, ip, user_agent, expira_en)
        VALUES (?,?,?,?,?)
    ')->execute([
        $user['id'], $token,
        getClientIP(),
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        $expiresAt
    ]);

    // Actualizar último login
    $db->prepare('UPDATE usuarios_admin SET ultimo_login = NOW() WHERE id = ?')
       ->execute([$user['id']]);

    jsonSuccess([
        'token'    => $token,
        'expira_en'=> $expiresAt,
        'user'     => [
            'id'     => $user['id'],
            'nombre' => $user['nombre'],
            'email'  => $user['email'],
            'rol'    => $user['rol'],
        ]
    ], 'Login exitoso');
}

// ────────────────────────────────────────────────
//  GET — Verificar token (middleware reutilizable)
// ────────────────────────────────────────────────
if ($method === 'GET') {
    $token = getBearerToken();
    $user  = verificarToken($db, $token);
    jsonSuccess([
        'valido' => true,
        'user'   => $user
    ]);
}

// ────────────────────────────────────────────────
//  DELETE — Logout
// ────────────────────────────────────────────────
if ($method === 'DELETE') {
    $token = getBearerToken();
    $db->prepare('DELETE FROM sesiones_admin WHERE token = ?')->execute([$token]);
    jsonSuccess(null, 'Sesión cerrada');
}

jsonError('Método no permitido', 405);

// ────────────────────────────────────────────────
//  Helpers de autenticación
// ────────────────────────────────────────────────

/**
 * Extrae el Bearer token del header Authorization
 */
function getBearerToken(): string {
    $header = $_SERVER['HTTP_AUTHORIZATION']
           ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
           ?? '';
    if (preg_match('/Bearer\s+(.+)/i', $header, $m)) {
        return trim($m[1]);
    }
    return '';
}

/**
 * Verifica un token y devuelve el usuario.
 * Llama a jsonError si no es válido.
 */
function verificarToken(PDO $db, string $token): array {
    if (empty($token)) {
        jsonError('Token requerido', 401);
    }

    $stmt = $db->prepare('
        SELECT u.id, u.nombre, u.email, u.rol, s.expira_en
        FROM   sesiones_admin s
        JOIN   usuarios_admin u ON u.id = s.usuario_id
        WHERE  s.token = ? AND s.expira_en > NOW() AND u.activo = 1
        LIMIT  1
    ');
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonError('Sesión inválida o expirada', 401);
    }

    return $user;
}
