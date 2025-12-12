<?php
/**
 * estudiante/dashboard_new.php
 * Dashboard visual para estudiante con widgets y acceso rápido.
 * Diseño: Cards flotantes, acciones principales, próximas reservas.
 * Cero formularios, solo información y botones de acción.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/utilities.php';
require_once __DIR__ . '/../includes/components/AforoVisualBar.php';
requireRole(['ESTUDIANTE']);

$usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
$hoy = date('Y-m-d');
$horaActual = date('H:i:s');

// OBTENER INFO DEL USUARIO
$stmt = $conexion->prepare("SELECT * FROM usuarios WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $usuario_id]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

// ===================== ESTADÍSTICAS =====================

// 1. PRÓXIMA RESERVA
$stmt = $conexion->prepare("
    SELECT r.*, e.nombre AS espacio_nombre, e.aforo, '' AS espacio_tipo
    FROM reservas r
    INNER JOIN espacios e ON e.id = r.espacio_id
    WHERE r.usuario_id = :usuario_id
      AND r.fecha >= :hoy
      AND r.estado_reserva IN ('PENDIENTE', 'EN_USO')
      AND r.aprobacion_estado IN ('PENDIENTE', 'APROBADA')
    ORDER BY r.fecha ASC, r.hora_inicio ASC
    LIMIT 1
");
$stmt->execute(['usuario_id' => $usuario_id, 'hoy' => $hoy]);
$proximaReserva = $stmt->fetch(PDO::FETCH_ASSOC);

// 2. RESERVAS HIJAS HOY
$stmt = $conexion->prepare("
    SELECT COUNT(*) as total
    FROM reservas r
    WHERE r.usuario_id = :usuario_id AND r.fecha = :hoy
");
$stmt->execute(['usuario_id' => $usuario_id, 'hoy' => $hoy]);
$reservasHoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 3. RESERVAS PENDIENTES APROBACIÓN
$stmt = $conexion->prepare("
    SELECT COUNT(*) as total
    FROM reservas r
    WHERE r.usuario_id = :usuario_id
      AND r.aprobacion_estado = 'PENDIENTE'
      AND r.estado_reserva != 'CANCELADA'
");
$stmt->execute(['usuario_id' => $usuario_id]);
$pendientesAprobacion = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 4. SANCIONES ACTIVAS DEL USUARIO
$stmt = $conexion->prepare("
    SELECT COUNT(*) as total, GROUP_CONCAT(motivo SEPARATOR ', ') as razones
    FROM sanciones s
    WHERE s.usuario_id = :usuario_id AND s.estado = 'ACTIVO' AND (s.fecha_fin IS NULL OR s.fecha_fin >= CURDATE())
");
$stmt->execute(['usuario_id' => $usuario_id]);
$sancionesResult = $stmt->fetch(PDO::FETCH_ASSOC);
$sanciones = $sancionesResult['total'];
$razonSanciones = $sancionesResult['razones'];

// 5. ÚLTIMAS 3 RESERVAS
$stmt = $conexion->prepare("
    SELECT r.*, e.nombre AS espacio_nombre, '' AS espacio_tipo
    FROM reservas r
    INNER JOIN espacios e ON e.id = r.espacio_id
    WHERE r.usuario_id = :usuario_id
    ORDER BY r.fecha DESC, r.hora_inicio DESC
    LIMIT 3
");
$stmt->execute(['usuario_id' => $usuario_id]);
$ultimasReservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 6. ESTADÍSTICAS GENERALES
$stmt = $conexion->prepare("
    SELECT 
        COUNT(*) as total,
        COUNT(CASE WHEN estado_reserva = 'COMPLETADA' THEN 1 END) as completadas,
        COUNT(CASE WHEN aprobacion_estado = 'RECHAZADA' THEN 1 END) as rechazadas,
        COUNT(CASE WHEN aprobacion_estado = 'PENDIENTE' THEN 1 END) as pendientes
    FROM reservas
    WHERE usuario_id = :usuario_id
");
$stmt->execute(['usuario_id' => $usuario_id]);
$estadisticas = $stmt->fetch(PDO::FETCH_ASSOC);

// 7. ESPACIOS FAVORITOS (más reservados)
$stmt = $conexion->prepare("
    SELECT e.id, e.nombre, COUNT(r.id) as veces
    FROM espacios e
    INNER JOIN reservas r ON r.espacio_id = e.id
    WHERE r.usuario_id = :usuario_id
    GROUP BY e.id
    ORDER BY veces DESC
    LIMIT 3
");
$stmt->execute(['usuario_id' => $usuario_id]);
$espaciosFavoritos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Mi Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-5" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh;">
    
    <!-- BIENVENIDA + BOTÓN FLOTANTE -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h1 class="mb-2" style="color: var(--pucesa-azul);">
                        👋 Bienvenido, <?php echo htmlspecialchars(explode(' ', $usuario['nombre'])[0]); ?>
                    </h1>
                    <p class="text-muted mb-0">Hoy es <?php echo date('l, d/m/Y'); ?> - <?php echo date('H:i'); ?></p>
                </div>
                     <a href="/biblioteca_pucesa/estudiante/reservar.php" 
                   class="btn btn-primary btn-lg fw-bold shadow-lg" 
                   style="position: relative; z-index: 10;">
                    ➕ NUEVA RESERVA
                </a>
            </div>
        </div>
    </div>

    <!-- ========== SECCIÓN 1: PRÓXIMA RESERVA (DESTACADO) ========== -->
    <?php if ($proximaReserva): ?>
        <div class="row mb-5">
            <div class="col-12">
                <div class="card shadow-lg border-0" style="background: linear-gradient(135deg, rgba(10, 40, 116, 0.95) 0%, rgba(44, 100, 136, 0.95) 100%); color: white; border-radius: 16px; position: relative; overflow: hidden;">
                    
                    <!-- DECORACIÓN FONDO -->
                    <div style="position: absolute; top: -50px; right: -50px; width: 200px; height: 200px; background: rgba(255, 255, 255, 0.1); border-radius: 50%;"></div>
                    
                    <div class="card-body p-5" style="position: relative; z-index: 1;">
                        <div class="row align-items-center">
                            <div class="col-lg-8">
                                <small class="fw-bold text-white-50">📍 TU PRÓXIMA RESERVA</small>
                                <h3 class="fw-bold mb-2" style="font-size: 2rem;">
                                    🏛️ <?php echo htmlspecialchars($proximaReserva['espacio_nombre']); ?>
                                </h3>
                                
                                <div class="row g-4 mt-2">
                                    <div class="col-md-4">
                                        <small class="text-white-50">Fecha</small>
                                        <div class="fw-bold" style="font-size: 1.1rem;">
                                            📅 <?php 
                                                $dateObj = new DateTime($proximaReserva['fecha']);
                                                $diaSemana = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
                                                $dia = (int)$dateObj->format('N') - 1;
                                                echo $diaSemana[$dia] . ', ' . $dateObj->format('d/m');
                                            ?>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-white-50">Horario</small>
                                        <div class="fw-bold" style="font-size: 1.1rem;">
                                            🕐 <?php echo date('H:i', strtotime($proximaReserva['hora_inicio'])); ?> - <?php echo date('H:i', strtotime($proximaReserva['hora_fin'])); ?>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-white-50">Estado</small>
                                        <div class="fw-bold" style="font-size: 1.1rem;">
                                            <?php 
                                                if ($proximaReserva['aprobacion_estado'] === 'APROBADA') {
                                                    echo '✓ Confirmada';
                                                } else {
                                                    echo '⏳ Por aprobar';
                                                }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 text-center">
                                <div style="font-size: 4rem;">
                                    <?php 
                                        // Mapear ícono por tipo de espacio; usar heurística por nombre cuando no existe el campo en la tabla
                                        $tipos = ['AULA' => '📚', 'CUBICULO' => '📦', 'CUBÍCULO' => '📦', 'SALA' => '🏛️'];
                                        $tipoBase = strtoupper(trim($proximaReserva['espacio_tipo'] ?? ''));
                                        $nombreEspacio = strtoupper($proximaReserva['espacio_nombre'] ?? '');

                                        if ($tipoBase === '') {
                                            if (stripos($nombreEspacio, 'AULA') !== false) {
                                                $tipoBase = 'AULA';
                                            } elseif (stripos($nombreEspacio, 'CUBICULO') !== false || stripos($nombreEspacio, 'CUBÍCULO') !== false) {
                                                $tipoBase = 'CUBICULO';
                                            } elseif (stripos($nombreEspacio, 'SALA') !== false) {
                                                $tipoBase = 'SALA';
                                            }
                                        }

                                        $iconoTipo = $tipos[$tipoBase] ?? '📍';
                                        echo $iconoTipo;
                                    ?>
                                </div>
                                <div class="mt-3">
                                    <?php echo AforoVisualBar(0, $proximaReserva['aforo'], true); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row mb-5">
            <div class="col-12">
                <div class="card shadow-sm border-0 text-center py-5">
                    <div class="card-body">
                        <h4 class="mb-3" style="color: var(--pucesa-azul);">📭 No tienes reservas próximas</h4>
                        <p class="text-muted mb-4">¡Haz una reserva para comenzar!</p>
                        <a href="/biblioteca_pucesa/estudiante/reservar.php" class="btn btn-primary btn-lg fw-bold">
                            ➕ Hacer primera reserva
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ========== SECCIÓN 2: BADGES DE ESTADO ========== -->
    <div class="row g-4 mb-5">
        
        <!-- RESERVAS HOY -->
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-left: 5px solid #0dcaf0;">
                <div class="card-body text-center">
                    <div class="display-6 fw-bold text-info mb-2">
                        🗓️ <?php echo $reservasHoy; ?>
                    </div>
                    <small class="text-muted fw-bold">Reservas Hoy</small>
                </div>
            </div>
        </div>

        <!-- PENDIENTES DE APROBACIÓN -->
        <div class="col-md-6 col-lg-3">
            <a href="/biblioteca_pucesa/estudiante/mis_reservas.php" class="text-decoration-none">
                <div class="card shadow-sm border-0 h-100" style="border-left: 5px solid #ffc107;">
                    <div class="card-body text-center cursor-pointer">
                        <div class="display-6 fw-bold text-warning mb-2">
                            ⏳ <?php echo $pendientesAprobacion; ?>
                        </div>
                        <small class="text-muted fw-bold">Por Aprobar</small>
                    </div>
                </div>
            </a>
        </div>

        <!-- SANCIONES -->
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-left: 5px solid <?php echo $sanciones > 0 ? '#dc3545' : '#28a745'; ?>;">
                <div class="card-body text-center">
                    <div class="display-6 fw-bold mb-2" style="color: <?php echo $sanciones > 0 ? '#dc3545' : '#28a745'; ?>;">
                        <?php echo $sanciones > 0 ? '🚫' : '✓'; ?> <?php echo $sanciones; ?>
                    </div>
                    <small class="text-muted fw-bold">
                        <?php echo $sanciones > 0 ? 'Sanciones Activas' : 'Sin Sanciones'; ?>
                    </small>
                </div>
            </div>
        </div>

        <!-- TOTAL RESERVAS -->
        <div class="col-md-6 col-lg-3">
            <a href="/biblioteca_pucesa/estudiante/mis_reservas.php" class="text-decoration-none">
                <div class="card shadow-sm border-0 h-100" style="border-left: 5px solid #198754;">
                    <div class="card-body text-center cursor-pointer">
                        <div class="display-6 fw-bold text-success mb-2">
                            📊 <?php echo $estadisticas['total']; ?>
                        </div>
                        <small class="text-muted fw-bold">Total Reservas</small>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- ========== SECCIÓN 3: ESTADÍSTICAS PERSONALES ========== -->
    <div class="row g-4 mb-5">
        
        <!-- GRÁFICO DE ESTADO -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white fw-bold py-3">
                    📈 Tus Estadísticas
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center">
                            <span class="fw-bold">✓ Completadas</span>
                            <span class="badge bg-success"><?php echo $estadisticas['completadas']; ?></span>
                        </div>
                        <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center">
                            <span class="fw-bold">⏳ Pendientes Aprobación</span>
                            <span class="badge bg-warning"><?php echo $estadisticas['pendientes']; ?></span>
                        </div>
                        <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center">
                            <span class="fw-bold">✖ Rechazadas</span>
                            <span class="badge bg-danger"><?php echo $estadisticas['rechazadas']; ?></span>
                        </div>
                        <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center">
                            <span class="fw-bold">📊 Total</span>
                            <span class="badge bg-primary"><?php echo $estadisticas['total']; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ESPACIOS FAVORITOS -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white fw-bold py-3">
                    ⭐ Espacios Favoritos
                </div>
                <div class="card-body">
                    <?php if (empty($espaciosFavoritos)): ?>
                        <p class="text-muted text-center py-4">Sin reservas aún</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($espaciosFavoritos as $e): ?>
                                <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center">
                                    <span class="fw-bold">
                                        📦 <?php echo htmlspecialchars($e['nombre']); ?>
                                    </span>
                                    <span class="badge bg-info"><?php echo $e['veces']; ?> veces</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== SECCIÓN 4: ÚLTIMAS RESERVAS ========== -->
    <?php if (!empty($ultimasReservas)): ?>
        <div class="row mb-5">
            <div class="col-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-secondary text-white fw-bold py-3">
                        📋 Últimas Reservas
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($ultimasReservas as $r): 
                                $estadoColor = match($r['estado_reserva']) {
                                    'COMPLETADA' => 'success',
                                    'CANCELADA' => 'danger',
                                    'EN_USO' => 'info',
                                    default => 'warning'
                                };
                            ?>
                                <div class="col-md-4">
                                    <div class="card border-0" style="border-left: 5px solid #6c757d;">
                                        <div class="card-body">
                                            <h6 class="fw-bold mb-2" style="color: var(--pucesa-azul);">
                                                📦 <?php echo htmlspecialchars($r['espacio_nombre']); ?>
                                            </h6>
                                            <small class="d-block text-muted mb-2">
                                                📅 <?php echo date('d/m/Y', strtotime($r['fecha'])); ?>
                                            </small>
                                            <small class="d-block text-muted mb-3">
                                                🕐 <?php echo date('H:i', strtotime($r['hora_inicio'])); ?> - <?php echo date('H:i', strtotime($r['hora_fin'])); ?>
                                            </small>
                                            <span class="badge bg-<?php echo $estadoColor; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $r['estado_reserva'])); ?>
                                            </span>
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

    <!-- ========== SECCIÓN 5: ADVERTENCIA DE SANCIONES ========== -->
    <?php if ($sanciones > 0): ?>
        <div class="row mb-5">
            <div class="col-12">
                <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 12px;">
                    <strong>🚫 ¡ATENCIÓN! Tienes <?php echo $sanciones; ?> sanción(es) activa(s)</strong>
                    <br>
                    <small><?php echo htmlspecialchars($razonSanciones); ?></small>
                    <br><br>
                    <small>Las sanciones pueden afectar tus futuras reservas. Contacta con administración para más información.</small>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ========== BOTONES DE ACCIÓN RÁPIDA ========== -->
    <div class="row g-3 mb-5">
        <div class="col-md-6 col-lg-3">
            <a href="/biblioteca_pucesa/estudiante/reservar.php" class="btn btn-primary w-100 btn-lg fw-bold py-3">
                ➕ Nueva Reserva
            </a>
        </div>
        <div class="col-md-6 col-lg-3">
            <a href="/biblioteca_pucesa/estudiante/mis_reservas.php" class="btn btn-info w-100 btn-lg fw-bold py-3">
                📋 Mis Reservas
            </a>
        </div>
        <div class="col-md-6 col-lg-3">
            <a href="/biblioteca_pucesa/logout.php" class="btn btn-outline-secondary w-100 btn-lg fw-bold py-3">
                🚪 Cerrar Sesión
            </a>
        </div>
        <div class="col-md-6 col-lg-3">
            <button type="button" class="btn btn-outline-primary w-100 btn-lg fw-bold py-3" 
                    data-bs-toggle="modal" data-bs-target="#modalPerfil">
                👤 Mi Perfil
            </button>
        </div>
    </div>

</div>

<!-- MODAL PERFIL -->
<div class="modal fade" id="modalPerfil" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">👤 Mi Perfil</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #0A2874, #2C6488); border-radius: 50%; margin: 0 auto; display: flex; align-items: center; justify-content: center; font-size: 2.5rem;">
                        👤
                    </div>
                </div>
                <div class="list-group list-group-flush">
                    <div class="list-group-item px-0 py-2">
                        <small class="text-muted">Nombre Completo</small>
                        <div class="fw-bold"><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></div>
                    </div>
                    <div class="list-group-item px-0 py-2">
                        <small class="text-muted">Email</small>
                        <div class="fw-bold"><?php echo htmlspecialchars($usuario['email']); ?></div>
                    </div>
                    <?php if (!empty($usuario['carrera'])): ?>
                        <div class="list-group-item px-0 py-2">
                            <small class="text-muted">Carrera</small>
                            <div class="fw-bold"><?php echo htmlspecialchars($usuario['carrera']); ?></div>
                        </div>
                    <?php endif; ?>
                    <div class="list-group-item px-0 py-2">
                        <small class="text-muted">Usuario desde</small>
                        <div class="fw-bold">
                            <?php echo date('d/m/Y', strtotime($usuario['created_at'])); ?>
                        </div>
                    </div>
                </div>
            </div>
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
        transform: translateY(-4px);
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

    .display-6 {
        font-family: 'Roboto', sans-serif;
        letter-spacing: -1px;
    }

    .cursor-pointer {
        cursor: pointer;
    }

    .text-white-50 {
        color: rgba(255, 255, 255, 0.7) !important;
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
