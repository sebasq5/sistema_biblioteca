<?php
/**
 * Ejecutor de migrations - para correr migrations SQL manualmente
 * Uso: http://localhost/biblioteca_pucesa/migrations/run.php
 */

require_once __DIR__ . '/../config/conexion.php';

// Obtener lista de archivos SQL en este directorio
$migrationsDir = __DIR__;
$sqlFiles = glob($migrationsDir . '/*.sql');
sort($sqlFiles);

echo "<h1>Ejecutor de Migrations</h1>";
echo "<pre>";

foreach ($sqlFiles as $file) {
    $filename = basename($file);
    echo "\n<strong>Ejecutando: $filename</strong>\n";
    
    $sql = file_get_contents($file);
    
    // Dividir por ; y ejecutar cada statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (empty($statement)) continue;
        
        try {
            $conexion->exec($statement);
            echo "✓ OK: " . substr($statement, 0, 50) . "...\n";
        } catch (PDOException $e) {
            echo "✗ ERROR: " . $e->getMessage() . "\n";
        }
    }
}

echo "\n</pre>";
echo "<p><strong>Migrations completadas.</strong></p>";
?>
