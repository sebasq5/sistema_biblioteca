<?php
/**
 * admin/reportes_new.php
 * Panel de reportes con gráficos visuales (barras, líneas, heatmap).
 * Diseño: Gráficos simples HTML/CSS, no dependencias externas.
 * Filtros visuales: Mes, Rango de fechas, Espacios, Estados.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/utilities.php';
requireRole(['ADMIN']);

// ===================== PARÁMETROS DE FILTRO =====================

$mesSeleccionado = $_GET['mes'] ?? date('Y-m');
$espacioSeleccionado = (int)($_GET['espacio'] ?? 0);
$estadoSeleccionado = $_GET['estado'] ?? '';

// Validar mes formato YYYY-MM
if (!preg_match('/^\d{4}-\d{2}$/', $mesSeleccionado)) {
    $mesSeleccionado = date('Y-m');
}

// ===================== OBTENER ESPACIOS PARA FILTRO =====================

$stmt = $conexion->prepare("SELECT id, nombre FROM espacios WHERE estado = 'ACTIVO' ORDER BY nombre");
$stmt->execute();
$espacios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===================== REPORTE 1: RESERVAS POR DÍA (MES SELECCIONADO) =====================

$stmt = $conexion->prepare("
    SELECT 
        DATE(r.fecha) as fecha_dia,
        MAX(DATE_FORMAT(r.fecha, '%d/%m')) as fecha_corta,
        COUNT(*) as total,
        COUNT(CASE WHEN r.aprobacion_estado = 'APROBADA' THEN 1 END) as aprobadas,
        COUNT(CASE WHEN r.aprobacion_estado = 'RECHAZADA' THEN 1 END) as rechazadas,
        COUNT(CASE WHEN r.aprobacion_estado = 'PENDIENTE' THEN 1 END) as pendientes
    FROM reservas r
    WHERE DATE_FORMAT(r.fecha, '%Y-%m') = :mes
      AND r.estado_reserva <> 'CANCELADA'
    GROUP BY DATE(r.fecha)
    ORDER BY DATE(r.fecha) ASC
");
$stmt->execute(['mes' => $mesSeleccionado]);
$reportePorDia = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===================== REPORTE 2: OCUPACIÓN POR ESPACIO (MES ACTUAL) =====================

$stmt = $conexion->prepare("
    SELECT 
        e.id,
        e.nombre,
        COUNT(r.id) as total_reservas,
        COUNT(CASE WHEN r.aprobacion_estado = 'APROBADA' THEN 1 END) as aprobadas,
        COUNT(CASE WHEN r.estado_reserva = 'COMPLETADA' THEN 1 END) as completadas
    FROM espacios e
    LEFT JOIN reservas r ON r.espacio_id = e.id 
        AND DATE_FORMAT(r.fecha, '%Y-%m') = :mes
    WHERE e.estado = 'ACTIVO'
    GROUP BY e.id
    ORDER BY total_reservas DESC
");
$stmt->execute(['mes' => $mesSeleccionado]);
$reportePorEspacio = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===================== REPORTE 3: HEATMAP POR HORA (MES ACTUAL) =====================

$stmt = $conexion->prepare("
    SELECT 
        HOUR(r.hora_inicio) as hora,
        COUNT(*) as total,
        COUNT(CASE WHEN r.aprobacion_estado = 'APROBADA' THEN 1 END) as aprobadas
    FROM reservas r
    WHERE DATE_FORMAT(r.fecha, '%Y-%m') = :mes
    GROUP BY HOUR(r.hora_inicio)
    ORDER BY hora ASC
");
$stmt->execute(['mes' => $mesSeleccionado]);
$reportePorHora = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===================== REPORTE 4: APROBACIÓN / RECHAZO =====================

$stmt = $conexion->prepare("
    SELECT 
        r.aprobacion_estado,
        COUNT(*) as total
    FROM reservas r
    WHERE DATE_FORMAT(r.fecha, '%Y-%m') = :mes
    GROUP BY r.aprobacion_estado
");
$stmt->execute(['mes' => $mesSeleccionado]);
$reporteAprobacion = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Transformar en array asociativo
$aprob = ['PENDIENTE' => 0, 'APROBADA' => 0, 'RECHAZADA' => 0];
foreach ($reporteAprobacion as $r) {
    $aprob[$r['aprobacion_estado']] = $r['total'];
}

// ===================== REPORTE 5: TOP USUARIOS =====================

$stmt = $conexion->prepare("
    SELECT 
        u.nombre,
        u.apellido,
        COUNT(r.id) as total_reservas,
        COUNT(CASE WHEN r.aprobacion_estado = 'APROBADA' THEN 1 END) as aprobadas,
        COUNT(CASE WHEN r.aprobacion_estado = 'RECHAZADA' THEN 1 END) as rechazadas
    FROM usuarios u
    LEFT JOIN reservas r ON r.usuario_id = u.id 
        AND DATE_FORMAT(r.fecha, '%Y-%m') = :mes
    WHERE u.role_id = 2
    GROUP BY u.id
    ORDER BY total_reservas DESC
    LIMIT 10
");
$stmt->execute(['mes' => $mesSeleccionado]);
$reporteUsuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===================== ESTADÍSTICAS GENERALES MES =====================

$stmt = $conexion->prepare("
    SELECT 
        COUNT(*) as total_reservas,
        COUNT(CASE WHEN aprobacion_estado = 'APROBADA' THEN 1 END) as aprobadas,
        COUNT(CASE WHEN aprobacion_estado = 'RECHAZADA' THEN 1 END) as rechazadas,
        COUNT(CASE WHEN aprobacion_estado = 'PENDIENTE' THEN 1 END) as pendientes,
        COUNT(CASE WHEN estado_reserva = 'COMPLETADA' THEN 1 END) as completadas,
        COUNT(CASE WHEN estado_reserva = 'CANCELADA' THEN 1 END) as canceladas,
        COUNT(DISTINCT usuario_id) as usuarios_unicos,
        COUNT(DISTINCT espacio_id) as espacios_usados
    FROM reservas
    WHERE DATE_FORMAT(fecha, '%Y-%m') = :mes
");
$stmt->execute(['mes' => $mesSeleccionado]);
$estMes = $stmt->fetch(PDO::FETCH_ASSOC);

$pageTitle = 'Reportes';
require_once __DIR__ . '/header_admin.php';
?>

<div class="container-fluid py-5">
    
    <!-- HEADER -->
    <div class="row mb-5">
        <div class="col-12">
            <h1 class="mb-2" style="color: var(--pucesa-azul);">📊 Reportes y Estadísticas</h1>
            <p class="text-muted mb-0">Análisis visual del sistema de reservas</p>
        </div>
    </div>

    <!-- ========== FILTROS ========== -->
    <div class="row g-4 mb-5">
        <div class="col-lg-4">
            <form method="GET" class="row g-2">
                <div class="col-12">
                    <label class="form-label fw-bold">📅 Mes</label>
                    <input type="month" class="form-control form-control-lg" name="mes" value="<?php echo $mesSeleccionado; ?>" onchange="this.form.submit()">
                </div>
            </form>
        </div>
        <div class="col-lg-8">
            <label class="form-label fw-bold">ℹ️ Período: <?php echo date('F Y', strtotime($mesSeleccionado . '-01')); ?></label>
            <div class="alert alert-info py-2 mb-0">
                <strong><?php echo htmlspecialchars($estMes['total_reservas']); ?></strong> reservas | 
                <strong><?php echo htmlspecialchars($estMes['usuarios_unicos']); ?></strong> usuarios | 
                <strong><?php echo htmlspecialchars($estMes['espacios_usados']); ?></strong> espacios
            </div>
        </div>
    </div>

    <!-- ========== ROW 1: 4 BADGES PRINCIPALES ========== -->
    <div class="row g-4 mb-5">
        
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center py-4">
                <div class="display-6 fw-bold text-primary mb-2">
                    📊 <?php echo $estMes['total_reservas']; ?>
                </div>
                <small class="text-muted fw-bold">Total de Reservas</small>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center py-4">
                <div class="display-6 fw-bold text-success mb-2">
                    ✓ <?php echo $estMes['aprobadas']; ?>
                </div>
                <small class="text-muted fw-bold">Aprobadas (<?php echo round(($estMes['aprobadas'] / max($estMes['total_reservas'], 1)) * 100); ?>%)</small>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center py-4">
                <div class="display-6 fw-bold text-danger mb-2">
                    ✖ <?php echo $estMes['rechazadas']; ?>
                </div>
                <small class="text-muted fw-bold">Rechazadas (<?php echo round(($estMes['rechazadas'] / max($estMes['total_reservas'], 1)) * 100); ?>%)</small>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 text-center py-4">
                <div class="display-6 fw-bold text-warning mb-2">
                    ⏳ <?php echo $estMes['pendientes']; ?>
                </div>
                <small class="text-muted fw-bold">Pendientes (<?php echo round(($estMes['pendientes'] / max($estMes['total_reservas'], 1)) * 100); ?>%)</small>
            </div>
        </div>
    </div>

    <!-- ========== GRÁFICO 1: PIE DE APROBACIÓN ========== -->
    <div class="row g-4 mb-5">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold py-3">
                    🥧 Estado de Aprobación
                </div>
                <div class="card-body">
                    <div style="display: flex; align-items: center; justify-content: space-around; min-height: 250px;">
                        <!-- PIE CHART VISUAL -->
                        <div style="position: relative; width: 150px; height: 150px;">
                            <svg viewBox="0 0 100 100" style="width: 100%; height: 100%; transform: rotate(-90deg)">
                                <?php 
                                    $total = $aprob['PENDIENTE'] + $aprob['APROBADA'] + $aprob['RECHAZADA'];
                                    $circunferencia = 2 * 3.14159 * 45;
                                    
                                    $offset = 0;
                                    $colores = ['APROBADA' => '#28a745', 'RECHAZADA' => '#dc3545', 'PENDIENTE' => '#ffc107'];
                                    
                                    foreach ($aprob as $estado => $valor) {
                                        if ($total > 0) {
                                            $porcentaje = ($valor / $total) * 100;
                                            $arco = ($porcentaje / 100) * $circunferencia;
                                            echo "<circle cx=\"50\" cy=\"50\" r=\"45\" fill=\"none\" stroke=\"{$colores[$estado]}\" stroke-width=\"8\" stroke-dasharray=\"{$arco} {$circunferencia}\" stroke-dashoffset=\"-{$offset}\"/>";
                                            $offset += $arco;
                                        }
                                    }
                                ?>
                            </svg>
                            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                                <div class="fw-bold" style="font-size: 1.5rem; color: var(--pucesa-azul);"><?php echo $total; ?></div>
                                <small class="text-muted">Total</small>
                            </div>
                        </div>

                        <!-- LEYENDA -->
                        <div>
                            <div class="mb-3">
                                <span style="display: inline-block; width: 12px; height: 12px; background: #28a745; border-radius: 2px; margin-right: 8px;"></span>
                                <strong>Aprobadas:</strong> <?php echo $aprob['APROBADA']; ?>
                            </div>
                            <div class="mb-3">
                                <span style="display: inline-block; width: 12px; height: 12px; background: #ffc107; border-radius: 2px; margin-right: 8px;"></span>
                                <strong>Pendientes:</strong> <?php echo $aprob['PENDIENTE']; ?>
                            </div>
                            <div>
                                <span style="display: inline-block; width: 12px; height: 12px; background: #dc3545; border-radius: 2px; margin-right: 8px;"></span>
                                <strong>Rechazadas:</strong> <?php echo $aprob['RECHAZADA']; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========== GRÁFICO 2: BARRAS POR ESPACIO ========== -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white fw-bold py-3">
                    📦 Ocupación por Espacio
                </div>
                <div class="card-body" style="max-height: 350px; overflow-y: auto;">
                    <?php 
                        $maxReservas = !empty($reportePorEspacio)
                            ? max(array_map(fn($e) => $e['total_reservas'], $reportePorEspacio))
                            : 0;
                    ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($reportePorEspacio as $e): ?>
                            <div class="list-group-item px-0 py-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold">📦 <?php echo htmlspecialchars($e['nombre']); ?></span>
                                    <span class="badge bg-info"><?php echo $e['total_reservas']; ?></span>
                                </div>
                                <div class="progress" style="height: 10px;">
                                    <div class="progress-bar" style="width: <?php echo $maxReservas > 0 ? ($e['total_reservas'] / $maxReservas) * 100 : 0; ?>%; background: linear-gradient(90deg, #0A2874, #2C6488);"></div>
                                </div>
                                <small class="text-muted">
                                    ✓ <?php echo $e['aprobadas']; ?> aprobadas | 
                                    ✓ <?php echo $e['completadas']; ?> completadas
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== GRÁFICO 3: HEATMAP POR HORA ========== -->
    <div class="row g-4 mb-5">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-dark fw-bold py-3">
                    🔥 Heatmap de Ocupación por Hora
                </div>
                <div class="card-body">
                    <div style="display: flex; gap: 4px; flex-wrap: wrap; align-items: flex-end;">
                        <?php 
                            $maxHora = !empty($reportePorHora)
                                ? max(array_map(fn($h) => $h['total'], $reportePorHora))
                                : 1;
                            for ($hora = 6; $hora < 22; $hora++) {
                                $found = array_filter($reportePorHora, fn($h) => $h['hora'] == $hora);
                                $item = reset($found);
                                $altura = $item ? ($item['total'] / $maxHora) * 200 : 10;
                                $color = $item ? (($item['total'] / $maxHora) * 100 > 50 ? '#dc3545' : ($item['total'] / $maxHora > 0.3 ? '#ffc107' : '#28a745')) : '#e9ecef';
                                $total = $item ? $item['total'] : 0;
                        ?>
                            <div style="flex: 1; min-width: 40px; text-align: center;">
                                <div style="height: <?php echo $altura; ?>px; background: <?php echo $color; ?>; border-radius: 4px 4px 0 0; margin-bottom: 4px; min-height: 10px;"></div>
                                <small class="text-muted"><?php echo $hora; ?>:00</small>
                                <div style="font-size: 0.75rem; color: var(--pucesa-azul); fw-bold;"><?php echo $total; ?></div>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="mt-3">
                        <small class="text-muted">
                            🟢 Bajo ocupación | 🟡 Medio ocupación | 🔴 Alto ocupación
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== GRÁFICO 4: TOP 10 USUARIOS ========== -->
    <div class="row g-4 mb-5">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white fw-bold py-3">
                    👥 Top 10 Usuarios Más Activos
                </div>
                <div class="card-body">
                    <div style="overflow-x: auto;">
                        <table class="table table-hover mb-0">
                            <thead style="background-color: #f8f9fa; border-bottom: 2px solid var(--pucesa-azul);">
                                <tr>
                                    <th class="fw-bold">Usuario</th>
                                    <th class="text-center fw-bold">Total</th>
                                    <th class="text-center fw-bold">Aprobadas</th>
                                    <th class="text-center fw-bold">Rechazadas</th>
                                    <th class="text-center fw-bold">Tasa Aprobación</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reporteUsuarios as $u): 
                                    $tasa = $u['total_reservas'] > 0 ? round(($u['aprobadas'] / $u['total_reservas']) * 100) : 0;
                                ?>
                                    <tr>
                                        <td class="fw-bold">👤 <?php echo htmlspecialchars($u['nombre'] . ' ' . $u['apellido']); ?></td>
                                        <td class="text-center"><span class="badge bg-primary"><?php echo $u['total_reservas']; ?></span></td>
                                        <td class="text-center"><span class="badge bg-success"><?php echo $u['aprobadas']; ?></span></td>
                                        <td class="text-center"><span class="badge bg-danger"><?php echo $u['rechazadas']; ?></span></td>
                                        <td class="text-center">
                                            <div style="width: 100%; background: #e9ecef; border-radius: 4px; height: 20px; position: relative; display: flex; align-items: center;">
                                                <div style="width: <?php echo $tasa; ?>%; background: linear-gradient(90deg, #28a745, #20c997); height: 100%; border-radius: 4px;"></div>
                                                <span style="position: absolute; width: 100%; text-align: center; font-size: 0.75rem; font-weight: bold; color: var(--pucesa-azul);"><?php echo $tasa; ?>%</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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

<style>
    .card {
        border-radius: 12px;
        border: none;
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

    .form-control-lg {
        border-radius: 8px;
    }

    .progress {
        background-color: #e9ecef;
        border-radius: 4px;
        overflow: hidden;
    }

    .table th {
        color: var(--pucesa-azul);
        border-bottom: 2px solid var(--pucesa-azul);
    }

    .table-hover tbody tr:hover {
        background-color: rgba(10, 40, 116, 0.05);
    }

    @media (max-width: 768px) {
        h1 {
            font-size: 1.75rem;
        }

        .display-6 {
            font-size: 2rem;
        }

        .list-group-item {
            padding: 0.75rem 0 !important;
        }
    }
</style>

<?php require_once __DIR__ . '/footer_admin.php'; ?>
