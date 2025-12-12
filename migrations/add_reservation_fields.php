<?php
require_once __DIR__ . '/../includes/conexion.php';

try {
    // Add num_personas if not exists
    try {
        $conexion->exec("ALTER TABLE reservas ADD COLUMN num_personas INT DEFAULT 1 AFTER duracion_minutos");
        echo "Columna 'num_personas' agregada.\n";
    } catch (PDOException $e) {
        echo "Columna 'num_personas' ya existe o error: " . $e->getMessage() . "\n";
    }

    // Add emails_participantes if not exists
    try {
        $conexion->exec("ALTER TABLE reservas ADD COLUMN emails_participantes JSON DEFAULT NULL AFTER num_personas");
        echo "Columna 'emails_participantes' agregada.\n";
    } catch (PDOException $e) {
        echo "Columna 'emails_participantes' ya existe o error: " . $e->getMessage() . "\n";
    }

} catch (PDOException $e) {
    die("Error general: " . $e->getMessage());
}
