<?php
require_once __DIR__ . '/../includes/conexion.php';

header('Content-Type: application/json');

$email = $_GET['email'] ?? '';

if (!$email) {
    echo json_encode(['ok' => false, 'msg' => 'Correo vacío.']);
    exit;
}

// 1. Buscar si el email existe
$stmt = $conexion->prepare("SELECT id, nombre, apellido FROM usuarios WHERE email = :email LIMIT 1");
$stmt->execute(['email' => $email]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    echo json_encode(['ok' => false, 'msg' => 'El correo no pertenece a ningún estudiante.']);
    exit;
}

$usuario_id = $usuario['id'];

// 2. Verificar si tiene sanciones ACTIVAS hoy
$stmtS = $conexion->prepare("
    SELECT COUNT(*) 
    FROM sanciones
    WHERE usuario_id = :uid
      AND estado = 'ACTIVO'
      AND fecha_inicio <= CURRENT_DATE()
      AND fecha_fin >= CURRENT_DATE()
");
$stmtS->execute(['uid' => $usuario_id]);
$tieneSancion = $stmtS->fetchColumn() > 0;

if ($tieneSancion) {
    echo json_encode([
        'ok' => false,
        'msg' => "El estudiante {$usuario['nombre']} {$usuario['apellido']} tiene una sanción activa."
    ]);
    exit;
}

echo json_encode(['ok' => true]);
exit;
?>
