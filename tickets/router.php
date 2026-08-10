<?php
/**
 * Router simple para el servidor integrado de PHP.
 * Redirige / a /index.php y sirve archivos estáticos si existen.
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = urldecode($uri);
$public = dirname(__FILE__);
$file = $public . $uri;

// Si pide la raíz, servir index.php
if ($uri === '/' || $uri === '') {
    $file = $public . '/index.php';
}

// Si es un archivo existente (CSS, JS, imagen, etc.), servirlo directamente
if (file_exists($file) && is_file($file)) {
    return false;
}

// Si es una ruta de PHP existente, servirla
if (file_exists($file) && is_file($file) && pathinfo($file, PATHINFO_EXTENSION) === 'php') {
    require $file;
    return true;
}

// Para cualquier otra ruta, pasar al index.php (modo front controller)
if (file_exists($public . '/index.php')) {
    require $public . '/index.php';
} else {
    header('HTTP/1.1 404 Not Found');
    echo 'No se encontró el recurso solicitado.';
}

return true;
