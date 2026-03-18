-- ============================================================
--  SOLDYMEG — Esquema de Base de Datos MySQL
--  Compatible con: XAMPP / phpMyAdmin
--
--  INSTRUCCIONES:
--  1. Abre phpMyAdmin: http://localhost/phpmyadmin
--  2. Haz clic en "Importar" en la barra superior
--  3. Selecciona este archivo y haz clic en "Continuar"
--  4. ¡Listo! La base de datos soldymeg_db se creará sola.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `soldymeg_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `soldymeg_db`;

-- ────────────────────────────────────────────────
--  1. CLIENTES
-- ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `clientes` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nombre`         VARCHAR(120)  NOT NULL,
  `empresa`        VARCHAR(120)  DEFAULT NULL,
  `email`          VARCHAR(180)  NOT NULL,
  `telefono`       VARCHAR(30)   DEFAULT NULL,
  `ciudad`         VARCHAR(80)   DEFAULT NULL,
  `creado_en`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `activo`         TINYINT(1)    NOT NULL DEFAULT 1,
  UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────
--  2. COTIZACIONES
-- ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `cotizaciones` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `cliente_id`     INT UNSIGNED  DEFAULT NULL,
  `nombre`         VARCHAR(120)  NOT NULL,
  `empresa`        VARCHAR(120)  DEFAULT NULL,
  `email`          VARCHAR(180)  NOT NULL,
  `telefono`       VARCHAR(30)   DEFAULT NULL,
  `servicio`       ENUM('soldadura_especializada','reparacion_tanques','mantenimiento_contenedores','fabricacion_aluminio','corte_doblez_cnc','acabados_tratamientos','asesoria_proyectos','otro') NOT NULL DEFAULT 'otro',
  `descripcion`    TEXT          NOT NULL,
  `presupuesto`    ENUM('menos_5000','5000_20000','20000_50000','mas_50000','no_definido') DEFAULT 'no_definido',
  `estado`         ENUM('nueva','en_revision','cotizada','aprobada','rechazada','completada') NOT NULL DEFAULT 'nueva',
  `notas_internas` TEXT          DEFAULT NULL,
  `ip_origen`      VARCHAR(45)   DEFAULT NULL,
  `creado_en`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────
--  3. VISITAS
-- ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `visitas` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `ip`          VARCHAR(45)   NOT NULL,
  `pagina`      VARCHAR(255)  NOT NULL DEFAULT '/',
  `referrer`    VARCHAR(500)  DEFAULT NULL,
  `user_agent`  VARCHAR(500)  DEFAULT NULL,
  `dispositivo` ENUM('desktop','mobile','tablet','unknown') DEFAULT 'unknown',
  `pais`        VARCHAR(80)   DEFAULT NULL,
  `ciudad`      VARCHAR(80)   DEFAULT NULL,
  `sesion_id`   VARCHAR(64)   DEFAULT NULL,
  `creado_en`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_creado` (`creado_en`),
  INDEX `idx_pagina` (`pagina`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────
--  4. CONTENIDO HERO
-- ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `contenido_hero` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `badge_texto`   VARCHAR(120)  NOT NULL DEFAULT 'Expertos en estructuras metálicas de equipo pesado',
  `titulo_linea1` VARCHAR(120)  NOT NULL DEFAULT 'SOLDADURA',
  `titulo_linea2` VARCHAR(120)  NOT NULL DEFAULT 'INDUSTRIAL',
  `subtitulo`     VARCHAR(200)  NOT NULL DEFAULT 'Especialistas en Aluminio · Acero · Inoxidable',
  `descripcion`   TEXT          NOT NULL,
  `stat1_numero`  VARCHAR(20)   NOT NULL DEFAULT '15+',
  `stat1_label`   VARCHAR(60)   NOT NULL DEFAULT 'Años de Experiencia',
  `stat2_numero`  VARCHAR(20)   NOT NULL DEFAULT '500+',
  `stat2_label`   VARCHAR(60)   NOT NULL DEFAULT 'Proyectos Completados',
  `stat3_numero`  VARCHAR(20)   NOT NULL DEFAULT '98%',
  `stat3_label`   VARCHAR(60)   NOT NULL DEFAULT 'Clientes Satisfechos',
  `actualizado_en` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────
--  5. CONTENIDO SERVICIOS
-- ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `contenido_servicios` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `orden`         TINYINT       NOT NULL DEFAULT 1,
  `numero`        VARCHAR(5)    NOT NULL,
  `titulo`        VARCHAR(120)  NOT NULL,
  `descripcion`   TEXT          NOT NULL,
  `tags`          VARCHAR(255)  DEFAULT NULL,
  `destacado`     TINYINT(1)    NOT NULL DEFAULT 0,
  `activo`        TINYINT(1)    NOT NULL DEFAULT 1,
  `actualizado_en` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────
--  6. CONTENIDO NOSOTROS
-- ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `contenido_nosotros` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `seccion_label`   VARCHAR(80)  NOT NULL DEFAULT 'Por Qué Elegirnos',
  `titulo_linea1`   VARCHAR(80)  NOT NULL DEFAULT 'CALIDAD Y',
  `titulo_linea2`   VARCHAR(80)  NOT NULL DEFAULT 'PRECISIÓN',
  `descripcion`     TEXT         NOT NULL,
  `cert_numero`     VARCHAR(20)  NOT NULL DEFAULT '15+',
  `cert_label`      VARCHAR(60)  NOT NULL DEFAULT 'Años de Experiencia',
  `item1_icono`     VARCHAR(10)  NOT NULL DEFAULT '🔧',
  `item1_titulo`    VARCHAR(80)  NOT NULL DEFAULT 'Equipo Certificado',
  `item1_texto`     TEXT         NOT NULL,
  `item2_icono`     VARCHAR(10)  NOT NULL DEFAULT '⚡',
  `item2_titulo`    VARCHAR(80)  NOT NULL DEFAULT 'Tiempos de Entrega',
  `item2_texto`     TEXT         NOT NULL,
  `item3_icono`     VARCHAR(10)  NOT NULL DEFAULT '🛡️',
  `item3_titulo`    VARCHAR(80)  NOT NULL DEFAULT 'Control de Calidad',
  `item3_texto`     TEXT         NOT NULL,
  `item4_icono`     VARCHAR(10)  NOT NULL DEFAULT '📐',
  `item4_titulo`    VARCHAR(80)  NOT NULL DEFAULT 'Trabajo a la Medida',
  `item4_texto`     TEXT         NOT NULL,
  `actualizado_en`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────
--  7. CONTENIDO PROCESO
-- ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `contenido_proceso` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `orden`         TINYINT       NOT NULL,
  `numero`        VARCHAR(5)    NOT NULL,
  `icono`         VARCHAR(10)   NOT NULL,
  `titulo`        VARCHAR(80)   NOT NULL,
  `descripcion`   TEXT          NOT NULL,
  `activo`        TINYINT(1)    NOT NULL DEFAULT 1,
  `actualizado_en` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────
--  8. CONTENIDO CONTACTO
-- ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `contenido_contacto` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `cta_titulo1`     VARCHAR(80)  NOT NULL DEFAULT '¿LISTO PARA',
  `cta_titulo2`     VARCHAR(80)  NOT NULL DEFAULT 'COTIZAR?',
  `cta_descripcion` TEXT         NOT NULL,
  `telefono`        VARCHAR(30)  NOT NULL DEFAULT '9941-8647',
  `whatsapp`        VARCHAR(30)  DEFAULT NULL,
  `email`           VARCHAR(180) DEFAULT NULL,
  `horario`         VARCHAR(120) DEFAULT 'Lunes – Sábado  8:00 AM – 6:00 PM',
  `emergencias`     VARCHAR(80)  DEFAULT 'Emergencias 24/7',
  `direccion`       TEXT         DEFAULT NULL,
  `actualizado_en`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────
--  9. USUARIOS ADMIN
-- ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `usuarios_admin` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nombre`        VARCHAR(80)   NOT NULL,
  `email`         VARCHAR(180)  NOT NULL,
  `password_hash` VARCHAR(255)  NOT NULL,
  `rol`           ENUM('superadmin','editor') NOT NULL DEFAULT 'editor',
  `ultimo_login`  DATETIME      DEFAULT NULL,
  `creado_en`     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo`        TINYINT(1)    NOT NULL DEFAULT 1,
  UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ────────────────────────────────────────────────
--  10. SESIONES ADMIN
-- ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `sesiones_admin` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `usuario_id` INT UNSIGNED NOT NULL,
  `token`      CHAR(64)     NOT NULL,
  `ip`         VARCHAR(45)  DEFAULT NULL,
  `user_agent` VARCHAR(500) DEFAULT NULL,
  `expira_en`  DATETIME     NOT NULL,
  `creado_en`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_token` (`token`),
  FOREIGN KEY (`usuario_id`) REFERENCES `usuarios_admin`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ════════════════════════════════════════════════
--  DATOS INICIALES
-- ════════════════════════════════════════════════

INSERT INTO `contenido_hero` (`descripcion`) VALUES
('Servicios estructurales de alta precisión para industria, construcción y manufactura. Más de 15 años fabricando soluciones en metal con los más altos estándares de calidad.');

INSERT INTO `contenido_servicios` (`orden`,`numero`,`titulo`,`descripcion`,`tags`) VALUES
(1,'01','Soldadura Especializada','Soldadura TIG, MIG y SMAW en aluminio, acero al carbono, acero inoxidable y metales especiales. Certificación AWS y ASME para proyectos de alta demanda.','TIG / MIG,Aluminio,Inoxidable'),
(2,'02','Reparación de Tanques','Diagnóstico, reparación y rehabilitación de tanques de almacenamiento de combustible, agua y productos químicos. Pruebas de hermeticidad y certificación.','Tanques Industriales,Prueba Hidrostática'),
(3,'03','Mantenimiento de Contenedores','Mantenimiento preventivo y correctivo de contenedores marítimos e industriales. Reparación estructural, anticorrosivo y adecuación para uso especializado.','Marítimo,Industrial,Anticorrosivo'),
(4,'04','Corte y Doblez CNC','Corte de precisión por plasma y laser. Doblado en frío y caliente con equipos CNC para lamina negra, galvanizada, aluminio e inoxidable.','Plasma CNC,Doblado'),
(5,'05','Acabados y Tratamientos','Granallado, arenado, pintura anticorrosiva epóxica, galvanizado en frío y recubrimientos industriales especializados para protección y acabado.','Granallado,Anticorrosivo'),
(6,'06','Asesoría y Proyectos','Consultoría técnica para proyectos estructurales, desde ingeniería de detalle hasta supervisión de obra. Planos, memorias y gestión integral de proyectos.','Ingeniería,Supervisión');

INSERT INTO `contenido_nosotros`
  (`descripcion`,`item1_titulo`,`item1_texto`,`item2_titulo`,`item2_texto`,`item3_titulo`,`item3_texto`,`item4_titulo`,`item4_texto`)
VALUES (
  'En SOLDYMEG combinamos tecnología de punta con la experiencia de nuestro equipo para garantizar resultados que superan las expectativas de cada cliente.',
  'Equipo Certificado','Soldadores certificados AWS D1.1, D1.2 y procedimientos ASME Sección IX para proyectos que requieren máxima calidad.',
  'Tiempos de Entrega','Comprometidos con los plazos pactados. Capacidad para proyectos urgentes con disponibilidad 24/7 para emergencias industriales.',
  'Control de Calidad','Pruebas NDT, ultrasonido, radiografía y pruebas hidrostáticas. Trazabilidad completa de materiales y procesos en cada proyecto.',
  'Trabajo a la Medida','Fabricación custom según especificaciones del cliente. Ingeniería inversa y reproducción de piezas fuera de catálogo.'
);

INSERT INTO `contenido_proceso` (`orden`,`numero`,`icono`,`titulo`,`descripcion`) VALUES
(1,'01','📋','Consulta Inicial','Recibimos tu requerimiento por teléfono, WhatsApp o en sitio. Analizamos el alcance y especificaciones del proyecto.'),
(2,'02','📐','Cotización Técnica','Emitimos cotización detallada con materiales, proceso, tiempos y costos. Sin sorpresas, precio cerrado por proyecto.'),
(3,'03','🔩','Fabricación','Ejecutamos el trabajo con los más altos estándares. Supervisión técnica continua y control de calidad en cada etapa.'),
(4,'04','✅','Entrega y Garantía','Entregamos con protocolo de pruebas y documentación técnica. Garantía por escrito en todos nuestros trabajos.');

INSERT INTO `contenido_contacto` (`cta_descripcion`) VALUES
('Contáctanos hoy mismo y recibe tu cotización en menos de 24 horas. Atendemos proyectos de cualquier escala.');

-- Admin: password = Soldymeg2025!
-- Genera tu propio hash con: php database/generar_hash.php
INSERT INTO `usuarios_admin` (`nombre`,`email`,`password_hash`,`rol`) VALUES
('Administrador','admin@soldymeg.com','$2y$12$REEMPLAZAR_CON_HASH_REAL_GENERADO_POR_generar_hash.php','superadmin');

SET FOREIGN_KEY_CHECKS = 1;
