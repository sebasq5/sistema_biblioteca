<?php
/**
 * admin/dashboard_new.php
 * Dashboard visual para administrador con badges y resumen rápido.
 * Diseño: Grid de 4 badges principales + gráficos simples.
 * Cero formularios, solo visualización e información.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/utilities.php';
requireRole(['ADMIN']);

$hoy = date('Y-m-d');
$horaActual = date('H:i:s');
$mesActual = date('Y-m');

// ===================== MÉTRICAS PRINCIPALES =====================

// 1. RESERVAS PENDIENTES (urgentes)
$stmt = $conexion->prepare("
    SELECT COUNT(*) as total
    FROM reservas r
    WHERE r.aprobacion_estado = 'PENDIENTE'
");
$stmt->execute();
$reservasPendientes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 2. RESERVAS EN USO HOY
$stmt = $conexion->prepare("
    SELECT COUNT(*) as total
    FROM reservas r
    WHERE r.fecha = :hoy AND r.estado_reserva = 'EN_USO'
");
$stmt->execute(['hoy' => $hoy]);
$enUsoHoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 3. RESERVAS TARDÍAS (más de 10 min de retraso)
$stmt = $conexion->prepare("
        SELECT COUNT(*) as total
        FROM reservas r
        WHERE r.fecha = :hoy
            AND r.estado_reserva IN ('EN_USO', 'COMPLETADA')
            AND r.hora_ingreso IS NOT NULL
            AND TIME_TO_SEC(TIMEDIFF(r.hora_ingreso, r.hora_inicio)) > 600
");
$stmt->execute(['hoy' => $hoy]);
$tardios = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 4. SANCIONES ACTIVAS
// La tabla usa la columna estado (ACTIVO/LEVANTADA), no existe 'activa'
$stmt = $conexion->prepare("
    SELECT COUNT(*) as total
    FROM sanciones s
    WHERE s.estado = 'ACTIVO' AND s.fecha_fin >= NOW()
");
$stmt->execute();
$sanciones = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// ===================== DATOS POR ESPACIOS =====================

// Ocupación por espacio (porcentaje)
$stmt = $conexion->prepare("
    SELECT 
        e.id,
        e.nombre,
        COUNT(r.id) as reservas_hoy,
        ROUND((COUNT(r.id) / COALESCE(MAX(r2.max_daily), 1)) * 100, 0) as porcentaje
    FROM espacios e
    LEFT JOIN reservas r ON r.espacio_id = e.id AND r.fecha = :hoy1 AND r.aprobacion_estado = 'APROBADA'
    LEFT JOIN (
        SELECT espacio_id, COUNT(*) as max_daily
        FROM reservas
        WHERE fecha = :hoy2
        GROUP BY espacio_id
    ) r2 ON e.id = r2.espacio_id
    WHERE e.estado = 'ACTIVO'
    GROUP BY e.id
    ORDER BY reservas_hoy DESC
    LIMIT 5
");
$stmt->execute(['hoy1' => $hoy, 'hoy2' => $hoy]);
$espaciosTop = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===================== DATOS POR USUARIO =====================

// Top usuarios (más reservas)
$stmt = $conexion->prepare("
    SELECT 
        u.nombre,
        u.apellido,
        COUNT(r.id) as total_reservas,
        COUNT(CASE WHEN r.aprobacion_estado = 'APROBADA' THEN 1 END) as aprobadas
    FROM usuarios u
    INNER JOIN reservas r ON r.usuario_id = u.id
    WHERE u.role_id = 2
    GROUP BY u.id
    ORDER BY total_reservas DESC
    LIMIT 5
");
$stmt->execute();
$usuariosTop = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===================== DATOS DE HOY =====================

// Resumen de hoy
$stmt = $conexion->prepare("
    SELECT 
        COUNT(CASE WHEN estado_reserva = 'PENDIENTE' THEN 1 END) as pendientes,
        COUNT(CASE WHEN estado_reserva = 'EN_USO' THEN 1 END) as en_uso,
        COUNT(CASE WHEN estado_reserva = 'COMPLETADA' THEN 1 END) as completadas,
        COUNT(CASE WHEN aprobacion_estado = 'APROBADA' THEN 1 END) as aprobadas_hoy
    FROM reservas
    WHERE fecha = :hoy
");
$stmt->execute(['hoy' => $hoy]);
$resumenHoy = $stmt->fetch(PDO::FETCH_ASSOC);

// ===================== ESTADÍSTICAS MENSUALES =====================

// Reservas por día (últimos 7 días)
$stmt = $conexion->prepare("
        SELECT 
                DATE(r.fecha) as fecha_dia,
                DATE_FORMAT(r.fecha, '%d/%m') as fecha_corta,
                COUNT(*) as total,
                COUNT(CASE WHEN r.aprobacion_estado = 'APROBADA' THEN 1 END) as aprobadas
        FROM reservas r
        WHERE r.fecha >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            AND r.fecha <= CURDATE()
        GROUP BY fecha_dia, fecha_corta
        ORDER BY fecha_dia ASC
");
$stmt->execute();
$reservasUltimos7 = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total mes actual
$stmt = $conexion->prepare("
    SELECT 
        COUNT(*) as total,
        COUNT(CASE WHEN aprobacion_estado = 'APROBADA' THEN 1 END) as aprobadas,
        COUNT(CASE WHEN aprobacion_estado = 'RECHAZADA' THEN 1 END) as rechazadas,
        COUNT(CASE WHEN estado_reserva = 'COMPLETADA' THEN 1 END) as completadas,
        COUNT(CASE WHEN estado_reserva = 'CANCELADA' THEN 1 END) as canceladas
    FROM reservas
    WHERE DATE_FORMAT(fecha, '%Y-%m') = :mes
");
$stmt->execute(['mes' => $mesActual]);
$estMes = $stmt->fetch(PDO::FETCH_ASSOC);

$pageTitle = 'Dashboard Admin';
require_once __DIR__ . '/header_admin.php';
?>

<style>
    .badge-dot { display: inline-block; width: 12px; height: 12px; border-radius: 50%; margin-right: 6px; }
    .dot-danger { background: #dc3545; }
    .dot-success { background: #198754; }
    .dot-warning { background: #ffc107; }
    .dot-info { background: #0dcaf0; }
</style>

<div class="container-fluid py-5" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh;">
    
    <!-- HEADER -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h1 class="mb-2" style="color: var(--pucesa-azul);">Dashboard Administrativo</h1>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== ROW 1: 4 BADGES PRINCIPALES ========== -->
    <div class="row g-4 mb-5">
        
        <!-- BADGE 1: PENDIENTES (ROJO - URGENTE) -->
        <div class="col-md-6 col-lg-3">
            <a href="reservas_pendientes_new.php" class="text-decoration-none">
                <div class="card border-danger shadow-sm h-100 cursor-pointer" style="transition: all 0.3s;">
                    <div class="card-body text-center py-5">
                        <div class="display-4 fw-bold text-danger mb-2">
                            <span class="badge-dot dot-danger"></span><?php echo $reservasPendientes; ?>
                        </div>
                        <h5 class="card-title fw-bold" style="color: var(--pucesa-azul);">
                            Pendientes de Aprobación
                        </h5>
                        <small class="text-muted">⚠️ Requieren acción</small>
                    </div>
                </div>
            </a>
        </div>

        <!-- BADGE 2: EN USO HOY (AZUL - ACTIVO) -->
        <div class="col-md-6 col-lg-3">
            <a href="/biblioteca_pucesa/admin/reservas_activas.php" class="text-decoration-none">
                <div class="card border-info shadow-sm h-100 cursor-pointer" style="transition: all 0.3s;">
                    <div class="card-body text-center py-5">
                        <div class="display-4 fw-bold text-info mb-2">
                            <span class="badge-dot dot-info"></span><?php echo $enUsoHoy; ?>
                        </div>
                        <h5 class="card-title fw-bold" style="color: var(--pucesa-azul);">
                            En Uso Ahora
                        </h5>
                        <small class="text-muted">Reservas activas hoy</small>
                    </div>
                </div>
            </a>
        </div>

        <!-- BADGE 3: TARDÍOS (AMARILLO - ATENCIÓN) -->
        <div class="col-md-6 col-lg-3">
            <div class="card border-warning shadow-sm h-100">
                <div class="card-body text-center py-5">
                    <div class="display-4 fw-bold text-warning mb-2">
                        <span class="badge-dot dot-warning"></span><?php echo $tardios; ?>
                    </div>
                    <h5 class="card-title fw-bold" style="color: var(--pucesa-azul);">
                        Retrasos (>10 min)
                    </h5>
                    <small class="text-muted">Ingreso tardío hoy</small>
                </div>
            </div>
        </div>

        <!-- BADGE 4: SANCIONES (NARANJA - CONTROL) -->
        <div class="col-md-6 col-lg-3">
            <div class="card border-warning shadow-sm h-100">
                <div class="card-body text-center py-5">
                    <div class="display-4 fw-bold mb-2" style="color: #ff9800;">
                        <span class="badge-dot dot-danger"></span><?php echo $sanciones; ?>
                    </div>
                    <h5 class="card-title fw-bold" style="color: var(--pucesa-azul);">
                        Sanciones Activas
                    </h5>
                    <small class="text-muted">Usuarios sancionados</small>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== ROW 2: RESUMEN DE HOY + RESUMEN DE MES ========== -->
    <div class="row g-4 mb-5">
        
        <!-- RESUMEN HOY -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold py-3">
                    📅 Resumen de Hoy
                </div>
                <div class="card-body">
                    <div class="row text-center g-3">
                        <div class="col-6 col-md-3">
                            <div class="display-6 fw-bold text-warning">
                                <?php echo $resumenHoy['pendientes']; ?>
                            </div>
                            <small class="text-muted">Pendientes</small>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="display-6 fw-bold text-info">
                                <?php echo $resumenHoy['en_uso']; ?>
                            </div>
                            <small class="text-muted">En Uso</small>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="display-6 fw-bold text-success">
                                <?php echo $resumenHoy['completadas']; ?>
                            </div>
                            <small class="text-muted">Completadas</small>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="display-6 fw-bold text-primary">
                                <?php echo $resumenHoy['aprobadas_hoy']; ?>
                            </div>
                            <small class="text-muted">Aprobadas</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RESUMEN MES -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white fw-bold py-3">
                    📊 Resumen de <?php echo date('M Y'); ?>
                </div>
                <div class="card-body">
                    <div class="row text-center g-3">
                        <div class="col-6 col-md-4">
                            <div class="display-6 fw-bold text-primary">
                                <?php echo $estMes['total']; ?>
                            </div>
                            <small class="text-muted">Total reservas</small>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="display-6 fw-bold text-success">
                                <?php echo $estMes['aprobadas']; ?>
                            </div>
                            <small class="text-muted">Aprobadas</small>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="display-6 fw-bold text-danger">
                                <?php echo $estMes['rechazadas']; ?>
                            </div>
                            <small class="text-muted">Rechazadas</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== ROW 3: ESPACIOS MÁS USADOS ========== -->
    <div class="row g-4 mb-5">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white fw-bold py-3">
                    📦 Top 5 Espacios (Hoy)
                </div>
                <div class="card-body">
                    <?php if (empty($espaciosTop)): ?>
                        <p class="text-muted text-center py-4">Sin reservas hoy</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($espaciosTop as $e): ?>
                                <div class="list-group-item px-0 py-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold">📦 <?php echo htmlspecialchars($e['nombre']); ?></span>
                                        <span class="badge bg-info"><?php echo $e['reservas_hoy']; ?> reservas</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-success" style="width: <?php echo $e['porcentaje']; ?>%"></div>
                                    </div>
                                    <small class="text-muted"><?php echo $e['porcentaje']; ?>% ocupado</small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ========== USUARIOS MÁS ACTIVOS ========== -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-dark fw-bold py-3">
                    👥 Top 5 Estudiantes
                </div>
                <div class="card-body">
                    <?php if (empty($usuariosTop)): ?>
                        <p class="text-muted text-center py-4">Sin datos</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($usuariosTop as $u): ?>
                                <div class="list-group-item px-0 py-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold">👤 <?php echo htmlspecialchars($u['nombre'] . ' ' . $u['apellido']); ?></span>
                                        <span class="badge bg-primary"><?php echo $u['total_reservas']; ?></span>
                                    </div>
                                    <small class="text-success">✓ <?php echo $u['aprobadas']; ?> aprobadas</small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== ROW 4: GRÁFICO ÚLTIMOS 7 DÍAS ========== -->
    <div class="row g-4 mb-5">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white fw-bold py-3">
                    📈 Reservas Últimos 7 Días
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($reservasUltimos7 as $r): ?>
                            <div class="col-md-1 col-sm-2 text-center">
                                <div style="height: 150px; position: relative;">
                                    <div style="position: absolute; bottom: 0; width: 100%; height: <?php echo min($r['total'] * 15, 100); ?>%; background: linear-gradient(to top, #0A2874, #2C6488); border-radius: 4px 4px 0 0; display: flex; align-items: flex-end; justify-content: center; color: white; font-weight: bold; padding-bottom: 4px;">
                                        <?php echo $r['total']; ?>
                                    </div>
                                </div>
                                <small class="text-muted d-block mt-2"><?php echo $r['fecha_corta']; ?></small>
                                <tiny class="text-success">✓ <?php echo $r['aprobadas']; ?></tiny>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== BOTONES DE ACCIÓN RÁPIDA ========== -->
    <div class="row g-4 mb-5">
        <div class="col-12">
            <h5 class="fw-bold mb-3" style="color: var(--pucesa-azul);">⚡ Acciones Rápidas</h5>
            <div class="row g-3">
                <div class="col-md-3">
                    <a href="/biblioteca_pucesa/admin/reservas_pendientes_new.php" class="btn btn-danger w-100 btn-lg fw-bold">
                        ⏳ Aprobar Reservas
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="/biblioteca_pucesa/admin/reservas_activas.php" class="btn btn-info w-100 btn-lg fw-bold">
                        🟢 Gestionar En Uso
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="/biblioteca_pucesa/admin/horarios_new.php" class="btn btn-primary w-100 btn-lg fw-bold">
                        📅 Editar Horarios
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="/biblioteca_pucesa/admin/espacios_new.php" class="btn btn-success w-100 btn-lg fw-bold">
                        📦 Gestionar Espacios
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>

<style>
    .card {
        border-radius: 12px;
        transition: all 0.3s ease;
        border: 2px solid #ddd;
    }

    .card:hover {
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15) !important;
        transform: translateY(-4px);
    }

    .card-header {
        border-radius: 10px 10px 0 0 !important;
        font-size: 1.1rem;
    }

    .badge {
        font-size: 0.85rem;
        padding: 0.5rem 0.8rem;
    }

    .btn {
        border-radius: 8px;
        transition: all 0.2s ease;
    }

    .btn:hover {
        transform: translateY(-2px);
    }

    .display-4, .display-6 {
        font-family: 'Roboto', sans-serif;
        letter-spacing: -1px;
    }

    .list-group-item {
        border-color: #e9ecef;
    }

    .cursor-pointer {
        cursor: pointer;
    }

    a.text-decoration-none:hover .card {
        border-color: #0A2874;
    }

    @media (max-width: 768px) {
        h1 {
            font-size: 1.75rem;
        }

        .display-4 {
            font-size: 2.5rem;
        }

        .display-6 {
            font-size: 1.75rem;
        }
    }
</style>

<?php require_once __DIR__ . '/footer_admin.php'; ?>
