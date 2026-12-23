-- Consultas de solo lectura. Ejecutar en la base seleccionada (original o pruebas).
SELECT DATABASE() AS base_actual;
SELECT c.codigo AS contrato,c.estado AS estado_contrato,e.serie,e.estado AS estado_equipo,
       o.pendiente,d.fecha_retorno,d.recargo_centimos
FROM contrato c JOIN contrato_equipo o ON o.contrato_id=c.id
JOIN equipo e ON e.id=o.equipo_id LEFT JOIN devolucion d ON d.origen_id=o.id
WHERE c.codigo='A9' ORDER BY e.serie;
SELECT r.id,r.version,r.estado,f.id AS comprobante,f.clave,f.total_centimos,f.resultado,
       (SELECT COUNT(*) FROM movimiento m WHERE m.retorno_id=r.id) AS movimientos
FROM retorno r LEFT JOIN confirmacion f ON f.retorno_id=r.id
WHERE r.contrato_id=1 ORDER BY r.id;
SELECT r.id,r.version,v.estado,v.documento,l.serie,l.fecha_retorno,l.condicion,l.descripcion
FROM retorno r JOIN retorno_version v ON v.retorno_id=r.id
JOIN detalle_solicitud l ON l.retorno_id=v.retorno_id AND l.version=v.version
WHERE r.contrato_id=1 ORDER BY r.id,v.version,l.renglon;
SELECT m.retorno_id,m.version,a.usuario,m.fecha,m.accion,m.motivo
FROM movimiento m JOIN cuenta a ON a.id=m.cuenta_id
JOIN retorno r ON r.id=m.retorno_id WHERE r.contrato_id=1 ORDER BY m.id;
CALL resumen_local(3,1,'2026-12-22','2026-12-22');
