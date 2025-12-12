<?php
require_once __DIR__ . '/includes/conexion.php';
$stmt = $conexion->query("SHOW TABLES");
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
print_r($tables);
