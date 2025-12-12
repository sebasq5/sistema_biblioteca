<?php
/**
 * admin/espacios_new.php
 * Gestión visual de espacios (aulas + cubículos combinados)
 * Tarjetas tipo "app grid", sin formularios largos
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/components/AforoVisualBar.php';
require_once __DIR__ . '/../includes/components/StateSwitch.php';
requireRole(['ADMIN']);

$errores = [];
$exito = '';

// AJAX para crear/actualizar espacio
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    header('Content-Type: application/json');
    
    $accion = trim($_POST['accion']);
    
    try {
        if ($accion === 'crear') {
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $aforo = (int)($_POST['aforo'] ?? 1);
            
            if (empty($nombre) || $aforo < 1 || $aforo > 100) {
                echo json_encode(['success' => false, 'error' => 'Datos inválidos']);
                exit;
            }
            
            $stmt = $conexion->prepare(
                "INSERT INTO espacios (nombre, descripcion, aforo, estado, created_at, updated_at) 
                 VALUES (:nombre, :descripcion, :aforo, 'ACTIVO', NOW(), NOW())"
            );
            
            $ok = $stmt->execute([
                ':nombre' => $nombre,
                ':descripcion' => $descripcion,
                ':aforo' => $aforo
            ]);
            
            if ($ok) {
                echo json_encode([
                    'success' => true,
                    'message' => '✓ Espacio creado',
                    'id' => $conexion->lastInsertId()
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Error en BD']);
            }
        } 
        elseif ($accion === 'actualizar') {
            $id = (int)($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $aforo = (int)($_POST['aforo'] ?? 1);
            $estado = trim($_POST['estado'] ?? 'ACTIVO');
            
            if ($id < 1 || empty($nombre) || $aforo < 1 || $aforo > 100) {
                echo json_encode(['success' => false, 'error' => 'Datos inválidos']);
                exit;
            }
            
            $stmt = $conexion->prepare(
                "UPDATE espacios SET nombre = :nombre, descripcion = :descripcion, aforo = :aforo, estado = :estado, updated_at = NOW() WHERE id = :id"
            );
            
            $ok = $stmt->execute([
                ':id' => $id,
                ':nombre' => $nombre,
                ':descripcion' => $descripcion,
                ':aforo' => $aforo,
                ':estado' => $estado
            ]);
            
            if ($ok) {
                echo json_encode(['success' => true, 'message' => '✓ Actualizado']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Error en BD']);
            }
        } 
        elseif ($accion === 'eliminar') {
            $id = (int)($_POST['id'] ?? 0);
            
            if ($id < 1) {
                echo json_encode(['success' => false, 'error' => 'ID inválido']);
                exit;
            }
            
            $stmt = $conexion->prepare("DELETE FROM espacios WHERE id = :id");
            
            if ($stmt->execute([':id' => $id])) {
                echo json_encode(['success' => true, 'message' => '✓ Eliminado']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Error al eliminar']);
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Obtener todos los espacios
$stmt = $conexion->prepare("SELECT * FROM espacios ORDER BY nombre ASC");
$stmt->execute();
$espacios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupar por estado
$activos = array_filter($espacios, fn($e) => $e['estado'] === 'ACTIVO');
$inactivos = array_filter($espacios, fn($e) => $e['estado'] !== 'ACTIVO');

$pageTitle = 'Espacios';
require_once __DIR__ . '/header_admin.php';
?>

<div class="container-fluid py-5">
    <!-- HEADER -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h1 style="color: var(--pucesa-azul);" class="fw-bold">📦 Espacios Disponibles</h1>
                    <p class="text-muted">Aulas, cubículos y salas de biblioteca</p>
                </div>
                <button class="btn btn-lg btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#modalCrearEspacio">
                    ➕ Crear Espacio
                </button>
            </div>
        </div>
    </div>

    <!-- ALERTAS -->
    <?php if ($exito): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $exito; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($errores)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php foreach ($errores as $e): echo "❌ " . htmlspecialchars($e) . "<br>"; endforeach; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- GRID DE ESPACIOS ACTIVOS -->
    <div class="row g-4 mb-5">
        <div class="col-12">
            <h5 class="text-success fw-bold mb-3">🟢 Espacios Activos (<?php echo count($activos); ?>)</h5>
        </div>
        
        <?php if (empty($activos)): ?>
            <div class="col-12">
                <div class="alert alert-info text-center py-4">
                    <p>Sin espacios activos</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($activos as $e): ?>
                <?php echo EspacioCard($e); ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- GRID DE ESPACIOS INACTIVOS -->
    <?php if (!empty($inactivos)): ?>
        <div class="row g-4">
            <div class="col-12">
                <h5 class="text-muted fw-bold mb-3">⚫ Espacios Inactivos (<?php echo count($inactivos); ?>)</h5>
            </div>
            
            <?php foreach ($inactivos as $e): ?>
                <?php echo EspacioCard($e, false); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- BOTÓN VOLVER -->
    <div class="row mt-5">
        <div class="col-12 text-center">
            <a href="/biblioteca_pucesa/admin/dashboard_new.php" class="btn btn-outline-secondary btn-lg">
                ← Volver al Dashboard
            </a>
        </div>
    </div>
</div>

<!-- MODAL CREAR ESPACIO -->
<div class="modal fade" id="modalCrearEspacio" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background-color: var(--pucesa-azul); color: white;">
                <h5 class="modal-title fw-bold">➕ Crear Espacio</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="formCrearEspacio">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nombre del Espacio</label>
                        <div class="input-group">
                            <select class="form-select" id="tipoEspacio">
                                <option value="">Selecciona tipo...</option>
                                <option value="Aula">📚 Aula</option>
                                <option value="Cubículo">📦 Cubículo</option>
                                <option value="Sala">🏛️ Sala</option>
                                <option value="Espacio">🎯 Otro</option>
                            </select>
                            <input type="text" class="form-control" id="numeroEspacio" placeholder="Ej: 101, A, etc">
                        </div>
                        <input type="hidden" id="nombreEspacioFinal">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Aforo (capacidad)</label>
                        <div class="d-flex align-items-center gap-3">
                            <input type="range" class="form-range" id="aforoSlider" min="1" max="50" value="10" style="flex: 1;">
                            <span class="badge bg-primary py-2 px-3" id="aforoBadge">10 personas</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Características rápidas</label>
                        <div class="feature-buttons">
                            <button type="button" class="btn btn-sm btn-outline-primary feature-btn" data-feature="Proyector">
                                🎥 Proyector
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary feature-btn" data-feature="Pantalla">
                                🖥️ Pantalla
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary feature-btn" data-feature="Pizarra">
                                🖍️ Pizarra
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary feature-btn" data-feature="Aire">
                                ❄️ Aire
                            </button>
                        </div>
                        <input type="hidden" id="features">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Descripción</label>
                        <textarea class="form-control" id="descripcionEspacio" rows="2" placeholder="Descripción adicional..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary fw-bold" onclick="crearEspacio()">Crear Espacio</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDITAR ESPACIO -->
<div class="modal fade" id="modalEditarEspacio" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background-color: var(--pucesa-azul); color: white;">
                <h5 class="modal-title fw-bold">✏️ Editar Espacio</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="formEditarEspacio">
                    <input type="hidden" id="espacioEditarId">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nombre</label>
                        <input type="text" class="form-control" id="espacioEditarNombre">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Aforo</label>
                        <input type="number" class="form-control" id="espacioEditarAforo" min="1" max="100">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Descripción</label>
                        <textarea class="form-control" id="espacioEditarDescripcion" rows="2"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Estado</label>
                        <select class="form-select" id="espacioEditarEstado">
                            <option value="ACTIVO">✓ Activo</option>
                            <option value="INACTIVO">⚫ Inactivo</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" onclick="eliminarEspacio()">🗑️ Eliminar</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary fw-bold" onclick="actualizarEspacio()">Guardar Cambios</button>
            </div>
        </div>
    </div>
</div>

<?php 
/**
 * Componente: Tarjeta de Espacio
 */
function EspacioCard($espacio, $activo = true) {
    $id = $espacio['id'];
    $nombre = htmlspecialchars($espacio['nombre']);
    $aforo = (int)$espacio['aforo'];
    $descripcion = htmlspecialchars($espacio['descripcion'] ?? '');
    $estado = $espacio['estado'];
    
    ob_start();
    ?>
    <div class="col-lg-4 col-md-6">
        <div class="card espacio-card h-100 shadow-sm <?php echo !$activo ? 'opacity-60' : ''; ?>" data-espacio-id="<?php echo $id; ?>">
            <!-- HEADER -->
            <div class="card-header py-3 d-flex justify-content-between align-items-center" 
                 style="background-color: <?php echo $activo ? '#e8f5e9' : '#f5f5f5'; ?>;">
                <h6 class="mb-0 fw-bold">📦 <?php echo $nombre; ?></h6>
                <button type="button" class="btn btn-sm btn-link text-primary" onclick="abrirModalEditar(<?php echo $id; ?>, '<?php echo $nombre; ?>', <?php echo $aforo; ?>, '<?php echo addslashes($descripcion); ?>', '<?php echo $estado; ?>')">
                    ✏️ Editar
                </button>
            </div>

            <div class="card-body p-3">
                <!-- AFORO VISUAL -->
                <div class="mb-3">
                    <small class="d-block text-muted mb-2">👥 Capacidad</small>
                    <?php echo AforoVisualBar($aforo, max(20, $aforo), true); ?>
                </div>

                <!-- DESCRIPCIÓN -->
                <?php if (!empty($descripcion)): ?>
                    <div class="mb-3 p-2 rounded" style="background-color: #f9fafb; border-left: 3px solid var(--pucesa-azul);">
                        <small class="text-muted">
                            📝 <?php echo $descripcion; ?>
                        </small>
                    </div>
                <?php endif; ?>

                <!-- ESTADO -->
                <div class="estado-badge">
                    <?php if ($estado === 'ACTIVO'): ?>
                        <span class="badge bg-success">✓ Activo</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">⚫ Inactivo</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
?>

<style>
    .espacio-card {
        border: none;
        border-radius: 12px;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .espacio-card:hover {
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1) !important;
        transform: translateY(-4px);
    }

    .feature-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }

    .feature-btn {
        transition: all 0.2s ease;
        flex: 1;
        min-width: 80px;
    }

    .feature-btn.active {
        background-color: var(--pucesa-azul) !important;
        color: white !important;
        border-color: var(--pucesa-azul) !important;
    }

    .feature-btn:hover {
        transform: scale(1.05);
    }

    .form-range {
        height: 6px;
    }

    .form-range::-webkit-slider-thumb {
        background-color: var(--pucesa-azul);
    }

    .form-range::-moz-range-thumb {
        background-color: var(--pucesa-azul);
    }

    @media (max-width: 768px) {
        .feature-buttons {
            flex-direction: column;
        }

        .feature-btn {
            min-width: auto;
        }
    }
</style>

<script>
let espaciosModal = null;

// Actualizar badge de aforo
document.getElementById('aforoSlider')?.addEventListener('input', function() {
    const aforo = parseInt(this.value);
    document.getElementById('aforoBadge').textContent = aforo + ' persona' + (aforo !== 1 ? 's' : '');
});

// Seleccionar tipo de espacio
document.getElementById('tipoEspacio')?.addEventListener('change', function() {
    actualizarNombreEspacio();
});

document.getElementById('numeroEspacio')?.addEventListener('input', function() {
    actualizarNombreEspacio();
});

function actualizarNombreEspacio() {
    const tipo = document.getElementById('tipoEspacio').value;
    const numero = document.getElementById('numeroEspacio').value;
    const nombre = (tipo && numero) ? (tipo + ' ' + numero) : '';
    document.getElementById('nombreEspacioFinal').value = nombre;
}

// Feature buttons toggle
document.querySelectorAll('.feature-btn')?.forEach(btn => {
    btn.addEventListener('click', e => {
        e.preventDefault();
        btn.classList.toggle('active');
        actualizarFeatures();
    });
});

function actualizarFeatures() {
    const features = Array.from(document.querySelectorAll('.feature-btn.active'))
        .map(btn => btn.dataset.feature)
        .join(', ');
    document.getElementById('features').value = features;
}

// Crear espacio
function crearEspacio() {
    const nombre = document.getElementById('nombreEspacioFinal').value || document.getElementById('numeroEspacio').value;
    const aforo = parseInt(document.getElementById('aforoSlider').value);
    const descripcion = document.getElementById('descripcionEspacio').value + ' ' + document.getElementById('features').value;

    if (!nombre || aforo < 1) {
        alert('⚠️ Completa el nombre y aforo');
        return;
    }

    fetch('<?php echo $_SERVER['PHP_SELF']; ?>', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `accion=crear&nombre=${encodeURIComponent(nombre)}&aforo=${aforo}&descripcion=${encodeURIComponent(descripcion)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('✓ ' + data.message);
            location.reload();
        } else {
            alert('❌ ' + data.error);
        }
    })
    .catch(e => alert('Error: ' + e.message));
}

// Abrir modal editar
function abrirModalEditar(id, nombre, aforo, descripcion, estado) {
    document.getElementById('espacioEditarId').value = id;
    document.getElementById('espacioEditarNombre').value = nombre;
    document.getElementById('espacioEditarAforo').value = aforo;
    document.getElementById('espacioEditarDescripcion').value = descripcion;
    document.getElementById('espacioEditarEstado').value = estado;
    
    const modal = new bootstrap.Modal(document.getElementById('modalEditarEspacio'));
    modal.show();
}

// Actualizar espacio
function actualizarEspacio() {
    const id = document.getElementById('espacioEditarId').value;
    const nombre = document.getElementById('espacioEditarNombre').value;
    const aforo = parseInt(document.getElementById('espacioEditarAforo').value);
    const descripcion = document.getElementById('espacioEditarDescripcion').value;
    const estado = document.getElementById('espacioEditarEstado').value;

    fetch('<?php echo $_SERVER['PHP_SELF']; ?>', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `accion=actualizar&id=${id}&nombre=${encodeURIComponent(nombre)}&aforo=${aforo}&descripcion=${encodeURIComponent(descripcion)}&estado=${estado}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('✓ ' + data.message);
            location.reload();
        } else {
            alert('❌ ' + data.error);
        }
    })
    .catch(e => alert('Error: ' + e.message));
}

// Eliminar espacio
function eliminarEspacio() {
    if (!confirm('¿Estás seguro de que quieres eliminar este espacio?')) return;
    
    const id = document.getElementById('espacioEditarId').value;
    
    fetch('<?php echo $_SERVER['PHP_SELF']; ?>', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `accion=eliminar&id=${id}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('✓ ' + data.message);
            location.reload();
        } else {
            alert('❌ ' + data.error);
        }
    })
    .catch(e => alert('Error: ' + e.message));
}
</script>

<?php require_once __DIR__ . '/footer_admin.php'; ?>
