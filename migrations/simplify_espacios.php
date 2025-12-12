<?php
require_once __DIR__ . '/../includes/conexion.php';

try {
    echo "Starting simplification of 'espacios' table...\n";

    // 1. Drop Foreign Key on parent_id
    // We need to find the constraint name first
    $stmt = $conexion->prepare("
        SELECT CONSTRAINT_NAME 
        FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
        WHERE TABLE_SCHEMA = DATABASE() 
          AND TABLE_NAME = 'espacios' 
          AND COLUMN_NAME = 'parent_id' 
          AND REFERENCED_TABLE_NAME = 'espacios'
    ");
    $stmt->execute();
    $fk = $stmt->fetchColumn();

    if ($fk) {
        $conexion->exec("ALTER TABLE espacios DROP FOREIGN KEY `$fk`");
        echo "Dropped Foreign Key: $fk\n";
    } else {
        echo "No Foreign Key found on parent_id (or already dropped).\n";
    }

    // 2. Drop Index uk_tipo_nombre if exists
    try {
        $conexion->exec("ALTER TABLE espacios DROP INDEX uk_tipo_nombre");
        echo "Dropped Index: uk_tipo_nombre\n";
    } catch (Exception $e) {
        echo "Index uk_tipo_nombre not found or already dropped.\n";
    }

    // 3. Drop Columns
    // Check if columns exist before dropping to avoid errors on re-run
    $cols = $conexion->query("SHOW COLUMNS FROM espacios")->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('parent_id', $cols)) {
        $conexion->exec("ALTER TABLE espacios DROP COLUMN parent_id");
        echo "Dropped Column: parent_id\n";
    }
    
    if (in_array('tipo', $cols)) {
        $conexion->exec("ALTER TABLE espacios DROP COLUMN tipo");
        echo "Dropped Column: tipo\n";
    }

    // 4. Add Unique Index on nombre (optional but good practice if names should be unique globally now)
    try {
        $conexion->exec("ALTER TABLE espacios ADD UNIQUE INDEX uk_nombre (nombre)");
        echo "Added Unique Index: uk_nombre\n";
    } catch (Exception $e) {
        echo "Index uk_nombre already exists or duplicate names prevent it.\n";
    }

    echo "Simplification complete.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
