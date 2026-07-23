<?php
/**
 * Funciones / utilidades reutilizables para el sistema de tickets.
 *
 * Todas las consultas a la base de datos usan PDO prepared statements.
 */

require_once __DIR__ . '/../config/db.php';

/**
 * Obtiene tickets filtrados por estatus.
 *
 * @param PDO $pdo Conexión PDO activa.
 * @param string|array $estatus Estatus o lista de estatus ('A', ['A','B'], etc.)
 * @return array Listado de tickets coincidentes.
 */
function obtenerTicketsPorEstatus(PDO $pdo, $estatus): array
{
    $params = [];

    if (is_array($estatus)) {
        $placeholders = implode(',', array_fill(0, count($estatus), '?'));
        $sql = "SELECT id, tsol, text, tpiso, tarea, tpro, estatus, fecha, fechater, coment, perit
                FROM tickets_soporte
                WHERE estatus IN ({$placeholders})
                ORDER BY fecha DESC";
        $params = array_values($estatus);
    } else {
        $sql = "SELECT id, tsol, text, tpiso, tarea, tpro, estatus, fecha, fechater, coment, perit
                FROM tickets_soporte
                WHERE estatus = ?
                ORDER BY fecha DESC";
        $params = [$estatus];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

/**
 * Obtiene un ticket por su ID.
 *
 * @param PDO $pdo Conexión PDO activa.
 * @param int $id Identificador del ticket.
 * @return array|null Ticket encontrado o null.
 */
function obtenerTicketPorId(PDO $pdo, int $id): ?array
{
    $sql = "SELECT id, tsol, text, tpiso, tarea, tpro, estatus, fecha, fechater, coment, perit
            FROM tickets_soporte
            WHERE id = ?
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);

    $ticket = $stmt->fetch();

    return $ticket ?: null;
}

/**
 * Inserta un nuevo ticket con estatus 'A'.
 *
 * @param PDO $pdo Conexión PDO activa.
 * @param array $datos Datos del ticket: tsol, text, tpiso, tarea, tpro.
 * @return int ID generado por la inserción.
 */
function insertarTicket(PDO $pdo, array $datos): int
{
    $sql = "INSERT INTO tickets_soporte (tsol, text, tpiso, tarea, tpro, estatus, fecha)
            VALUES (?, ?, ?, ?, ?, 'A', NOW())";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $datos['tsol'] ?? null,
        $datos['text'] ?? null,
        $datos['tpiso'] ?? null,
        $datos['tarea'] ?? null,
        $datos['tpro'] ?? null,
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Actualiza el estatus de un ticket.
 *
 * @param PDO $pdo Conexión PDO activa.
 * @param int $id Identificador del ticket.
 * @param string $estatus Nuevo estatus.
 * @return bool True si se actualizó al menos una fila.
 */
function actualizarEstatusTicket(PDO $pdo, int $id, string $estatus): bool
{
    $sql = "UPDATE tickets_soporte
            SET estatus = ?
            WHERE id = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$estatus, $id]);

    return $stmt->rowCount() > 0;
}

/**
 * Cierra un ticket guardando los datos de cierre.
 *
 * @param PDO $pdo Conexión PDO activa.
 * @param int $id Identificador del ticket.
 * @param string $perit Personal que realizó el cierre.
 * @param string $coment Comentario de cierre.
 * @return bool True si se actualizó al menos una fila.
 */
function cerrarTicket(PDO $pdo, int $id, string $perit, string $coment): bool
{
    $sql = "UPDATE tickets_soporte
            SET estatus = 'C', perit = ?, coment = ?, fechater = NOW()
            WHERE id = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$perit, $coment, $id]);

    return $stmt->rowCount() > 0;
}

/**
 * Escapa texto para su impresión segura en HTML.
 *
 * @param string|null $texto Texto a escapar.
 * @return string Texto escapado.
 */
function escaparHtml(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
