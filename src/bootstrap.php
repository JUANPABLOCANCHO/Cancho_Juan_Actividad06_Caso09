<?php
date_default_timezone_set('America/Lima');
function configuracion(): array {
    $base = require __DIR__.'/../config/ejemplo.php';
    $local = __DIR__.'/../config/local.php';
    return is_file($local) ? array_replace($base, require $local) : $base;
}
function conectar(?string $base = null): PDO {
    $c = configuracion();
    $db = $base ?? $c['database'];
    return new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$db.';charset=utf8mb4',
        $c['user'], $c['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
}
function cargarClases(): void {
    $archivo = __DIR__.'/../vendor/autoload.php';
    if (!is_file($archivo)) throw new RuntimeException('Ejecute composer install en la carpeta del proyecto.');
    require_once $archivo;
}
