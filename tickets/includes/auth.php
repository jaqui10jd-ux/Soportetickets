<?php
/**
 * Autenticación y autorización basada en sesiones PHP.
 *
 * Incluye este archivo al inicio de cualquier página protegida con
 * require_once 'includes/auth.php'; y luego llama requerirAuth() o
 * requerirRol([...]) según corresponda.
 *
 * Datos guardados en sesión al autenticar:
 *   $_SESSION['autenticado']    bool
 *   $_SESSION['usuario_id']     int
 *   $_SESSION['usuario']        string   (login)
 *   $_SESSION['nombre_completo'] string
 *   $_SESSION['rol_id']         int
 *   $_SESSION['rol_nombre']     string
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verifica si el usuario está autenticado.
 */
function estaAutenticado(): bool
{
    return isset($_SESSION['autenticado']) && $_SESSION['autenticado'] === true;
}

/**
 * Requiere autenticación. Si no está autenticado redirige a login.php.
 */
function requerirAuth(): void
{
    if (!estaAutenticado()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Devuelve el usuario actual almacenado en sesión, o null si no está autenticado.
 *
 * @return array|null
 */
function usuarioActual(): ?array
{
    if (!estaAutenticado()) {
        return null;
    }
    return [
        'id'             => $_SESSION['usuario_id']     ?? 0,
        'usuario'        => $_SESSION['usuario']        ?? '',
        'nombre_completo'=> $_SESSION['nombre_completo']?? '',
        'rol_id'         => $_SESSION['rol_id']         ?? 0,
        'rol_nombre'     => $_SESSION['rol_nombre']     ?? '',
    ];
}

/**
 * Devuelve true si el usuario actual tiene rol Administrador o Jefe de Informática
 * (ambos tienen permisos plenos en el sistema).
 */
function esAdministrador(): bool
{
    $u = usuarioActual();
    if (!$u) {
        return false;
    }
    return in_array($u['rol_nombre'], ['Administrador', 'Jefe de Informática'], true);
}

/**
 * Requiere que el usuario actual tenga uno de los roles indicados.
 * Si no está autenticado, redirige a login.php.
 * Si está autenticado pero no tiene el rol, redirige a admin.php con error 403.
 *
 * @param string|array $roles Nombre del rol o arreglo de nombres de rol permitidos.
 */
function requerirRol($roles): void
{
    requerirAuth();

    $rolesPermitidos = is_array($roles) ? $roles : [$roles];
    $u = usuarioActual();

    if (!in_array($u['rol_nombre'], $rolesPermitidos, true)) {
        http_response_code(403);
        $_SESSION['error_auth'] = 'No tienes permisos para acceder a esa sección.';
        header('Location: admin.php');
        exit;
    }
}