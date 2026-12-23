<?php
require_once __DIR__.'/../src/bootstrap.php';
cargarClases();
const BASE_PRUEBAS = 'retorno_caso09_pruebas';
function reiniciar(): RepositorioPDO {
    // Nunca reconstruye la base que utiliza el sistema principal.
    if (configuracion()['database']===BASE_PRUEBAS) throw new RuntimeException('Ejecute desde la copia original, no desde el demo.');
    $servidor=conectar('information_schema');
    $servidor->exec('DROP DATABASE IF EXISTS '.BASE_PRUEBAS);
    $servidor->exec('CREATE DATABASE '.BASE_PRUEBAS.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $db=conectar(BASE_PRUEBAS);
    foreach (['01-esquema.sql','02-datos.sql'] as $archivo) {
        $texto=file_get_contents(__DIR__.'/../sql/'.$archivo);
        foreach(explode(';',$texto) as $sql) {
            $sql=trim($sql);
            if ($sql==='' || preg_match('/^(CREATE DATABASE|USE )/i',$sql)) continue;
            $db->exec($sql);
        }
    }
    $texto=file_get_contents(__DIR__.'/../sql/03-resumen.sql');
    $inicio=strpos($texto,'CREATE PROCEDURE'); $fin=strpos($texto,'END$$',$inicio);
    $db->exec(substr($texto,$inicio,$fin-$inicio+3));
    return new RepositorioPDO($db);
}
function datosConfirmacion(RepositorioPDO $r,int $id,int $version=1): array {
    [$cab,$filas]=$r->version($id,$version);
    return [bin2hex(random_bytes(16)),Reglas::huella($version,$cab,$filas),$cab['fecha']];
}
function confirmarTanda(RepositorioPDO $r,int $id,int $cuenta=2,int $tolerancia=15): array {
    [$clave,$huella,$fecha]=datosConfirmacion($r,$id);
    return (new ServicioRetorno($r,$tolerancia))->confirmar($cuenta,$id,1,$clave,$huella,$fecha);
}
function escenario(string $nombre): RepositorioPDO {
    $r=reiniciar();
    if ($nombre==='P02') $r->guardar("UPDATE detalle_solicitud SET fecha_retorno='2026-12-22 17:15:00' WHERE retorno_id=2 AND version=1");
    if ($nombre==='P03') $r->guardar("INSERT INTO detalle_solicitud VALUES(1,1,2,'C3','2026-12-22 16:15:00','Conforme','')");
    if (in_array($nombre,['P04','P05','P06','P07','P08'],true)) confirmarTanda($r,1);
    if ($nombre==='P04') $r->guardar("INSERT INTO detalle_solicitud VALUES(2,1,2,'C1','2026-12-22 17:16:00','Conforme','')");
    return $r;
}
function fotoBD(RepositorioPDO $r): string {
    $tablas=['contrato','equipo','contrato_equipo','retorno','retorno_version','detalle_solicitud','confirmacion','devolucion','movimiento'];
    $estado=[];
    foreach($tablas as $t) $estado[$t]=$r->filas('SELECT * FROM '.$t.' ORDER BY '.(in_array($t,['retorno_version','detalle_solicitud'],true)?'retorno_id,version'.($t==='detalle_solicitud'?',renglon':''):'id'));
    return json_encode($estado,JSON_THROW_ON_ERROR);
}
