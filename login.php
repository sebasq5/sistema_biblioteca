<?php
/**
 * login.php — Login SRB con DISEÑO TAILWIND MODERNO
 * Mantiene toda la lógica original pero con UI avanzada.
 */

session_start();

// Redirección si ya hay sesión activa
if (isset($_SESSION['usuario_id']) && isset($_SESSION['rol_nombre'])) {
    if ($_SESSION['rol_nombre'] === 'ADMIN') {
        header('Location: /biblioteca_pucesa/admin/dashboard.php');
        exit;
    } elseif ($_SESSION['rol_nombre'] === 'ESTUDIANTE') {
        header('Location: /biblioteca_pucesa/estudiante/dashboard.php');
        exit;
    }
}

require_once __DIR__ . '/includes/conexion.php';

$errores = [];
$old_email = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $old_email = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');

    // Validaciones
    if ($email === '' || $password === '') {
        $errores[] = "Todos los campos son obligatorios.";
    }

    if ($email !== '' && !preg_match('/^[A-Za-z0-9._%+-]+@pucesa\.edu\.ec$/', $email)) {
        $errores[] = "El correo debe ser institucional (@pucesa.edu.ec).";
    }

    if (empty($errores)) {
        try {
            $stmt = $conexion->prepare("
                SELECT u.id, u.role_id, u.nombre, u.apellido, u.email,
                       u.password_hash, r.nombre AS rol_nombre
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.role_id
                WHERE u.email = :email AND u.estado = 'ACTIVO'
                LIMIT 1
            ");
            $stmt->execute(['email' => $email]);
            $row = $stmt->fetch();

            if ($row && password_verify($password, $row['password_hash'])) {

                $_SESSION['usuario_id'] = (int)$row['id'];
                $_SESSION['rol_id'] = (int)$row['role_id'];
                $_SESSION['rol_nombre'] = $row['rol_nombre'];
                $_SESSION['usuario_nombre'] = $row['nombre'] . " " . $row['apellido'];
                $_SESSION['usuario_email'] = $row['email'];
                $_SESSION['login_time'] = time();

                if ($row['rol_nombre'] === 'ADMIN') {
                    header('Location: /biblioteca_pucesa/admin/dashboard.php');
                } else {
                    header('Location: /biblioteca_pucesa/estudiante/dashboard.php');
                }
                exit;

            } else {
                $errores[] = "Credenciales inválidas o usuario inactivo.";
            }
        } catch (PDOException $e) {
            error_log("Error en login: " . $e->getMessage());
            $errores[] = "Error interno. Intente más tarde.";
        }
    }
}
?>
<!doctype html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso SRB | PUCESA</title>
    <link rel="icon" href="/biblioteca_pucesa/assets/logo.jpeg" type="image/jpeg">

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', sans-serif; }

        .login-container {
            background: linear-gradient(135deg, #001122 0%, #003366 25%, #004080 50%, #0066cc 75%, #0080ff 100%);
            min-height: 100%;
            overflow: hidden;
            position: relative;
        }

        .floating-shape {
            position: absolute;
            border-radius: 50%;
            opacity: 0.15;
            animation: float 10s ease-in-out infinite;
        }
        .floating-shape:nth-child(1){ width:130px;height:130px;top:10%;left:8%;background:#FFD700; }
        .floating-shape:nth-child(2){ width:90px;height:90px;bottom:10%;right:10%;background:#004aad; }
        .floating-shape:nth-child(3){ width:150px;height:150px;top:50%;left:60%;background:#00a6ff; }

        @keyframes float {
            0%,100% { transform: translateY(0) rotate(0); }
            50%     { transform: translateY(-25px) rotate(20deg); }
        }

        .login-card {
            background: rgba(255,255,255,0.98);
            backdrop-filter: blur(20px);
            border-radius: 1.5rem;
            padding: 2.5rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            animation: slideUp .8s ease-out;
        }

        @keyframes slideUp {
            from { opacity:0; transform:translateY(20px); }
            to   { opacity:1; transform:translateY(0); }
        }

        .input-field {
            padding-left: 3rem;
        }

        .input-icon {
            position:absolute; left:1rem; top:50%; transform:translateY(-50%);
            width:1.3rem; height:1.3rem; color:#6b7280;
        }
    </style>
</head>

<body class="h-full">
<div class="login-container flex items-center justify-center p-4">

    <!-- Shapes animadas -->
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>

    <div class="login-card w-full max-w-md relative z-10">

        <div class="text-center mb-8">
            <h1 class="text-3xl font-extrabold text-[#003366]">Sistema SRB</h1>
            <p class="text-gray-600 mt-1">Reservas de Cubículos – PUCESA</p>
        </div>

        <!-- ERROR -->
        <?php if (!empty($errores)): ?>
            <div class="bg-red-100 text-red-700 border border-red-300 p-3 rounded-lg mb-5 text-sm">
                <?php echo implode('<br>', array_map(fn($e)=>htmlspecialchars($e,ENT_QUOTES,'UTF-8'), $errores)); ?>
            </div>
        <?php endif; ?>

        <!-- FORM -->
        <form method="POST" class="space-y-6">

            <!-- EMAIL -->
            <div class="relative">
                <input 
                    type="email" 
                    name="email"
                    placeholder="usuario@pucesa.edu.ec"
                    value="<?= $old_email ?>"
                    required
                    class="input-field w-full border border-gray-300 rounded-xl py-3 focus:ring-2 focus:ring-yellow-300 focus:border-yellow-400"
                >
                <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 
                          0V12a9 9 0 10-9 9m4.5-1.206a8.959 
                          8.959 0 01-4.5 1.207"/>
                </svg>
            </div>

            <!-- PASSWORD -->
            <div class="relative">
                <input 
                    type="password" 
                    name="password" 
                    placeholder="Contraseña"
                    required
                    class="input-field w-full border border-gray-300 rounded-xl py-3 focus:ring-2 focus:ring-yellow-300 focus:border-yellow-400"
                >
                <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 15v2m-6 4h12a2 
                          2 0 002-2v-6a2 2 0 00-2-2H6a2 2 
                          0 00-2 2v6a2 2 0 002 2zm10-10V7a4 
                          4 0 00-8 0v4h8z"/>
                </svg>
            </div>

            <!-- SUBMIT -->
            <button 
                type="submit"
                class="w-full bg-gradient-to-r from-yellow-400 to-yellow-300 text-[#003366] font-bold py-3 rounded-xl shadow-lg hover:shadow-2xl hover:scale-[1.02] transition"
            >Iniciar Sesión</button>

            <div class="text-center mt-2">
                <a href="index.php" class="text-[#FFD700] hover:underline">&larr; Volver al Inicio</a>
            </div>

        </form>
    </div>
</div>
</body>
</html>
