CREATE DATABASE IF NOT EXISTS retorno_caso09 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE retorno_caso09;

CREATE TABLE sede (
 id INT PRIMARY KEY, nombre VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE cuenta (
 id INT PRIMARY KEY, usuario VARCHAR(50) NOT NULL UNIQUE,
 clave_hash VARCHAR(255) NOT NULL, sede_id INT NOT NULL,
 rol ENUM('asistente','encargado','auditoria') NOT NULL,
 FOREIGN KEY (sede_id) REFERENCES sede(id)
) ENGINE=InnoDB;
CREATE TABLE contrato (
 id INT PRIMARY KEY, codigo VARCHAR(30) NOT NULL UNIQUE, sede_id INT NOT NULL,
 cliente VARCHAR(100) NOT NULL, documento VARCHAR(100) NOT NULL,
 vence DATETIME NOT NULL, estado ENUM('Abierto','Cerrado') NOT NULL DEFAULT 'Abierto',
 FOREIGN KEY (sede_id) REFERENCES sede(id)
) ENGINE=InnoDB;
CREATE TABLE equipo (
 id INT PRIMARY KEY, serie VARCHAR(30) NOT NULL UNIQUE, sede_id INT NOT NULL,
 nombre VARCHAR(100) NOT NULL,
 estado ENUM('Alquilado','Disponible','Revision') NOT NULL,
 FOREIGN KEY (sede_id) REFERENCES sede(id)
) ENGINE=InnoDB;
CREATE TABLE contrato_equipo (
 id INT PRIMARY KEY, contrato_id INT NOT NULL, equipo_id INT NOT NULL,
 pendiente TINYINT NOT NULL DEFAULT 1 CHECK(pendiente IN (0,1)),
 UNIQUE(contrato_id,equipo_id),
 FOREIGN KEY (contrato_id) REFERENCES contrato(id),
 FOREIGN KEY (equipo_id) REFERENCES equipo(id)
) ENGINE=InnoDB;
CREATE TABLE retorno (
 id INT AUTO_INCREMENT PRIMARY KEY, contrato_id INT NOT NULL, autor_id INT NOT NULL,
 version INT NOT NULL DEFAULT 1 CHECK(version >= 1),
 estado ENUM('En revision','Por corregir','Confirmado') NOT NULL,
 FOREIGN KEY (contrato_id) REFERENCES contrato(id), FOREIGN KEY (autor_id) REFERENCES cuenta(id)
) ENGINE=InnoDB;
CREATE TABLE retorno_version (
 retorno_id INT NOT NULL, version INT NOT NULL, cuenta_id INT NOT NULL,
 fecha DATETIME NOT NULL, documento VARCHAR(100) NOT NULL,
 observacion VARCHAR(250) NOT NULL DEFAULT '',
 estado ENUM('En revision','Por corregir','Confirmado') NOT NULL,
 PRIMARY KEY(retorno_id,version), FOREIGN KEY(retorno_id) REFERENCES retorno(id),
 FOREIGN KEY(cuenta_id) REFERENCES cuenta(id)
) ENGINE=InnoDB;
CREATE TABLE detalle_solicitud (
 retorno_id INT NOT NULL, version INT NOT NULL, renglon INT NOT NULL,
 serie VARCHAR(30) NOT NULL, fecha_retorno DATETIME NOT NULL,
 condicion ENUM('Conforme','Danado') NOT NULL, descripcion VARCHAR(250) NOT NULL DEFAULT '',
 PRIMARY KEY(retorno_id,version,renglon),
 FOREIGN KEY(retorno_id,version) REFERENCES retorno_version(retorno_id,version)
) ENGINE=InnoDB;
CREATE TABLE confirmacion (
 id INT AUTO_INCREMENT PRIMARY KEY, retorno_id INT NOT NULL UNIQUE, cuenta_id INT NOT NULL,
 clave VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 huella CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 version_origen INT NOT NULL, fecha DATETIME NOT NULL, total_centimos INT NOT NULL,
 resultado ENUM('Abierto','Cerrado') NOT NULL,
 FOREIGN KEY(retorno_id) REFERENCES retorno(id), FOREIGN KEY(cuenta_id) REFERENCES cuenta(id)
) ENGINE=InnoDB;
CREATE TABLE devolucion (
 id INT AUTO_INCREMENT PRIMARY KEY, confirmacion_id INT NOT NULL,
 origen_id INT NOT NULL UNIQUE, fecha_retorno DATETIME NOT NULL,
 estado_equipo ENUM('Disponible','Revision') NOT NULL,
 descripcion VARCHAR(250) NOT NULL, recargo_centimos INT NOT NULL CHECK(recargo_centimos >= 0),
 FOREIGN KEY(confirmacion_id) REFERENCES confirmacion(id),
 FOREIGN KEY(origen_id) REFERENCES contrato_equipo(id), INDEX(fecha_retorno)
) ENGINE=InnoDB;
CREATE TABLE movimiento (
 id INT AUTO_INCREMENT PRIMARY KEY, retorno_id INT NOT NULL, cuenta_id INT NOT NULL,
 fecha DATETIME NOT NULL, accion ENUM('Envio','Correccion','Reenvio','Confirmacion') NOT NULL,
 version INT NOT NULL, motivo VARCHAR(250) NOT NULL DEFAULT '',
 FOREIGN KEY(retorno_id,version) REFERENCES retorno_version(retorno_id,version),
 FOREIGN KEY(cuenta_id) REFERENCES cuenta(id)
) ENGINE=InnoDB;
