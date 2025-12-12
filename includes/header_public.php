<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$rol = $_SESSION['rol_nombre'] ?? null;
$usuarioNombre = $_SESSION['usuario_nombre'] ?? '';
?>
<!-- Public Header (Tailwind) -->
<header class="bg-white custom-shadow sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center py-4">
      <!-- Logo -->
      <div class="flex items-center gap-3">
        <img src="/biblioteca_pucesa/assets/logo.jpeg" alt="SRB Logo" style="height: 50px; width: auto; border-radius: 4px;">
        <div>
          <h1 class="text-xl font-bold" style="color:#003366;">SRB</h1>
          <p class="text-xs text-gray-600">Sistema de Reservas</p>
        </div>
      </div>
      <!-- Navigation (anchors for landing) -->
      <nav class="hidden md:flex items-center space-x-8">
        <a href="#inicio" class="text-gray-700 hover:text-blue-900 font-medium transition-colors">Inicio</a>
        <a href="#beneficios" class="text-gray-700 hover:text-blue-900 font-medium transition-colors">Beneficios</a>
        <a href="#como-funciona" class="text-gray-700 hover:text-blue-900 font-medium transition-colors">Cómo funciona</a>
        <a href="#contacto" class="text-gray-700 hover:text-blue-900 font-medium transition-colors">Contacto</a>
      </nav>
      <!-- Right actions -->
      <div class="flex items-center gap-3">
        <?php if ($rol): ?>
          <span class="hidden sm:inline text-sm text-gray-600 font-medium"><?php echo htmlspecialchars($usuarioNombre, ENT_QUOTES, 'UTF-8'); ?></span>
          <a href="/biblioteca_pucesa/logout.php" class="px-4 py-2 rounded-full font-semibold text-white transition-all duration-300 hover:shadow-lg" style="background-color:#003366;">Salir</a>
        <?php else: ?>
          <a id="login-btn" href="/biblioteca_pucesa/login.php" class="px-6 py-2 rounded-full font-semibold text-white transition-all duration-300 hover:shadow-lg transform hover:scale-105" style="background-color:#FFCC00;color:#003366;">Iniciar sesión</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>
