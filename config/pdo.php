<?php
declare(strict_types=1);

// Copiar la plantilla de conexión a esta ruta privada del servidor.
$ruta = getenv('CCU_DB_CONFIG') ?: '/etc/mapa/conexion.php';
if (!is_readable($ruta)) {
    throw new RuntimeException('Configuración MySQL no disponible.');
}
$conexion = require $ruta;
if (!is_array($conexion) || !is_string($conexion['password'] ?? null) || $conexion['password'] === '') {
    throw new RuntimeException('Complete la contraseña de MySQL en la configuración privada.');
}
$dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    $conexion['host'], $conexion['port'], $conexion['database']);
return new PDO($dsn, $conexion['user'], $conexion['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_TIMEOUT => 5,
]);
