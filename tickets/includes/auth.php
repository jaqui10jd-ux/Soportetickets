<?php
/**
 * Autenticación y autorización basada en sesiones PHP.
 *
 * Incluye este archivo al inicio de cualquier página protegida con
 * require_once 'includes/auth.php'; y luego llama requerirAuth() o
 * requerirRol(array(...)) según corresponda.
 *
 * Portado a PHP 5.2.6: session_status()/PHP_SESSION_NONE reemplazados por
 * session_id() === ''; http_response_code() reemplazado por header();
 * type hints de retorno eliminados.
 */

if (session_id() === '') {
    session_start();
}

/**
 * Verifica si el usuario está autenticado.
 */
function estaAutenticado()
{
    return isset($_SESSION['autenticado']) && $_SESSION['autenticado'] === true;
}

/**
 * Requiere autenticación. Si no está autenticado redirige a login.php.
 */
function requerirAuth()
{
    if (!estaAutenticado()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Devuelve el usuario actual almacenado en sesión, o null si no está autenticado.
 */
function usuarioActual()
{
    if (!estaAutenticado()) {
        return null;
    }
    return array(
        'id'             => isset($_SESSION['usuario_id'])      ? $_SESSION['usuario_id']      : 0,
        'usuario'        => isset($_SESSION['usuario'])         ? $_SESSION['usuario']         : '',
        'nombre_completo'=> isset($_SESSION['nombre_completo']) ? $_SESSION['nombre_completo'] : '',
        'rol_id'         => isset($_SESSION['rol_id'])          ? $_SESSION['rol_id']          : 0,
        'rol_nombre'     => isset($_SESSION['rol_nombre'])      ? $_SESSION['rol_nombre']      : '',
    );
}

/**
 * Devuelve true si el usuario actual tiene rol Administrador o Jefe de Informática.
 */
function esAdministrador()
{
    $u = usuarioActual();
    if (!$u) {
        return false;
    }
    return in_array($u['rol_nombre'], array('Administrador', 'Jefe de Informática'), true);
}

/**
 * Requiere que el usuario actual tenga uno de los roles indicados.
 */
function requerirRol($roles)
{
    requerirAuth();

    $rolesPermitidos = is_array($roles) ? $roles : array($roles);
    $u = usuarioActual();

    if (!in_array($u['rol_nombre'], $rolesPermitidos, true)) {
        header('HTTP/1.1 403 Forbidden');
        $_SESSION['error_auth'] = 'No tienes permisos para acceder a esa sección.';
        header('Location: admin.php');
        exit;
    }
}