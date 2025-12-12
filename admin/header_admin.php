<?php
/**
 * admin/header_admin.php
 * Header unificado para panel de administración (Bootstrap 5 + estilos PUCE-SA)
 */
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once __DIR__ . '/../includes/conexion.php';

$adminNombre = $_SESSION['usuario_nombre'] ?? 'Administrador';

// Contador de reservas pendientes de aprobación
$pendientesAprobacion = 0;
try {
  $stmtHdr = $conexion->query("SELECT COUNT(*) FROM reservas WHERE aprobacion_estado = 'PENDIENTE'");
  $pendientesAprobacion = (int)$stmtHdr->fetchColumn();
} catch (Throwable $e) {
  $pendientesAprobacion = 0;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo $pageTitle ?? 'Panel Admin'; ?> | SRB</title>
    <link rel="icon" href="/biblioteca_pucesa/assets/logo.jpeg" type="image/jpeg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="/biblioteca_pucesa/css/estilos.css" />
</head>
<body class="bg-light">

<header>
  <nav class="navbar-puce navbar navbar-expand-lg">
    <div class="container-fluid">
      <a class="brand" href="/biblioteca_pucesa/admin/dashboard.php">SRB Admin</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navAdmin" aria-controls="navAdmin" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon" style="filter:invert(1);"></span>
      </button>
      <div class="collapse navbar-collapse" id="navAdmin">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/admin/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/admin/espacios.php">Espacios</a></li>
          <li class="nav-item">
            <a class="nav-link" href="/biblioteca_pucesa/admin/reservas_pendientes.php">
              Pendientes
              <?php if ($pendientesAprobacion > 0): ?>
                <span class="badge rounded-pill text-bg-danger align-text-top ms-1"><?php echo $pendientesAprobacion; ?></span>
              <?php endif; ?>
            </a>
          </li>
          <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/admin/reservas_activas.php">Reservas Activas</a></li>
          <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/admin/horarios.php">Horarios</a></li>

          <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/admin/sanciones.php">Sanciones</a></li>
          <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/admin/reportes.php">Reportes</a></li>
        </ul>
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
          <li class="nav-item">
            <span class="navbar-text me-3" style="color:var(--puce-blanco);font-weight:500;">
              <?php echo htmlspecialchars($adminNombre, ENT_QUOTES, 'UTF-8'); ?>
            </span>
          </li>
          <li class="nav-item">
            <a class="btn btn-sm btn-outline-puce" href="/biblioteca_pucesa/logout.php">Salir</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>
</header>
