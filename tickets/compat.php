<?php
/**
 * Capa de compatibilidad para PHP 5.2.6.
 *
 * Define polyfills de funciones de PHP 5.5+ (password_hash, password_verify,
 * PASSWORD_BCRYPT) usando sha256 + salt aleatorio, que funciona en PHP 5.2
 * sobre Windows sin depender de CRYPT_BLOWFISH del sistema.
 *
 * Incluir este archivo al inicio de cualquier script que use password_hash/verify.
 */

if (!defined('PASSWORD_BCRYPT')) {
    define('PASSWORD_BCRYPT', '2y');
}

if (!function_exists('password_hash')) {
    /**
     * Genera un hash de password usando sha256 + salt aleatorio.
     * Formato: $sha256$<salt-hex-32>$<hash-hex-64>
     */
    function password_hash($password, $algo) {
        $bytes = '';
        for ($i = 0; $i < 16; $i++) {
            $bytes .= chr(mt_rand(0, 255));
        }
        $salt = bin2hex($bytes);
        $hash = hash('sha256', $salt . $password);
        return '$sha256$' . $salt . '$' . $hash;
    }
}

if (!function_exists('password_verify')) {
    /**
     * Verifica un password contra un hash.
     * Soporta:
     *   - Nuestro formato $sha256$<salt>$<hash>
     *   - Hashes bcrypt $2a$/$2x$/$2y$ (si CRYPT_BLOWFISH está disponible)
     */
    function password_verify($password, $hash) {
        if ($hash === null || $hash === '') {
            return false;
        }
        // Nuestro formato sha256
        if (strpos($hash, '$sha256$') === 0) {
            $parts = explode('$', $hash);
            // ['', 'sha256', '<salt>', '<hash>']
            if (count($parts) !== 4) {
                return false;
            }
            $salt = $parts[2];
            $expected = $parts[3];
            $computed = hash('sha256', $salt . $password);
            return $computed === $expected;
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