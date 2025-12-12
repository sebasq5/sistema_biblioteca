<?php
require_once __DIR__ . '/../includes/conexion.php';

try {
    $sql = "
    CREATE TABLE IF NOT EXISTS dias_feriados (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fecha DATE NOT NULL UNIQUE,
        descripcion VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    $conexion->exec($sql);
    echo "Tabla 'dias_feriados' creada o ya existe.\n";

} catch (PDOException $e) {
    die("Error en migración: " . $e->getMessage());
}
