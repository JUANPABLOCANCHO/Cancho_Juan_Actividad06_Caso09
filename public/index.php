<?php
require __DIR__.'/../src/bootstrap.php';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','path'=>rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/']);
session_start();
header('Cache-Control: no-store');
try {
    cargarClases();
    (new Controlador(new RepositorioPDO(conectar()),configuracion()))->ejecutar();
} catch (Throwable $e) {
    error_log((string)$e); http_response_code(500);
    echo 'No se pudo iniciar el sistema. Verifique MySQL, la instalacion SQL y composer install.';
}
