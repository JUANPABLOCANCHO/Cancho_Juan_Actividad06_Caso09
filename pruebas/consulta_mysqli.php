<?php
require __DIR__.'/../src/bootstrap.php';
// Consulta local de solo lectura, con sede de la cuenta de auditoria.
$c=configuracion(); $codigo=$argv[1]??'A9'; $actor=(int)($argv[2]??3);
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$db=new mysqli($c['host'],$c['user'],$c['password'],$c['database'],$c['port']); $db->set_charset('utf8mb4');
$sql="SELECT c.codigo AS contrato,c.estado AS contrato_estado,e.serie,e.estado,o.pendiente,
 d.fecha_retorno,d.recargo_centimos,r.id AS expediente,r.version,f.total_centimos AS total_tanda
 FROM contrato c JOIN contrato_equipo o ON o.contrato_id=c.id JOIN equipo e ON e.id=o.equipo_id
 LEFT JOIN devolucion d ON d.origen_id=o.id LEFT JOIN confirmacion f ON f.id=d.confirmacion_id
 LEFT JOIN retorno r ON r.id=f.retorno_id
 WHERE c.codigo=? AND EXISTS(SELECT 1 FROM cuenta a WHERE a.id=? AND a.rol='auditoria' AND a.sede_id=c.sede_id)
 ORDER BY e.serie";
$s=$db->prepare($sql); $s->bind_param('si',$codigo,$actor); $s->execute();
echo json_encode($s->get_result()->fetch_all(MYSQLI_ASSOC),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
$s->close(); $db->close();
