<?php
/**
 * includes/conexion.php
 * Wrapper para reutilizar la conexión definida en config/conexion.php
 * Permite cumplir el requisito de "Usar la conexión de includes/conexion.php".
 */
require_once __DIR__ . '/../config/conexion.php';

// Crear variable $conexion para compatibilidad con código existente
$conexion = getDB();
?>