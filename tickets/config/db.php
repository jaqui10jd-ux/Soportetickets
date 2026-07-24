<?php
/**
 * Configuración de conexión a la base de datos (PDO)
 * Sistema de tickets de soporte técnico
 *
 * NOTA IMPORTANTE (desarrollo local):
 * Actualmente apunta a la base de datos local "ticket".
 * Para producción, modifique las constantes de configuración que aparecen
 * a continuación (DB_HOST, DB_NAME, DB_USER, DB_PASS).
 *
 * No utiliza las funciones obsoletas mysql_* del legacy; usa PDO para
 * PHP 7.4 / 8.x.
 */

// ------------------------------------------------------------------
// Configuración de conexión - CAMBIAR EN PRODUCCIÓN
// ------------------------------------------------------------------
define('DB_HOST', 'localhost');      // Servidor de base de datos
define('DB_NAME', 'ticket');         // Nombre de la base de datos
define('DB_USER', 'alan');           // Usuario de MySQL/MariaDB (local)
define('DB_PASS', '0000');           // Contraseña (local)
define('DB_CHARSET', 'utf8mb4');     // Juego de caracteres

// DSN para PDO (MySQL/MariaDB)
$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=%s',
    DB_HOST,
    DB_NAME,
    DB_CHARSET
);

// Opciones recomendadas de PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanzar excepciones ante errores
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devolver arrays asociativos por defecto
    // IMPORTANTE: dejar EMULATE_PREPARES en true.
    // La tabla legacy `tickets_soporte` y sus columnas perit/coment tienen
    // collation utf8mb3_spanish_ci, pero la conexión es utf8mb4. Con native
    // prepares, MySQL 8 lanza "Conversion from collation ... impossible" al
    // bindear strings a esas columnas. Emular prepares en PHP evita ese
    // check estricto sin tocar el esquema de la BD.
    PDO::ATTR_EMULATE_PREPARES   => true,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // En producción se recomienda registrar el error en un log en lugar de mostrarlo.
    error_log('Error de conexión a la base de datos: ' . $e->getMessage());
    die('No se pudo conectar a la base de datos. Intente más tarde.');
}
