<?php
/**
 * admin/sanciones_new.php
 * Panel de sanciones con detección automática de infracciones.
 * Diseño: Cards por usuario, historial de sanciones, acciones rápidas.
 * Cero formularios, solo botones visuales para aplicar/quitar sanciones.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/utilities.php';
requireRole(['ADMIN']);

$admin_id = (int)($_SESSION['usuario_id'] ?? 0);
$hoy = date('Y-m-d');
$mensajeExito = '';
$mensajeError = '';

// ===================== PROCESAR ACCIONES =====================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['accion'], $_POST['usuario_id'])) {
        $usuario_id = (int)$_POST['usuario_id'];
        $accion = $_POST['accion'];

        if ($accion === 'aplicar_sancion') {
            $tipo = trim($_POST['tipo'] ?? '');
            $motivo = trim($_POST['razon'] ?? '');
            $dias = (int)($_POST['dias'] ?? 7);

            if (!empty($tipo) && !empty($motivo) && $dias > 0) {
                $fecha_fin = date('Y-m-d', strtotime("+{$dias} days"));
                
                $stmt = $conexion->prepare("
                    INSERT INTO sanciones (usuario_id, tipo, motivo, fecha_inicio, fecha_fin, estado)
                    VALUES (:usuario_id, :tipo, :motivo, CURDATE(), :fecha_fin, 'ACTIVO')
                ");
                
                if ($stmt->execute([
                    'usuario_id' => $usuario_id,
                    'tipo' => $tipo,
                    'motivo' => $motivo,
                    'fecha_fin' => $fecha_fin
                ])) {
                    $mensajeExito = "✓ Sanción aplicada correctamente";
                    echo '<meta http-equiv="refresh" content="1">';
                } else {
                    $mensajeError = "Error al aplicar sanción";
                }
            } else {
                $mensajeError = "Rellena todos los campos";
            }
        } elseif ($accion === 'quitar_sancion') {
            $sancion_id = (int)($_POST['sancion_id'] ?? 0);
            
            $stmt = $conexion->prepare("
                UPDATE sanciones SET estado = 'LEVANTADA', fecha_fin = CURDATE() WHERE id = :id
            ");
            
            if ($stmt->execute(['id' => $sancion_id])) {
                $mensajeExito = "✓ Sanción removida";
                echo '<meta http-equiv="refresh" content="1">';
            } else {
                $mensajeError = "Error al remover sanción";
            }
        }
    }
}

// ===================== DETECCIÓN AUTOMÁTICA DE INFRACCIONES =====================

// 1. Usuarios con retrasos frecuentes (más de 3 retrasos en último mes)
$stmt = $conexion->prepare("
    SELECT u.id, u.nombre, u.apellido, COUNT(*) as retrasos
    FROM usuarios u
    INNER JOIN reservas r ON r.usuario_id = u.id
    WHERE u.role_id = 2
      AND r.fecha >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
      AND r.hora_ingreso IS NOT NULL
      AND TIME_TO_SEC(TIMEDIFF(r.hora_ingreso, r.hora_inicio)) > 600
    GROUP BY u.id
    HAVING retrasos >= 3
");
$stmt->execute();
$usuariosConRetrasos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Usuarios con no-shows (reserva aprobada pero nunca usada)
$stmt = $conexion->prepare("
    SELECT u.id, u.nombre, u.apellido, COUNT(*) as no_shows
    FROM usuarios u
    INNER JOIN reservas r ON r.usuario_id = u.id
    WHERE u.role_id = 2
      AND r.fecha >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
      AND r.aprobacion_estado = 'APROBADA'
      AND r.estado_reserva NOT IN ('EN_USO', 'COMPLETADA', 'CANCELADA')
      AND r.fecha < CURDATE()
    GROUP BY u.id
    HAVING no_shows >= 2
");
$stmt->execute();
$usuariosConNoShows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Usuarios con muchos rechazos (posible abuso)
$stmt = $conexion->prepare("
    SELECT u.id, u.nombre, u.apellido, COUNT(*) as rechazos
    FROM usuarios u
    INNER JOIN reservas r ON r.usuario_id = u.id
    WHERE u.role_id = 2
      AND r.fecha >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
      AND r.aprobacion_estado = 'RECHAZADA'
    GROUP BY u.id
    HAVING rechazos >= 5
");
$stmt->execute();
$usuariosConRechazos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===================== OBTENER SANCIONES ACTIVAS =====================

$stmt = $conexion->prepare("
    SELECT 
        s.*,
        u.nombre,
        u.apellido,
        u.email
    FROM sanciones s
    INNER JOIN usuarios u ON u.id = s.usuario_id
    WHERE s.estado = 'ACTIVO' AND (s.fecha_fin IS NULL OR s.fecha_fin >= CURDATE())
    ORDER BY s.fecha_fin DESC
");
$stmt->execute();
$sancionesActivas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===================== OBTENER HISTORIAL DE SANCIONES =====================

// Historial reciente de sanciones (sin columna 'activa' en esquema)
$stmt = $conexion->prepare("
    SELECT s.*, u.nombre, u.apellido
    FROM sanciones s
    INNER JOIN usuarios u ON u.id = s.usuario_id
    ORDER BY s.fecha_inicio DESC
    LIMIT 20
");
$stmt->execute();
$historialSanciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===================== ESTADÍSTICAS =====================

$stmt = $conexion->prepare("
    SELECT COUNT(*) as total FROM sanciones WHERE estado = 'ACTIVO' AND (fecha_fin IS NULL OR fecha_fin >= CURDATE())
");
$stmt->execute();
$totalActivas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conexion->prepare("
    SELECT COUNT(*) as total FROM sanciones WHERE fecha_inicio >= DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$stmt->execute();
$recientes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$pageTitle = 'Sanciones';
require_once __DIR__ . '/header_admin.php';
?>

<div class="container-fluid py-5">
    
    <!-- HEADER -->
    <div class="row mb-5">
        <div class="col-12">
            <h1 class="mb-2" style="color: var(--pucesa-azul);">🚫 Sistema de Sanciones</h1>
            <p class="text-muted mb-0">Gestión automática de infracciones y sanciones estudiantiles</p>
        </div>
    </div>

    <!-- ALERTAS -->
    <?php if ($mensajeExito): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong><?php echo $mensajeExito; ?></strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($mensajeError): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>❌ <?php echo $mensajeError; ?></strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- ========== ESTADÍSTICAS RÁPIDAS ========== -->
    <div class="row g-4 mb-5">
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center py-4">
                <div class="display-6 fw-bold text-danger mb-2">
                    🚫 <?php echo $totalActivas; ?>
                </div>
                <small class="text-muted fw-bold">Sanciones Activas</small>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center py-4">
                <div class="display-6 fw-bold text-warning mb-2">
                    ⏰ <?php echo $recientes; ?>
                </div>
                <small class="text-muted fw-bold">Aplicadas Esta Semana</small>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center py-4">
                <div class="display-6 fw-bold text-info mb-2">
                    ⏸️ <?php echo count($usuariosConRetrasos); ?>
                </div>
                <small class="text-muted fw-bold">Retrasos Detectados</small>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center py-4">
                <div class="display-6 fw-bold text-secondary mb-2">
                    ❌ <?php echo count($usuariosConNoShows); ?>
                </div>
                <small class="text-muted fw-bold">No-Shows Detectados</small>
            </div>
        </div>
    </div>

    <!-- ========== SECCIÓN 1: DETECCIONES AUTOMÁTICAS ========== -->
    <div class="row g-4 mb-5">
        
        <!-- RETRASOS -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-danger">
                <div class="card-header bg-danger text-white fw-bold py-3">
                    ⏸️ Usuarios con Retrasos Frecuentes
                </div>
                <div class="card-body">
                    <?php if (empty($usuariosConRetrasos)): ?>
                        <p class="text-muted text-center py-4">Sin detecciones</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($usuariosConRetrasos as $u): ?>
                                <div class="list-group-item px-0 py-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong>👤 <?php echo htmlspecialchars($u['nombre'] . ' ' . $u['apellido']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo $u['retrasos']; ?> retrasos en último mes</small>
                                        </div>
                                        <button class="btn btn-sm btn-warning fw-bold" data-bs-toggle="modal" data-bs-target="#modalSancion" 
                                                onclick="setearUsuario(<?php echo $u['id']; ?>, '<?php echo addslashes($u['nombre'] . ' ' . $u['apellido']); ?>', 'RETRASOS')">
                                            ⚠️ Sancionar
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- NO-SHOWS -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-warning">
                <div class="card-header bg-warning text-dark fw-bold py-3">
                    ❌ Usuarios con No-Shows
                </div>
                <div class="card-body">
                    <?php if (empty($usuariosConNoShows)): ?>
                        <p class="text-muted text-center py-4">Sin detecciones</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($usuariosConNoShows as $u): ?>
                                <div class="list-group-item px-0 py-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong>👤 <?php echo htmlspecialchars($u['nombre'] . ' ' . $u['apellido']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo $u['no_shows']; ?> no-shows en último mes</small>
                                        </div>
                                        <button class="btn btn-sm btn-warning fw-bold" data-bs-toggle="modal" data-bs-target="#modalSancion"
                                                onclick="setearUsuario(<?php echo $u['id']; ?>, '<?php echo addslashes($u['nombre'] . ' ' . $u['apellido']); ?>', 'NO_SHOW')">
                                            ⚠️ Sancionar
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== SECCIÓN 2: SANCIONES ACTIVAS ========== -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-danger text-white fw-bold py-3">
                    🚫 Sanciones Activas (<?php echo count($sancionesActivas); ?>)
                </div>
                <div class="card-body">
                    <?php if (empty($sancionesActivas)): ?>
                        <div class="text-center py-5">
                            <h5 style="color: var(--pucesa-azul);">✓ No hay sanciones activas</h5>
                        </div>
                    <?php else: ?>
                        <div class="row g-4">
                            <?php foreach ($sancionesActivas as $s): 
                                $diasRestantes = (strtotime($s['fecha_fin']) - time()) / 86400;
                                $tiposColor = [
                                    'RETRASOS' => '#ff9800',
                                    'NO_SHOW' => '#f44336',
                                    'ABUSO' => '#9c27b0',
                                    'DAÑO' => '#d32f2f',
                                    'OTRO' => '#757575'
                                ];
                            ?>
                                <div class="col-lg-6 col-xl-4">
                                    <div class="card border-0 shadow-sm" style="border-left: 5px solid <?php echo $tiposColor[$s['tipo']] ?? '#757575'; ?>;">
                                        <div class="card-body">
                                            <!-- USUARIO -->
                                            <div class="mb-3 pb-3 border-bottom">
                                                <h6 class="fw-bold mb-1" style="color: var(--pucesa-azul);">
                                                    👤 <?php echo htmlspecialchars($s['nombre'] . ' ' . $s['apellido']); ?>
                                                </h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($s['email']); ?></small>
                                            </div>

                                            <!-- INFORMACIÓN SANCIÓN -->
                                            <div class="mb-3 pb-3 border-bottom">
                                                <div class="mb-2">
                                                    <small class="fw-bold text-muted">Tipo</small>
                                                    <div class="badge" style="background-color: <?php echo $tiposColor[$s['tipo']] ?? '#757575'; ?>;">
                                                        <?php echo ucfirst(strtolower(str_replace('_', ' ', $s['tipo']))); ?>
                                                    </div>
                                                </div>
                                                <div class="mb-2">
                                                    <small class="fw-bold text-muted">Razón</small>
                                                    <p class="mb-0" style="font-size: 0.95rem;">
                                                        <?php echo htmlspecialchars($s['motivo'] ?? ''); ?>
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- FECHAS -->
                                            <div class="mb-3 pb-3 border-bottom">
                                                <small class="fw-bold text-muted d-block">Inicio</small>
                                                <small><?php echo date('d/m/Y H:i', strtotime($s['fecha_inicio'])); ?></small>
                                                <br>
                                                <small class="fw-bold text-muted d-block mt-2">Fin (Días restantes)</small>
                                                <small class="fw-bold">
                                                    <?php echo date('d/m/Y', strtotime($s['fecha_fin'])); ?> 
                                                    <span class="badge bg-warning"><?php echo ceil($diasRestantes); ?> días</span>
                                                </small>
                                            </div>

                                            <!-- ADMIN QUE APLICÓ -->
                                            <div class="mb-3 pb-3 border-bottom">
                                                <small class="fw-bold text-muted">Aplicada por</small>
                                                <p class="mb-0">👤 <?php echo htmlspecialchars($s['admin_nombre'] ?? 'Sistema'); ?></p>
                                            </div>

                                            <!-- BOTÓN REMOVER -->
                                            <form method="POST">
                                                <input type="hidden" name="accion" value="quitar_sancion">
                                                <input type="hidden" name="usuario_id" value="<?php echo $s['usuario_id']; ?>">
                                                <input type="hidden" name="sancion_id" value="<?php echo $s['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-bold"
                                                        onclick="return confirm('¿Remover esta sanción?');">
                                                    ✖ Remover Sanción
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== BOTÓN VOLVER ========== -->
    <div class="row mt-5">
        <div class="col-12 text-center">
            <a href="/biblioteca_pucesa/admin/dashboard_new.php" class="btn btn-outline-secondary btn-lg">
                ← Volver al Dashboard
            </a>
        </div>
    </div>
</div>

<!-- MODAL APLICAR SANCIÓN -->
<div class="modal fade" id="modalSancion" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-danger text-white border-0">
                <h5 class="modal-title fw-bold">🚫 Aplicar Sanción</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="accion" value="aplicar_sancion">
                    <input type="hidden" name="usuario_id" id="sancion_usuario_id">

                    <div class="mb-3">
                        <label class="form-label fw-bold">Usuario</label>
                        <div class="form-control" style="background: #f8f9fa;" id="sancion_usuario_nombre">
                            ---
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Tipo de Sanción</label>
                        <select class="form-select form-select-lg" name="tipo" required>
                            <option value="">Selecciona tipo...</option>
                            <option value="RETRASOS">⏸️ Retrasos</option>
                            <option value="NO_SHOW">❌ No-Show</option>
                            <option value="ABUSO">🔴 Abuso de Servicio</option>
                            <option value="DAÑO">💥 Daño a Equipo</option>
                            <option value="OTRO">🏷️ Otro</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Razón Detallada</label>
                        <textarea class="form-control form-control-lg" name="razon" rows="3" required 
                                  placeholder="Describa el motivo de la sanción..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Duración (días)</label>
                        <input type="number" class="form-control form-control-lg" name="dias" min="1" max="365" value="7" required>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger fw-bold">🚫 Aplicar Sanción</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .card {
        border-radius: 12px;
        transition: all 0.3s ease;
    }

    .card:hover {
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.1) !important;
    }

    .badge {
        font-size: 0.85rem;
        padding: 0.5rem 0.8rem;
    }

    .display-6 {
        font-family: 'Roboto', sans-serif;
        letter-spacing: -1px;
    }

    .btn {
        border-radius: 8px;
        transition: all 0.2s ease;
    }

    .btn:hover {
        transform: translateY(-2px);
    }

    .modal-content {
        border-radius: 12px;
    }

    .form-control, .form-select {
        border-radius: 8px;
        border-color: #dee2e6;
    }

    .form-control:focus, .form-select:focus {
        border-color: #dc3545;
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
    }

    @media (max-width: 768px) {
        h1 {
            font-size: 1.75rem;
        }

        .display-6 {
            font-size: 2rem;
        }
    }
</style>

<script>
function setearUsuario(usuarioId, usuarioNombre, tipoDeteccion) {
    document.getElementById('sancion_usuario_id').value = usuarioId;
    document.getElementById('sancion_usuario_nombre').textContent = usuarioNombre;
    
    // Pre-llenar el tipo según detección
    const selectTipo = document.querySelector('select[name="tipo"]');
    if (tipoDeteccion === 'RETRASOS') {
        selectTipo.value = 'RETRASOS';
        document.querySelector('textarea[name="razon"]').value = 'Retrasos frecuentes en ingreso a reservas';
    } else if (tipoDeteccion === 'NO_SHOW') {
        selectTipo.value = 'NO_SHOW';
        document.querySelector('textarea[name="razon"]').value = 'Múltiples no-shows en reservas aprobadas';
    }
}
</script>

<?php require_once __DIR__ . '/footer_admin.php'; ?>
