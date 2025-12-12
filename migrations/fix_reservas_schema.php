<?php
require_once __DIR__ . '/../includes/conexion.php';

try {
    // 1. Drop Foreign Key
    try {
        $conexion->exec("ALTER TABLE reservas DROP FOREIGN KEY fk_reservas_cubiculos");
        echo "FK fk_reservas_cubiculos dropped.\n";
    } catch (PDOException $e) {
        echo "FK fk_reservas_cubiculos not found or error: " . $e->getMessage() . "\n";
    }

    // 2. Drop Column
    try {
        $conexion->exec("ALTER TABLE reservas DROP COLUMN cubiculo_id");
        echo "Column cubiculo_id dropped.\n";
    } catch (PDOException $e) {
        echo "Column cubiculo_id not found or error: " . $e->getMessage() . "\n";
    }

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
