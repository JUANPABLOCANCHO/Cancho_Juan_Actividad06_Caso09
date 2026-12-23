<?php
require __DIR__.'/../src/bootstrap.php';
// Se pueden comprobar las reglas aun sin servidor de base de datos.
require __DIR__.'/../src/Reglas.php';
function comprobar(bool $condicion,string $nombre): void {
    if (!$condicion) throw new RuntimeException('FALLO '.$nombre);
    echo 'OK '.$nombre.PHP_EOL;
}
$v='2026-12-22 16:00:00';
foreach ([['16:14:59',15,0],['16:15:00',15,0],['16:15:01',15,1200],['17:15:00',15,1200],['17:15:01',15,2400],['17:16:00',15,2400],['16:15:00',20,0],['17:16:00',20,1200],['17:20:00',20,1200],['17:20:01',20,2400]] as [$hora,$t,$esperado]) {
    comprobar(Reglas::recargo($v,'2026-12-22 '.$hora,$t)===$esperado,'recargo '.$hora.' / tolerancia '.$t);
}
$f=['serie'=>'C1','fecha_retorno'=>'2026-12-22T16:15','condicion'=>'Conforme','descripcion'=>''];
comprobar(Reglas::detalle([$f])[0]['fecha_retorno']==='2026-12-22 16:15:00','normalizar hora');
foreach ([[ $f,$f ],[array_replace($f,['condicion'=>'Danado'])],[array_replace($f,['fecha_retorno'=>'2026-02-30 16:15:00'])]] as $i=>$filas) {
    try { Reglas::detalle($filas); $rechazo=false; } catch(ErrorCaso $e) { $rechazo=true; }
    comprobar($rechazo,['serie repetida','dano sin descripcion','fecha invalida'][$i]);
}
$cab=['documento'=>'Acta','observacion'=>''];
comprobar(Reglas::huella(1,$cab,[$f])!==Reglas::huella(2,$cab,[$f]),'huella cambia con la version');
comprobar(Reglas::huella(1,$cab,[$f])!==Reglas::huella(1,$cab,[array_replace($f,['descripcion'=>'Otro dato'])]),'huella cambia con el contenido');
