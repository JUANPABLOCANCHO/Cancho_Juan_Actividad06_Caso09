<?php
require __DIR__.'/entorno.php';
if (($argv[1]??'')!=='--reiniciar') { echo 'Ejecute con --reiniciar. Solo se reconstruye '.BASE_PRUEBAS.PHP_EOL; exit(1); }
function ok(bool $condicion,string $nombre): void {
    if (!$condicion) throw new RuntimeException('FALLO '.$nombre);
    echo 'OK '.$nombre.PHP_EOL;
}
function rechazar(callable $op,int $codigo): void {
    try { $op(); } catch(ErrorCaso $e) { if($e->getCode()===$codigo) return; throw $e; }
    throw new RuntimeException('No se produjo el rechazo '.$codigo);
}
function sinCambios(RepositorioPDO $r,callable $op,int $codigo,string $nombre): void {
    $antes=fotoBD($r); rechazar($op,$codigo); ok($antes===fotoBD($r),$nombre);
}
function contar(RepositorioPDO $r,string $sql,array $args=[]): int { return (int)array_values($r->fila($sql,$args))[0]; }
function reporteCentro(RepositorioPDO $r): array { return (new ReporteHTML($r))->filtrar(3,1,'2026-12-22','2026-12-22'); }
try {
    $r=escenario('P01');
    $a=confirmarTanda($r,1); ok($a['total']===0 && $a['resultado']==='Abierto','P01 C1 sin recargo y A9 abierto');
    $b=confirmarTanda($r,2); ok($b['total']===2400 && $b['resultado']==='Cerrado','P01 C2 S/24 y A9 cerrado');
    ok($r->fila('SELECT estado FROM equipo WHERE id=1')['estado']==='Disponible' && $r->fila('SELECT estado FROM equipo WHERE id=2')['estado']==='Revision','P01 estados de equipos');
    $p01=reporteCentro($r); $csv01=(new ReporteCSV($r))->renderizar($p01);
    ok(Reporte::totales($p01)===[2,2400] && str_contains($csv01,'TOTAL,,,2,24.00'),'RF05 resumen y CSV');
    $r=escenario('P02'); $a=confirmarTanda($r,2);
    ok($a['total']===1200 && $a['resultado']==='Abierto' && contar($r,'SELECT pendiente FROM contrato_equipo WHERE id=1')===1,'P02 C2 S/12 y C1 pendiente');
    $r=escenario('P03'); [$k,$h,$f]=datosConfirmacion($r,1);
    sinCambios($r,fn()=>(new ServicioRetorno($r))->confirmar(2,1,1,$k,$h,$f),409,'P03 serie ajena, tanda sin cambios');
    $r=escenario('P04'); [$k,$h,$f]=datosConfirmacion($r,2);
    sinCambios($r,fn()=>(new ServicioRetorno($r))->confirmar(2,2,1,$k,$h,$f),409,'P04 serie ya devuelta, tanda sin cambios');
    $r=escenario('P05'); [$k,$h,$f]=datosConfirmacion($r,2); $s=new ServicioRetorno($r);
    sinCambios($r,fn()=>$s->confirmar(5,2,1,$k,$h,$f),403,'P05 POST de Sur rechazado');
    rechazar(fn()=>$s->validarAlcance($r->cuenta(5),$r->expediente(2)),403);
    rechazar(fn()=>(new ReporteCSV($r))->filtrar(6,1,'2026-12-22','2026-12-22'),403);
    ok($r->resumen(6,1,'2026-12-22','2026-12-22')===[],'P05 detalle, CSV y procedimiento sin datos ajenos');
    $r=escenario('P06'); [$k,$h,$f]=datosConfirmacion($r,2); $s=new ServicioRetorno($r); $antes=fotoBD($r);
    // Falla en la segunda escritura, despues de insertar la confirmacion.
    $r->conexion->exec("CREATE TRIGGER fallo_prueba BEFORE INSERT ON devolucion FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fallo intencional P06'");
    $fallo=false;
    try { $s->confirmar(2,2,1,$k,$h,$f); } catch(PDOException $e) { $fallo=($e->errorInfo[0]??'')==='45000'; }
    finally { $r->conexion->exec('DROP TRIGGER fallo_prueba'); }
    ok($fallo && $antes===fotoBD($r),'P06 rollback de clave, detalle, estados e historial');
    ok($s->confirmar(2,2,1,$k,$h,$f)['total']===2400,'P06 reenvio de la misma clave sin fallo');
    $r=escenario('P07'); [$k,$h,$f]=datosConfirmacion($r,2); $s=new ServicioRetorno($r); $a=$s->confirmar(2,2,1,$k,$h,$f); $antes=fotoBD($r);
    $b=$s->confirmar(2,2,1,$k,$h,$f);
    ok($b['reintento'] && $a['id']===$b['id'] && $antes===fotoBD($r),'P07 recupera comprobante original');
    sinCambios($r,fn()=>$s->confirmar(2,2,1,$k,str_repeat('a',64),$f),409,'P07 misma clave con contenido distinto');
    sinCambios($r,fn()=>$s->confirmar(2,2,1,bin2hex(random_bytes(16)),$h,$f),409,'P07 clave nueva con version antigua');
    $r=escenario('P08');
    if (!function_exists('proc_open')) throw new RuntimeException('P08 necesita proc_open o prueba manual con dos sesiones.');
    $dir=sys_get_temp_dir().DIRECTORY_SEPARATOR.'retorno_'.bin2hex(random_bytes(6)); mkdir($dir);
    $procesos=[]; $resultados=[];
    // Ambas conexiones se inician mientras el contrato permanece bloqueado.
    $r->conexion->beginTransaction(); $r->fila('SELECT id FROM contrato WHERE id=1 FOR UPDATE');
    try {
        foreach([2,7] as $actor) {
            $salida=$dir.DIRECTORY_SEPARATOR.$actor.'.out'; $err=$dir.DIRECTORY_SEPARATOR.$actor.'.err'; $marca=$dir.DIRECTORY_SEPARATOR.$actor.'.ready';
            $p=proc_open([PHP_BINARY,__DIR__.'/concurrencia.php','--trabajador',(string)$actor,bin2hex(random_bytes(16)),$marca], [0=>['pipe','r'],1=>['file',$salida,'w'],2=>['file',$err,'w']],$pipes,__DIR__);
            if (!is_resource($p)) throw new RuntimeException('No se pudo abrir trabajador.');
            fclose($pipes[0]); $procesos[]=['p'=>$p,'out'=>$salida,'err'=>$err,'marca'=>$marca];
        }
        $limite=microtime(true)+10;
        do { $listos=true; foreach($procesos as $p) if(!is_file($p['marca'])) $listos=false; if(!$listos) usleep(20000); } while(!$listos && microtime(true)<$limite);
        if(!$listos) throw new RuntimeException('Trabajadores no iniciaron.');
        usleep(250000); $r->conexion->commit();
        foreach($procesos as &$p) {
            $codigo=proc_close($p['p']); $p['p']=null;
            if($codigo!==0) throw new RuntimeException('Trabajador fallo: '.file_get_contents($p['err']));
            $resultados[]=json_decode(file_get_contents($p['out']),true,512,JSON_THROW_ON_ERROR)['http'];
        } unset($p);
    } finally {
        if($r->conexion->inTransaction()) $r->conexion->rollBack();
        foreach($procesos as $p) if(is_resource($p['p'])) { proc_terminate($p['p']); proc_close($p['p']); }
        foreach(glob($dir.DIRECTORY_SEPARATOR.'*')?:[] as $f) unlink($f); rmdir($dir);
    }
    sort($resultados); ok($resultados===[303,409] && contar($r,'SELECT version FROM retorno WHERE id=2')===2 && contar($r,'SELECT COUNT(*) FROM confirmacion WHERE retorno_id=2')===1,'P08 dos procesos: 303 y 409, una confirmacion y version 2');
    ok((new ReporteCSV($r))->renderizar(reporteCentro($r))===$csv01,'P08 resumen y CSV iguales a P01');
    $r=escenario('P01'); $s=new ServicioRetorno($r);
    $s->corregir(2,1,1,'Aclarar documento','2026-12-22 16:16:00');
    [$cab,$filas]=$r->version(1,1);
    $s->enviar(1,1,1,2,'Acta corregida','Se aclara el documento',$filas,'2026-12-22 16:17:00');
    ok(contar($r,'SELECT COUNT(*) FROM retorno_version WHERE retorno_id=1')===3 && $r->version(1,1)[0]['documento']==='Acta A9-01','RF04 correccion y reenvio conservan versiones');
    $nuevo=$s->enviar(1,1,0,0,'Acta nueva','Prueba RF02',$filas,'2026-12-22 16:18:00');
    ok($r->expediente($nuevo)['estado']==='En revision','RF02 nueva solicitud');
    $r->guardar('UPDATE retorno SET autor_id=2 WHERE id=2'); [$k,$h,$f]=datosConfirmacion($r,2);
    sinCambios($r,fn()=>$s->confirmar(2,2,1,$k,$h,$f),403,'Autor no puede confirmar su solicitud');
    $r=escenario('VAR'); $a=confirmarTanda($r,1,2,20); $b=confirmarTanda($r,2,2,20);
    ok($a['total']===0 && $b['total']===1200 && Reporte::totales(reporteCentro($r))===[2,1200],'Variacion 20 minutos: C1 S/0 y C2 S/12');
    echo 'Integracion terminada. Base de pruebas conservada con la variacion de 20 minutos.'.PHP_EOL;
} catch(Throwable $e) { fwrite(STDERR,'ERROR: '.$e->getMessage().PHP_EOL); exit(1); }
