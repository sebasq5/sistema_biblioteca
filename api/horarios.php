<?php
/**
 * api/horarios.php
 * Endpoint AJAX para HU-05: Obtener horarios disponibles por sala y fecha.
 * GET /api/horarios.php?espacio_id=X&fecha=YYYY-MM-DD
 * Retorna: JSON { horarios: [{hora_inicio, hora_fin, disponible}, ...], error?: string }
 * Nota: Este endpoint usa get_slots.php internamente para reutilizar lógica.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';

header('Content-Type: application/json; charset=utf-8');

// No validar sesión aquí; permitir acceso público (aunque reservar.php si valida)
// session_start();

// Validar parámetros
$espacio_id = $_GET['espacio_id'] ?? null;
$fecha = $_GET['fecha'] ?? null;

if (!$espacio_id || !$fecha) {
    http_response_code(400);
    echo json_encode(['error' => 'Parámetros espacio_id y fecha requeridos']);
    exit;
}

// Validar formato de fecha
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    http_response_code(400);
    echo json_encode(['error' => 'Fecha inválida (formato: YYYY-MM-DD)']);
    exit;
}

try {
    // Validar fecha
    $fechaObj = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$fechaObj) {
        http_response_code(400);
        echo json_encode(['error' => 'Fecha inválida']);
        exit;
    }

    // 1. Verificar si es feriado
    $stmtFer = $conexion->prepare("SELECT COUNT(*) FROM dias_feriados WHERE fecha = :f");
    $stmtFer->execute(['f' => $fecha]);
    if ($stmtFer->fetchColumn() > 0) {
        echo json_encode(['horarios' => [], 'feriado' => true, 'mensaje' => 'Día feriado / No laborable']);
        exit;
    }

    // 2. Verificar si es domingo
    if ($fechaObj->format('N') == 7) {
        echo json_encode(['horarios' => [], 'feriado' => true, 'mensaje' => 'Domingo no laborable']);
        exit;
    }

    // 3. Obtener horario desde BD
    $diasSemana = [
        1 => 'LUNES',
        2 => 'MARTES',
        3 => 'MIERCOLES',
        4 => 'JUEVES',
        5 => 'VIERNES',
        6 => 'SABADO',
        7 => 'DOMINGO'
    ];
    $numDia = (int)$fechaObj->format('N');
    $nombreDia = $diasSemana[$numDia] ?? '';

    $horaApertura = '06:00:00';
    $horaCierre   = '20:00:00';

    if ($nombreDia) {
        $stmtHorario = $conexion->prepare("SELECT hora_apertura, hora_cierre, estado FROM horarios WHERE dia = :d LIMIT 1");
        $stmtHorario->execute(['d' => $nombreDia]);
        $horario = $stmtHorario->fetch(PDO::FETCH_ASSOC);

        if ($horario) {
            if ($horario['estado'] === 'INACTIVO') {
                echo json_encode(['horarios' => [], 'feriado' => true, 'mensaje' => 'La biblioteca no atiende este día.']);
                exit;
            }
            $horaApertura = $horario['hora_apertura'];
            $horaCierre   = $horario['hora_cierre'];
        }
    }

    // 4. Generar slots de 30 minutos
    $start = new DateTime($fecha . ' ' . $horaApertura);
    $end   = new DateTime($fecha . ' ' . $horaCierre);

    if ($end <= $start) {
        echo json_encode(['horarios' => [], 'error' => 'Configuración de horario inválida']);
        exit;
    }

    $slots = [];
    $current = clone $start;
    while ($current < $end) {
        $horaInicio = $current->format('H:i');
        $horaFin = (clone $current)->modify('+30 minutes')->format('H:i');
        $slots[] = [
            'hora_inicio' => $horaInicio,
            'hora_fin' => $horaFin,
            'disponible' => true // Inicialmente disponible
        ];
        $current->modify('+30 minutes');
    }

    // 5. Marcar slots ocupados
    $stmtRes = $conexion->prepare("
        SELECT hora_inicio, hora_fin 
        FROM reservas 
        WHERE espacio_id = :eid 
          AND fecha = :f 
          AND estado_reserva IN ('PENDIENTE','EN_USO')
        ORDER BY hora_inicio
    ");
    $stmtRes->execute(['eid' => (int)$espacio_id, 'f' => $fecha]);
    $reservas = $stmtRes->fetchAll(PDO::FETCH_ASSOC);

    // Marcar slots como no disponibles si se solapan con reservas
    foreach ($slots as &$slot) {
        $slotStart = new DateTime($fecha . ' ' . $slot['hora_inicio']);
        $slotEnd = new DateTime($fecha . ' ' . $slot['hora_fin']);

        foreach ($reservas as $res) {
            $resStart = new DateTime($fecha . ' ' . $res['hora_inicio']);
            $resEnd = new DateTime($fecha . ' ' . $res['hora_fin']);

            // Revisar solapamiento
            if ($slotStart < $resEnd && $slotEnd > $resStart) {
                $slot['disponible'] = false;
                break;
            }
        }
    }

    echo json_encode(['horarios' => $slots, 'feriado' => false]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al cargar horarios: ' . $e->getMessage()]);
}
?>
