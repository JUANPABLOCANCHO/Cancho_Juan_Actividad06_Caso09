USE retorno_caso09;
START TRANSACTION;
INSERT INTO sede VALUES (1,'Centro'),(2,'Sur');
INSERT INTO cuenta VALUES
 (1,'asistente_centro','$2y$12$vOsxt0OFY41CLPITiHiNPO4WcCZez.Yl9Gdw4VK2lQHAfTZoSBA7q',1,'asistente'),
 (2,'encargado_centro','$2y$12$vOsxt0OFY41CLPITiHiNPO4WcCZez.Yl9Gdw4VK2lQHAfTZoSBA7q',1,'encargado'),
 (3,'auditoria_centro','$2y$12$vOsxt0OFY41CLPITiHiNPO4WcCZez.Yl9Gdw4VK2lQHAfTZoSBA7q',1,'auditoria'),
 (4,'asistente_sur','$2y$12$vOsxt0OFY41CLPITiHiNPO4WcCZez.Yl9Gdw4VK2lQHAfTZoSBA7q',2,'asistente'),
 (5,'encargado_sur','$2y$12$vOsxt0OFY41CLPITiHiNPO4WcCZez.Yl9Gdw4VK2lQHAfTZoSBA7q',2,'encargado'),
 (6,'auditoria_sur','$2y$12$vOsxt0OFY41CLPITiHiNPO4WcCZez.Yl9Gdw4VK2lQHAfTZoSBA7q',2,'auditoria'),
 (7,'encargado_centro2','$2y$12$vOsxt0OFY41CLPITiHiNPO4WcCZez.Yl9Gdw4VK2lQHAfTZoSBA7q',1,'encargado');
INSERT INTO contrato VALUES
 (1,'A9',1,'Productora de prueba','Contrato A9','2026-12-22 16:00:00','Abierto'),
 (2,'S9',2,'Productora Sur','Contrato S9','2026-12-22 16:00:00','Abierto');
INSERT INTO equipo VALUES
 (1,'C1',1,'Camara 1','Alquilado'),(2,'C2',1,'Camara 2','Alquilado'),
 (3,'C3',1,'Camara ajena al contrato','Disponible'),(4,'S1',2,'Camara Sur','Alquilado');
INSERT INTO contrato_equipo VALUES (1,1,1,1),(2,1,2,1),(3,2,4,1);
INSERT INTO retorno VALUES (1,1,1,1,'En revision'),(2,1,1,1,'En revision'),(3,2,4,1,'En revision');
INSERT INTO retorno_version VALUES
 (1,1,1,'2026-12-22 16:15:00','Acta A9-01','Primera tanda','En revision'),
 (2,1,1,'2026-12-22 17:16:00','Acta A9-02','Segunda tanda','En revision'),
 (3,1,4,'2026-12-22 16:15:00','Acta S9-01','Tanda Sur','En revision');
INSERT INTO detalle_solicitud VALUES
 (1,1,1,'C1','2026-12-22 16:15:00','Conforme',''),
 (2,1,1,'C2','2026-12-22 17:16:00','Danado','Visor roto'),
 (3,1,1,'S1','2026-12-22 16:15:00','Conforme','');
INSERT INTO movimiento(retorno_id,cuenta_id,fecha,accion,version,motivo) VALUES
 (1,1,'2026-12-22 16:15:00','Envio',1,''),
 (2,1,'2026-12-22 17:16:00','Envio',1,''),
 (3,4,'2026-12-22 16:15:00','Envio',1,'');
COMMIT;
