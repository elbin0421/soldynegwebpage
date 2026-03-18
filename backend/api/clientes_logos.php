<?php
// ============================================================
//  SOLDYMEG — API Clientes (Logos)
//  Archivo: backend/api/clientes_logos.php
//
//  Endpoints:
//   GET  ?accion=listar_publico   → público, sin auth
//   GET  ?accion=listar           → requiere token (admin)
//   POST ?accion=subir            → requiere token
//   POST ?accion=actualizar       → requiere token (nombre)
//   POST ?accion=reordenar        → requiere token
//   DELETE ?file=logo-NN.ext     → requiere token
// ============================================================

ob_start();
error_reporting(0);

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';

define('CL_PATH',      __DIR__ . '/../../assets/img/clientes/');
define('CL_URL',       'assets/img/clientes/');
define('CL_MAX_BYTES', 5 * 1024 * 1024);   // 5 MB
define('CL_MAX_LOGOS', 20);
define('CL_MIME',      ['image/jpeg','image/png','image/webp','image/svg+xml']);

$method = $_SERVER['REQUEST_METHOD'];
$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

// Crear carpeta si no existe
if (!is_dir(CL_PATH)) mkdir(CL_PATH, 0755, true);

// ─────────────────────────────────────────────────────────────
//  GET listar_publico — SIN auth (para index.html)
// ─────────────────────────────────────────────────────────────
if ($method === 'GET' && $accion === 'listar_publico') {
    $logos    = cl_listar();
    $meta     = cl_meta();
    $resultado = array_map(fn($l) => [
        'nombre' => $meta[$l['nombre']]['nombre'] ?? '',
        'src'    => CL_URL . $l['nombre'],
    ], $logos);
    ob_clean();
    jsonSuccess(['clientes' => $resultado, 'total' => count($resultado)]);
}

// ── Auth ──────────────────────────────────────────────────────
$db    = getDB();
$token = cl_bearerToken();
if (empty($token)) { ob_clean(); jsonError('Token requerido', 401); }
cl_verificarToken($db, $token);

// ─────────────────────────────────────────────────────────────
//  GET listar — admin
// ─────────────────────────────────────────────────────────────
if ($method === 'GET' && $accion === 'listar') {
    $logos = cl_listar();
    $meta  = cl_meta();
    $resultado = array_map(fn($l) => [
        'archivo' => $l['nombre'],
        'nombre'  => $meta[$l['nombre']]['nombre'] ?? '',
        'src'     => CL_URL . $l['nombre'],
        'size'    => $l['size'],
        'fecha'   => $l['fecha'],
    ], $logos);
    ob_clean();
    jsonSuccess(['clientes' => $resultado, 'total' => count($resultado)]);
}

// ─────────────────────────────────────────────────────────────
//  POST subir
// ─────────────────────────────────────────────────────────────
if ($method === 'POST' && $accion === 'subir') {
    if (empty($_FILES['logos'])) { ob_clean(); jsonError('No se recibieron archivos (campo: logos[])'); }

    $archivos = $_FILES['logos'];
    if (!is_array($archivos['name'])) {
        foreach ($archivos as $k => $v) $archivos[$k] = [$v];
    }

    $subidos = []; $errores = [];

    for ($i = 0; $i < count($archivos['name']); $i++) {
        $orig = $archivos['name'][$i] ?? '';
        if (($archivos['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errores[] = htmlspecialchars($orig) . ': error ' . ($archivos['error'][$i] ?? -1); continue;
        }
        if (($archivos['size'][$i] ?? 0) > CL_MAX_BYTES) {
            $errores[] = htmlspecialchars($orig) . ': supera 5 MB'; continue;
        }
        $tmp = $archivos['tmp_name'][$i] ?? '';
        if (!is_uploaded_file($tmp)) { $errores[] = htmlspecialchars($orig) . ': temporal inválido'; continue; }

        $mime = mime_content_type($tmp);
        if (!in_array($mime, CL_MIME)) {
            $errores[] = htmlspecialchars($orig) . ': tipo no permitido (' . $mime . ')'; continue;
        }

        $ext = match($mime) {
            'image/jpeg'   => 'jpg',
            'image/png'    => 'png',
            'image/webp'   => 'webp',
            'image/svg+xml'=> 'svg',
            default        => 'png'
        };

        // Buscar slot libre
        $slot = null;
        for ($n = 1; $n <= CL_MAX_LOGOS; $n++) {
            $libre = true;
            foreach (['jpg','jpeg','png','webp','svg'] as $e) {
                if (file_exists(CL_PATH . 'logo-' . str_pad($n,2,'0',STR_PAD_LEFT) . '.' . $e)) {
                    $libre = false; break;
                }
            }
            if ($libre) { $slot = $n; break; }
        }
        if ($slot === null) { $errores[] = htmlspecialchars($orig) . ': máximo ' . CL_MAX_LOGOS . ' logos'; continue; }

        $nombre  = 'logo-' . str_pad($slot, 2, '0', STR_PAD_LEFT) . '.' . $ext;
        $destino = CL_PATH . $nombre;

        $guardado = false;
        if ($mime !== 'image/svg+xml' && extension_loaded('gd')) {
            $img = cl_procesar($tmp, $mime, 400, 200);
            if ($img) { $guardado = cl_guardar($img, $destino, $mime); imagedestroy($img); }
        }
        if (!$guardado) $guardado = move_uploaded_file($tmp, $destino);

        if ($guardado) {
            // Nombre de empresa desde POST o nombre del archivo sin extensión
            $nombreEmpresa = clean($_POST['nombre_' . $i] ?? pathinfo($orig, PATHINFO_FILENAME));
            $meta = cl_meta();
            $meta[$nombre] = ['nombre' => $nombreEmpresa];
            cl_guardar_meta($meta);
            $subidos[] = ['archivo' => $nombre, 'src' => CL_URL . $nombre];
        } else {
            $errores[] = 'No se pudo guardar: ' . htmlspecialchars($orig);
        }
    }

    ob_clean();
    if (empty($subidos) && !empty($errores)) jsonError(implode(' | ', $errores));
    jsonSuccess(['subidos' => $subidos, 'errores' => $errores, 'total' => count($subidos)],
        count($subidos) . ' logo(s) subido(s)');
}

// ─────────────────────────────────────────────────────────────
//  POST actualizar — nombre de empresa
// ─────────────────────────────────────────────────────────────
if ($method === 'POST' && $accion === 'actualizar') {
    $body    = getBody();
    $archivo = basename($body['archivo'] ?? '');
    $nombre  = clean($body['nombre'] ?? '');
    if (!$archivo) { ob_clean(); jsonError('Archivo requerido'); }
    if (!file_exists(CL_PATH . $archivo)) { ob_clean(); jsonError('Archivo no encontrado'); }
    $meta = cl_meta();
    $meta[$archivo] = ['nombre' => $nombre];
    cl_guardar_meta($meta);
    ob_clean();
    jsonSuccess(['archivo' => $archivo, 'nombre' => $nombre], 'Cliente actualizado');
}

// ─────────────────────────────────────────────────────────────
//  POST reordenar
// ─────────────────────────────────────────────────────────────
if ($method === 'POST' && $accion === 'reordenar') {
    $body  = getBody();
    $orden = $body['orden'] ?? [];
    if (!is_array($orden) || empty($orden)) { ob_clean(); jsonError('Array de orden requerido'); }

    $meta    = cl_meta();
    $tmp_dir = CL_PATH . 'tmp_reorder_' . time() . '/';
    mkdir($tmp_dir, 0755, true);
    $nuevaMeta = [];

    foreach ($orden as $i => $archivo) {
        $archivo = basename($archivo);
        $src     = CL_PATH . $archivo;
        if (!file_exists($src)) continue;
        $ext  = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
        $nuevo = 'logo-' . str_pad($i + 1, 2, '0', STR_PAD_LEFT) . '.' . $ext;
        rename($src, $tmp_dir . $nuevo);
        if (isset($meta[$archivo])) $nuevaMeta[$nuevo] = $meta[$archivo];
    }
    foreach (glob($tmp_dir . '*') as $f) rename($f, CL_PATH . basename($f));
    rmdir($tmp_dir);
    cl_guardar_meta($nuevaMeta);
    ob_clean();
    jsonSuccess(['reordenados' => count($nuevaMeta)], 'Clientes reordenados');
}

// ─────────────────────────────────────────────────────────────
//  DELETE
// ─────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $archivo = basename($_GET['file'] ?? '');
    if (!$archivo) { ob_clean(); jsonError('Archivo requerido'); }
    $ruta = CL_PATH . $archivo;
    if (!file_exists($ruta)) { ob_clean(); jsonError('No encontrado', 404); }
    unlink($ruta);
    $meta = cl_meta();
    unset($meta[$archivo]);
    cl_renumerar($meta);
    ob_clean();
    jsonSuccess(['eliminado' => $archivo], 'Logo eliminado');
}

ob_clean();
jsonError('Acción no reconocida: ' . htmlspecialchars($accion), 400);

// ─────────────────────────────────────────────────────────────
//  Funciones auxiliares
// ─────────────────────────────────────────────────────────────
function cl_listar(): array {
    $archivos = glob(CL_PATH . 'logo-*.{jpg,jpeg,png,webp,svg}', GLOB_BRACE) ?: [];
    sort($archivos);
    return array_map(fn($f) => [
        'nombre' => basename($f),
        'size'   => round(filesize($f) / 1024) . ' KB',
        'fecha'  => date('d/m/Y H:i', filemtime($f)),
    ], $archivos);
}
function cl_meta(): array {
    $f = CL_PATH . 'meta.json';
    if (!file_exists($f)) return [];
    $d = json_decode(file_get_contents($f), true);
    return is_array($d) ? $d : [];
}
function cl_guardar_meta(array $m): void {
    file_put_contents(CL_PATH . 'meta.json',
        json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
function cl_renumerar(array $meta): void {
    $archivos = glob(CL_PATH . 'logo-*.{jpg,jpeg,png,webp,svg}', GLOB_BRACE) ?: [];
    sort($archivos); $nueva = [];
    foreach ($archivos as $i => $ruta) {
        $ext  = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        $nuevo = 'logo-' . str_pad($i + 1, 2, '0', STR_PAD_LEFT) . '.' . $ext;
        $dest  = CL_PATH . $nuevo;
        if (basename($ruta) !== $nuevo) rename($ruta, $dest);
        $old = basename($ruta);
        if (isset($meta[$old])) $nueva[$nuevo] = $meta[$old];
        elseif (isset($meta[$nuevo])) $nueva[$nuevo] = $meta[$nuevo];
    }
    cl_guardar_meta($nueva);
}
function cl_procesar(string $tmp, string $mime, int $mW, int $mH) {
    $img = match($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmp),
        'image/png'  => @imagecreatefrompng($tmp),
        'image/webp' => @imagecreatefromwebp($tmp),
        default      => false
    };
    if (!$img) return false;
    $w = imagesx($img); $h = imagesy($img);
    if ($w <= $mW && $h <= $mH) return $img;
    $r = min($mW/$w, $mH/$h);
    $n = imagecreatetruecolor((int)($w*$r), (int)($h*$r));
    if ($mime === 'image/png') { imagealphablending($n,false); imagesavealpha($n,true); }
    imagecopyresampled($n,$img,0,0,0,0,(int)($w*$r),(int)($h*$r),$w,$h);
    imagedestroy($img); return $n;
}
function cl_guardar($img, string $dest, string $mime): bool {
    return match($mime) {
        'image/jpeg' => @imagejpeg($img,$dest,90),
        'image/png'  => @imagepng($img,$dest,6),
        'image/webp' => @imagewebp($img,$dest,90),
        default      => false
    };
}
function cl_bearerToken(): string {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (empty($h) && function_exists('getallheaders'))
        foreach (getallheaders() as $k=>$v) if (strtolower($k)==='authorization'){$h=$v;break;}
    if (empty($h) && !empty($_GET['token'])) return trim($_GET['token']);
    if (preg_match('/Bearer\s+(.+)/i',$h,$m)) return trim($m[1]);
    return '';
}
function cl_verificarToken(PDO $db, string $token): array {
    if (empty($token)) { ob_clean(); jsonError('Token requerido',401); }
    $s = $db->prepare('SELECT u.id,u.nombre,u.rol FROM sesiones_admin s
        JOIN usuarios_admin u ON u.id=s.usuario_id
        WHERE s.token=? AND s.expira_en>NOW() AND u.activo=1 LIMIT 1');
    $s->execute([$token]); $u = $s->fetch();
    if (!$u) { ob_clean(); jsonError('Sesión inválida',401); }
    return $u;
}
