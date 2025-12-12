<?php
/**
 * admin/reservas_pendientes_new.php
 * Panel visual para aprobar/rechazar reservas pendientes.
 * Diseño: Tarjetas Kanban con información del usuario e historial.
 * Cero formularios, solo botones visuales.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/utilities.php';
require_once __DIR__ . '/../includes/components/AforoVisualBar.php';
requireRole(['ADMIN']);

$admin_id = (int)($_SESSION['usuario_id'] ?? 0);
$hoy = date('Y-m-d');
$mensajeExito = '';
$mensajeError = '';

// PROCESAR ACCIONES
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'], $_POST['reserva_id'])) {
    $accion = $_POST['accion'];
    $reserva_id = ctype_digit($_POST['reserva_id']) ? (int)$_POST['reserva_id'] : 0;

    if ($reserva_id > 0) {
        $stmt = $conexion->prepare("
            SELECT r.*, 
                   u.nombre, u.apellido, u.email,
                   e.nombre AS espacio_nombre, e.aforo
            FROM reservas r
            INNER JOIN usuarios u ON u.id = r.usuario_id
            INNER JOIN espacios e ON e.id = r.espacio_id
            WHERE r.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $reserva_id]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($r && $r['aprobacion_estado'] === 'PENDIENTE') {
            if ($accion === 'aprobar') {
                $up = $conexion->prepare("
                    UPDATE reservas 
                    SET aprobacion_estado='APROBADA', aprobacion_at=NOW(), aprobado_por=:admin, updated_at=NOW() 
                    WHERE id=:id
                ");
                if ($up->execute(['admin' => $admin_id, 'id' => $reserva_id])) {
                    $mensajeExito = "✓ Reserva aprobada correctamente";
                    echo '<meta http-equiv="refresh" content="1">';
                } else {
                    $mensajeError = "Error al aprobar";
                }
            } elseif ($accion === 'rechazar') {
                $motivo = trim($_POST['motivo_rechazo'] ?? '');
                $up = $conexion->prepare("
                    UPDATE reservas 
                    SET aprobacion_estado='RECHAZADA', aprobacion_at=NOW(), aprobado_por=:admin, observaciones=:motivo, updated_at=NOW() 
                    WHERE id=:id
                ");
                if ($up->execute(['admin' => $admin_id, 'motivo' => $motivo, 'id' => $reserva_id])) {
                    $mensajeExito = "✖ Reserva rechazada";
                    echo '<meta http-equiv="refresh" content="1">';
                } else {
                    $mensajeError = "Error al rechazar";
                }
            }
        }
    }
}

// OBTENER RESERVAS PENDIENTES
$stmt = $conexion->prepare("
    SELECT r.*,
           u.id AS usuario_id,
           u.nombre,
           u.apellido,
           u.email,
           '' AS carrera,
           e.nombre AS espacio_nombre,
           e.aforo,
           e.tipo,
           COUNT(DISTINCT CASE WHEN r2.aprobacion_estado='APROBADA' THEN 1 END) AS reservas_aprobadas,
           COUNT(DISTINCT CASE WHEN r2.aprobacion_estado='RECHAZADA' THEN 1 END) AS reservas_rechazadas
    FROM reservas r
    INNER JOIN usuarios u ON u.id = r.usuario_id
    INNER JOIN espacios e ON e.id = r.espacio_id
    LEFT JOIN reservas r2 ON r2.usuario_id = u.id AND r2.id != r.id
        WHERE r.aprobacion_estado = 'PENDIENTE'
            AND r.estado_reserva IN ('PENDIENTE','EN_USO')
    GROUP BY r.id
    ORDER BY r.fecha ASC, r.hora_inicio ASC
");
$stmt->execute();
$reservasPendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// OBTENER RESERVAS APROBADAS HOY
$stmt = $conexion->prepare("
    SELECT COUNT(*) as total
    FROM reservas r
    WHERE r.fecha = :hoy AND r.aprobacion_estado = 'APROBADA'
");
$stmt->execute(['hoy' => $hoy]);
$aprobadasHoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// OBTENER RESERVAS RECHAZADAS
$stmt = $conexion->prepare("
    SELECT COUNT(*) as total
    FROM reservas r
    WHERE r.aprobacion_estado = 'RECHAZADA'
");
$stmt->execute();
$totalRechazadas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$pageTitle = 'Reservas Pendientes';
require_once __DIR__ . '/header_admin.php';
?>

<div class="container-fluid py-5">
    
    <!-- HEADER CON MÉTRICAS -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h1 class="mb-2" style="color: var(--pucesa-azul);">⏳ Reservas Pendientes</h1>
                    <p class="text-muted mb-0">Aprobaciones necesarias hoy: <?php echo date('d/m/Y'); ?></p>
                </div>
            </div>

            <!-- ESTADÍSTICAS RÁPIDAS -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card border-warning shadow-sm text-center">
                        <div class="card-body py-4">
                            <h3 class="fw-bold text-warning mb-2"><?php echo count($reservasPendientes); ?></h3>
                            <small class="text-muted">Pendientes de aprobación</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-success shadow-sm text-center">
                        <div class="card-body py-4">
                            <h3 class="fw-bold text-success mb-2"><?php echo $aprobadasHoy; ?></h3>
                            <small class="text-muted">Aprobadas hoy</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-danger shadow-sm text-center">
                        <div class="card-body py-4">
                            <h3 class="fw-bold text-danger mb-2"><?php echo $totalRechazadas; ?></h3>
                            <small class="text-muted">Rechazadas (total)</small>
                        </div>
                    </div>
                </div>
            </div>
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

    <!-- TARJETAS DE RESERVAS PENDIENTES -->
    <?php if (empty($reservasPendientes)): ?>
        <div class="row">
            <div class="col-12">
                <div class="card text-center py-5 border-0 shadow-sm">
                    <div class="card-body">
                        <h4 class="mb-3" style="color: var(--pucesa-azul);">✓ ¡Todas las reservas aprobadas!</h4>
                        <p class="text-muted mb-0">No hay reservas pendientes en este momento</p>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($reservasPendientes as $r): 
                $diaSemana = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
                $dateObj = new DateTime($r['fecha']);
                $dia = (int)$dateObj->format('N') - 1;
                $fechaFormato = $diaSemana[$dia] . ', ' . $dateObj->format('d/m/Y');
            ?>
                <div class="col-lg-6 col-xl-4">
                    <div class="card border-warning shadow-sm h-100 overflow-hidden" style="border-left: 5px solid #ffc107; position: relative;">
                        
                        <!-- BADGE PENDIENTE -->
                        <span class="position-absolute top-0 end-0 badge bg-warning text-dark m-2" style="z-index: 10;">
                            ⏳ Pendiente
                        </span>

                        <div class="card-body">
                            
                            <!-- USUARIO INFO -->
                            <div class="mb-4 pb-3 border-bottom">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="flex-grow-1">
                                        <h6 class="fw-bold mb-1" style="color: var(--pucesa-azul);">
                                            👤 <?php echo htmlspecialchars($r['nombre'] . ' ' . $r['apellido']); ?>
                                        </h6>
                                        <small class="text-muted d-block"><?php echo htmlspecialchars($r['email']); ?></small>
                                        <?php if (!empty($r['carrera'])): ?>
                                            <small class="text-muted d-block">🎓 <?php echo htmlspecialchars($r['carrera']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- HISTORIAL DEL USUARIO -->
                                <div class="mt-2 p-2 rounded" style="background-color: #f8f9fa;">
                                    <small class="fw-bold text-muted">📊 Historial</small>
                                    <div class="small">
                                        <span class="badge bg-success me-1">✓ <?php echo $r['reservas_aprobadas']; ?> aprobadas</span>
                                        <span class="badge bg-danger">✖ <?php echo $r['reservas_rechazadas']; ?> rechazadas</span>
                                    </div>
                                </div>
                            </div>

                            <!-- ESPACIO Y HORARIO -->
                            <div class="mb-4 pb-3 border-bottom">
                                <div class="mb-2">
                                    <small class="fw-bold text-muted">📦 Espacio</small>
                                    <h5 class="mb-1" style="color: var(--pucesa-azul);">
                                        <?php echo htmlspecialchars($r['espacio_nombre']); ?>
                                    </h5>
                                    <small class="text-muted">Tipo: <?php echo ucfirst($r['tipo']); ?></small>
                                </div>

                                <div class="mb-2">
                                    <small class="fw-bold text-muted">📅 Fecha y Hora</small>
                                    <div class="fw-bold" style="color: var(--pucesa-azul);">
                                        🕐 <?php echo $fechaFormato; ?>
                                    </div>
                                    <div class="fw-bold" style="color: var(--pucesa-azul); font-size: 1.1rem;">
                                        <?php echo date('H:i', strtotime($r['hora_inicio'])); ?> - <?php echo date('H:i', strtotime($r['hora_fin'])); ?>
                                    </div>
                                    <small class="text-muted">
                                        Duración:
                                        <?php 
                                            $inicio = new DateTime($r['hora_inicio']);
                                            $fin = new DateTime($r['hora_fin']);
                                            $diff = $inicio->diff($fin);
                                            echo $diff->h . 'h ' . $diff->i . 'm';
                                        ?>
                                    </small>
                                </div>

                                <!-- AFORO -->
                                <div class="mt-2">
                                    <small class="fw-bold text-muted d-block mb-1">👥 Capacidad</small>
                                    <?php echo AforoVisualBar(0, $r['aforo'], true); ?>
                                </div>
                            </div>

                            <!-- MOTIVO -->
                            <?php if (!empty($r['motivo'])): ?>
                                <div class="mb-4 pb-3 border-bottom">
                                    <small class="fw-bold text-muted">📝 Motivo</small>
                                    <p class="text-muted mb-0" style="font-size: 0.95rem;">
                                        <?php echo nl2br(htmlspecialchars($r['motivo'])); ?>
                                    </p>
                                </div>
                            <?php endif; ?>

                            <!-- BOTONES ACCIÓN (GRANDES) -->
                            <div class="row g-2">
                                <div class="col-6">
                                    <form method="POST">
                                        <input type="hidden" name="accion" value="aprobar">
                                        <input type="hidden" name="reserva_id" value="<?php echo $r['id']; ?>">
                                        <button type="submit" class="btn btn-success w-100 fw-bold py-2" 
                                                title="Aprobar esta reserva">
                                            ✓ Aprobar
                                        </button>
                                    </form>
                                </div>
                                <div class="col-6">
                                    <button type="button" class="btn btn-danger w-100 fw-bold py-2" 
                                            data-bs-toggle="modal" data-bs-target="#modalRechazar<?php echo $r['id']; ?>"
                                            title="Rechazar esta reserva">
                                        ✖ Rechazar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- MODAL RECHAZO -->
                <div class="modal fade" id="modalRechazar<?php echo $r['id']; ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header border-danger">
                                <h5 class="modal-title text-danger fw-bold">
                                    ✖ Rechazar Reserva
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST">
                                <div class="modal-body">
                                    <p class="mb-3">
                                        Está a punto de rechazar la reserva de <strong><?php echo htmlspecialchars($r['nombre']); ?></strong>
                                        en <strong><?php echo htmlspecialchars($r['espacio_nombre']); ?></strong>
                                    </p>
                                    
                                    <label class="form-label fw-bold">📝 Motivo del rechazo (opcional)</label>
                                    <textarea class="form-control" name="motivo_rechazo" rows="3" 
                                              placeholder="Ej: Espacio no disponible, conflicto de horario, mantenimiento..."></textarea>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        Cancelar
                                    </button>
                                    <input type="hidden" name="accion" value="rechazar">
                                    <input type="hidden" name="reserva_id" value="<?php echo $r['id']; ?>">
                                    <button type="submit" class="btn btn-danger fw-bold">
                                        ✖ Confirmar Rechazo
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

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

<style>
    .card {
        border-radius: 12px;
        transition: all 0.3s ease;
    }

    .card:hover {
        box-shadow: 0 12px 30px rgba(255, 193, 7, 0.2) !important;
        transform: translateY(-4px);
    }

    .badge {
        font-size: 0.85rem;
        padding: 0.5rem 0.8rem;
    }

    .btn {
        border-radius: 8px;
        transition: all 0.2s ease;
        min-height: 44px;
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

    .form-control:focus {
        border-color: var(--pucesa-azul);
        box-shadow: 0 0 0 0.2rem rgba(10, 40, 116, 0.25);
    }

    @media (max-width: 768px) {
        h1 {
            font-size: 1.75rem;
        }

        .card-body {
            padding: 1.25rem;
        }
    }
</style>

<?php require_once __DIR__ . '/footer_admin.php'; ?>
