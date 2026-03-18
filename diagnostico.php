<?php
// ============================================================
//  SOLDYMEG — Diagnóstico del Servidor
//  Abre en: http://localhost/soldymeg/diagnostico.php
//  BORRAR este archivo en producción
// ============================================================
header('Content-Type: text/html; charset=utf-8');
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Diagnóstico SOLDYMEG</title>
<style>
  body { background:#080E16; color:#E8F0F5; font-family:monospace; padding:30px; font-size:14px; }
  h1 { color:#2E8BCE; margin-bottom:20px; font-family:sans-serif; }
  .ok   { background:#0a2a1a; border-left:4px solid #2ECC8B; padding:12px 16px; margin:8px 0; }
  .fail { background:#2a0a0a; border-left:4px solid #E05555; padding:12px 16px; margin:8px 0; }
  .warn { background:#2a1a0a; border-left:4px solid #E87D0C; padding:12px 16px; margin:8px 0; }
  pre  { margin-top:6px; color:#8BA0B0; white-space:pre-wrap; word-break:break-all; }
  h2   { color:#C8D6E0; margin:24px 0 10px; font-size:15px; font-family:sans-serif; }
</style>
</head>
<body>
<h1>🔧 Diagnóstico del Servidor — SOLDYMEG</h1>

<?php

// ── 1. PHP Version ────────────────────────────────────────────
$phpVer = phpversion();
$phpOk  = version_compare($phpVer, '7.4', '>=');
echo $phpOk
  ? "<div class='ok'>✓ PHP Version: $phpVer</div>"
  : "<div class='fail'>✗ PHP $phpVer — se requiere 7.4+</div>";

// ── 2. PDO MySQL ──────────────────────────────────────────────
if (extension_loaded('pdo_mysql')) {
  echo "<div class='ok'>✓ PDO MySQL habilitado</div>";
} else {
  echo "<div class='fail'>✗ PDO MySQL NO está habilitado en php.ini<br><pre>Solución: En XAMPP abre php.ini y descomenta: extension=pdo_mysql</pre></div>";
}

// ── 3. Conexión MySQL ─────────────────────────────────────────
echo "<h2>Base de Datos</h2>";
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'soldymeg_db';

try {
  $pdo = new PDO("mysql:host=$host;port=3306;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
  ]);
  echo "<div class='ok'>✓ Conexión a MySQL exitosa (usuario: root)</div>";

  // ── 4. Base de datos existe ───────────────────────────────
  $dbs = $pdo->query("SHOW DATABASES LIKE '$dbname'")->fetchAll();
  if (count($dbs)) {
    echo "<div class='ok'>✓ Base de datos '$dbname' existe</div>";
    $pdo->exec("USE `$dbname`");

    // ── 5. Tablas ─────────────────────────────────────────
    $tablas = ['contenido_hero','contenido_servicios','contenido_nosotros',
               'contenido_proceso','contenido_contacto','cotizaciones','clientes',
               'visitas','usuarios_admin'];
    echo "<h2>Tablas y Datos</h2>";
    foreach ($tablas as $tabla) {
      $existe = $pdo->query("SHOW TABLES LIKE '$tabla'")->fetch();
      if ($existe) {
        $count = $pdo->query("SELECT COUNT(*) FROM `$tabla`")->fetchColumn();
        if ($count > 0) {
          echo "<div class='ok'>✓ $tabla — $count registro(s)</div>";
        } else {
          echo "<div class='warn'>⚠ $tabla — tabla vacía (0 registros)<br><pre>Solución: Importa el SQL completo incluyendo los INSERT de datos iniciales</pre></div>";
        }
      } else {
        echo "<div class='fail'>✗ Tabla '$tabla' NO existe<br><pre>Solución: Importa soldymeg/database/soldymeg_schema.sql en phpMyAdmin</pre></div>";
      }
    }

    // ── 6. Probar query real del API ──────────────────────
    echo "<h2>Prueba de API (consultas reales)</h2>";
    try {
      $hero = $pdo->query("SELECT * FROM contenido_hero LIMIT 1")->fetch();
      if ($hero) {
        echo "<div class='ok'>✓ contenido_hero — badge: " . htmlspecialchars($hero['badge_texto'] ?? '(vacío)') . "</div>";
      } else {
        echo "<div class='warn'>⚠ contenido_hero — sin datos</div>";
      }
    } catch(Exception $e) {
      echo "<div class='fail'>✗ Error en contenido_hero: " . $e->getMessage() . "</div>";
    }

    try {
      $servicios = $pdo->query("SELECT id, titulo FROM contenido_servicios WHERE activo=1 ORDER BY orden LIMIT 6")->fetchAll();
      if (count($servicios)) {
        $lista = implode(', ', array_column($servicios, 'titulo'));
        echo "<div class='ok'>✓ contenido_servicios — " . count($servicios) . " servicios: " . htmlspecialchars($lista) . "</div>";
      } else {
        echo "<div class='warn'>⚠ contenido_servicios — sin datos</div>";
      }
    } catch(Exception $e) {
      echo "<div class='fail'>✗ Error en contenido_servicios: " . $e->getMessage() . "</div>";
    }

  } else {
    echo "<div class='fail'>✗ La base de datos '$dbname' NO existe<br><pre>Solución:\n1. Abre http://localhost/phpmyadmin\n2. Clic en 'Importar'\n3. Selecciona: soldymeg/database/soldymeg_schema.sql\n4. Clic en 'Continuar'</pre></div>";
  }

} catch(PDOException $e) {
  echo "<div class='fail'>✗ No se pudo conectar a MySQL: " . $e->getMessage() . "<br><pre>Solución:\n1. Abre XAMPP Control Panel\n2. Asegúrate de que MySQL esté RUNNING (verde)\n3. Recarga esta página</pre></div>";
}

// ── 7. Probar el API directamente ─────────────────────────────
echo "<h2>Respuesta real del API</h2>";
$apiFile = __DIR__ . '/backend/api/contenido.php';
if (file_exists($apiFile)) {
  echo "<div class='ok'>✓ Archivo backend/api/contenido.php existe</div>";
} else {
  echo "<div class='fail'>✗ No se encuentra backend/api/contenido.php<br><pre>Ruta buscada: $apiFile</pre></div>";
}

// ── 8. Verificar .htaccess ────────────────────────────────────
echo "<h2>Configuración</h2>";
$htaccess = __DIR__ . '/.htaccess';
if (file_exists($htaccess)) {
  echo "<div class='ok'>✓ .htaccess existe</div>";
} else {
  echo "<div class='warn'>⚠ .htaccess no encontrado</div>";
}

// ── Resumen final ──────────────────────────────────────────────
echo "<h2>URL de prueba directa del API</h2>";
$base = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$path = dirname($_SERVER['REQUEST_URI']);
$apiUrl = $base . $path . '/backend/api/contenido.php?seccion=hero';
echo "<div class='ok'>Abre esta URL directamente en el navegador para ver la respuesta JSON:<br>";
echo "<pre><a href='$apiUrl' target='_blank' style='color:#2E8BCE'>$apiUrl</a></pre></div>";

echo "<div class='ok' style='margin-top:20px'>Si ves JSON con success:true → el API funciona. El problema es en scripts.js<br>";
echo "Si ves un error PHP → el problema está en la BD o la configuración</div>";

?>
</body>
</html>
