<?php
// ============================================================
//  SOLDYMEG — Utilidad: Generar Hash de Contraseña
//  Archivo: database/generar_hash.php
//
//  USO: Ejecutar desde terminal o navegador (solo en servidor
//  local / configuración inicial). ELIMINAR después de usarlo.
//
//  Terminal: php generar_hash.php
//  Navegador: http://localhost/soldymeg/database/generar_hash.php
// ============================================================

// ⚠️ Cambia esta contraseña antes de ejecutar
$password = 'Soldymeg2025!';

$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

echo "Contraseña: $password\n";
echo "Hash:       $hash\n\n";
echo "-- Ejecuta este SQL para actualizar el admin:\n";
echo "UPDATE usuarios_admin SET password_hash = '$hash' WHERE email = 'admin@soldymeg.com';\n";
