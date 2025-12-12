<?php
/**
 * estudiante/mis_reservas_new.php
 * Vista semanal visual de reservas del estudiante.
 * Diseño: Bloques de colores por estado (próxima, hoy, completada, cancelada)
 * Cero formularios, solo información visual.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/utilities.php';
require_once __DIR__ . '/../includes/components/AforoVisualBar.php';
requireRole(['ESTUDIANTE']);

$usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
$hoy = date('Y-m-d');
$horaActual = date('H:i:s');

// OBTENER SEMANA ACTUAL (lunes a domingo)
$diaActual = strtotime('Monday this week');
$fechaInicio = date('Y-m-d', $diaActual);
$fechaFin = date('Y-m-d', strtotime('+6 days', $diaActual));

// OBTENER TODAS LAS RESERVAS DEL USUARIO (sin filtro de rango)
$stmt = $conexion->prepare("
        SELECT r.*,
            e.nombre AS espacio_nombre,
            e.aforo,
            '' AS espacio_tipo
    FROM reservas r
    INNER JOIN espacios e ON e.id = r.espacio_id
    WHERE r.usuario_id = :usuario_id
    ORDER BY r.fecha ASC, r.hora_inicio ASC
");
$stmt->execute(['usuario_id' => $usuario_id]);
$todasReservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// AGRUPAR POR ESTADO
$reservasProximas = [];     // Futuras sin completar
$reservasHoy = [];          // Hoy
$reservasCompletadas = [];  // Completadas
$reservasCanceladas = [];   // Canceladas

foreach ($todasReservas as $r) {
    if ($r['estado_reserva'] === 'CANCELADA') {
        $reservasCanceladas[] = $r;
    } elseif ($r['estado_reserva'] === 'COMPLETADA') {
        $reservasCompletadas[] = $r;
    } elseif ($r['fecha'] === $hoy) {
        $reservasHoy[] = $r;
    } else {
        $reservasProximas[] = $r;
    }
}

// PROCESAR CANCELACIÓN
$mensajeExito = '';
$mensajeError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'], $_POST['reserva_id'])) {
    if ($_POST['accion'] === 'cancelar') {
        $reserva_id = ctype_digit($_POST['reserva_id']) ? (int)$_POST['reserva_id'] : 0;
        
        $stmt = $conexion->prepare("
            SELECT r.*, r.usuario_id
            FROM reservas r
            WHERE r.id = :id AND r.usuario_id = :usuario_id
            LIMIT 1
        ");
        $stmt->execute(['id' => $reserva_id, 'usuario_id' => $usuario_id]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($r && in_array($r['estado_reserva'], ['PENDIENTE', 'EN_USO'])) {
            $up = $conexion->prepare("UPDATE reservas SET estado_reserva='CANCELADA', cancelado_at=NOW() WHERE id=:id");
            if ($up->execute(['id' => $reserva_id])) {
                $mensajeExito = "✓ Reserva cancelada correctamente";
                // Recargar página para actualizar
                echo '<meta http-equiv="refresh" content="1">';
            } else {
                $mensajeError = "Error al cancelar la reserva";
            }
        } else {
            $mensajeError = "No puedes cancelar esta reserva";
        }
    }
}

$pageTitle = 'Mis Reservas';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-5" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh;">
    
    <!-- HEADER -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h1 class="mb-2" style="color: var(--pucesa-azul);">📅 Mis Reservas</h1>
                    <p class="text-muted mb-0">Semana del <strong><?php echo date('d/m/Y', strtotime($fechaInicio)); ?></strong> al <strong><?php echo date('d/m/Y', strtotime($fechaFin)); ?></strong></p>
                </div>
                <a href="/biblioteca_pucesa/estudiante/reservar.php" class="btn btn-primary btn-lg fw-bold">
                    + Nueva Reserva
                </a>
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

    <!-- SECCIÓN 1: HOY -->
    <?php if (!empty($reservasHoy)): ?>
        <div class="row mb-5">
            <div class="col-12">
                <div class="card border-success shadow-sm">
                    <div class="card-header bg-success text-white py-3">
                        <h5 class="mb-0">🟢 Hoy (<?php echo date('d/m/Y'); ?>) - <?php echo count($reservasHoy); ?> reserva(s)</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($reservasHoy as $r): 
                                $estadoClase = match($r['estado_reserva']) {
                                    'EN_USO' => 'border-success bg-light-success',
                                    'COMPLETADA' => 'border-secondary opacity-75',
                                    default => 'border-info'
                                };
                                $estadoBadge = match($r['estado_reserva']) {
                                    'EN_USO' => '<span class="badge bg-success">🔴 EN USO</span>',
                                    'COMPLETADA' => '<span class="badge bg-secondary">✓ Completada</span>',
                                    default => '<span class="badge bg-info">⏳ Por usar</span>'
                                };
                            ?>
                                <div class="col-lg-6 col-xl-4">
                                    <div class="card <?php echo $estadoClase; ?> h-100" style="border-left: 5px solid #28a745;">
                                        <div class="card-body">
                                            <!-- Header con estado -->
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <h6 class="fw-bold mb-1" style="color: var(--pucesa-azul);">
                                                        📦 <?php echo htmlspecialchars($r['espacio_nombre']); ?>
                                                    </h6>
                                                    <small class="text-muted">Tipo: <?php echo htmlspecialchars($r['espacio_tipo'] ?: 'N/D'); ?></small>
                                                </div>
                                                <?php echo $estadoBadge; ?>
                                            </div>

                                            <!-- Horario en grande -->
                                            <div class="mb-3 p-2 rounded" style="background-color: rgba(10, 40, 116, 0.05);">
                                                <div class="fs-5 fw-bold" style="color: var(--pucesa-azul);">
                                                    🕐 <?php echo date('H:i', strtotime($r['hora_inicio'])); ?> - <?php echo date('H:i', strtotime($r['hora_fin'])); ?>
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

                                            <!-- Aforo -->
                                            <div class="mb-3">
                                                <small class="d-block fw-bold mb-2">👥 Aforo</small>
                                                <?php echo AforoVisualBar(0, $r['aforo'], true); ?>
                                            </div>

                                            <!-- Motivo si existe -->
                                            <?php if (!empty($r['motivo'])): ?>
                                                <div class="mb-3 p-2 rounded" style="background-color: #f8f9fa;">
                                                    <small class="text-muted d-block">📝 Motivo</small>
                                                    <small><?php echo htmlspecialchars($r['motivo']); ?></small>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Botón cancelar (solo si no completada) -->
                                            <?php if ($r['estado_reserva'] !== 'COMPLETADA'): ?>
                                                <form method="POST" class="mt-3">
                                                    <input type="hidden" name="accion" value="cancelar">
                                                    <input type="hidden" name="reserva_id" value="<?php echo $r['id']; ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-bold"
                                                            onclick="return confirm('¿Cancelar esta reserva?');">
                                                        ✖ Cancelar
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- SECCIÓN 2: PRÓXIMAS -->
    <?php if (!empty($reservasProximas)): ?>
        <div class="row mb-5">
            <div class="col-12">
                <div class="card border-info shadow-sm">
                    <div class="card-header bg-info text-white py-3">
                        <h5 class="mb-0">🔵 Próximas (<?php echo count($reservasProximas); ?> reserva(s))</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($reservasProximas as $r): ?>
                                <div class="col-lg-6 col-xl-4">
                                    <div class="card border-info h-100" style="border-left: 5px solid #0dcaf0;">
                                        <div class="card-body">
                                            <!-- Fecha destacada -->
                                            <div class="mb-3">
                                                <small class="fw-bold text-muted">📅 Fecha</small>
                                                <div class="fw-bold" style="color: var(--pucesa-azul); font-size: 1.1rem;">
                                                    <?php 
                                                        $dateObj = new DateTime($r['fecha']);
                                                        $diaSemana = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
                                                        $dia = $dateObj->format('N') - 1;
                                                        echo $diaSemana[$dia] . ', ' . $dateObj->format('d/m/Y');
                                                    ?>
                                                </div>
                                            </div>

                                            <!-- Espacio -->
                                            <div class="mb-3">
                                                <h6 class="fw-bold mb-1" style="color: var(--pucesa-azul);">
                                                    📦 <?php echo htmlspecialchars($r['espacio_nombre']); ?>
                                                </h6>
                                                <small class="text-muted">Tipo: <?php echo htmlspecialchars($r['espacio_tipo'] ?: 'N/D'); ?></small>
                                            </div>

                                            <!-- Horario -->
                                            <div class="mb-3 p-2 rounded" style="background-color: rgba(13, 202, 240, 0.1);">
                                                <div class="fw-bold" style="color: var(--pucesa-azul);">
                                                    🕐 <?php echo date('H:i', strtotime($r['hora_inicio'])); ?> - <?php echo date('H:i', strtotime($r['hora_fin'])); ?>
                                                </div>
                                                <small class="text-muted">
                                                    <?php 
                                                        $inicio = new DateTime($r['hora_inicio']);
                                                        $fin = new DateTime($r['hora_fin']);
                                                        $diff = $inicio->diff($fin);
                                                        echo $diff->h . 'h ' . $diff->i . 'm';
                                                    ?>
                                                </small>
                                            </div>

                                            <!-- Estado aprobación -->
                                            <div class="mb-3">
                                                <?php 
                                                    $aprobacion = match($r['aprobacion_estado'] ?? 'PENDIENTE') {
                                                        'APROBADA' => '<span class="badge bg-success">✓ Aprobada</span>',
                                                        'RECHAZADA' => '<span class="badge bg-danger">✖ Rechazada</span>',
                                                        default => '<span class="badge bg-warning">⏳ Pendiente de aprobación</span>'
                                                    };
                                                    echo $aprobacion;
                                                ?>
                                            </div>

                                            <!-- Aforo -->
                                            <div class="mb-3">
                                                <small class="d-block fw-bold mb-2">👥 Aforo</small>
                                                <?php echo AforoVisualBar(0, $r['aforo'], true); ?>
                                            </div>

                                            <!-- Motivo si existe -->
                                            <?php if (!empty($r['motivo'])): ?>
                                                <div class="mb-3 p-2 rounded" style="background-color: #f8f9fa;">
                                                    <small class="text-muted d-block">📝 Motivo</small>
                                                    <small><?php echo htmlspecialchars($r['motivo']); ?></small>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Botón cancelar (solo si no rechazada) -->
                                            <?php if ($r['estado_reserva'] !== 'RECHAZADA'): ?>
                                                <form method="POST" class="mt-3">
                                                    <input type="hidden" name="accion" value="cancelar">
                                                    <input type="hidden" name="reserva_id" value="<?php echo $r['id']; ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-bold"
                                                            onclick="return confirm('¿Cancelar esta reserva?');">
                                                        ✖ Cancelar
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- SECCIÓN 3: COMPLETADAS -->
    <?php if (!empty($reservasCompletadas)): ?>
        <div class="row mb-5">
            <div class="col-12">
                <div class="card border-secondary shadow-sm">
                    <div class="card-header bg-secondary text-white py-3">
                        <h5 class="mb-0">✓ Completadas (<?php echo count($reservasCompletadas); ?> reserva(s))</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($reservasCompletadas as $r): ?>
                                <div class="col-lg-6 col-xl-4">
                                    <div class="card border-secondary h-100 opacity-75" style="border-left: 5px solid #6c757d;">
                                        <div class="card-body">
                                            <!-- Fecha -->
                                            <div class="mb-3">
                                                <small class="fw-bold text-muted">📅 Fecha</small>
                                                <div class="fw-bold text-muted">
                                                    <?php 
                                                        $dateObj = new DateTime($r['fecha']);
                                                        echo $dateObj->format('d/m/Y');
                                                    ?>
                                                </div>
                                            </div>

                                            <!-- Espacio -->
                                            <div class="mb-3">
                                                <h6 class="fw-bold mb-1 text-decoration-line-through text-muted">
                                                    📦 <?php echo htmlspecialchars($r['espacio_nombre']); ?>
                                                </h6>
                                            </div>

                                            <!-- Horario reservado -->
                                            <div class="mb-3 p-2 rounded" style="background-color: #e9ecef;">
                                                <small class="text-muted">⏰ Reservado</small>
                                                <div class="text-muted">
                                                    🕐 <?php echo date('H:i', strtotime($r['hora_inicio'])); ?> - <?php echo date('H:i', strtotime($r['hora_fin'])); ?>
                                                </div>
                                            </div>

                                            <!-- Horario real (si está disponible) -->
                                            <?php if (!empty($r['hora_ingreso']) && !empty($r['hora_salida'])): ?>
                                                <div class="mb-3 p-2 rounded" style="background-color: #e9ecef;">
                                                    <small class="text-muted">⏱ Tiempo real</small>
                                                    <div class="text-muted">
                                                        🔵 Ingreso: <?php echo date('H:i', strtotime($r['hora_ingreso'])); ?><br>
                                                        🔴 Salida: <?php echo date('H:i', strtotime($r['hora_salida'])); ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- SECCIÓN 4: CANCELADAS -->
    <?php if (!empty($reservasCanceladas)): ?>
        <div class="row mb-5">
            <div class="col-12">
                <div class="card border-danger shadow-sm">
                    <div class="card-header bg-danger text-white py-3">
                        <h5 class="mb-0">✖ Canceladas (<?php echo count($reservasCanceladas); ?> reserva(s))</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($reservasCanceladas as $r): ?>
                                <div class="col-lg-6 col-xl-4">
                                    <div class="card border-danger h-100 opacity-50" style="border-left: 5px solid #dc3545;">
                                        <div class="card-body">
                                            <!-- Fecha -->
                                            <div class="mb-3">
                                                <small class="fw-bold text-muted">📅 Fecha</small>
                                                <div class="fw-bold text-muted">
                                                    <?php 
                                                        $dateObj = new DateTime($r['fecha']);
                                                        echo $dateObj->format('d/m/Y');
                                                    ?>
                                                </div>
                                            </div>

                                            <!-- Espacio -->
                                            <div class="mb-3">
                                                <h6 class="fw-bold mb-1 text-muted">
                                                    📦 <?php echo htmlspecialchars($r['espacio_nombre']); ?>
                                                </h6>
                                            </div>

                                            <!-- Horario -->
                                            <div class="mb-3 p-2 rounded" style="background-color: #f8d7da;">
                                                <small class="text-muted">🕐 Horario</small>
                                                <div class="text-muted">
                                                    <?php echo date('H:i', strtotime($r['hora_inicio'])); ?> - <?php echo date('H:i', strtotime($r['hora_fin'])); ?>
                                                </div>
                                            </div>

                                            <!-- Razón (si está disponible) -->
                                            <?php if (!empty($r['cancelado_at'])): ?>
                                                <small class="text-muted d-block">
                                                    ❌ Cancelada: <?php echo date('d/m/Y H:i', strtotime($r['cancelado_at'])); ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- SI NO HAY RESERVAS -->
    <?php if (empty($todasReservas)): ?>
        <div class="row">
            <div class="col-12">
                <div class="card text-center py-5 border-0 shadow-sm">
                    <div class="card-body">
                        <h4 class="mb-3">📭 No tienes reservas</h4>
                        <p class="text-muted mb-4">¡Haz tu primera reserva ahora mismo!</p>
                        <a href="/biblioteca_pucesa/estudiante/reservar_new.php" class="btn btn-primary btn-lg fw-bold">
                            + Nueva Reserva
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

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
    .bg-light-success {
        background-color: #d1e7dd !important;
    }

    .card {
        border-radius: 12px;
        transition: all 0.3s ease;
    }

    .card:hover {
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1) !important;
    }

    .card-header {
        border-radius: 12px 12px 0 0 !important;
        font-size: 1.1rem;
    }

    .btn {
        border-radius: 8px;
        transition: all 0.2s ease;
    }

    .btn:hover {
        transform: translateY(-2px);
    }

    .badge {
        font-size: 0.85rem;
        padding: 0.5rem 0.8rem;
    }

    /* Scroll en Aforo */
    .aforo-bar {
        overflow-x: auto;
    }

    @media (max-width: 768px) {
        .card-body {
            padding: 1.25rem;
        }

        h1 {
            font-size: 1.75rem;
        }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
