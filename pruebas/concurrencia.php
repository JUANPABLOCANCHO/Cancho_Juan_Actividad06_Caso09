<?php
// Trabajador CLI, llamado por integracion.php con una conexion independiente.
require __DIR__.'/entorno.php';
if (($argv[1]??'')!=='--trabajador' || count($argv)!==5) exit(2);
$r=new RepositorioPDO(conectar(BASE_PRUEBAS));
$actor=(int)$argv[2]; $clave=$argv[3]; $marca=$argv[4];
[, $huella,$fecha]=datosConfirmacion($r,2);
file_put_contents($marca,'listo');
try {
    $res=(new ServicioRetorno($r))->confirmar($actor,2,1,$clave,$huella,$fecha);
    echo json_encode(['http'=>303,'resultado'=>$res],JSON_THROW_ON_ERROR);
} catch(ErrorCaso $e) { echo json_encode(['http'=>$e->getCode(),'mensaje'=>$e->getMessage()]); }
catch(Throwable $e) { fwrite(STDERR,$e->getMessage()); exit(3); }
