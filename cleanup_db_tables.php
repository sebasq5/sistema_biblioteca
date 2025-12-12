<?php
require_once __DIR__ . '/includes/conexion.php';

$tablesToDrop = ['reserva_participantes', 'cubiculos', 'aulas'];

try {
    $conexion->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    foreach ($tablesToDrop as $table) {
        echo "Dropping table '$table'... ";
        $conexion->exec("DROP TABLE IF EXISTS $table");
        echo "DONE.\n";
    }
    
    $conexion->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "Cleanup complete.\n";

} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
