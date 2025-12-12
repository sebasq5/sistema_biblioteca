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
    $personas = (int)($_POST['personas'] ?? 1);
    $correos = trim($_POST['correos'] ?? '');
    
    try {
        // Validaciones
        if ($espacio_id < 1) throw new Exception('Espacio inválido');
        if (empty($fecha_res) || strtotime($fecha_res) === false) throw new Exception('Fecha inválida');
        if (empty($hora_inicio) || empty($hora_fin)) throw new Exception('Horarios inválidos');
        if ($hora_inicio >= $hora_fin) throw new Exception('Hora inicio debe ser menor que fin');
        if (strtotime($fecha_res) < strtotime('today')) throw new Exception('No puedes reservar en el pasado');
        if ($personas < 1) throw new Exception('Debes indicar al menos 1 persona');

        // Verificar horario de biblioteca activo para ese día
        $fechaObj = new DateTime($fecha_res);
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

        // Validar espacio y aforo
        $stmtEsp = $conexion->prepare("SELECT aforo, nombre FROM espacios WHERE id = :id AND estado = 'ACTIVO' LIMIT 1");
        $stmtEsp->execute([':id' => $espacio_id]);
        $espacioData = $stmtEsp->fetch(PDO::FETCH_ASSOC);
        if (!$espacioData) throw new Exception('El espacio no está disponible');
        if ($personas > (int)$espacioData['aforo']) throw new Exception('Personas exceden el aforo del espacio');

        // Validar correos institucionales
        $correosLista = [];
        if ($correos !== '') {
            $raw = array_filter(array_map('trim', explode(',', $correos)));
            foreach ($raw as $c) {
                if (!filter_var($c, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Correo inválido: ' . $c);
                }
                if (stripos($c, '@pucesa.edu.ec') === false) {
                    throw new Exception('Correo debe ser institucional (@pucesa.edu.ec): ' . $c);
                }
                $correosLista[] = $c;
            }
        }
        
        // Verificar que no choque
        $stmt = $conexion->prepare("
            SELECT COUNT(*) as conflictos
            FROM reservas
            WHERE espacio_id = :espacio_id
              AND fecha = :fecha
              AND estado_reserva IN ('PENDIENTE', 'EN_USO', 'APROBADA')
              AND (
                (hora_inicio < :hora_fin AND hora_fin > :hora_inicio)
              )
        ");
        
        $stmt->execute([
            ':espacio_id' => $espacio_id,
            ':fecha' => $fecha_res,
            ':hora_inicio' => $hora_inicio,
            ':hora_fin' => $hora_fin
        ]);
        
        $conflictos = $stmt->fetchColumn();
        if ($conflictos > 0) {
            throw new Exception('El espacio ya está reservado en ese horario');
        }
        
        // Crear reserva
        $motivoExtendido = $motivo;
        $motivoExtendido .= ' | Personas: ' . $personas;
        if (!empty($correosLista)) {
            $motivoExtendido .= ' | Invitados: ' . implode(', ', $correosLista);
        }

        $insStmt = $conexion->prepare("
            INSERT INTO reservas (usuario_id, espacio_id, fecha, hora_inicio, hora_fin, motivo, estado_reserva, aprobacion_estado, created_at, updated_at)
            VALUES (:usuario_id, :espacio_id, :fecha, :hora_inicio, :hora_fin, :motivo, 'PENDIENTE', 'PENDIENTE', NOW(), NOW())
        ");
        
        $ok = $insStmt->execute([
            ':usuario_id' => $usuarioId,
            ':espacio_id' => $espacio_id,
            ':fecha' => $fecha_res,
            ':hora_inicio' => $hora_inicio,
            ':hora_fin' => $hora_fin,
            ':motivo' => $motivoExtendido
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
// Normalizar día a español para comparar con tabla horarios
$mapDias = [1=>'lunes',2=>'martes',3=>'miercoles',4=>'jueves',5=>'viernes',6=>'sabado',7=>'domingo'];
$diaNumero = (int)date('N', strtotime($fecha));
$diaClave = $mapDias[$diaNumero] ?? strtolower(date('l', strtotime($fecha)));
$normaliza = fn($txt) => strtolower(strtr(trim($txt), ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u']));
$horarioDia = array_values(array_filter($horarios, fn($h) => $normaliza($h['dia']) === $diaClave))[0] ?? null;

$pageTitle = 'Reservar Espacio';
// Usa el header global autenticado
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
                    <!-- SELECTOR DE SEMANA (clickable) -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">Semana</label>
                        <div class="week-selector d-flex gap-2 flex-wrap" id="weekSelector"></div>
                    </div>

                    <!-- HORARIO DEL DÍA (dinámico) -->
                    <div id="alertHorario" class="alert alert-info mb-3"></div>

                    <!-- HORA DE INICIO -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">⏰ Hora de Inicio</label>
                        <input type="time" id="horaInput" class="form-control form-control-lg" value="12:00">
                        <small class="text-muted">Ej: 12:00 (medio día)</small>
                    </div>

                    <!-- SELECTOR DE DURACIÓN -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">⏱️ ¿Cuánto tiempo estarás ahí?</label>
                        <div class="duration-presets d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary duration-btn" data-minutes="30">30 min</button>
                            <button type="button" class="btn btn-outline-primary duration-btn active" data-minutes="60">60 min</button>
                            <button type="button" class="btn btn-outline-primary duration-btn" data-minutes="90">90 min</button>
                        </div>
                    </div>

                    <!-- INPUTS OCULTOS -->
                    <input type="hidden" id="inputFecha" value="<?php echo $fecha; ?>">
                    <input type="hidden" id="horaInicio" value="06:00">
                    <input type="hidden" id="horaFin" value="07:00">
                    <input type="hidden" id="selectedDuration" value="60">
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
                                      data-aforo="<?php echo $e['aforo']; ?>"
                                      onclick="seleccionarEspacio(this, <?php echo $e['id']; ?>, '<?php echo htmlspecialchars($e['nombre']); ?>', <?php echo $e['aforo']; ?>)">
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

                        <div class="resumen-item">
                            <small class="text-muted">Personas:</small>
                            <strong id="resumenPersonas">1</strong>
                        </div>

                        <div class="mt-3">
                            <label class="form-label small fw-bold">Personas (incluyéndote)</label>
                            <input type="number" min="1" class="form-control form-control-sm" id="numPersonas" value="1">
                            <small class="text-muted">No puede superar el aforo del espacio.</small>
                        </div>

                        <div class="mt-3">
                            <label class="form-label small fw-bold">Correos institucionales de acompañantes</label>
                            <textarea class="form-control form-control-sm" id="correosInvitados" rows="2" placeholder="Separados por coma, ej: alumno1@pucesa.edu.ec, alumno2@pucesa.edu.ec"></textarea>
                            <small class="text-muted">Solo se aceptan correos @pucesa.edu.ec</small>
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
const horariosData = <?php echo json_encode($horarios, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const mapDias = {1:'lunes',2:'martes',3:'miercoles',4:'jueves',5:'viernes',6:'sabado',7:'domingo'};

const normalizaDia = (txt) => txt
  .toLowerCase()
  .replace(/á/g,'a').replace(/é/g,'e').replace(/í/g,'i').replace(/ó/g,'o').replace(/ú/g,'u');

// Formatea YYYY-MM-DD en hora local para evitar desfases por UTC
const formatLocalISO = (dateObj) => {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
};

// Parsea YYYY-MM-DD como fecha local (sin shift UTC)
const parseLocalDate = (fechaStr) => {
        const [y, m, d] = fechaStr.split('-').map(Number);
        return new Date(y, (m || 1) - 1, d || 1);
};

function horarioParaFecha(fechaStr) {
    const n = parseLocalDate(fechaStr).getDay(); // 0-6 Domingo=0
    const diaClave = [ 'domingo','lunes','martes','miercoles','jueves','viernes','sabado' ][n];
    return horariosData.find(h => normalizaDia(h.dia) === diaClave) || null;
}

function setHorarioAlert(fechaStr) {
    const alert = document.getElementById('alertHorario');
    const h = horarioParaFecha(fechaStr);
    if (h && h.estado === 'ACTIVO') {
        alert.className = 'alert alert-info mb-3';
        alert.innerHTML = `<strong>Horario activo:</strong> ${h.hora_apertura.substring(0,5)} a ${h.hora_cierre.substring(0,5)}`;
    } else {
        alert.className = 'alert alert-warning mb-3';
        alert.innerHTML = '<strong>⚠️ La biblioteca marca cerrado en esta fecha.</strong> Si es un error, intente otra fecha o contacte soporte.';
    }
}

function generateWeekSelector() {
    const container = document.getElementById('weekSelector');
    const today = new Date();
    
    // Asegurar que seleccionemos el primer día activo
    let primerDiaActivo = null;
    
    for (let i = 0; i < 7; i++) {
        const d = new Date(today);
        d.setDate(d.getDate() + i);
        const fechaStr = formatLocalISO(d);
        const horario = horarioParaFecha(fechaStr);
        const estaActivo = horario && horario.estado === 'ACTIVO';
        
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn ' + (estaActivo ? 'btn-outline-primary' : 'btn-outline-secondary') + ' week-btn';
        btn.textContent = d.toLocaleDateString('es-ES', {weekday: 'short', day: '2-digit'});
        
        if (!estaActivo) {
            btn.disabled = true;
            btn.title = 'Biblioteca cerrada';
            btn.style.opacity = '0.5';
            btn.style.cursor = 'not-allowed';
        } else {
            btn.onclick = () => selectWeekDate(fechaStr, btn);
            // Marcar el primer día activo
            if (!primerDiaActivo) {
                primerDiaActivo = { fechaStr, btn };
            }
        }
        
        container.appendChild(btn);
    }
    
    // Activar el primer día disponible
    if (primerDiaActivo) {
        primerDiaActivo.btn.classList.add('active');
        selectWeekDate(primerDiaActivo.fechaStr, primerDiaActivo.btn);
    }
}

function selectWeekDate(fechaStr, btn) {
    document.querySelectorAll('.week-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('inputFecha').value = fechaStr;
    document.getElementById('resumenFecha').textContent = parseLocalDate(fechaStr).toLocaleDateString('es-ES', {weekday: 'long', day: '2-digit', month: 'long'});
    setHorarioAlert(fechaStr);
}

// Input de hora
const horaInput = document.getElementById('horaInput');
horaInput.addEventListener('change', () => {
    document.getElementById('horaInicio').value = horaInput.value;
    updateResumen();
});

// Duración presets
document.querySelectorAll('.duration-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.duration-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const duracionMin = parseInt(btn.dataset.minutes, 10);
        document.getElementById('selectedDuration').value = duracionMin;
        
        // Actualizar fin según duración
        const horaInicio = document.getElementById('horaInicio').value;
        const [h, m] = horaInicio.split(':').map(Number);
        const finMin = h * 60 + m + duracionMin;
        const finH = Math.min(23, Math.floor(finMin / 60));
        const finM = finMin % 60;
        const finTime = String(finH).padStart(2, '0') + ':' + String(finM).padStart(2, '0');
        document.getElementById('horaFin').value = finTime;
        updateResumen();
    });
});

generateWeekSelector();

document.getElementById('numPersonas').addEventListener('input', () => {
    document.getElementById('resumenPersonas').textContent = document.getElementById('numPersonas').value || '1';
});

// Seleccionar espacio
function seleccionarEspacio(el, id, nombre, aforo) {
    document.querySelectorAll('.espacio-option').forEach(e => e.classList.remove('selected'));
    el.classList.add('selected');
    espacioSeleccionado = { id, nombre, aforo };
    document.getElementById('resumenEspacio').textContent = `${nombre} (aforo ${aforo})`;
    document.getElementById('btnReservar').disabled = false;
}

function updateResumen() {
    const fecha = document.getElementById('inputFecha').value;
    const horaInicio = document.getElementById('horaInicio').value;
    const horaFin = document.getElementById('horaFin').value;
    const personas = document.getElementById('numPersonas').value || '1';
    
    document.getElementById('resumenHora').textContent = horaInicio + ' a ' + horaFin;
    document.getElementById('resumenFecha').textContent = parseLocalDate(fecha).toLocaleDateString('es-ES', {weekday: 'long', day: '2-digit', month: 'long'});
    document.getElementById('resumenPersonas').textContent = personas;
    
    const [h1, m1] = horaInicio.split(':').map(Number);
    const [h2, m2] = horaFin.split(':').map(Number);
    const duracionMin = (h2 * 60 + m2) - (h1 * 60 + m1);
    const duracionH = Math.floor(duracionMin / 60);
    const duracionM = duracionMin % 60;
    const duracionText = duracionH > 0 ? (duracionH + ' h ' + duracionM + ' m') : (duracionM + ' m');
    document.getElementById('resumenDuracion').textContent = duracionText;
}

function crearReserva() {
    if (!espacioSeleccionado) {
        alert('⚠️ Selecciona un espacio');
        return;
    }
    const fecha = document.getElementById('inputFecha').value;
    const horaInicio = document.getElementById('horaInicio').value;
    const horaFin = document.getElementById('horaFin').value;
    const motivo = document.getElementById('motivoReserva').value || 'Estudio';
    const personas = parseInt(document.getElementById('numPersonas').value || '1', 10);
    const correos = document.getElementById('correosInvitados').value.trim();

    if (personas < 1) {
        alert('Debe haber al menos 1 persona');
        return;
    }
    if (espacioSeleccionado.aforo && personas > espacioSeleccionado.aforo) {
        alert('Personas exceden el aforo del espacio');
        return;
    }
    if (!fecha) { alert('Selecciona fecha'); return; }

    fetch('<?php echo $_SERVER['PHP_SELF']; ?>', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `accion=crear&espacio_id=${espacioSeleccionado.id}&fecha=${fecha}&hora_inicio=${horaInicio}&hora_fin=${horaFin}&motivo=${encodeURIComponent(motivo)}&personas=${personas}&correos=${encodeURIComponent(correos)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('✓ ' + data.message);
            location.href = '/biblioteca_pucesa/estudiante/mis_reservas.php';
        } else {
            alert('❌ ' + data.error);
        }
    })
    .catch(e => alert('Error: ' + e.message));
}

// Init
setHorarioAlert(document.getElementById('inputFecha').value);
updateResumen();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
