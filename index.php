<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/**
 * index.php - Landing oficial del Sistema SRB
 * Usa únicamente header_public.php y footer_public.php
 * NO usa header.php
 */

// Redirección automática si ya hay sesión activa
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (isset($_SESSION['usuario_id']) && isset($_SESSION['rol_nombre'])) {
    if ($_SESSION['rol_nombre'] === 'ADMIN') {
        header('Location: /biblioteca_pucesa/admin/dashboard.php');
        exit;
    } elseif ($_SESSION['rol_nombre'] === 'ESTUDIANTE') {
        header('Location: /biblioteca_pucesa/estudiante/dashboard.php');
        exit;
    }
}

require __DIR__ . '/includes/header_public.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SRB | Sistema de Reservas de Cubículos</title>
    <link rel="icon" href="/biblioteca_pucesa/assets/logo.jpeg" type="image/jpeg">

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', sans-serif; }
        .custom-shadow { box-shadow: 0 10px 25px rgba(0, 51, 102, 0.1); }
        .gradient-bg { background: linear-gradient(135deg, #003366 0%, #004080 100%); }
        .hover-lift { transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .hover-lift:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0, 51, 102, 0.15); }
    </style>
</head>

<body class="bg-gray-50">

<!-- HERO SECTION -->
<section id="inicio" class="gradient-bg text-white py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid lg:grid-cols-2 gap-12 items-center">
            
            <!-- Texto Hero -->
            <div class="space-y-8">
                <h1 id="hero-title" class="text-5xl lg:text-6xl font-bold leading-tight">
                    Reserva tu cubículo de estudio en segundos
                </h1>

                <p id="hero-subtitle" class="text-xl text-blue-100 leading-relaxed">
                    Accede al sistema de reservas más eficiente de tu universidad. Encuentra y reserva el espacio perfecto para estudiar.
                </p>

                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="/biblioteca_pucesa/login.php"
                       class="px-8 py-4 rounded-full font-semibold text-blue-900 transition-all duration-300 hover:shadow-xl transform hover:scale-105"
                       style="background-color: #FFCC00;">
                        Comenzar ahora
                    </a>

                    <a href="#beneficios"
                       class="px-8 py-4 rounded-full font-semibold border-2 border-white text-white hover:bg-white hover:text-blue-900 transition-all duration-300">
                        Ver demo
                    </a>
                </div>
            </div>

            <!-- Ilustración -->
            <div class="flex justify-center">
                <div class="w-full max-w-md">
                    <svg viewBox="0 0 400 300" class="w-full h-auto">
                        <rect x="50" y="120" width="300" height="150" rx="10" fill="#F4F5F7" stroke="#003366" stroke-width="2"/>
                        <rect x="80" y="140" width="15" height="100" fill="#003366"/>
                        <rect x="120" y="140" width="15" height="100" fill="#003366"/>
                        <rect x="160" y="140" width="15" height="100" fill="#003366"/>
                        <rect x="200" y="140" width="15" height="100" fill="#003366"/>
                        <rect x="240" y="140" width="15" height="100" fill="#003366"/>
                        <rect x="280" y="140" width="15" height="100" fill="#003366"/>
                        <polygon points="40,120 200,60 360,120" fill="#003366"/>
                        <rect x="100" y="160" width="20" height="25" fill="#FFCC00" opacity="0.8"/>
                        <rect x="140" y="160" width="20" height="25" fill="#FFCC00" opacity="0.8"/>
                        <rect x="180" y="160" width="20" height="25" fill="#FFCC00" opacity="0.8"/>
                        <rect x="220" y="160" width="20" height="25" fill="#FFCC00" opacity="0.8"/>
                        <rect x="260" y="160" width="20" height="25" fill="#FFCC00" opacity="0.8"/>
                        <rect x="185" y="200" width="30" height="40" fill="#003366"/>
                        <circle cx="205" cy="220" r="2" fill="#FFCC00"/>
                        <circle cx="150" cy="250" r="8" fill="#FFCC00"/>
                        <rect x="145" y="258" width="10" height="15" fill="#003366"/>
                        <circle cx="250" cy="250" r="8" fill="#FFCC00"/>
                        <rect x="245" y="258" width="10" height="15" fill="#003366"/>
                        <rect x="320" y="80" width="12" height="8" fill="#FFCC00" transform="rotate(15 326 84)"/>
                        <rect x="340" y="100" width="12" height="8" fill="#003366" transform="rotate(-10 346 104)"/>
                        <rect x="360" y="90" width="12" height="8" fill="#FFCC00" transform="rotate(25 366 94)"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- BENEFICIOS -->
<section id="beneficios" class="py-20 bg-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="text-center mb-16">
            <h2 class="text-4xl font-bold mb-4" style="color:#003366;">¿Por qué elegir nuestro sistema?</h2>
            <p class="text-xl text-gray-600 max-w-3xl mx-auto">Diseñado específicamente para estudiantes universitarios que buscan eficiencia y comodidad.</p>
        </div>

        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">

            <!-- Benefit 1 -->
            <div class="bg-white p-8 rounded-2xl text-center hover-lift">
                <div class="w-16 h-16 mx-auto mb-6 rounded-full flex items-center justify-center" style="background-color:#FFCC00;">
                    <svg class="w-8 h-8" style="color:#003366;" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-3" style="color:#003366;">Rapidez</h3>
                <p class="text-gray-600">Reserva en menos de 30 segundos. Sin complicaciones.</p>
            </div>

            <!-- Benefit 2 -->
            <div class="bg-white p-8 rounded-2xl text-center hover-lift">
                <div class="w-16 h-16 mx-auto mb-6 rounded-full flex items-center justify-center" style="background-color:#FFCC00;">
                    <svg class="w-8 h-8" style="color:#003366;" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-3" style="color:#003366;">Organización</h3>
                <p class="text-gray-600">Gestiona tus reservas en un mismo lugar.</p>
            </div>

            <!-- Benefit 3 -->
            <div class="bg-white p-8 rounded-2xl text-center hover-lift">
                <div class="w-16 h-16 mx-auto mb-6 rounded-full flex items-center justify-center" style="background-color:#FFCC00;">
                    <svg class="w-8 h-8" style="color:#003366;" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-3" style="color:#003366;">Tiempo Real</h3>
                <p class="text-gray-600">Disponibilidad actualizada al instante.</p>
            </div>

            <!-- Benefit 4 -->
            <div class="bg-white p-8 rounded-2xl text-center hover-lift">
                <div class="w-16 h-16 mx-auto mb-6 rounded-full flex items-center justify-center" style="background-color:#FFCC00;">
                    <svg class="w-8 h-8" style="color:#003366;" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-3" style="color:#003366;">Acceso Universal</h3>
                <p class="text-gray-600">Funciona en cualquier dispositivo.</p>
            </div>

        </div>
    </div>
</section>


<!-- CÓMO FUNCIONA -->
<section id="como-funciona" class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="text-center mb-16">
            <h2 class="text-4xl font-bold mb-4" style="color:#003366;">Cómo funciona</h2>
            <p class="text-xl text-gray-600 max-w-3xl mx-auto">Tres simples pasos para reservar tu espacio ideal.</p>
        </div>

        <div class="grid md:grid-cols-3 gap-12">

            <!-- PASO 1 -->
            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 rounded-full flex items-center justify-center text-2xl font-bold text-white" style="background-color:#003366;">1</div>
                <h3 class="text-2xl font-semibold mb-4" style="color:#003366;">Inicia sesión</h3>
                <p class="text-gray-600 text-lg">Accede con tu cuenta institucional.</p>
            </div>

            <!-- PASO 2 -->
            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 rounded-full flex items-center justify-center text-2xl font-bold text-white" style="background-color:#003366;">2</div>
                <h3 class="text-2xl font-semibold mb-4" style="color:#003366;">Elige cubículo</h3>
                <p class="text-gray-600 text-lg">Explora espacios disponibles.</p>
            </div>

            <!-- PASO 3 -->
            <div class="text-center">
                <div class="w-20 h-20 mx-auto mb-6 rounded-full flex items-center justify-center text-2xl font-bold" style="background-color:#FFCC00;color:#003366;">3</div>
                <h3 class="text-2xl font-semibold mb-4" style="color:#003366;">Reserva</h3>
                <p class="text-gray-600 text-lg">Confirma y listo para estudiar.</p>
            </div>

        </div>

        <div class="text-center mt-12">
            <a href="/biblioteca_pucesa/login.php"
               class="px-10 py-4 rounded-full font-semibold text-white text-lg transition-all duration-300 hover:shadow-xl transform hover:scale-105"
               style="background-color:#003366;">
                Comenzar ahora
            </a>
        </div>
    </div>
</section>

<?php
require __DIR__ . '/includes/footer_public.php';
?>

</body>
</html>
