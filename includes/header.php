<?php
/**
 * includes/header.php
 * Estructura base (head + navbar) para vistas autenticadas.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$rol = $_SESSION['rol_nombre'] ?? null;
$pageTitle = $pageTitle ?? 'SRB';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($pageTitle); ?> | SRB</title>
  <link rel="icon" href="/biblioteca_pucesa/assets/logo.jpeg" type="image/jpeg">

  <!-- Bootstrap + Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

  <!-- Estilos propios -->
  <link rel="stylesheet" href="/biblioteca_pucesa/css/estilos.css">
  <link rel="stylesheet" href="/biblioteca_pucesa/css/pucsa.css">
</head>
<body>
<header>
  <nav class="navbar-puce navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
      <!-- HU-01: Logo como botón de dashboard -->
      <a class="navbar-brand d-flex align-items-center gap-2" href="/biblioteca_pucesa/<?php echo $rol === 'ADMIN' ? 'admin/dashboard.php' : ($rol === 'ESTUDIANTE' ? 'estudiante/dashboard.php' : 'index.php'); ?>" title="Volver al dashboard">
        <img src="/biblioteca_pucesa/assets/logo.jpeg" alt="SRB Logo" style="height: 38px; width: auto; border-radius: 6px;">
        <span class="fw-semibold">SRB</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navSRB" aria-controls="navSRB" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navSRB">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/index.php">Inicio</a></li>
          <?php if ($rol === 'ESTUDIANTE'): ?>
            <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/estudiante/reservar.php">Reservar</a></li>
            <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/estudiante/mis_reservas.php">Mis Reservas</a></li>
          <?php elseif ($rol === 'ADMIN'): ?>
            <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/admin/dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/admin/cubiculos.php">Cubículos</a></li>
            <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/admin/aulas.php">Aulas</a></li>
            <li class="nav-item"><a class="nav-link" href="/biblioteca_pucesa/admin/reservas_activas.php">Reservas Hoy</a></li>
          <?php endif; ?>
        </ul>
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
          <?php if ($rol): ?>
            <li class="nav-item"><span class="navbar-text me-3 fw-semibold text-white">
              <?php echo htmlspecialchars($_SESSION['usuario_nombre'] ?? ''); ?>
            </span></li>
            <li class="nav-item"><a class="btn btn-sm btn-outline-light" href="/biblioteca_pucesa/logout.php">Salir</a></li>
          <?php else: ?>
            <li class="nav-item"><a class="btn btn-sm btn-light" href="/biblioteca_pucesa/login.php">Iniciar Sesión</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>
</header>
