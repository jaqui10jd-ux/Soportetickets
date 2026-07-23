<?php
/**
 * Cierra la sesión del usuario y redirige al inicio público.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Limpia las variables de sesión.
$_SESSION = [];

// Elimina la cookie de sesión si existe.
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

// Destruye la sesión.
session_destroy();

header('Location: index.php');
exit;
