<?php
/**
 * Cierra la sesión del usuario y redirige al inicio público.
 *
 * Portado a PHP 5.2.6: session_status() reemplazado por session_id(),
 * short array reemplazado por array(), setcookie con options array
 * reemplazado por parámetros individuales (PHP 5.2 no soporta options array).
 */

if (session_id() === '') {
    session_start();
}

// Limpia las variables de sesión.
$_SESSION = array();

// Elimina la cookie de sesión si existe.
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destruye la sesión.
session_destroy();

header('Location: index.php');
exit;