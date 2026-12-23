USE retorno_caso09;
DROP PROCEDURE IF EXISTS resumen_local;
DELIMITER $$
CREATE PROCEDURE resumen_local(IN p_cuenta INT, IN p_sede INT, IN p_desde DATE, IN p_hasta DATE)
READS SQL DATA
BEGIN
 SELECT s.nombre AS sede, DATE(d.fecha_retorno) AS fecha,
        d.estado_equipo AS estado, COUNT(*) AS equipos,
        SUM(d.recargo_centimos) AS recargo_centimos
 FROM devolucion d
 JOIN confirmacion f ON f.id=d.confirmacion_id
 JOIN retorno r ON r.id=f.retorno_id
 JOIN contrato c ON c.id=r.contrato_id
 JOIN sede s ON s.id=c.sede_id
 WHERE c.sede_id=p_sede
   AND d.fecha_retorno>=p_desde AND d.fecha_retorno<DATE_ADD(p_hasta,INTERVAL 1 DAY)
   AND EXISTS(SELECT 1 FROM cuenta a WHERE a.id=p_cuenta AND a.sede_id=c.sede_id AND a.rol='auditoria')
 GROUP BY s.nombre,DATE(d.fecha_retorno),d.estado_equipo
 ORDER BY fecha,estado;
END$$
DELIMITER ;
