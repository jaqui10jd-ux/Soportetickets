<?php
/**
 * Autenticación simple basada en sesiones PHP.
 *
 * Incluye este archivo al inicio de cualquier página protegida con
 * require_once 'includes/auth.php'; y luego llama requerirAuth();
 */

// Inicia la sesión si aún no está activa.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verifica si el usuario está autenticado.
 *
 * @return bool
 */
function estaAutenticado(): bool
{
    return isset($_SESSION['autenticado']) && $_SESSION['autenticado'] === true;
}

/**
 * Requiere autenticación. Si no está autenticado redirige a login.php.
 *
 * @return void
 */
function requerirAuth(): void
{
    if (!estaAutenticado()) {
        header('Location: login.php');
        exit;
    }
}
