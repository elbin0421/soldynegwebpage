<?php
// Test rápido — abre: http://localhost/soldymeg/test_api.php
// Debe mostrar JSON con los datos del hero
require_once __DIR__ . '/backend/config/helpers.php';
require_once __DIR__ . '/backend/config/db.php';

$db   = getDB();
$hero = $db->query('SELECT * FROM contenido_hero LIMIT 1')->fetch();
jsonSuccess($hero, 'test OK');
