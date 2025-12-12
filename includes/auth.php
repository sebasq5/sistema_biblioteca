<?php
/**
 * includes/auth.php
 * Sistema unificado de autenticación y autorización para SRB.
 * Compatible con:
 *  - requireAuth()
 *  - requireRole(['ADMIN'])
 *  - verificarSesion()
 *  - verificarRol('ADMIN')
 */

// ---------------------------------------------------------
// INICIAR SESIÓN (si no está iniciada)
// ---------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---------------------------------------------------------
// FUNCIONES BASE
// ---------------------------------------------------------

/**
 * Verifica si el usuario ha iniciado sesión.
 * @return bool
 */
function isAuthenticated(): bool {
    return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
}

/**
 * Obtiene el rol actual del usuario (string) o null si no existe.
 * El rol debe estar guardado como $_SESSION['rol_nombre'].
 * @return string|null
 */
function currentRole(): ?string {
    return $_SESSION['rol_nombre'] ?? null;
}

// ---------------------------------------------------------
// AUTENTICACIÓN
// ---------------------------------------------------------

/**
 * Obliga a que el usuario esté autenticado.
 * Si no, redirige al login.php
 */
function requireAuth(): void {
    if (!isAuthenticated()) {
        header('Location: /biblioteca_pucesa/login.php');
        exit;
    }
}

/**
 * Verifica solo que haya sesión activa (igual que arriba pero usado en tu proyecto).
 */
function verificarSesion(): void {
    if (!isAuthenticated()) {
        header('Location: /biblioteca_pucesa/login.php');
        exit;
    }
}

// ---------------------------------------------------------
// AUTORIZACIÓN POR ROL (dos sistemas compatibles)
// ---------------------------------------------------------

/**
 * Requiere que el usuario tenga alguno de los roles permitidos.
 * Compatible con requireRole(['ADMIN'])
 */
function requireRole(array $roles): void {
    requireAuth();
    $rol = currentRole();
    if ($rol === null || !in_array($rol, $roles, true)) {
        header('Location: /biblioteca_pucesa/index.php');
        exit;
    }
}

/**
 * Versión clásica usada en tu proyecto.
 * Ejemplo: verificarRol('ADMIN')
 */
function verificarRol(string $rolRequerido): void {
    verificarSesion();
    $rolActual = currentRole();
    if ($rolActual !== $rolRequerido) {
        header('Location: /biblioteca_pucesa/index.php');
        exit;
    }
}

// ---------------------------------------------------------
// Cerrar sesión
// ---------------------------------------------------------

/**
 * Cierra sesión completamente.
 */
function logout(): void {
    if (session_status() !== PHP_SESSION_NONE) {

        // Limpiar la sesión
        $_SESSION = [];

        // Borrar cookie de sesión
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }
}
?>
