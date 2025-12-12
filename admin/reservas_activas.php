<?php
/**
 * admin/reservas_activas.php
 * Panel visual en tiempo real de reservas activas con cero escritura.
 * Diseño tipo Kanban + estados visuales.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/utilities.php';
requireRole(['ADMIN']);

$errores = [];
$exito = '';
$hoy = date('Y-m-d');
$horaActual = date('H:i:s');

// PROCESAR ACCIONES (solo POST sin parámetros complejos)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'], $_POST['reserva_id'])) {
    $accion = $_POST['accion'];
    $reserva_id = ctype_digit($_POST['reserva_id']) ? (int)$_POST['reserva_id'] : 0;

    if ($reserva_id > 0) {
        $stmt = $conexion->prepare("
            SELECT r.*, 
                   u.nombre AS nombre_usuario,
                   u.apellido AS apellido_usuario,
                   c.nombre AS sala_nombre
            FROM reservas r
            INNER JOIN usuarios u ON u.id = r.usuario_id
            INNER JOIN espacios c ON c.id = r.espacio_id
            WHERE r.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $reserva_id]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($r && $r['fecha'] === $hoy) {
            if ($accion === "ingreso" && $r['estado_reserva'] === 'PENDIENTE' && $r['aprobacion_estado'] === 'APROBADA') {
                $up = $conexion->prepare("UPDATE reservas SET estado_reserva='EN_USO', hora_ingreso=NOW(), updated_at=NOW() WHERE id=:id");
                if ($up->execute(['id' => $reserva_id])) {
                    $exito = "✓ Ingreso registrado";
                }
            } elseif ($accion === "salida" && $r['estado_reserva'] === 'EN_USO') {
                $up = $conexion->prepare("UPDATE reservas SET estado_reserva='COMPLETADA', hora_salida=NOW(), updated_at=NOW() WHERE id=:id");
                if ($up->execute(['id' => $reserva_id])) {
                    $exito = "✓ Salida registrada";
                }
            } elseif ($accion === "aprobar" && $r['aprobacion_estado'] === 'PENDIENTE') {
                $adminId = (int)($_SESSION['usuario_id'] ?? 0);
                $up = $conexion->prepare("UPDATE reservas SET aprobacion_estado='APROBADA', aprobacion_at=NOW(), aprobado_por=:admin, updated_at=NOW() WHERE id=:id");
                if ($up->execute(['admin' => $adminId, 'id' => $reserva_id])) {
                    $exito = "✓ Reserva aprobada";
                }
            } elseif ($accion === "cancelar") {
                $up = $conexion->prepare("UPDATE reservas SET estado_reserva='CANCELADA', cancelado_at=NOW(), updated_at=NOW() WHERE id=:id");
                if ($up->execute(['id' => $reserva_id])) {
                    $exito = "✓ Reserva cancelada";
                }
            }
        }
    }
}

// OBTENER RESERVAS ACTIVAS DEL DÍA
$stmt = $conexion->prepare("
    SELECT r.*, 
           u.nombre AS nombre_usuario,
           u.apellido AS apellido_usuario,
           u.email,
           c.nombre AS sala_nombre,
           c.aforo
    FROM reservas r
    INNER JOIN usuarios u ON u.id = r.usuario_id
    INNER JOIN espacios c ON c.id = r.espacio_id
    WHERE r.fecha = :hoy
      AND r.estado_reserva IN ('PENDIENTE','EN_USO','COMPLETADA')
    ORDER BY r.hora_inicio ASC
");
$stmt->execute(['hoy' => $hoy]);
$todasReservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// AGRUPAR POR ESTADO
$pendientes = array_filter($todasReservas, fn($r) => $r['estado_reserva'] === 'PENDIENTE');
$enUso = array_filter($todasReservas, fn($r) => $r['estado_reserva'] === 'EN_USO');
$completadas = array_filter($todasReservas, fn($r) => $r['estado_reserva'] === 'COMPLETADA');

$pageTitle = 'Reservas Activas';
require_once __DIR__ . '/header_admin.php';
?>

<div class="container-fluid py-5">
    <!-- HEADER -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h1 class="mb-2" style="color: var(--pucesa-azul);">Reservas en Tiempo Real</h1>
                    <p class="text-muted mb-0">Hoy: <strong><?php echo date('d/m/Y (l)', strtotime($hoy)); ?></strong></p>
                </div>
                <div class="d-flex gap-2">
                    <div class="badge bg-warning">🟡 <?php echo count($pendientes); ?> Pendientes</div>
                    <div class="badge bg-info">🟢 <?php echo count($enUso); ?> En Uso</div>
                    <div class="badge bg-success">✓ <?php echo count($completadas); ?> Completadas</div>
                </div>
            </div>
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
            <?php foreach ($errores as $e): echo "• " . htmlspecialchars($e) . "<br>"; endforeach; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- PANEL KANBAN: 3 COLUMNAS -->
    <div class="row g-4">

        <!-- COLUMNA 1: PENDIENTES -->
        <div class="col-lg-4">
            <div class="card border-warning shadow-sm h-100">
                <div class="card-header bg-warning text-dark fw-bold py-3">
                    <span>⏳ Pendientes de Aprobación (<?php echo count($pendientes); ?>)</span>
                </div>
                <div class="card-body kanban-column" id="kolumna-pendientes">
                    <?php if (empty($pendientes)): ?>
                        <div class="text-center text-muted py-5">
                            <p>Sin pendientes</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pendientes as $r): ?>
              AND r.estado_reserva IN ('PENDIENTE','EN_USO')
              AND r.aprobacion_estado <> 'RECHAZADA'
              AND r.estado_reserva <> 'CANCELADA'
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="fw-bold mb-1" style="color: var(--pucesa-azul);">
                                                <?php echo htmlspecialchars($r['sala_nombre']); ?>
                                            </h6>
                                            <small class="text-muted">
                                                <?php echo substr($r['hora_inicio'], 0, 5); ?> – 
                                                <?php echo substr($r['hora_fin'], 0, 5); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-warning text-dark">Pendiente</span>
                                    </div>

                                    <div class="mt-3 mb-3">
                                        <small class="d-block text-truncate">👤 <?php echo htmlspecialchars($r['nombre_usuario'] . ' ' . $r['apellido_usuario']); ?></small>
                                        <small class="d-block text-muted"><?php echo htmlspecialchars($r['email']); ?></small>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <form method="POST" class="w-100">
                                            <input type="hidden" name="reserva_id" value="<?php echo $r['id']; ?>">
                                            <input type="hidden" name="accion" value="aprobar">
                                            <button type="submit" class="btn btn-sm btn-success w-100 fw-bold">Aprobar</button>
                                        </form>
                                        <form method="POST" class="w-100">
                                            <input type="hidden" name="reserva_id" value="<?php echo $r['id']; ?>">
                                            <input type="hidden" name="accion" value="cancelar">
                                            <button type="submit" class="btn btn-sm btn-danger w-100 fw-bold">Rechazar</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- COLUMNA 2: EN USO -->
        <div class="col-lg-4">
            <div class="card border-info shadow-sm h-100">
                <div class="card-header bg-info text-white fw-bold py-3">
                    <span>🟢 En Uso Ahora (<?php echo count($enUso); ?>)</span>
                </div>
                <div class="card-body kanban-column" id="kolumna-enuso">
                    <?php if (empty($enUso)): ?>
                        <div class="text-center text-muted py-5">
                            <p>Sin reservas en uso</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($enUso as $r): ?>
                            <div class="card border-left-info mb-3 reservation-card" data-reserva="<?php echo $r['id']; ?>">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="fw-bold mb-1" style="color: var(--pucesa-azul);">
                                                <?php echo htmlspecialchars($r['sala_nombre']); ?>
                                            </h6>
                                            <small class="text-muted">
                                                <?php echo substr($r['hora_inicio'], 0, 5); ?> – 
                                                <?php echo substr($r['hora_fin'], 0, 5); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-info">En uso</span>
                                    </div>

                                    <div class="mt-3 mb-3 p-2 rounded" style="background-color: #e7f3ff;">
                                        <small class="fw-bold" style="color: var(--pucesa-azul);">
                                            👤 <?php echo htmlspecialchars($r['nombre_usuario']); ?>
                                        </small>
                                        <br>
                                        <small class="text-muted">Ingreso: <?php echo substr($r['hora_ingreso'], 0, 5) ?: '—'; ?></small>
                                    </div>

                                    <form method="POST">
                                        <input type="hidden" name="reserva_id" value="<?php echo $r['id']; ?>">
                                        <input type="hidden" name="accion" value="salida">
                                        <button type="submit" class="btn btn-primary w-100 fw-bold">
                                            ➜ Registrar Salida
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- COLUMNA 3: COMPLETADAS -->
        <div class="col-lg-4">
            <div class="card border-success shadow-sm h-100">
                <div class="card-header bg-success text-white fw-bold py-3">
                    <span>✓ Finalizadas (<?php echo count($completadas); ?>)</span>
                </div>
                <div class="card-body kanban-column" id="kolumna-completadas">
                    <?php if (empty($completadas)): ?>
                        <div class="text-center text-muted py-5">
                            <p>Sin completadas</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($completadas as $r): ?>
                            <div class="card border-left-success mb-3 reservation-card opacity-75" data-reserva="<?php echo $r['id']; ?>">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="fw-bold mb-1 text-decoration-line-through" style="color: var(--pucesa-azul);">
                                                <?php echo htmlspecialchars($r['sala_nombre']); ?>
                                            </h6>
                                            <small class="text-muted">
                                                <?php echo substr($r['hora_inicio'], 0, 5); ?> – 
                                                <?php echo substr($r['hora_fin'], 0, 5); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-success">Completada</span>
                                    </div>

                                    <div class="mt-3 mb-3">
                                        <small class="d-block text-truncate">👤 <?php echo htmlspecialchars($r['nombre_usuario']); ?></small>
                                        <small class="text-muted">Entrada: <?php echo substr($r['hora_ingreso'], 0, 5) ?: '—'; ?></small><br>
                                        <small class="text-muted">Salida: <?php echo substr($r['hora_salida'], 0, 5) ?: '—'; ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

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
    .kanban-column {
        min-height: 400px;
        max-height: 600px;
        overflow-y: auto;
    }

    .reservation-card {
        border-left: 4px solid #ddd !important;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .reservation-card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1) !important;
        transform: translateX(4px);
    }

    .border-left-warning {
        border-left-color: #ffc107 !important;
    }

    .border-left-info {
        border-left-color: #0dcaf0 !important;
    }

    .border-left-success {
        border-left-color: #198754 !important;
    }

    .card-header {
        border-radius: 12px 12px 0 0 !important;
    }

    .badge {
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
    }

    .btn {
        border-radius: 6px;
        transition: all 0.2s ease;
    }

    .btn:hover {
        transform: translateY(-2px);
    }

    @media (max-width: 768px) {
        .kanban-column {
            min-height: 300px;
        }
    }
</style>

<script>
// Confirmaciones simples
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const accion = new FormData(this).get('accion');
        if (['cancelar', 'rechazar'].includes(accion)) {
            if (!confirm('¿Está seguro?')) {
                e.preventDefault();
            }
        }
    });
});

// Auto-refresh cada 5 segundos (para tiempo real)
setTimeout(() => location.reload(), 5000);
</script>

<?php require_once __DIR__ . '/footer_admin.php'; ?>
