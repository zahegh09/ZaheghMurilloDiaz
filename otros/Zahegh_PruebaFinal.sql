-- =====================================================================
-- Base de datos: Zahegh_PruebaFinal
-- Sistema de Gestión de Beneficios SENA - Bienestar al Aprendiz
-- Autor: Zahegh Murillo Diaz - Ficha 3311947
-- Importar desde phpMyAdmin (pestaña Importar) o con:
--   mysql -u root < Zahegh_PruebaFinal.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS Zahegh_PruebaFinal
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE Zahegh_PruebaFinal;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS asignacion;
DROP TABLE IF EXISTS estado_asignacion;
DROP TABLE IF EXISTS postulacion;
DROP TABLE IF EXISTS beneficio;
DROP TABLE IF EXISTS usuario;
DROP TABLE IF EXISTS formacion;
DROP TABLE IF EXISTS ficha;
DROP TABLE IF EXISTS programa;
DROP TABLE IF EXISTS jornada;
DROP TABLE IF EXISTS ambiente;
DROP TABLE IF EXISTS estado_postulacion;
DROP TABLE IF EXISTS estado_beneficio;
DROP TABLE IF EXISTS tipo_beneficio;
DROP TABLE IF EXISTS estado_aprendiz;
DROP TABLE IF EXISTS tipo_documento;
DROP TABLE IF EXISTS rol;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Catálogos
-- ---------------------------------------------------------------------
CREATE TABLE rol (
  id_rol INT NOT NULL AUTO_INCREMENT,
  nombre_rol VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_rol),
  UNIQUE (nombre_rol)
);

CREATE TABLE tipo_documento (
  id_tipo_doc INT NOT NULL AUTO_INCREMENT,
  nombre_tipo VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_tipo_doc),
  UNIQUE (nombre_tipo)
);

CREATE TABLE estado_aprendiz (
  id_estado_aprendiz INT NOT NULL AUTO_INCREMENT,
  nombre_estado VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_estado_aprendiz),
  UNIQUE (nombre_estado)
);

CREATE TABLE estado_postulacion (
  id_estado_postulacion INT NOT NULL AUTO_INCREMENT,
  nombre_estado VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_estado_postulacion),
  UNIQUE (nombre_estado)
);

-- Tabla que faltaba: estado del beneficio (FK Id_estado_benef)
CREATE TABLE estado_beneficio (
  id_estado_benef INT NOT NULL AUTO_INCREMENT,
  nombre_estado VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_estado_benef),
  UNIQUE (nombre_estado)
);

-- Tabla que faltaba: tipo de beneficio (FK Id_tip_Beneficio)
CREATE TABLE tipo_beneficio (
  id_tip_beneficio INT NOT NULL AUTO_INCREMENT,
  nombre_tipo VARCHAR(50) NOT NULL,
  PRIMARY KEY (id_tip_beneficio),
  UNIQUE (nombre_tipo)
);

-- Tabla que faltaba: jornada de la formación (FK Id_jorn_forma)
CREATE TABLE jornada (
  id_jornada INT NOT NULL AUTO_INCREMENT,
  nombre_jornada VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_jornada),
  UNIQUE (nombre_jornada)
);

-- Tabla que faltaba: ambiente de formación (FK Id_ambiente)
CREATE TABLE ambiente (
  id_ambiente INT NOT NULL AUTO_INCREMENT,
  nombre_ambiente VARCHAR(60) NOT NULL,
  ubicacion VARCHAR(100) NULL,
  PRIMARY KEY (id_ambiente),
  UNIQUE (nombre_ambiente)
);

-- Estado de la asignación del beneficio (Activa / Finalizada)
CREATE TABLE estado_asignacion (
  id_estado_asig INT NOT NULL AUTO_INCREMENT,
  nombre_estado VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_estado_asig),
  UNIQUE (nombre_estado)
);

-- ---------------------------------------------------------------------
-- Formación
-- ---------------------------------------------------------------------
CREATE TABLE programa (
  id_programa INT NOT NULL AUTO_INCREMENT,
  nombre_programa VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_programa),
  UNIQUE (nombre_programa)
);

CREATE TABLE ficha (
  numero_ficha INT NOT NULL,
  id_programa INT NOT NULL,
  PRIMARY KEY (numero_ficha),
  FOREIGN KEY (id_programa) REFERENCES programa(id_programa)
);

-- FORMACION: datos de la ficha (se llena con el archivo CSV)
CREATE TABLE formacion (
  ficha_forma INT NOT NULL,
  nom_forma VARCHAR(100) NOT NULL,
  nivel_forma VARCHAR(30) NOT NULL,
  id_jorn_forma INT NOT NULL,
  id_ambiente INT NOT NULL,
  PRIMARY KEY (ficha_forma),
  FOREIGN KEY (ficha_forma) REFERENCES ficha(numero_ficha),
  FOREIGN KEY (id_jorn_forma) REFERENCES jornada(id_jornada),
  FOREIGN KEY (id_ambiente) REFERENCES ambiente(id_ambiente)
);

-- ---------------------------------------------------------------------
-- USUARIO (aprendices y personal de Bienestar)
-- ---------------------------------------------------------------------
CREATE TABLE usuario (
  documento INT NOT NULL,
  id_tipo_doc INT NULL,
  nombre VARCHAR(100) NOT NULL,
  correo VARCHAR(100) NULL,
  tel_apre VARCHAR(20) NULL,
  contrasena VARCHAR(255) NOT NULL,
  id_rol INT NOT NULL,
  id_estado_aprendiz INT NULL,
  numero_ficha INT NULL,
  PRIMARY KEY (documento),
  UNIQUE (correo),
  FOREIGN KEY (id_tipo_doc) REFERENCES tipo_documento(id_tipo_doc),
  FOREIGN KEY (id_rol) REFERENCES rol(id_rol),
  FOREIGN KEY (id_estado_aprendiz) REFERENCES estado_aprendiz(id_estado_aprendiz),
  FOREIGN KEY (numero_ficha) REFERENCES ficha(numero_ficha)
);

-- ---------------------------------------------------------------------
-- BENEFICIO
-- fecha_inicio_conv / fecha_fin_conv: fechas de la convocatoria abierta
-- ---------------------------------------------------------------------
CREATE TABLE beneficio (
  codigo VARCHAR(10) NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  descripcion TEXT NULL,
  id_tip_beneficio INT NULL,
  id_estado_benef INT NOT NULL,
  cupos INT NOT NULL,
  valor_estimado DECIMAL(12,2) NOT NULL,
  condiciones TEXT NULL,
  fecha_inicio_conv DATE NOT NULL,
  fecha_fin_conv DATE NOT NULL,
  PRIMARY KEY (codigo),
  FOREIGN KEY (id_tip_beneficio) REFERENCES tipo_beneficio(id_tip_beneficio),
  FOREIGN KEY (id_estado_benef) REFERENCES estado_beneficio(id_estado_benef),
  CHECK (cupos >= 0),
  CHECK (fecha_fin_conv >= fecha_inicio_conv)
);

-- ---------------------------------------------------------------------
-- POSTULACION (relación aprendiz - beneficio)
-- ---------------------------------------------------------------------
CREATE TABLE postulacion (
  id_postulacion INT NOT NULL AUTO_INCREMENT,
  documento INT NOT NULL,
  codigo_beneficio VARCHAR(10) NOT NULL,
  id_estado_postulacion INT NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NULL,
  documento_evaluador INT NULL,
  fecha_evaluacion DATETIME NULL,
  observacion VARCHAR(255) NULL,
  archivo_adjunto VARCHAR(255) NOT NULL,
  PRIMARY KEY (id_postulacion),
  FOREIGN KEY (documento) REFERENCES usuario(documento),
  FOREIGN KEY (codigo_beneficio) REFERENCES beneficio(codigo),
  FOREIGN KEY (id_estado_postulacion) REFERENCES estado_postulacion(id_estado_postulacion),
  FOREIGN KEY (documento_evaluador) REFERENCES usuario(documento)
);

-- ---------------------------------------------------------------------
-- ASIGNACION (beneficio entregado a un aprendiz = historial)
-- se crea cuando Bienestar aprueba una postulación
-- ---------------------------------------------------------------------
CREATE TABLE asignacion (
  id_asignacion INT NOT NULL AUTO_INCREMENT,
  id_postulacion INT NULL,
  documento INT NOT NULL,
  codigo_beneficio VARCHAR(10) NOT NULL,
  id_estado_asig INT NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NULL,
  documento_asignador INT NOT NULL,
  observacion VARCHAR(255) NULL,
  PRIMARY KEY (id_asignacion),
  UNIQUE (id_postulacion),
  FOREIGN KEY (id_postulacion) REFERENCES postulacion(id_postulacion),
  FOREIGN KEY (documento) REFERENCES usuario(documento),
  FOREIGN KEY (codigo_beneficio) REFERENCES beneficio(codigo),
  FOREIGN KEY (id_estado_asig) REFERENCES estado_asignacion(id_estado_asig),
  FOREIGN KEY (documento_asignador) REFERENCES usuario(documento)
);

-- ---------------------------------------------------------------------
-- Datos iniciales
-- ---------------------------------------------------------------------
INSERT INTO rol (id_rol, nombre_rol) VALUES (1,'Aprendiz'),(2,'Bienestar');

INSERT INTO tipo_documento (id_tipo_doc, nombre_tipo) VALUES
 (1,'Cédula de ciudadanía'),(2,'Tarjeta de identidad'),(3,'Cédula de extranjería'),(4,'PPT');

INSERT INTO estado_aprendiz (id_estado_aprendiz, nombre_estado) VALUES
 (1,'En formación'),(2,'Retirado'),(3,'Aplazado'),(4,'Certificado');

INSERT INTO estado_postulacion (id_estado_postulacion, nombre_estado) VALUES
 (1,'Pendiente'),(2,'Aprobada'),(3,'Negada'),(4,'Cancelada');

INSERT INTO estado_beneficio (id_estado_benef, nombre_estado) VALUES
 (1,'Disponible'),(2,'Agotado'),(3,'Inactivo');

INSERT INTO tipo_beneficio (id_tip_beneficio, nombre_tipo) VALUES
 (1,'Transporte'),(2,'Alimentación'),(3,'Tecnológico'),(4,'Sostenimiento');

INSERT INTO jornada (id_jornada, nombre_jornada) VALUES
 (1,'Mañana'),(2,'Tarde'),(3,'Noche'),(4,'Mixta');

INSERT INTO estado_asignacion (id_estado_asig, nombre_estado) VALUES
 (1,'Activa'),(2,'Finalizada');

-- Usuario de Bienestar. Contraseña inicial = documento (1000000001)
INSERT INTO usuario (documento, id_tipo_doc, nombre, correo, tel_apre, contrasena, id_rol, id_estado_aprendiz, numero_ficha)
VALUES (1000000001, 1, 'Bienestar al Aprendiz', 'bienestar@sena.edu.co', NULL,
        '$2y$10$wPDgCF4TB5daFCmtP.9RQu0art6AKDaAdMeEPFAGXMl7StfVVXDHe', 2, NULL, NULL);

INSERT INTO beneficio (codigo, nombre, descripcion, id_tip_beneficio, id_estado_benef, cupos, valor_estimado, condiciones, fecha_inicio_conv, fecha_fin_conv) VALUES
 ('BEN001','Auxilio de Transporte','Apoyo mensual para transporte',1,1,50,150000.00,'Aprendiz en formación que viva a más de 2 km del centro.','2026-01-15','2026-12-31'),
 ('BEN002','Alimentación','Bonos de alimentación',2,1,30,200000.00,'Aprendiz en formación en jornada diurna o mixta.','2026-01-15','2026-12-31'),
 ('BEN003','Kit Tecnológico','Entrega de laptop',3,1,20,2500000.00,'Aprendiz en formación sin equipo de cómputo propio.','2026-01-15','2026-12-31');

-- ---------------------------------------------------------------------
-- Fichas de ejemplo (como si ya se hubiera cargado un CSV) y 5 aprendices de prueba.
-- Las fichas nuevas se cargan desde el sistema con otros/plantilla_fichas.csv
-- ---------------------------------------------------------------------
INSERT INTO programa (id_programa, nombre_programa) VALUES
 (1, 'Análisis y Desarrollo de Software');

INSERT INTO ambiente (id_ambiente, nombre_ambiente, ubicacion) VALUES
 (1, 'Ambiente 201', 'Bloque B piso 2'),
 (2, 'Ambiente 202', 'Bloque B piso 2');

INSERT INTO ficha (numero_ficha, id_programa) VALUES
 (3311947, 1),
 (2560012, 1);

INSERT INTO formacion (ficha_forma, nom_forma, nivel_forma, id_jorn_forma, id_ambiente) VALUES
 (3311947, 'Análisis y Desarrollo de Software', 'Tecnólogo', 1, 1),
 (2560012, 'Análisis y Desarrollo de Software', 'Tecnólogo', 2, 2);

-- 3 en formación, 1 retirado y 1 aplazado (para probar que solo "En formación" se puede postular)
INSERT INTO usuario (documento, id_tipo_doc, nombre, correo, tel_apre, contrasena, id_rol, id_estado_aprendiz, numero_ficha) VALUES
 (1001234567, 1, 'Juan Pérez Rodríguez', 'juan.perez@correo.com', '3101234567', '$2y$10$JudPsy7zcF.uBWJUd77uXuiuSPdnrAFQhO5KQYcqOeHg8E6Mfb3DS', 1, 1, 3311947),
 (1002345678, 1, 'María López Castro', 'maria.lopez@correo.com', '3112345678', '$2y$10$xmr.UGFdrZ4XBmE0nma.HOQQFQv.OKHk7qpts7hC9V1Y4D6RsGZk.', 1, 1, 3311947),
 (1003456789, 1, 'Carlos Ruiz Díaz', 'carlos.ruiz@correo.com', '3123456789', '$2y$10$jMk6lur3nqxLCRrOTtG8TexemOOP1nL3zQnfZxQpLqigBhJu7mC/S', 1, 2, 3311947),
 (1005678901, 2, 'Andrés Felipe Moreno', 'andres.moreno@correo.com', '3145678901', '$2y$10$aGBk.KwEC6IIM7LkRaQjM.wGrWhGdH19N2CsrPMcCPrtHNehmb1pm', 1, 1, 2560012),
 (1007890123, 1, 'Santiago Vargas Peña', 'santiago.vargas@correo.com', '3167890123', '$2y$10$Qdb5EvBBgw4aYKd3jy63Quj5p4kfwNI1yHbH9aTOyRYL7Fhda1lU.', 1, 3, 2560012);
