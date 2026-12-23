<?php
// Ejemplo: php pruebas/preparar.php --reiniciar P03
require __DIR__.'/entorno.php';
if (($argv[1]??'')!=='--reiniciar' || !in_array($argv[2]??'',['P01','P02','P03','P04','P05','P06','P07','P08','VAR'],true)) {
    fwrite(STDERR,"Uso: php pruebas/preparar.php --reiniciar P01\nSolo borra y vuelve a crear ".BASE_PRUEBAS.PHP_EOL); exit(1);
}
$r=escenario($argv[2]);
echo 'Escenario '.$argv[2].' listo en '.BASE_PRUEBAS.PHP_EOL;
foreach($r->filas('SELECT id,version,estado FROM retorno ORDER BY id') as $f) echo json_encode($f).PHP_EOL;
