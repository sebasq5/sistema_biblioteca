<?php
/**
 * api/get_slots.php
 * Devuelve los slots de tiempo para una fecha y sala específica.
 * Formato JSON.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';

header('Content-Type: application/json; charset=utf-8');

try {

if (!isset($_GET['fecha']) || !isset($_GET['espacio_id'])) {
    echo json_encode(['error' => 'Parámetros incompletos']);
    exit;
}

$fechaStr  = $_GET['fecha'];
$espacioId = (int)$_GET['espacio_id'];

// Validar fecha
$fechaObj = DateTime::createFromFormat('Y-m-d', $fechaStr);
if (!$fechaObj) {
    echo json_encode(['error' => 'Fecha inválida']);
    exit;
}

// 1. Verificar si es feriado
$stmtFer = $conexion->prepare("SELECT COUNT(*) FROM dias_feriados WHERE fecha = :f");
$stmtFer->execute(['f' => $fechaStr]);
if ($stmtFer->fetchColumn() > 0) {
    echo json_encode(['feriado' => true, 'mensaje' => 'Día feriado / No laborable']);
    exit;
}

// 2. Verificar si es domingo (opcional, ya se valida en front, pero por seguridad)
if ($fechaObj->format('N') == 7) {
    echo json_encode(['feriado' => true, 'mensaje' => 'Domingo no laborable']);
    exit;
}

// 3. Obtener horario desde BD (tabla horarios)
// Mapeo de número de día (1=Lunes... 7=Domingo) a nombre en BD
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
            echo json_encode(['feriado' => true, 'mensaje' => 'La biblioteca no atiende este día (Horario Inactivo).']);
            exit;
        }
        $horaApertura = $horario['hora_apertura'];
        $horaCierre   = $horario['hora_cierre'];
    } else {
        // Si no hay configuración para ese día, asumimos cerrado o default?
        // Mejor asumir cerrado para evitar problemas si no está configurado.
        echo json_encode(['feriado' => true, 'mensaje' => 'No hay horario configurado para este día.']);
        exit;
    }
}

// Generar slots base usando horario de BD
$start = new DateTime($fechaStr . ' ' . $horaApertura);
$end   = new DateTime($fechaStr . ' ' . $horaCierre);

// Si la hora de cierre es menor o igual a la de apertura (ej. error config), no generar slots
if ($end <= $start) {
    echo json_encode(['feriado' => true, 'mensaje' => 'Configuración de horario inválida.']);
    exit;
}

$interval = new DateInterval('PT30M');
$slots = [];

$period = new DatePeriod($start, $interval, $end);

// 4. Obtener reservas existentes para ese día y espacio
$stmtRes = $conexion->prepare("
    SELECT hora_inicio, hora_fin 
    FROM reservas 
    WHERE espacio_id = :eid 
      AND fecha = :f 
      AND estado_reserva IN ('PENDIENTE','EN_USO')
");
$stmtRes->execute(['eid' => $espacioId, 'f' => $fechaStr]);
$reservas = $stmtRes->fetchAll(PDO::FETCH_ASSOC);

// Función auxiliar para ver si un slot choca con una reserva
function isOccupied($slotStart, $reservas) {
    $slotEnd = (clone $slotStart)->add(new DateInterval('PT30M'));
    $sStart = $slotStart->format('H:i:s');
    $sEnd   = $slotEnd->format('H:i:s');

    foreach ($reservas as $r) {
        // Si el slot se solapa con [hora_inicio, hora_fin)
        // Solape: (StartA < EndB) and (EndA > StartB)
        if ($sStart < $r['hora_fin'] && $sEnd > $r['hora_inicio']) {
            return true;
        }
    }
    return false;
}

foreach ($period as $dt) {
    $timeStr = $dt->format('H:i');
    $occupied = isOccupied($dt, $reservas);
    
    // Verificar si ya pasó la hora (si es hoy)
    $passed = false;
    if ($fechaStr === date('Y-m-d')) {
        if ($dt->getTimestamp() < time()) {
            $passed = true;
        }
    }

    $slots[] = [
        'time'      => $timeStr,
        'occupied'  => $occupied,
        'passed'    => $passed,
        'available' => (!$occupied && !$passed)
    ];
}

echo json_encode(['feriado' => false, 'slots' => $slots]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error interno: ' . $e->getMessage()]);
}

?>