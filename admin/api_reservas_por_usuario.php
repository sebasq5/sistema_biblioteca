<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
requireRole(['ADMIN']);

header('Content-Type: application/json');

$uid = intval($_GET['uid'] ?? 0);

if ($uid <= 0) {
    echo json_encode([]);
    exit;
}

try {
    $stmt = $conexion->prepare("
        SELECT 
            r.id,
            r.fecha,
            r.hora_inicio,
            r.hora_fin,
            r.estado_reserva,
            r.num_personas,
            r.emails_participantes,
            c.nombre AS sala_nombre
        FROM reservas r
        INNER JOIN espacios c ON c.id = r.espacio_id
        WHERE r.usuario_id = :uid
        ORDER BY r.fecha DESC, r.hora_inicio DESC
        LIMIT 20
    ");
    $stmt->execute(['uid' => $uid]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

} catch (PDOException $e) {
    echo json_encode([]);
}
