<?php
/**
 * Capa de compatibilidad para PHP 5.2.6.
 *
 * - Define sha256_password_hash() SIEMPRE (en cualquier version de PHP),
 *   para que los scripts de reseteo/admin produzcan hashes en formato
 *   $sha256$<salt>$<hash> de forma consistente, sin depender de si
 *   password_hash nativo existe o no.
 * - Define password_hash() solo si no existe nativo (PHP < 5.5), como
 *   polyfill que delega a sha256_password_hash().
 * - Define password_verify() solo si no existe nativo. Soporta:
 *     * Nuestro formato $sha256$<salt>$<hash>
 *     * Bcrypt $2a$/$2x$/$2y$ (si CRYPT_BLOWFISH esta disponible)
 *
 * Importante: en PHP 8.x local, password_hash y password_verify existen
 * nativamente, asi que los polyfills no se cargan. Para que los scripts
 * de administracion (regenerar_password.php, reset_web.php) produzcan
 * SIEMPRE hashes sha256 (los unicos que prod puede verificar), deben
 * llamar a sha256_password_hash() explicitamente, no a password_hash().
 */

if (!defined('PASSWORD_BCRYPT')) {
    define('PASSWORD_BCRYPT', '2y');
}

/**
 * Genera un hash en formato $sha256$<salt-hex-32>$<hash-hex-64>.
 * Disponible en cualquier version de PHP (5.2+).
 */
if (!function_exists('sha256_password_hash')) {
    function sha256_password_hash($password) {
        $bytes = '';
        for ($i = 0; $i < 16; $i++) {
            $bytes .= chr(mt_rand(0, 255));
        }
        $salt = bin2hex($bytes);
        $hash = hash('sha256', $salt . $password);
        return '$sha256$' . $salt . '$' . $hash;
    }
}

/**
 * Verifica un hash en formato $sha256$<salt>$<hash>.
 * Disponible en cualquier version de PHP (5.2+).
 */
if (!function_exists('sha256_password_verify')) {
    function sha256_password_verify($password, $hash) {
        if ($hash === null || $hash === '') {
            return false;
        }
        if (strpos($hash, '$sha256$') !== 0) {
            return false;
        }
        $parts = explode('$', $hash);
        if (count($parts) !== 4) {
            return false;
        }
        $salt = $parts[2];
        $expected = $parts[3];
        $computed = hash('sha256', $salt . $password);
        return $computed === $expected;
    }
}

/**
 * Wrapper que verifica cualquier formato de hash de forma consistente
 * en cualquier version de PHP. Detecta el formato por el prefijo:
 *   - $sha256$  -> sha256_password_verify (nuestro polyfill)
 *   - $2a/$2x/$2y (bcrypt) -> password_verify nativo o crypt() fallback
 *
 * Usar esta funcion en lugar de password_verify directamente en el
 * codigo del proyecto, para que el login funcione igual en local
 * (PHP 8.x con password_verify nativo, que NO reconoce $sha256$)
 * que en prod (PHP 5.2 con polyfill, que SIE reconoce $sha256$).
 */
if (!function_exists('verificar_password')) {
    function verificar_password($password, $hash) {
        if ($hash === null || $hash === '') {
            return false;
        }
        // Nuestro formato sha256 — siempre manejado por el polyfill explicito
        if (strpos($hash, '$sha256$') === 0) {
            return sha256_password_verify($password, $hash);
        }
        // Bcrypt: usar password_verify nativo si existe (PHP 5.5+)
        if (function_exists('password_verify')) {
            return password_verify($password, $hash);
        }
        // Fallback: crypt() si CRYPT_BLOWFISH esta disponible (PHP < 5.5 sin password_verify)
        if (defined('CRYPT_BLOWFISH') && CRYPT_BLOWFISH
            && (strpos($hash, '$2a$') === 0 || strpos($hash, '$2x$') === 0 || strpos($hash, '$2y$') === 0)) {
            $computed = crypt($password, $hash);
            return $computed === $hash;
        }
        return false;
    }
}

if (!function_exists('password_hash')) {
    /**
     * Polyfill para PHP < 5.5. En PHP 5.5+ ya existe nativo (y produce
     * bcrypt real). Si quieres producir un hash sha256 consistente
     * independiente de la version de PHP, usa sha256_password_hash().
     */
    function password_hash($password, $algo) {
        return sha256_password_hash($password);
    }
}

if (!function_exists('password_verify')) {
    /**
     * Polyfill para PHP < 5.5. Soporta:
     *   - Nuestro formato $sha256$<salt>$<hash> (via sha256_password_verify)
     *   - Bcrypt $2a$/$2x$/$2y$ (si CRYPT_BLOWFISH esta disponible)
     */
    function password_verify($password, $hash) {
        if ($hash === null || $hash === '') {
            return false;
        }
        // Nuestro formato sha256
        if (strpos($hash, '$sha256$') === 0) {
            return sha256_password_verify($password, $hash);
        }
        // Bcrypt: intentar con crypt() si el sistema lo soporta
        if (defined('CRYPT_BLOWFISH') && CRYPT_BLOWFISH
            && (strpos($hash, '$2a$') === 0 || strpos($hash, '$2x$') === 0 || strpos($hash, '$2y$') === 0)) {
            $computed = crypt($password, $hash);
            return $computed === $hash;
        }
        return false;
    }
}