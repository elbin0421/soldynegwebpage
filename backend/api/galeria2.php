<?php
// ============================================================
//  SOLDYMEG — API Galería 2 (Sección Nosotros)
//  Archivo: backend/api/galeria2.php
//
//  Endpoints:
//   GET  ?accion=listar_publico   → público, sin auth
//   GET  ?accion=listar           → requiere token (admin)
//   POST ?accion=subir            → requiere token
//   POST ?accion=caption          → requiere token
//   POST ?accion=reordenar        → requiere token
//   DELETE ?file=foto-NN.ext      → requiere token
// ============================================================

ob_start();
error_reporting(0);

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';

define('G2_PATH',     __DIR__ . '/../../assets/img/gallery2/');
define('G2_URL',      'assets/img/gallery2/');
define('G2_MAX',      10 * 1024 * 1024);        // 10 MB
define('G2_MAX_FOTOS', 20);                      // máximo 20 fotos
define('G2_MIME',     ['image/jpeg','image/png','image/webp']);

$method = $_SERVER['REQUEST_METHOD'];
$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

// Crear carpeta si no existe
if (!is_dir(G2_PATH)) {
    mkdir(G2_PATH, 0755, true);
}

// ─────────────────────────────────────────────────────────────
//  GET listar_publico — SIN autenticación (para index.html)
// ─────────────────────────────────────────────────────────────
if ($method === 'GET' && $accion === 'listar_publico') {
    $fotos     = g2_listar();
    $captions  = g2_captions();
    $resultado = array_map(fn($f) => [
        'nombre'  => $f['nombre'],
        'src'     => G2_URL . $f['nombre'],
        'caption' => $captions[$f['nombre']] ?? '',
    ], $fotos);
    ob_clean();
    jsonSuccess(['fotos' => $resultado, 'total' => count($resultado)]);
}

// ── A partir de aquí requiere token ──────────────────────────
$db    = getDB();
$token = g2_bearerToken();

if (empty($token)) {
    ob_clean();
    jsonError('Token requerido', 401);
}
$user = g2_verificarToken($db, $token);

// ─────────────────────────────────────────────────────────────
//  GET listar — admin
// ─────────────────────────────────────────────────────────────
if ($method === 'GET' && $accion === 'listar') {
    $fotos    = g2_listar();
    $captions = g2_captions();
    $resultado = array_map(fn($f) => [
        'nombre'  => $f['nombre'],
        'src'     => G2_URL . $f['nombre'],
        'size'    => $f['size'],
        'fecha'   => $f['fecha'],
        'caption' => $captions[$f['nombre']] ?? '',
    ], $fotos);
    ob_clean();
    jsonSuccess(['fotos' => $resultado, 'total' => count($resultado)]);
}

// ─────────────────────────────────────────────────────────────
//  POST subir
// ─────────────────────────────────────────────────────────────
if ($method === 'POST' && $accion === 'subir') {
    if (empty($_FILES['fotos'])) {
        ob_clean(); jsonError('No se recibieron archivos (campo: fotos[])');
    }

    $archivos = $_FILES['fotos'];
    if (!is_array($archivos['name'])) {
        foreach ($archivos as $k => $v) $archivos[$k] = [$v];
    }

    $subidos = []; $errores = [];
    $total   = count($archivos['name']);

    for ($i = 0; $i < $total; $i++) {
        $orig = $archivos['name'][$i] ?? '';

        if (($archivos['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errores[] = htmlspecialchars($orig) . ': error ' . ($archivos['error'][$i] ?? -1);
            continue;
        }
        if (($archivos['size'][$i] ?? 0) > G2_MAX) {
            $errores[] = htmlspecialchars($orig) . ': supera 10 MB'; continue;
        }

        $tmp = $archivos['tmp_name'][$i] ?? '';
        if (!is_uploaded_file($tmp)) {
            $errores[] = htmlspecialchars($orig) . ': archivo temporal inválido'; continue;
        }

        $mime = mime_content_type($tmp);
        if (!in_array($mime, G2_MIME)) {
            $errores[] = htmlspecialchars($orig) . ': tipo no permitido (' . $mime . ')'; continue;
        }

        $ext = match($mime) {
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', default => 'jpg'
        };

        // Buscar slot libre
        $slot = null;
        for ($n = 1; $n <= G2_MAX_FOTOS; $n++) {
            $libre = true;
            foreach (['jpg','jpeg','png','webp'] as $e) {
                if (file_exists(G2_PATH . 'foto-' . str_pad($n,2,'0',STR_PAD_LEFT) . '.' . $e)) {
                    $libre = false; break;
                }
            }
            if ($libre) { $slot = $n; break; }
        }
        if ($slot === null) {
            $errores[] = htmlspecialchars($orig) . ': galería llena (máx ' . G2_MAX_FOTOS . ' fotos)'; continue;
        }

        $nombre  = 'foto-' . str_pad($slot, 2, '0', STR_PAD_LEFT) . '.' . $ext;
        $destino = G2_PATH . $nombre;

        $guardado = false;
        if (extension_loaded('gd')) {
            $img = g2_procesar($tmp, $mime, 1920, 1080);
            if ($img) {
                $guardado = g2_guardar($img, $destino, $mime);
                imagedestroy($img);
            }
        }
        if (!$guardado) $guardado = move_uploaded_file($tmp, $destino);

        if ($guardado) {
            $subidos[] = ['nombre' => $nombre, 'src' => G2_URL . $nombre];
        } else {
            $errores[] = 'No se pudo guardar: ' . htmlspecialchars($orig);
        }
    }

    ob_clean();
    if (empty($subidos) && !empty($errores)) jsonError(implode(' | ', $errores));
    jsonSuccess(['subidas' => $subidos, 'errores' => $errores, 'total' => count($subidos)],
        count($subidos) . ' foto(s) subida(s)');
}

// ─────────────────────────────────────────────────────────────
//  POST caption
// ─────────────────────────────────────────────────────────────
if ($method === 'POST' && $accion === 'caption') {
    $body    = getBody();
    $archivo = basename($body['archivo'] ?? '');
    $texto   = clean($body['caption']  ?? '');

    if (!$archivo) { ob_clean(); jsonError('Nombre de archivo requerido'); }
    if (!file_exists(G2_PATH . $archivo)) { ob_clean(); jsonError('Archivo no encontrado'); }

    $captions = g2_captions();
    $captions[$archivo] = $texto;
    g2_guardar_captions($captions);

    ob_clean();
    jsonSuccess(['archivo' => $archivo, 'caption' => $texto], 'Descripción guardada');
}

// ─────────────────────────────────────────────────────────────
//  POST reordenar — recibe array de nombres en nuevo orden
// ─────────────────────────────────────────────────────────────
if ($method === 'POST' && $accion === 'reordenar') {
    $body  = getBody();
    $orden = $body['orden'] ?? [];

    if (!is_array($orden) || empty($orden)) {
        ob_clean(); jsonError('Array de orden requerido');
    }

    $captions = g2_captions();
    $tmp_dir  = G2_PATH . 'tmp_reorder_' . time() . '/';
    mkdir($tmp_dir, 0755, true);

    // 1. Mover todo a carpeta temporal
    $nuevasCaptions = [];
    foreach ($orden as $i => $nombre) {
        $nombre = basename($nombre);
        $src    = G2_PATH . $nombre;
        if (!file_exists($src)) continue;
        $ext    = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        if ($ext === 'jpeg') $ext = 'jpg';
        $nuevo  = 'foto-' . str_pad($i + 1, 2, '0', STR_PAD_LEFT) . '.' . $ext;
        rename($src, $tmp_dir . $nuevo);
        if (isset($captions[$nombre])) $nuevasCaptions[$nuevo] = $captions[$nombre];
    }

    // 2. Mover de temporal a gallery2
    foreach (glob($tmp_dir . '*') as $f) {
        rename($f, G2_PATH . basename($f));
    }
    rmdir($tmp_dir);
    g2_guardar_captions($nuevasCaptions);

    ob_clean();
    jsonSuccess(['reordenadas' => count($nuevasCaptions)], 'Galería reordenada');
}

// ─────────────────────────────────────────────────────────────
//  DELETE eliminar
// ─────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $archivo = basename($_GET['file'] ?? '');
    if (!$archivo) { ob_clean(); jsonError('Nombre de archivo requerido'); }

    $ruta = G2_PATH . $archivo;
    if (!file_exists($ruta)) { ob_clean(); jsonError('Archivo no encontrado', 404); }

    $mime = mime_content_type($ruta);
    if (!in_array($mime, G2_MIME)) { ob_clean(); jsonError('Archivo no válido', 400); }

    unlink($ruta);

    $captions = g2_captions();
    unset($captions[$archivo]);
    g2_renumerar($captions);

    ob_clean();
    jsonSuccess(['eliminado' => $archivo], 'Foto eliminada');
}

ob_clean();
jsonError('Acción no reconocida: ' . htmlspecialchars($accion), 400);

// ─────────────────────────────────────────────────────────────
//  Funciones auxiliares
// ─────────────────────────────────────────────────────────────

function g2_listar(): array {
    $fotos    = [];
    $archivos = glob(G2_PATH . 'foto-*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
    sort($archivos);
    foreach ($archivos as $f) {
        preg_match('/foto-(\d+)\./', basename($f), $m);
        $fotos[] = [
            'nombre' => basename($f),
            'size'   => round(filesize($f) / 1024) . ' KB',
            'fecha'  => date('d/m/Y H:i', filemtime($f)),
            'slot'   => isset($m[1]) ? (int)$m[1] : 99,
        ];
    }
    usort($fotos, fn($a,$b) => $a['slot'] - $b['slot']);
    return $fotos;
}

function g2_captions(): array {
    $file = G2_PATH . 'captions.json';
    if (!file_exists($file)) return [];
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function g2_guardar_captions(array $c): void {
    file_put_contents(G2_PATH . 'captions.json',
        json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function g2_renumerar(array $captions): void {
    $archivos = glob(G2_PATH . 'foto-*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
    sort($archivos);
    $nuevas = [];
    foreach ($archivos as $i => $ruta) {
        $ext  = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        if ($ext === 'jpeg') $ext = 'jpg';
        $nuevo = 'foto-' . str_pad($i + 1, 2, '0', STR_PAD_LEFT) . '.' . $ext;
        $dest  = G2_PATH . $nuevo;
        if (basename($ruta) !== $nuevo) rename($ruta, $dest);
        $old = basename($ruta);
        if (isset($captions[$old])) $nuevas[$nuevo] = $captions[$old];
        elseif (isset($captions[$nuevo])) $nuevas[$nuevo] = $captions[$nuevo];
    }
    g2_guardar_captions($nuevas);
}

function g2_procesar(string $tmp, string $mime, int $mW, int $mH) {
    $img = match($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmp),
        'image/png'  => @imagecreatefrompng($tmp),
        'image/webp' => @imagecreatefromwebp($tmp),
        default      => false
    };
    if (!$img) return false;
    $w = imagesx($img); $h = imagesy($img);
    if ($w <= $mW && $h <= $mH) return $img;
    $r  = min($mW/$w, $mH/$h);
    $nw = (int)($w*$r); $nh = (int)($h*$r);
    $n  = imagecreatetruecolor($nw, $nh);
    if ($mime === 'image/png') { imagealphablending($n,false); imagesavealpha($n,true); }
    imagecopyresampled($n,$img,0,0,0,0,$nw,$nh,$w,$h);
    imagedestroy($img);
    return $n;
}

function g2_guardar($img, string $dest, string $mime): bool {
    return match($mime) {
        'image/jpeg' => @imagejpeg($img, $dest, 85),
        'image/png'  => @imagepng($img, $dest, 6),
        'image/webp' => @imagewebp($img, $dest, 85),
        default      => false
    };
}

function g2_bearerToken(): string {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (empty($h) && function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strtolower($k) === 'authorization') { $h = $v; break; }
        }
    }
    if (empty($h) && !empty($_GET['token'])) return trim($_GET['token']);
    if (preg_match('/Bearer\s+(.+)/i', $h, $m)) return trim($m[1]);
    return '';
}

function g2_verificarToken(PDO $db, string $token): array {
    if (empty($token)) { ob_clean(); jsonError('Token requerido', 401); }
    $stmt = $db->prepare('
        SELECT u.id, u.nombre, u.email, u.rol, s.expira_en
        FROM   sesiones_admin s
        JOIN   usuarios_admin u ON u.id = s.usuario_id
        WHERE  s.token = ? AND s.expira_en > NOW() AND u.activo = 1
        LIMIT  1
    ');
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    if (!$user) { ob_clean(); jsonError('Sesión inválida o expirada', 401); }
    return $user;
}
