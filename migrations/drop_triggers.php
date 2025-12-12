<?php
require_once __DIR__ . '/../includes/conexion.php';

try {
    $stmt = $conexion->query("SHOW TRIGGERS LIKE 'reservas'");
    $triggers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($triggers as $t) {
        $triggerName = $t['Trigger'];
        echo "Dropping trigger: $triggerName ... ";
        $conexion->exec("DROP TRIGGER IF EXISTS $triggerName");
        echo "Done.\n";
    }
    
    if (empty($triggers)) {
        echo "No triggers found on 'reservas'.\n";
    }

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
