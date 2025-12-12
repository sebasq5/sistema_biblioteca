<?php
/**
 * includes/utilities.php
 * Funciones auxiliares y utilidades de la aplicación.
 * HU-03: Formateo de estados y etiquetas.
 */

/**
 * formatearEstadoReserva(string $estado): string
 * Convierte estado de BD (EN_USO, PENDIENTE, etc.) a formato amigable.
 * HU-03: EN_USO → "En uso", PENDIENTE → "Pendiente", etc.
 */
function formatearEstadoReserva($estado) {
    $mapeo = [
        'EN_USO' => 'En uso',
        'PENDIENTE' => 'Pendiente',
        'COMPLETADA' => 'Completada',
        'CANCELADA' => 'Cancelada'
    ];
    return $mapeo[$estado] ?? htmlspecialchars($estado);
}

/**
 * obtenerBadgeClaseEstado(string $estado): string
 * Retorna clase CSS Bootstrap para el estado (badge).
 */
function obtenerBadgeClaseEstado($estado) {
    $mapeo = [
        'EN_USO' => 'badge-info',
        'PENDIENTE' => 'badge-warning',
        'COMPLETADA' => 'badge-success',
        'CANCELADA' => 'badge-danger'
    ];
    return $mapeo[$estado] ?? 'badge-secondary';
}

/**
 * formatearAprobacionEstado(string $estado): string
 * Formatea estado de aprobación.
 */
function formatearAprobacionEstado($estado) {
    $mapeo = [
        'PENDIENTE' => 'Pendiente aprobación',
        'APROBADA' => 'Aprobada',
        'RECHAZADA' => 'Rechazada'
    ];
    return $mapeo[$estado] ?? htmlspecialchars($estado);
}

/**
 * obtenerBadgeClaseAprobacion(string $estado): string
 * Retorna clase CSS Bootstrap para aprobación.
 */
function obtenerBadgeClaseAprobacion($estado) {
    $mapeo = [
        'PENDIENTE' => 'badge-warning',
        'APROBADA' => 'badge-success',
        'RECHAZADA' => 'badge-danger'
    ];
    return $mapeo[$estado] ?? 'badge-secondary';
}

?>
