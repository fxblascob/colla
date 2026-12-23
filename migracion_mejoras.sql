-- Migración para añadir los nuevos campos a una base de datos `colla` existente
-- sin perder los restaurantes actuales.
-- Ejecutar UNA sola vez en el servidor MySQL/MariaDB.

USE `colla`;

ALTER TABLE `restaurantes`
  MODIFY `nombre` varchar(100) NOT NULL,
  MODIFY `comentarios` varchar(500) NOT NULL,
  ADD COLUMN `estado` enum('visitado','pendiente') NOT NULL DEFAULT 'visitado' AFTER `calificacion`,
  ADD COLUMN `precio` enum('','€','€€','€€€') NOT NULL DEFAULT '' AFTER `estado`,
  ADD COLUMN `telefono` varchar(20) NOT NULL DEFAULT '' AFTER `precio`,
  ADD COLUMN `requiere_reserva` tinyint(1) NOT NULL DEFAULT 0 AFTER `telefono`,
  ADD COLUMN `maps_url` varchar(255) NOT NULL DEFAULT '' AFTER `requiere_reserva`,
  ADD COLUMN `latitud` decimal(10,7) DEFAULT NULL AFTER `maps_url`,
  ADD COLUMN `longitud` decimal(10,7) DEFAULT NULL AFTER `latitud`,
  ADD COLUMN `eliminado` tinyint(1) NOT NULL DEFAULT 0 AFTER `longitud`,
  ADD COLUMN `eliminado_en` datetime DEFAULT NULL AFTER `eliminado`,
  ADD KEY `idx_restaurantes_eliminado` (`eliminado`),
  ADD KEY `idx_restaurantes_estado` (`estado`);

-- Marcar automáticamente como pendiente el que indicaba "pendent d'anar"
UPDATE `restaurantes`
SET `estado` = 'pendiente'
WHERE `comentarios` LIKE '%pendent%';
