<?php
// Capturar cualquier output no deseado (warnings, notices) para no corromper JSON
ob_start();

// Suprimir warnings para que no contaminen la respuesta JSON
error_reporting(0);

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';

// ============================================================
//  SOLDYMEG — API Galería
//  Archivo: backend/api/galeria.php
// ============================================================

define('GALLERY_PATH', __DIR__ . '/../../assets/img/gallery/');
define('GALLERY_URL',  'assets/img/gallery/');
define('MAX_BYTES',    10 * 1024 * 1024);
define('ALLOWED_MIME', ['image/jpeg','image/png','image/webp']);

$method = $_SERVER['REQUEST_METHOD'];
$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

// ─────────────────────────────────────────────────────────────
//  GET listar_publico — SIN autenticación (para index.html)
// ─────────────────────────────────────────────────────────────
if ($method === 'GET' && $accion === 'listar_publico') {
    if (!is_dir(GALLERY_PATH)) mkdir(GALLERY_PATH, 0755, true);
    $fotos    = listarFotos();
    $captions = cargarCaptions();
    $resultado = array_map(function($f) use ($captions) {
        return [
            'nombre'  => $f['nombre'],
            'src'     => GALLERY_URL . $f['nombre'],
            'caption' => $captions[$f['nombre']] ?? '',
        ];
    }, $fotos);
    ob_clean();
    jsonSuccess(['fotos' => $resultado, 'total' => count($resultado)]);
}

// ── Auth ─────────────────────────────────────────────────────
$db    = getDB();
$token = getBearerToken();

if (empty($token)) {
    ob_clean();
    jsonError('Token requerido — verifica que .htaccess tenga RewriteRule para Authorization', 401);
}

$user = verificarToken($db, $token);

// Crear carpeta si no existe
if (!is_dir(GALLERY_PATH)) {
    mkdir(GALLERY_PATH, 0755, true);
}

// ─────────────────────────────────────────────────────────────
//  GET — listar fotos
// ─────────────────────────────────────────────────────────────
if ($method === 'GET' && $accion === 'listar') {
    $fotos    = listarFotos();
    $captions = cargarCaptions();
    $resultado = array_map(function($f) use ($captions) {
        return [
            'nombre'  => $f['nombre'],
            'src'     => GALLERY_URL . $f['nombre'],
            'size'    => $f['size'],
            'fecha'   => $f['fecha'],
            'caption' => $captions[$f['nombre']] ?? '',
        ];
    }, $fotos);
    ob_clean();
    jsonSuccess(['fotos' => $resultado, 'total' => count($resultado)]);
}

// ─────────────────────────────────────────────────────────────
//  POST — subir fotos (multipart/form-data)
// ─────────────────────────────────────────────────────────────
if ($method === 'POST' && $accion === 'subir') {

    if (empty($_FILES) || empty($_FILES['fotos'])) {
        ob_clean();
        jsonError('No se recibieron archivos. Verifica que el input se llame fotos[]');
    }

    $archivos = $_FILES['fotos'];

    // Normalizar a array cuando es un solo archivo
    if (!is_array($archivos['name'])) {
        foreach ($archivos as $k => $v) {
            $archivos[$k] = [$v];
        }
    }

    $subidos = [];
    $errores = [];
    $total   = count($archivos['name']);

    for ($i = 0; $i < $total; $i++) {

        $nombreOriginal = $archivos['name'][$i] ?? '';

        if (($archivos['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $codigoError = $archivos['error'][$i] ?? -1;
            $errores[] = htmlspecialchars($nombreOriginal) . ': error código ' . $codigoError;
            continue;
        }

        if (($archivos['size'][$i] ?? 0) > MAX_BYTES) {
            $errores[] = htmlspecialchars($nombreOriginal) . ': supera 10 MB';
            continue;
        }

        $tmpFile = $archivos['tmp_name'][$i] ?? '';
        if (!is_uploaded_file($tmpFile)) {
            $errores[] = htmlspecialchars($nombreOriginal) . ': archivo temporal inválido';
            continue;
        }

        // Validar MIME real
        $mimeReal = mime_content_type($tmpFile);
        if (!in_array($mimeReal, ALLOWED_MIME)) {
            $errores[] = htmlspecialchars($nombreOriginal) . ': tipo no permitido (' . $mimeReal . ')';
            continue;
        }

        $ext     = match($mimeReal) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => 'jpg'
        };

        // Buscar slot libre foto-01 a foto-12
        $slot = null;
        for ($n = 1; $n <= 12; $n++) {
            $ocupado = false;
            foreach (["jpg","jpeg","png","webp"] as $e) {
                if (file_exists(GALLERY_PATH . "foto-" . str_pad($n, 2, "0", STR_PAD_LEFT) . "." . $e)) {
                    $ocupado = true; break;
                }
            }
            if (!$ocupado) { $slot = $n; break; }
        }
        if ($slot === null) {
            $errores[] = htmlspecialchars($nombreOriginal) . ": galería llena (máximo 12 fotos)";
            continue;
        }
        $nombre = "foto-" . str_pad($slot, 2, "0", STR_PAD_LEFT) . "." . $ext;
        $destino = GALLERY_PATH . $nombre;

        // Intentar procesar con GD, si falla mover directo
        $guardado = false;
        if (extension_loaded('gd')) {
            $img = procesarImagen($tmpFile, $mimeReal, 1920, 1080);
            if ($img) {
                $guardado = guardarImagen($img, $destino, $mimeReal);
                imagedestroy($img);
            }
        }

        if (!$guardado) {
            $guardado = move_uploaded_file($tmpFile, $destino);
        }

        if ($guardado) {
            $subidos[] = ['nombre' => $nombre, 'src' => GALLERY_URL . $nombre];
        } else {
            $errores[] = 'No se pudo guardar: ' . htmlspecialchars($nombreOriginal);
        }
    }

    ob_clean();

    if (empty($subidos) && !empty($errores)) {
        jsonError(implode(' | ', $errores));
    }

    jsonSuccess([
        'subidas' => $subidos,
        'errores' => $errores,
        'total'   => count($subidos),
    ], count($subidos) . ' foto(s) subida(s)');
}

// ─────────────────────────────────────────────────────────────
//  POST — guardar caption (application/json)
// ─────────────────────────────────────────────────────────────
if ($method === 'POST' && $accion === 'caption') {
    $body    = getBody();
    $archivo = basename($body['archivo'] ?? '');
    $texto   = clean($body['caption']  ?? '');

    if (!$archivo) { ob_clean(); jsonError('Nombre de archivo requerido'); }
    if (!file_exists(GALLERY_PATH . $archivo)) { ob_clean(); jsonError('Archivo no encontrado'); }

    $captions           = cargarCaptions();
    $captions[$archivo] = $texto;
    guardarCaptions($captions);

    ob_clean();
    jsonSuccess(['archivo' => $archivo, 'caption' => $texto], 'Descripción guardada');
}

// ─────────────────────────────────────────────────────────────
//  DELETE — eliminar foto
// ─────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $archivo = basename($_GET['file'] ?? '');
    if (!$archivo) { ob_clean(); jsonError('Nombre de archivo requerido'); }

    $ruta = GALLERY_PATH . $archivo;
    if (!file_exists($ruta)) { ob_clean(); jsonError('Archivo no encontrado', 404); }

    $mime = mime_content_type($ruta);
    if (!in_array($mime, ALLOWED_MIME)) { ob_clean(); jsonError('Archivo no válido', 400); }

    unlink($ruta);

    $captions = cargarCaptions();
    unset($captions[$archivo]);

    // Renumerar las fotos restantes para mantener secuencia sin huecos
    renumerarFotos($captions);

    ob_clean();
    jsonSuccess(['eliminado' => $archivo], 'Foto eliminada');
}

ob_clean();
jsonError('Acción no reconocida: ' . htmlspecialchars($accion), 400);

// ─────────────────────────────────────────────────────────────
//  Funciones auxiliares
// ─────────────────────────────────────────────────────────────

function renumerarFotos(array $captionsActuales): void {
    $exts    = ['jpg','jpeg','png','webp'];
    $fotos   = [];

    // Recoger todas las fotos actuales ordenadas por nombre
    $archivos = glob(GALLERY_PATH . 'foto-*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
    sort($archivos);
    foreach ($archivos as $f) {
        $fotos[] = $f;
    }

    // Renombrar en orden secuencial
    $nuevasCaptions = [];
    foreach ($fotos as $i => $ruta) {
        $ext       = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        if ($ext === 'jpeg') $ext = 'jpg';
        $nuevoNombre = 'foto-' . str_pad($i + 1, 2, '0', STR_PAD_LEFT) . '.' . $ext;
        $nuevaRuta   = GALLERY_PATH . $nuevoNombre;

        // Mover solo si el nombre cambió
        if (basename($ruta) !== $nuevoNombre) {
            rename($ruta, $nuevaRuta);
        }

        // Migrar caption al nuevo nombre
        $oldNombre = basename($ruta);
        if (isset($captionsActuales[$oldNombre])) {
            $nuevasCaptions[$nuevoNombre] = $captionsActuales[$oldNombre];
        } elseif (isset($captionsActuales[$nuevoNombre])) {
            $nuevasCaptions[$nuevoNombre] = $captionsActuales[$nuevoNombre];
        }
    }

    guardarCaptions($nuevasCaptions);
}

function listarFotos(): array {
    $fotos = [];
    // Solo listar fotos con formato foto-NN (01-12)
    $archivos = glob(GALLERY_PATH . 'foto-*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
    foreach ($archivos as $f) {
        $nombre = basename($f);
        // Extraer número de slot para ordenar
        preg_match('/foto-(\d+)\./', $nombre, $m);
        $slot = isset($m[1]) ? (int)$m[1] : 99;
        $fotos[] = [
            'nombre' => $nombre,
            'size'   => round(filesize($f) / 1024) . ' KB',
            'fecha'  => date('d/m/Y H:i', filemtime($f)),
            'slot'   => $slot,
        ];
    }
    // Ordenar por número de slot (01, 02, 03...)
    usort($fotos, fn($a, $b) => $a['slot'] - $b['slot']);
    return $fotos;
}

function cargarCaptions(): array {
    $file = GALLERY_PATH . 'captions.json';
    if (!file_exists($file)) return [];
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function guardarCaptions(array $captions): void {
    file_put_contents(
        GALLERY_PATH . 'captions.json',
        json_encode($captions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );
}

function procesarImagen(string $tmp, string $mime, int $maxW, int $maxH) {
    $img = match($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmp),
        'image/png'  => @imagecreatefrompng($tmp),
        'image/webp' => @imagecreatefromwebp($tmp),
        default      => false
    };
    if (!$img) return false;

    $w = imagesx($img);
    $h = imagesy($img);
    if ($w <= $maxW && $h <= $maxH) return $img;

    $ratio = min($maxW / $w, $maxH / $h);
    $nw    = (int)($w * $ratio);
    $nh    = (int)($h * $ratio);
    $nueva = imagecreatetruecolor($nw, $nh);

    if ($mime === 'image/png') {
        imagealphablending($nueva, false);
        imagesavealpha($nueva, true);
    }

    imagecopyresampled($nueva, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($img);
    return $nueva;
}

function guardarImagen($img, string $dest, string $mime): bool {
    return match($mime) {
        'image/jpeg' => @imagejpeg($img, $dest, 85),
        'image/png'  => @imagepng($img, $dest, 6),
        'image/webp' => @imagewebp($img, $dest, 85),
        default      => false
    };
}

function getBearerToken(): string {
    // 1. Header estándar
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

    // 2. Apache mod_rewrite passthrough
    if (empty($h)) $h = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

    // 3. getallheaders() — más confiable en XAMPP
    if (empty($h) && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strtolower($name) === 'authorization') {
                $h = $value;
                break;
            }
        }
    }

    // 4. Fallback query string ?token=
    if (empty($h) && !empty($_GET['token'])) {
        return trim($_GET['token']);
    }

    if (preg_match('/Bearer\s+(.+)/i', $h, $m)) {
        return trim($m[1]);
    }
    return '';
}

function verificarToken(PDO $db, string $token): array {
    if (empty($token)) {
        ob_clean();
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
        ob_clean();
        jsonError('Sesión inválida o expirada', 401);
    }
    return $user;
}
