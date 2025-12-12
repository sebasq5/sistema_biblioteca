<?php
/**
 * estudiante/reservar_new.php
 * Reservar espacios con Calendario Visual (Google Calendar style)
 * 100% visual: clic en el calendario, arrastrar duración, listo
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
requireRole(['ESTUDIANTE']);

$usuarioId = $_SESSION['usuario_id'] ?? 0;
$fecha = $_GET['fecha'] ?? date('Y-m-d');
$errores = [];
$exito = '';

// AJAX para crear reserva
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'crear') {
    header('Content-Type: application/json');
    
    $espacio_id = (int)($_POST['espacio_id'] ?? 0);
    $fecha_res = trim($_POST['fecha'] ?? '');
    $hora_inicio = trim($_POST['hora_inicio'] ?? '');
    $hora_fin = trim($_POST['hora_fin'] ?? '');
    $motivo = trim($_POST['motivo'] ?? 'Estudio');
    
    try {
        // Validaciones obligatorias
        if ($espacio_id < 1) {
            throw new Exception('Debes elegir un cubículo');
        }
        if ($fecha_res === '' || $hora_inicio === '' || $hora_fin === '') {
            throw new Exception('Fecha y hora son obligatorios');
        }

        // Validar formato de fecha y coherencia
        $fechaObj = DateTime::createFromFormat('Y-m-d', $fecha_res);
        $fechaErrors = DateTime::getLastErrors();
        if (!$fechaObj || $fechaErrors['warning_count'] > 0 || $fechaErrors['error_count'] > 0) {
            throw new Exception('Fecha inválida');
        }

        // Bloquear fines de semana (0 = domingo, 6 = sábado)
        $weekday = (int)$fechaObj->format('w');
        if ($weekday === 0 || $weekday === 6) {
            throw new Exception('No se permiten reservas en sábados ni domingos');
        }

        // Validar formato de hora HH:MM
        $horaRegex = '/^\d{2}:\d{2}$/';
        if (!preg_match($horaRegex, $hora_inicio) || !preg_match($horaRegex, $hora_fin)) {
            throw new Exception('Horarios inválidos');
        }

        // Validar orden y no pasado
        if ($hora_inicio >= $hora_fin) {
            throw new Exception('Hora inicio debe ser menor que fin');
        }
        if ($fechaObj->format('Y-m-d') < date('Y-m-d')) {
            throw new Exception('No puedes reservar en el pasado');
        }

        // Verificar horario de biblioteca activo para ese día
        $mapDias = [1=>'lunes',2=>'martes',3=>'miercoles',4=>'jueves',5=>'viernes',6=>'sabado',7=>'domingo'];
        $diaNumero = (int)$fechaObj->format('N');
        $diaClave = $mapDias[$diaNumero] ?? '';
        $normaliza = fn($txt) => strtolower(strtr(trim($txt), ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u']));
        
        $stmtHorario = $conexion->prepare("SELECT estado, dia FROM horarios");
        $stmtHorario->execute();
        $todosHorarios = $stmtHorario->fetchAll(PDO::FETCH_ASSOC);
        $horarioData = null;
        foreach ($todosHorarios as $h) {
            if ($normaliza($h['dia']) === $diaClave) {
                $horarioData = $h;
                break;
            }
        }
        
        if (!$horarioData || $horarioData['estado'] !== 'ACTIVO') {
            throw new Exception('La biblioteca está cerrada ese día. No se pueden hacer reservas.');
        }
        
        // Verificar que no choque
        $stmt = $conexion->prepare("
            SELECT COUNT(*) as conflictos
                        FROM reservas
                        WHERE espacio_id = :espacio_id
                            AND fecha = :fecha
                            AND estado_reserva IN ('PENDIENTE', 'EN_USO')
                            AND aprobacion_estado <> 'RECHAZADA'
                            AND (
                                (hora_inicio < :hora_fin AND hora_fin > :hora_inicio)
                            )
        ");
        
        $stmt->execute([
            ':espacio_id' => $espacio_id,
            ':fecha' => $fechaObj->format('Y-m-d'),
            ':hora_inicio' => $hora_inicio,
            ':hora_fin' => $hora_fin
        ]);
        
        $conflictos = $stmt->fetchColumn();
        if ($conflictos > 0) {
            throw new Exception('El espacio ya está reservado en ese horario');
        }
        
        // Crear reserva
        $insStmt = $conexion->prepare("
            INSERT INTO reservas (usuario_id, espacio_id, fecha, hora_inicio, hora_fin, motivo, estado_reserva, aprobacion_estado, created_at, updated_at)
            VALUES (:usuario_id, :espacio_id, :fecha, :hora_inicio, :hora_fin, :motivo, 'PENDIENTE', 'PENDIENTE', NOW(), NOW())
        ");
        
        $ok = $insStmt->execute([
            ':usuario_id' => $usuarioId,
            ':espacio_id' => $espacio_id,
            ':fecha' => $fechaObj->format('Y-m-d'),
            ':hora_inicio' => $hora_inicio,
            ':hora_fin' => $hora_fin,
            ':motivo' => $motivo
        ]);
        
        if ($ok) {
            echo json_encode([
                'success' => true,
                'message' => '✓ Reserva creada! Espera aprobación del admin',
                'id' => $conexion->lastInsertId()
            ]);
        } else {
            throw new Exception('Error al crear reserva');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Obtener espacios disponibles
$stmtEspacios = $conexion->prepare("SELECT id, nombre, aforo FROM espacios WHERE estado = 'ACTIVO' ORDER BY nombre ASC");
$stmtEspacios->execute();
$espacios = $stmtEspacios->fetchAll(PDO::FETCH_ASSOC);

// Obtener horarios de la biblioteca
$stmtHorarios = $conexion->prepare("SELECT * FROM horarios ORDER BY id ASC");
$stmtHorarios->execute();
$horarios = $stmtHorarios->fetchAll(PDO::FETCH_ASSOC);
$horarioDia = array_values(array_filter($horarios, fn($h) => strtolower(trim($h['dia'])) === strtolower(date('l', strtotime($fecha)))))[0] ?? null;

$pageTitle = 'Reservar Espacio';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-5">
    <!-- HEADER -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 style="color: var(--pucesa-azul);" class="fw-bold">📅 Reservar Espacio</h1>
            <p class="text-muted">Clic en el calendario, selecciona espacio, arrastra la duración, listo. Sin llenar formularios.</p>
        </div>
    </div>

    <!-- ALERTAS -->
    <?php if ($exito): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $exito; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- LAYOUT: CALENDARIO + SIDEBAR -->
    <div class="row g-4">
        <!-- COLUMNA 1: CALENDARIO -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light py-3">
                    <h5 class="mb-0">📆 Selecciona Fecha y Hora</h5>
                </div>
                <div class="card-body p-4">
                    <!-- INPUT FECHA -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">Fecha</label>
                        <input type="date" class="form-control form-control-lg" id="inputFecha" value="<?php echo $fecha; ?>" min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <!-- HORARIO DEL DÍA -->
                    <?php if ($horarioDia && $horarioDia['estado'] === 'ACTIVO'): ?>
                        <div class="alert alert-info">
                            <strong>Horario de biblioteca hoy:</strong> 
                            <?php echo substr($horarioDia['hora_apertura'], 0, 5); ?> a 
                            <?php echo substr($horarioDia['hora_cierre'], 0, 5); ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <strong>⚠️ La biblioteca está cerrada este día</strong>
                        </div>
                    <?php endif; ?>

                    <!-- TIMELINE VISUAL -->
                    <div class="timeline-container mt-4">
                        <div class="timeline-header">
                            <small class="text-muted">Desliza para seleccionar horario</small>
                        </div>
                        
                        <!-- TIMELINE DE HORAS -->
                        <div class="timeline-ruler" id="timeline">
                            <?php
                            // Generar horas de 6 AM a 10 PM
                            for ($h = 6; $h <= 22; $h++) {
                                $timeStr = str_pad($h, 2, '0', STR_PAD_LEFT) . ':00';
                                $isHour = true;
                                echo '<div class="timeline-mark hour-mark" data-time="' . $timeStr . '">';
                                echo '<span class="timeline-label">' . substr($timeStr, 0, 5) . '</span>';
                                echo '</div>';
                            }
                            ?>
                        </div>

                        <!-- SELECTOR DE DURACIÓN (Arrastra) -->
                        <div class="duration-selector" id="durationSelector">
                            <div class="duration-block" id="durationBlock">
                                <div class="duration-start">📍 Inicio</div>
                                <div class="duration-label">1 h</div>
                                <div class="duration-end">📍 Fin</div>
                            </div>
                        </div>
                    </div>

                    <!-- INPUTS OCULTOS -->
                    <input type="hidden" id="horaInicio" value="06:00">
                    <input type="hidden" id="horaFin" value="07:00">
                </div>
            </div>
        </div>

        <!-- COLUMNA 2: SIDEBAR ESPACIOS -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light py-3">
                    <h5 class="mb-0">📦 Espacios Disponibles</h5>
                </div>
                <div class="card-body p-3">
                    <div class="espacios-list">
                        <?php if (empty($espacios)): ?>
                            <div class="alert alert-warning">Sin espacios disponibles</div>
                        <?php else: ?>
                            <?php foreach ($espacios as $e): ?>
                                <div class="espacio-option mb-3 p-3 rounded border cursor-pointer" 
                                     data-espacio-id="<?php echo $e['id']; ?>"
                                     onclick="seleccionarEspacio(this, <?php echo $e['id']; ?>, '<?php echo htmlspecialchars($e['nombre']); ?>')">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1 fw-bold">📦 <?php echo htmlspecialchars($e['nombre']); ?></h6>
                                            <small class="text-muted">👥 Aforo: <?php echo $e['aforo']; ?> personas</small>
                                        </div>
                                        <span class="badge bg-primary">Seleccionar</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <hr>

                    <!-- RESUMEN DE RESERVA -->
                    <div class="resumen-reserva mt-4 p-3 rounded" style="background-color: #f9fafb;">
                        <h6 class="fw-bold mb-3">📝 Tu Reserva</h6>
                        <div class="resumen-item">
                            <small class="text-muted">Espacio:</small>
                            <strong id="resumenEspacio">—</strong>
                        </div>
                        <div class="resumen-item">
                            <small class="text-muted">Fecha:</small>
                            <strong id="resumenFecha">—</strong>
                        </div>
                        <div class="resumen-item">
                            <small class="text-muted">Hora:</small>
                            <strong id="resumenHora">—</strong>
                        </div>
                        <div class="resumen-item">
                            <small class="text-muted">Duración:</small>
                            <strong id="resumenDuracion">—</strong>
                        </div>

                        <!-- MOTIVO -->
                        <div class="mt-3">
                            <label class="form-label small fw-bold">Motivo (opcional)</label>
                            <textarea class="form-control form-control-sm" id="motivoReserva" rows="2" placeholder="Ej: Estudio grupal, Investigación..."></textarea>
                        </div>

                        <!-- BOTÓN RESERVAR -->
                        <button class="btn btn-primary btn-lg w-100 fw-bold mt-3" onclick="crearReserva()" id="btnReservar" disabled>
                            ✓ Reservar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BOTÓN VOLVER -->
    <div class="row mt-5">
        <div class="col-12 text-center">
            <a href="/biblioteca_pucesa/estudiante/dashboard_new.php" class="btn btn-outline-secondary btn-lg">
                ← Volver al Dashboard
            </a>
        </div>
    </div>
</div>

<style>
    .cursor-pointer { cursor: pointer; }

    .espacio-option {
        border: 2px solid transparent !important;
        transition: all 0.3s ease;
        background-color: white;
    }

    .espacio-option:hover {
        background-color: #f9fafb !important;
        border-color: var(--pucesa-azul) !important;
        transform: translateX(4px);
    }

    .espacio-option.selected {
        background-color: #e8f5e9 !important;
        border-color: #4caf50 !important;
        box-shadow: 0 4px 12px rgba(76, 175, 80, 0.2);
    }

    .timeline-container {
        margin: 24px 0;
    }

    .timeline-header {
        text-align: center;
        margin-bottom: 12px;
    }

    .timeline-ruler {
        display: flex;
        gap: 2px;
        margin-bottom: 24px;
        overflow-x: auto;
        padding: 8px 0;
        border-radius: 8px;
        background-color: #f9fafb;
    }

    .timeline-mark {
        flex: 1;
        min-width: 50px;
        text-align: center;
        padding: 8px 4px;
        cursor: pointer;
        transition: all 0.2s ease;
        border-bottom: 3px solid transparent;
    }

    .timeline-mark:hover {
        background-color: #e9ecef;
        border-bottom-color: var(--pucesa-azul);
    }

    .timeline-label {
        font-size: 0.75rem;
        font-weight: 600;
        display: block;
    }

    .duration-selector {
        position: relative;
        height: 80px;
        background-color: #f9fafb;
        border: 2px dashed #ddd;
        border-radius: 8px;
        display: flex;
        align-items: center;
        margin-bottom: 16px;
    }

    .duration-block {
        position: relative;
        background-color: #e3f2fd;
        border: 2px solid var(--pucesa-azul);
        border-radius: 8px;
        padding: 12px 16px;
        min-width: 120px;
        cursor: move;
        display: flex;
        flex-direction: column;
        gap: 8px;
        user-select: none;
    }

    .duration-block:hover {
        box-shadow: 0 4px 12px rgba(10, 40, 116, 0.2);
    }

    .duration-start, .duration-end {
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--pucesa-azul);
    }

    .duration-label {
        text-align: center;
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--pucesa-azul);
    }

    .resumen-item {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #e9ecef;
    }

    .resumen-item:last-child {
        border-bottom: none;
    }

    @media (max-width: 768px) {
        .timeline-mark {
            min-width: 40px;
            padding: 6px 2px;
        }

        .timeline-label {
            font-size: 0.65rem;
        }
    }
</style>

<script>
let espacioSeleccionado = null;

// Actualizar fecha
document.getElementById('inputFecha').addEventListener('change', function() {
    const fecha = this.value;
    document.getElementById('resumenFecha').textContent = new Date(fecha).toLocaleDateString('es-ES', {weekday: 'long', day: '2-digit', month: 'long'});
    
    // Recargar horario del día si es necesario
    location.reload();
});

// Seleccionar espacio
function seleccionarEspacio(el, id, nombre) {
    document.querySelectorAll('.espacio-option').forEach(e => e.classList.remove('selected'));
    el.classList.add('selected');
    espacioSeleccionado = { id, nombre };
    document.getElementById('resumenEspacio').textContent = nombre;
    document.getElementById('btnReservar').disabled = false;
}

// Timeline clicks para seleccionar hora
document.querySelectorAll('.timeline-mark').forEach((mark, idx) => {
    mark.addEventListener('click', function() {
        const time = this.dataset.time;
        document.getElementById('horaInicio').value = time;
        
        // Fin es 1 hora después
        const [h, m] = time.split(':');
        const finH = (parseInt(h) + 1) % 24;
        const finTime = String(finH).padStart(2, '0') + ':' + m;
        document.getElementById('horaFin').value = finTime;
        
        updateResumen();
    });
});

// Actualizar resumen
function updateResumen() {
    const fecha = document.getElementById('inputFecha').value;
    const horaInicio = document.getElementById('horaInicio').value;
    const horaFin = document.getElementById('horaFin').value;
    
    document.getElementById('resumenHora').textContent = horaInicio + ' a ' + horaFin;
    
    // Calcular duración
    const [h1, m1] = horaInicio.split(':').map(Number);
    const [h2, m2] = horaFin.split(':').map(Number);
    const duracionMin = (h2 * 60 + m2) - (h1 * 60 + m1);
    const duracionH = Math.floor(duracionMin / 60);
    const duracionM = duracionMin % 60;
    
    const duracionText = duracionH > 0 ? (duracionH + ' h ' + duracionM + ' m') : (duracionM + ' m');
    document.getElementById('resumenDuracion').textContent = duracionText;
    
    // Actualizar etiqueta del bloque
    document.querySelector('.duration-label').textContent = duracionText;
}

// Crear reserva
function crearReserva() {
    if (!espacioSeleccionado) {
        alert('⚠️ Selecciona un espacio');
        return;
    }
    
    const fecha = document.getElementById('inputFecha').value;
    const horaInicio = document.getElementById('horaInicio').value;
    const horaFin = document.getElementById('horaFin').value;
    const motivo = document.getElementById('motivoReserva').value || 'Estudio';
    
    fetch('<?php echo $_SERVER['PHP_SELF']; ?>', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `accion=crear&espacio_id=${espacioSeleccionado.id}&fecha=${fecha}&hora_inicio=${horaInicio}&hora_fin=${horaFin}&motivo=${encodeURIComponent(motivo)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('✓ ' + data.message);
            location.href = '/biblioteca_pucesa/estudiante/mis_reservas_new.php';
        } else {
            alert('❌ ' + data.error);
        }
    })
    .catch(e => alert('Error: ' + e.message));
}

// Init
updateResumen();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
