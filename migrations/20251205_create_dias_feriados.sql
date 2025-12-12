-- Crear tabla dias_feriados para gestionar días festivos/no laborables
CREATE TABLE IF NOT EXISTS `dias_feriados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL UNIQUE COMMENT 'Fecha del día feriado',
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Nombre del feriado (ej: Navidad, Año Nuevo)',
  `estado` enum('ACTIVO','INACTIVO') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVO',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar algunos feriados nacionales de Ecuador 2025
INSERT INTO `dias_feriados` (`fecha`, `descripcion`, `estado`) VALUES
('2025-01-01', 'Año Nuevo', 'ACTIVO'),
('2025-02-12', 'Carnaval', 'ACTIVO'),
('2025-02-13', 'Carnaval', 'ACTIVO'),
('2025-04-16', 'Miércoles de Ceniza', 'ACTIVO'),
('2025-04-18', 'Viernes Santo', 'ACTIVO'),
('2025-05-01', 'Día del Trabajo', 'ACTIVO'),
('2025-08-10', 'Primer Grito de Independencia', 'ACTIVO'),
('2025-10-09', 'Independencia de Guayaquil', 'ACTIVO'),
('2025-11-01', 'Día de Difuntos', 'ACTIVO'),
('2025-11-02', 'Día de los Difuntos', 'ACTIVO'),
('2025-11-04', 'Independencia de Cuenca', 'ACTIVO'),
('2025-12-06', 'Fundación de Quito', 'ACTIVO'),
('2025-12-25', 'Navidad', 'ACTIVO'),
('2025-12-31', 'Fin de Año', 'ACTIVO');
