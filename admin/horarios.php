<?php
/**
 * admin/horarios_new.php
 * Editor visual de horarios tipo Google Calendar
 * 100% visual, sin escribir: clics, switches, time picker visual
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/components/TimePickerVisual.php';
require_once __DIR__ . '/../includes/components/StateSwitch.php';
require_once __DIR__ . '/../includes/components/AforoVisualBar.php';
requireRole(['ADMIN']);

$adminNombre = $_SESSION['usuario_nombre'] ?? 'Administrador';
$errores = [];
$exito   = '';

// Colores para cada día (estilo Google Calendar)
$dayColors = [
    'LUNES'     => '#0A2874',  // Azul PUCE
    'MARTES'    => '#2C6488',  // Azul claro
    'MIERCOLES' => '#FF9800',  // Naranja
    'JUEVES'    => '#DC3545',  // Rojo
    'VIERNES'   => '#6F42C1',  // Púrpura
    'SABADO'    => '#E91E63',  // Rosa
    'DOMINGO'   => '#6C757D'   // Gris
];

// AJAX para guardar rápido (sin refresco)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar_rapido') {
    header('Content-Type: application/json');
    
    $id = (int)($_POST['id'] ?? 0);
    $apertura = trim($_POST['apertura'] ?? '');
    $cierre = trim($_POST['cierre'] ?? '');
    $estado = trim($_POST['estado'] ?? 'ACTIVO');
    
    if ($id < 1) {
        echo json_encode(['success' => false, 'error' => 'ID inválido']);
        exit;
    }
    
    try {
        // Validar formato
        if (!preg_match('/^\d{2}:\d{2}$/', $apertura) || !preg_match('/^\d{2}:\d{2}$/', $cierre)) {
            echo json_encode(['success' => false, 'error' => 'Formato de hora inválido']);
            exit;
        }
        
        if ($apertura >= $cierre) {
            echo json_encode(['success' => false, 'error' => 'Apertura debe ser menor que cierre']);
            exit;
        }
        
        if (!in_array($estado, ['ACTIVO', 'INACTIVO'])) {
            $estado = 'ACTIVO';
        }
        
        $stmt = $conexion->prepare(
            'UPDATE horarios SET hora_apertura = :apertura, hora_cierre = :cierre, estado = :estado, updated_at = NOW() WHERE id = :id'
        );
        
        $ok = $stmt->execute([
            ':id' => $id,
            ':apertura' => $apertura,
            ':cierre' => $cierre,
            ':estado' => $estado
        ]);
        
        if ($ok) {
            // Calcular duración
            $aperObj = DateTime::createFromFormat('H:i', $apertura);
            $cierrObj = DateTime::createFromFormat('H:i', $cierre);
            if ($aperObj && $cierrObj) {
                $duracion = $cierrObj->diff($aperObj)->format('%h h %i m');
            } else {
                $duracion = '—';
            }
            
            echo json_encode([
                'success' => true,
                'message' => '✓ Actualizado',
                'duracion' => $duracion,
                'estado' => $estado
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Error en BD']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Obtener horarios
$stmt = $conexion->prepare("SELECT * FROM horarios ORDER BY id ASC");
$stmt->execute();
$horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Horarios';
require_once __DIR__ . '/header_admin.php';
?>

<div class="container-fluid py-5">
    <!-- HEADER -->
    <div class="row mb-5">
        <div class="col-12">
            <h1 style="color: var(--pucesa-azul);" class="fw-bold">📅 Horarios de Biblioteca</h1>
            <p class="text-muted">Configura los horarios de atención sin escribir. Solo ajusta las horas con el selector visual y cambia el estado con el switch.</p>
        </div>
    </div>

    <!-- ALERTAS -->
    <?php if ($exito): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong><?php echo $exito; ?></strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($errores)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php foreach ($errores as $e): echo "❌ " . htmlspecialchars($e) . "<br>"; endforeach; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- GRID DE TARJETAS POR DÍA -->
    <div class="row g-4">
        <?php foreach ($horarios as $h): 
            $dia = strtoupper(trim($h['dia']));
            $apertura = $h['hora_apertura'] ?? '06:00';
            $cierre = $h['hora_cierre'] ?? '20:00';
            $estado = $h['estado'] ?? 'ACTIVO';
            $esActivo = ($estado === 'ACTIVO');
            
            // Calcular duración
            try {
                $aperObj = DateTime::createFromFormat('H:i:s', $apertura);
                $cierrObj = DateTime::createFromFormat('H:i:s', $cierre);
                if (!$aperObj) $aperObj = DateTime::createFromFormat('H:i', $apertura);
                if (!$cierrObj) $cierrObj = DateTime::createFromFormat('H:i', $cierre);
                
                if ($aperObj && $cierrObj) {
                    $duracion = $cierrObj->diff($aperObj)->format('%h h %i m');
                } else {
                    $duracion = '—';
                }
            } catch (Exception $e) {
                $duracion = '—';
            }
            
            $colorDia = $dayColors[$dia] ?? '#6C757D';
            $aperturaForm = substr($apertura, 0, 5);
            $cierreForm = substr($cierre, 0, 5);
        ?>
            <div class="col-lg-6 col-xl-4">
                <div class="card horario-card h-100 shadow-sm" data-horario-id="<?php echo $h['id']; ?>">
                    <!-- HEADER CON COLOR DEL DÍA -->
                    <div class="card-header py-3 text-white fw-bold" style="background-color: <?php echo $colorDia; ?>;">
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="font-size: 1.1rem;"><?php echo htmlspecialchars($dia); ?></span>
                            <div class="state-switch-inline">
                                <?php echo StateSwitch('estado-' . $h['id'], '', $esActivo, "actualizarHorario({$h['id']})"); ?>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <!-- TIME PICKER VISUAL -->
                        <div class="horario-times">
                            <div class="time-group">
                                <label class="time-label">🕐 Apertura</label>
                                <div class="time-display" id="apertura-display-<?php echo $h['id']; ?>">
                                    <span class="time-value"><?php echo htmlspecialchars($aperturaForm); ?></span>
                                </div>
                                <div class="time-controls">
                                    <button type="button" class="time-btn-adj btn btn-sm btn-light" 
                                            onclick="ajustarHora(<?php echo $h['id']; ?>, 'apertura', -1)">
                                        ← Atrás
                                    </button>
                                    <input type="hidden" class="apertura-input" id="apertura-<?php echo $h['id']; ?>" value="<?php echo htmlspecialchars($aperturaForm); ?>">
                                    <button type="button" class="time-btn-adj btn btn-sm btn-light" 
                                            onclick="ajustarHora(<?php echo $h['id']; ?>, 'apertura', 1)">
                                        Adelante →
                                    </button>
                                </div>
                            </div>

                            <div class="time-group">
                                <label class="time-label">🕐 Cierre</label>
                                <div class="time-display" id="cierre-display-<?php echo $h['id']; ?>">
                                    <span class="time-value"><?php echo htmlspecialchars($cierreForm); ?></span>
                                </div>
                                <div class="time-controls">
                                    <button type="button" class="time-btn-adj btn btn-sm btn-light" 
                                            onclick="ajustarHora(<?php echo $h['id']; ?>, 'cierre', -1)">
                                        ← Atrás
                                    </button>
                                    <input type="hidden" class="cierre-input" id="cierre-<?php echo $h['id']; ?>" value="<?php echo htmlspecialchars($cierreForm); ?>">
                                    <button type="button" class="time-btn-adj btn btn-sm btn-light" 
                                            onclick="ajustarHora(<?php echo $h['id']; ?>, 'cierre', 1)">
                                        Adelante →
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- DURACIÓN AUTOMÁTICA -->
                        <div class="duracion-badge" id="duracion-<?php echo $h['id']; ?>">
                            ⏱ Duración: <strong><?php echo htmlspecialchars($duracion); ?></strong>
                        </div>

                        <!-- ESTADO VISUAL -->
                        <div class="estado-info mt-3 p-3 rounded" id="estado-info-<?php echo $h['id']; ?>" 
                             style="background-color: <?php echo $esActivo ? '#e8f5e9' : '#ffebee'; ?>; border-left: 4px solid <?php echo $esActivo ? '#4caf50' : '#f44336'; ?>;">
                            <small style="color: <?php echo $esActivo ? '#2e7d32' : '#c62828'; ?>; font-weight: 600;">
                                <?php if ($esActivo): ?>
                                    ✓ Abierto de <strong><?php echo htmlspecialchars($aperturaForm); ?></strong> a <strong><?php echo htmlspecialchars($cierreForm); ?></strong>
                                <?php else: ?>
                                    🔴 Cerrado - No se aceptan reservas
                                <?php endif; ?>
                            </small>
                        </div>

                        <!-- PRESETS RÁPIDOS -->
                        <div class="preset-buttons mt-4">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="asignarPreset(<?php echo $h['id']; ?>, '06:00', '20:00')">
                                Normal (6-20h)
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="asignarPreset(<?php echo $h['id']; ?>, '08:00', '18:00')">
                                Reducido (8-18h)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- BOTÓN VOLVER -->
    <div class="row mt-5">
        <div class="col-12 text-center">
            <a href="/biblioteca_pucesa/admin/dashboard_new.php" class="btn btn-outline-secondary btn-lg">
                ← Volver al Dashboard
            </a>
        </div>
    </div>
</div>

<style>
    .horario-card {
        border: none;
        border-radius: 12px;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .horario-card:hover {
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15) !important;
        transform: translateY(-4px);
    }

    .card-header {
        border-radius: 0 !important;
    }

    .state-switch-inline {
        transform: scale(0.8);
    }

    .horario-times {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 16px;
    }

    .time-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .time-label {
        font-size: 0.85rem;
        font-weight: 600;
        color: #333;
    }

    .time-display {
        background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        padding: 12px 8px;
        text-align: center;
    }

    .time-value {
        font-size: 1.4rem;
        font-weight: 700;
        color: var(--pucesa-azul);
    }

    .time-controls {
        display: flex;
        gap: 6px;
        font-size: 0.75rem;
    }

    .time-btn-adj {
        flex: 1;
        padding: 6px 4px !important;
        font-size: 0.75rem;
        border-radius: 6px;
        transition: all 0.2s ease;
    }

    .time-btn-adj:hover {
        background-color: var(--pucesa-azul) !important;
        color: white;
    }

    .duracion-badge {
        background-color: #e3f2fd;
        border-left: 4px solid var(--pucesa-azul);
        padding: 12px;
        border-radius: 6px;
        font-size: 0.9rem;
        color: var(--pucesa-azul);
        font-weight: 600;
    }

    .estado-info {
        transition: all 0.3s ease;
    }

    .preset-buttons {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .preset-buttons .btn {
        flex: 1;
        min-width: 100px;
        font-size: 0.8rem;
        padding: 6px 8px;
    }

    @media (max-width: 768px) {
        .horario-times {
            grid-template-columns: 1fr;
        }

        .preset-buttons {
            flex-direction: column;
        }

        .preset-buttons .btn {
            min-width: auto;
        }
    }
</style>

<script>
// Datos en memoria para no hacer fetch cada vez
const horarios = {
    <?php 
    foreach ($horarios as $h) {
        echo $h['id'] . ": {apertura: '" . substr($h['hora_apertura'], 0, 5) . "', cierre: '" . substr($h['hora_cierre'], 0, 5) . "', estado: '" . $h['estado'] . "'},\n";
    }
    ?>
};

function ajustarHora(id, tipo, incremento) {
    const input = document.getElementById(tipo + '-' + id);
    let [h, m] = input.value.split(':').map(Number);
    
    h = (h + incremento + 24) % 24;
    
    const newValue = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
    input.value = newValue;
    
    // Actualizar display
    document.getElementById(tipo + '-display-' + id).querySelector('.time-value').textContent = newValue;
    
    // Guardar automáticamente después de 1 segundo
    clearTimeout(window.horarioTimeout);
    window.horarioTimeout = setTimeout(() => actualizarHorario(id), 1000);
}

function asignarPreset(id, apertura, cierre) {
    document.getElementById('apertura-' + id).value = apertura;
    document.getElementById('cierre-' + id).value = cierre;
    
    document.getElementById('apertura-display-' + id).querySelector('.time-value').textContent = apertura;
    document.getElementById('cierre-display-' + id).querySelector('.time-value').textContent = cierre;
    
    actualizarHorario(id);
}

function actualizarHorario(id) {
    const apertura = document.getElementById('apertura-' + id).value;
    const cierre = document.getElementById('cierre-' + id).value;
    const estadoCheck = document.getElementById('estado-' + id);
    const estado = estadoCheck.checked ? 'ACTIVO' : 'INACTIVO';
    
    // Validación básica
    if (!apertura || !cierre || apertura >= cierre) {
        alert('⚠ Error: Revisa los horarios');
        return;
    }
    
    // AJAX
    fetch('<?php echo $_SERVER['PHP_SELF']; ?>', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `accion=guardar_rapido&id=${id}&apertura=${apertura}&cierre=${cierre}&estado=${estado}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            // Actualizar duración
            document.getElementById('duracion-' + id).innerHTML = `⏱ Duración: <strong>${data.duracion}</strong>`;
            
            // Actualizar estado info
            const stateInfo = document.getElementById('estado-info-' + id);
            if (estado === 'ACTIVO') {
                stateInfo.style.backgroundColor = '#e8f5e9';
                stateInfo.style.borderLeftColor = '#4caf50';
                stateInfo.innerHTML = `<small style="color: #2e7d32; font-weight: 600;">✓ Abierto de <strong>${apertura}</strong> a <strong>${cierre}</strong></small>`;
            } else {
                stateInfo.style.backgroundColor = '#ffebee';
                stateInfo.style.borderLeftColor = '#f44336';
                stateInfo.innerHTML = `<small style="color: #c62828; font-weight: 600;">🔴 Cerrado - No se aceptan reservas</small>`;
            }
            
            // Toast
            showToast(data.message);
        } else {
            alert('❌ Error: ' + data.error);
        }
    })
    .catch(e => console.error(e));
}

function showToast(message) {
    const toast = document.createElement('div');
    toast.className = 'position-fixed bottom-0 end-0 m-3 alert alert-success';
    toast.style.zIndex = '9999';
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => toast.remove(), 2000);
}

// Al cambiar estado del switch
document.querySelectorAll('[id^="estado-"]').forEach(input => {
    if (input.classList.contains('state-switch-input')) {
        input.addEventListener('change', () => {
            const id = input.id.replace('estado-', '');
            actualizarHorario(id);
        });
    }
});
</script>

<?php require_once __DIR__ . '/footer_admin.php'; ?>
