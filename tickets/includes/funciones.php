<?php
/**
 * Funciones / utilidades reutilizables para el sistema de tickets.
 *
 * Todas las consultas a la base de datos usan PDO prepared statements.
 */

require_once __DIR__ . '/../config/db.php';

// ============================================================
// TICKETS
// ============================================================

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
        $sql = "SELECT id, tsol, text, tpiso, tarea, tpro, estatus, fecha, fechater, coment, perit, asignado_a, cerrado_por
                FROM tickets_soporte
                WHERE estatus IN ({$placeholders})
                ORDER BY fecha DESC";
        $params = array_values($estatus);
    } else {
        $sql = "SELECT id, tsol, text, tpiso, tarea, tpro, estatus, fecha, fechater, coment, perit, asignado_a, cerrado_por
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
 * Obtiene tickets filtrados por estatus y por fecha de apertura (día exacto).
 *
 * @param PDO $pdo
 * @param string|array $estatus
 * @param string|null $fecha  Y-m-d o null para no filtrar
 * @return array
 */
function obtenerTicketsPorEstatusYFecha(PDO $pdo, $estatus, ?string $fecha): array
{
    $params = is_array($estatus) ? array_values($estatus) : [$estatus];
    $placeholders = is_array($estatus)
        ? implode(',', array_fill(0, count($estatus), '?'))
        : '?';

    $sql = "SELECT id, tsol, text, tpiso, tarea, tpro, estatus, fecha, fechater, coment, perit, asignado_a, cerrado_por
            FROM tickets_soporte
            WHERE estatus IN ({$placeholders})";

    if ($fecha !== null && $fecha !== '') {
        $sql .= " AND DATE(fecha) = ?";
        $params[] = $fecha;
    }

    $sql .= " ORDER BY fecha DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Obtiene tickets aplicando filtros opcionales combinables:
 * estatus (array), usuario (asignado_a), fecha de apertura exacta o rango.
 *
 * @param PDO $pdo
 * @param array $filtros  Claves: 'estatus' (array|string), 'usuario_id' (int),
 *                        'fecha' (Y-m-d), 'fecha_desde', 'fecha_hasta'.
 * @param int|null $limit   Para paginación: cuántos registros devolver.
 * @param int $offset       Para paginación: desde qué registro empezar.
 * @return array
 */
function obtenerTicketsFiltrados(PDO $pdo, array $filtros = [], ?int $limit = null, int $offset = 0): array
{
    $estatus = $filtros['estatus'] ?? ['A', 'B'];
    $params = is_array($estatus) ? array_values($estatus) : [$estatus];
    $placeholders = is_array($estatus)
        ? implode(',', array_fill(0, count($estatus), '?'))
        : '?';

    $sql = "SELECT t.id, t.tsol, t.text, t.tpiso, t.tarea, t.tpro, t.estatus,
                   t.fecha, t.fechater, t.coment, t.perit, t.asignado_a, t.cerrado_por,
                   u_asig.nombre_completo AS asignado_a_nombre,
                   u_cerr.nombre_completo AS cerrado_por_nombre
            FROM tickets_soporte t
            LEFT JOIN usuarios u_asig ON u_asig.id = t.asignado_a
            LEFT JOIN usuarios u_cerr ON u_cerr.id = t.cerrado_por
            WHERE t.estatus IN ({$placeholders})";

    if (!empty($filtros['usuario_id'])) {
        $sql .= " AND t.asignado_a = ?";
        $params[] = (int) $filtros['usuario_id'];
    }
    // Modo día exacto (fecha) o rango (fecha_desde / fecha_hasta).
    if (!empty($filtros['fecha_desde']) && !empty($filtros['fecha_hasta'])) {
        $sql .= " AND DATE(t.fecha) BETWEEN ? AND ?";
        $params[] = $filtros['fecha_desde'];
        $params[] = $filtros['fecha_hasta'];
    } elseif (!empty($filtros['fecha_desde'])) {
        $sql .= " AND DATE(t.fecha) >= ?";
        $params[] = $filtros['fecha_desde'];
    } elseif (!empty($filtros['fecha_hasta'])) {
        $sql .= " AND DATE(t.fecha) <= ?";
        $params[] = $filtros['fecha_hasta'];
    } elseif (!empty($filtros['fecha'])) {
        $sql .= " AND DATE(t.fecha) = ?";
        $params[] = $filtros['fecha'];
    }

    $sql .= " ORDER BY t.fecha DESC";

    if ($limit !== null) {
        $sql .= " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Cuenta cuántos tickets hay con los mismos filtros de obtenerTicketsFiltrados.
 * Útil para calcular el total de páginas del paginado.
 */
function contarTicketsFiltrados(PDO $pdo, array $filtros = []): int
{
    $estatus = $filtros['estatus'] ?? ['A', 'B'];
    $params = is_array($estatus) ? array_values($estatus) : [$estatus];
    $placeholders = is_array($estatus)
        ? implode(',', array_fill(0, count($estatus), '?'))
        : '?';

    $sql = "SELECT COUNT(*) FROM tickets_soporte t WHERE t.estatus IN ({$placeholders})";

    if (!empty($filtros['usuario_id'])) {
        $sql .= " AND t.asignado_a = ?";
        $params[] = (int) $filtros['usuario_id'];
    }
    if (!empty($filtros['fecha_desde']) && !empty($filtros['fecha_hasta'])) {
        $sql .= " AND DATE(t.fecha) BETWEEN ? AND ?";
        $params[] = $filtros['fecha_desde'];
        $params[] = $filtros['fecha_hasta'];
    } elseif (!empty($filtros['fecha_desde'])) {
        $sql .= " AND DATE(t.fecha) >= ?";
        $params[] = $filtros['fecha_desde'];
    } elseif (!empty($filtros['fecha_hasta'])) {
        $sql .= " AND DATE(t.fecha) <= ?";
        $params[] = $filtros['fecha_hasta'];
    } elseif (!empty($filtros['fecha'])) {
        $sql .= " AND DATE(t.fecha) = ?";
        $params[] = $filtros['fecha'];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

/**
 * Obtiene un ticket por su ID.
 */
function obtenerTicketPorId(PDO $pdo, int $id): ?array
{
    $sql = "SELECT id, tsol, text, tpiso, tarea, tpro, estatus, fecha, fechater, coment, perit, asignado_a, cerrado_por
            FROM tickets_soporte
            WHERE id = ?
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);

    $ticket = $stmt->fetch();

    return $ticket ?: null;
}

/**
 * Inserta un nuevo ticket con estatus 'A' y registra historial 'creado'.
 *
 * @param PDO $pdo
 * @param array $datos  tsol, text, tpiso, tarea, tpro.
 * @param int|null $usuario_id  ID del usuario que crea (null si es anónimo desde index.php).
 * @return int ID generado por la inserción.
 */
function insertarTicket(PDO $pdo, array $datos, ?int $usuario_id = null): int
{
    $sql = "INSERT INTO tickets_soporte (tsol, text, tpiso, tarea, tpro, estatus, fecha)
            VALUES (?, ?, ?, ?, ?, 'A', NOW())";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $datos['tsol']  ?? null,
        $datos['text']  ?? null,
        $datos['tpiso'] ?? null,
        $datos['tarea'] ?? null,
        $datos['tpro']  ?? null,
    ]);

    $id = (int) $pdo->lastInsertId();
    registrarHistorial($pdo, $id, $usuario_id, 'creado', null);
    return $id;
}

/**
 * Actualiza el estatus de un ticket y registra historial.
 *
 * Si el paso es A → B (abierto → en atención), también asigna el ticket
 * al usuario indicado y registra 'asignado' + 'en_atencion' en el historial.
 *
 * @param PDO $pdo
 * @param int $id
 * @param string $estatus  Nuevo estatus ('A', 'B', 'C').
 * @param int|null $usuario_id  Usuario que realiza el cambio.
 * @param string|null $comentario
 * @return bool True si se actualizó al menos una fila.
 */
function actualizarEstatusTicket(PDO $pdo, int $id, string $estatus, ?int $usuario_id = null, ?string $comentario = null): bool
{
    // Verificar estatus previo para decidir si se asigna
    $stmtPrev = $pdo->prepare("SELECT estatus FROM tickets_soporte WHERE id = ?");
    $stmtPrev->execute([$id]);
    $estatusPrevio = $stmtPrev->fetchColumn();

    // Si pasamos a B y el ticket no tiene dueño (asignado_a NULL), se lo
    // asignamos al usuario actual. Cubre tanto A→B (flujo normal) como
    // B huérfano→B con dueño (tickets pre-migración que estaban En atención
    // sin ingeniero asignado).
    $stmtAsig = $pdo->prepare("SELECT asignado_a FROM tickets_soporte WHERE id = ?");
    $stmtAsig->execute([$id]);
    $asignadoActual = $stmtAsig->fetchColumn();

    if ($estatus === 'B' && $usuario_id !== null && empty($asignadoActual)) {
        $esNuevaAsignacion = ($estatusPrevio === 'A' || $estatusPrevio === 'B');
        $sql = "UPDATE tickets_soporte
                SET estatus = ?, asignado_a = ?
                WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$estatus, $usuario_id, $id]);
        if ($esNuevaAsignacion) {
            registrarHistorial($pdo, $id, $usuario_id, 'asignado', $comentario);
        }
        registrarHistorial($pdo, $id, $usuario_id, 'en_atencion', $comentario);
    } else {
        $sql = "UPDATE tickets_soporte SET estatus = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$estatus, $id]);
        if ($estatus === 'B') {
            registrarHistorial($pdo, $id, $usuario_id, 'en_atencion', $comentario);
        }
    }

    return $stmt->rowCount() > 0;
}

/**
 * Cierra un ticket guardando los datos de cierre.
 * Conserva la escritura de `perit` (texto) por compatibilidad con reportes
 * existentes y añade `cerrado_por` (FK) + historial 'cerrado'.
 *
 * @param PDO $pdo
 * @param int $id
 * @param string $perit  Nombre del técnico (texto histórico, como antes).
 * @param string $coment Comentario de cierre.
 * @param int|null $usuario_id  Usuario que cierra (FK a usuarios.id).
 * @return bool
 */
function cerrarTicket(PDO $pdo, int $id, string $perit, string $coment, ?int $usuario_id = null): bool
{
    $sql = "UPDATE tickets_soporte
            SET estatus = 'C', perit = ?, coment = ?, fechater = NOW(), cerrado_por = ?
            WHERE id = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$perit, $coment, $usuario_id, $id]);

    registrarHistorial($pdo, $id, $usuario_id, 'cerrado', $coment);

    return $stmt->rowCount() > 0;
}

/**
 * Obtiene los tickets cerrados (estatus='C') aplicando filtros opcionales
 * de fecha (apertura o cierre) y de ingeniero que resolvió.
 *
 * @param PDO $pdo
 * @param array $filtros  Claves posibles:
 *                       - 'fecha_desde' (Y-m-d)  Filtra por fecha de CIERRE (fechater).
 *                       - 'fecha_hasta' (Y-m-d)
 *                       - 'ingeniero_id' (int)    Filtra por cerrado_por.
 * @param int|null $limit   Para paginación: cuántos registros devolver.
 * @param int $offset       Para paginación: desde qué registro empezar.
 * @return array
 */
function obtenerTicketsResueltos(PDO $pdo, array $filtros = [], ?int $limit = null, int $offset = 0): array
{
    $sql = "SELECT t.id, t.tsol, t.tarea, t.fecha, t.fechater, t.perit, t.coment,
                   t.cerrado_por, t.asignado_a,
                   COALESCE(u_cerr.nombre_completo, t.perit) AS resuelto_por,
                   u_asig.nombre_completo AS asignado_a_nombre
            FROM tickets_soporte t
            LEFT JOIN usuarios u_cerr ON u_cerr.id = t.cerrado_por
            LEFT JOIN usuarios u_asig ON u_asig.id = t.asignado_a
            WHERE t.estatus = 'C'";

    $params = [];

    if (!empty($filtros['fecha_desde'])) {
        $sql .= " AND DATE(t.fechater) >= ?";
        $params[] = $filtros['fecha_desde'];
    }
    if (!empty($filtros['fecha_hasta'])) {
        $sql .= " AND DATE(t.fechater) <= ?";
        $params[] = $filtros['fecha_hasta'];
    }
    if (!empty($filtros['ingeniero_id'])) {
        $sql .= " AND t.cerrado_por = ?";
        $params[] = (int) $filtros['ingeniero_id'];
    }

    $sql .= " ORDER BY t.fechater DESC, t.id DESC";

    if ($limit !== null) {
        $sql .= " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Cuenta cuántos tickets resueltos hay con los mismos filtros de
 * obtenerTicketsResueltos. Para paginación.
 */
function contarTicketsResueltos(PDO $pdo, array $filtros = []): int
{
    $sql = "SELECT COUNT(*) FROM tickets_soporte t WHERE t.estatus = 'C'";
    $params = [];

    if (!empty($filtros['fecha_desde'])) {
        $sql .= " AND DATE(t.fechater) >= ?";
        $params[] = $filtros['fecha_desde'];
    }
    if (!empty($filtros['fecha_hasta'])) {
        $sql .= " AND DATE(t.fechater) <= ?";
        $params[] = $filtros['fecha_hasta'];
    }
    if (!empty($filtros['ingeniero_id'])) {
        $sql .= " AND t.cerrado_por = ?";
        $params[] = (int) $filtros['ingeniero_id'];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

/**
 * Cuenta cuántos tickets hay por cada estatus. Útil para dashboard.
 *
 * @return array  ['A' => int, 'B' => int, 'C' => int]
 */
function contarTicketsPorEstatus(PDO $pdo): array
{
    $sql = "SELECT estatus, COUNT(*) AS n FROM tickets_soporte GROUP BY estatus";
    $stmt = $pdo->query($sql);
    $out = ['A' => 0, 'B' => 0, 'C' => 0];
    foreach ($stmt->fetchAll() as $fila) {
        $out[$fila['estatus']] = (int) $fila['n'];
    }
    return $out;
}

// ============================================================
// HISTORIAL
// ============================================================

/**
 * Registra un evento en el historial de un ticket. No lanza excepción si la
 * tabla no existe (modo defensivo para pre-migración).
 */
function registrarHistorial(PDO $pdo, int $ticket_id, ?int $usuario_id, string $accion, ?string $comentario = null): void
{
    try {
        $sql = "INSERT INTO tickets_historial (ticket_id, usuario_id, accion, comentario, fecha)
                VALUES (?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$ticket_id, $usuario_id, $accion, $comentario]);
    } catch (Throwable $e) {
        error_log('registrarHistorial falló: ' . $e->getMessage());
    }
}

/**
 * Devuelve el historial completo de un ticket, con el nombre del usuario.
 */
function obtenerHistorialTicket(PDO $pdo, int $ticket_id): array
{
    try {
        $sql = "SELECT h.accion, h.comentario, h.fecha,
                       u.nombre_completo AS usuario_nombre
                FROM tickets_historial h
                LEFT JOIN usuarios u ON u.id = h.usuario_id
                WHERE h.ticket_id = ?
                ORDER BY h.fecha ASC, h.id ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$ticket_id]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

// ============================================================
// ROLES
// ============================================================

function obtenerRoles(PDO $pdo): array
{
    $sql = "SELECT r.id, r.nombre, r.descripcion, r.es_seed, r.created_at,
                   (SELECT COUNT(*) FROM usuarios u WHERE u.rol_id = r.id) AS total_usuarios
            FROM roles r
            ORDER BY r.es_seed DESC, r.nombre ASC";
    return $pdo->query($sql)->fetchAll();
}

function obtenerRolPorId(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT id, nombre, descripcion, es_seed FROM roles WHERE id = ?");
    $stmt->execute([$id]);
    $fila = $stmt->fetch();
    return $fila ?: null;
}

function crearRol(PDO $pdo, string $nombre, string $descripcion = ''): int
{
    $stmt = $pdo->prepare("INSERT INTO roles (nombre, descripcion, es_seed) VALUES (?, ?, 0)");
    $stmt->execute([trim($nombre), trim($descripcion)]);
    return (int) $pdo->lastInsertId();
}

function actualizarRol(PDO $pdo, int $id, string $nombre, string $descripcion): bool
{
    $stmt = $pdo->prepare("UPDATE roles SET nombre = ?, descripcion = ? WHERE id = ?");
    $stmt->execute([trim($nombre), trim($descripcion), $id]);
    return $stmt->rowCount() > 0;
}

/**
 * Elimina un rol. Aplica reglas de seguridad:
 *   - No se pueden eliminar roles seed (es_seed=1).
 *   - No se puede eliminar un rol con usuarios asignados.
 *   - No se puede eliminar el rol del usuario actual.
 *
 * Lanza InvalidArgumentException si se viola una regla.
 */
function eliminarRol(PDO $pdo, int $id, int $usuarioActualId): bool
{
    $rol = obtenerRolPorId($pdo, $id);
    if (!$rol) {
        throw new InvalidArgumentException('El rol no existe.');
    }
    if ((int) $rol['es_seed'] === 1) {
        throw new InvalidArgumentException('Los roles del sistema (seed) no se pueden eliminar.');
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE rol_id = ?");
    $stmt->execute([$id]);
    if ((int) $stmt->fetchColumn() > 0) {
        throw new InvalidArgumentException('No se puede eliminar: hay usuarios con este rol.');
    }

    $stmt = $pdo->prepare("DELETE FROM roles WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

// ============================================================
// USUARIOS
// ============================================================

function obtenerUsuarios(PDO $pdo, bool $soloActivos = false): array
{
    $sql = "SELECT u.id, u.usuario, u.nombre_completo, u.rol_id, u.activo, u.es_seed, u.created_at,
                   r.nombre AS rol_nombre
            FROM usuarios u
            INNER JOIN roles r ON r.id = u.rol_id";
    if ($soloActivos) {
        $sql .= " WHERE u.activo = 1";
    }
    $sql .= " ORDER BY u.activo DESC, u.nombre_completo ASC";
    return $pdo->query($sql)->fetchAll();
}

function obtenerUsuarioPorId(PDO $pdo, int $id): ?array
{
    $sql = "SELECT u.id, u.usuario, u.password_hash, u.nombre_completo, u.rol_id, u.activo, u.es_seed,
                   r.nombre AS rol_nombre
            FROM usuarios u
            INNER JOIN roles r ON r.id = u.rol_id
            WHERE u.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $fila = $stmt->fetch();
    return $fila ?: null;
}

function crearUsuario(PDO $pdo, string $usuario, string $password, string $nombreCompleto, int $rolId): int
{
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, password_hash, nombre_completo, rol_id, activo, es_seed)
                           VALUES (?, ?, ?, ?, 1, 0)");
    $stmt->execute([trim($usuario), $hash, trim($nombreCompleto), $rolId]);
    return (int) $pdo->lastInsertId();
}

/**
 * Actualiza un usuario. Si $nuevoPassword es null o vacío, no se cambia la contraseña.
 */
function actualizarUsuario(PDO $pdo, int $id, string $nombreCompleto, int $rolId, int $activo, ?string $nuevoPassword = null): bool
{
    if ($nuevoPassword !== null && $nuevoPassword !== '') {
        $hash = password_hash($nuevoPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE usuarios
                               SET nombre_completo = ?, rol_id = ?, activo = ?, password_hash = ?
                               WHERE id = ?");
        $stmt->execute([trim($nombreCompleto), $rolId, $activo, $hash, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE usuarios
                               SET nombre_completo = ?, rol_id = ?, activo = ?
                               WHERE id = ?");
        $stmt->execute([trim($nombreCompleto), $rolId, $activo, $id]);
    }
    return $stmt->rowCount() > 0;
}

/**
 * Desactiva (soft delete) un usuario. Aplica reglas de seguridad:
 *   - No se puede desactivar a uno mismo.
 *   - No se puede desactivar al último administrador activo.
 *
 * Lanza InvalidArgumentException si se viola una regla.
 */
function desactivarUsuario(PDO $pdo, int $id, int $usuarioActualId): bool
{
    if ($id === $usuarioActualId) {
        throw new InvalidArgumentException('No puedes desactivar tu propia cuenta.');
    }

    $u = obtenerUsuarioPorId($pdo, $id);
    if (!$u) {
        throw new InvalidArgumentException('El usuario no existe.');
    }

    // Si es admin o jefe, verificar que quede al menos uno activo
    if (in_array($u['rol_nombre'], ['Administrador', 'Jefe de Informática'], true)) {
        $sql = "SELECT COUNT(*) FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE u.activo = 1 AND r.nombre IN ('Administrador', 'Jefe de Informática')";
        $totalActivos = (int) $pdo->query($sql)->fetchColumn();
        if ($totalActivos <= 1) {
            throw new InvalidArgumentException('No se puede desactivar: debe quedar al menos un Administrador o Jefe activo.');
        }
    }

    $stmt = $pdo->prepare("UPDATE usuarios SET activo = 0 WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

function activarUsuario(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare("UPDATE usuarios SET activo = 1 WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

/**
 * Devuelve los usuarios activos con rol 'Ingeniero' (id + nombre_completo).
 * Reemplaza el arreglo hardcodeado `$tecnicos` de admin.php.
 */
function obtenerTecnicos(PDO $pdo): array
{
    $sql = "SELECT u.id, u.nombre_completo
            FROM usuarios u
            INNER JOIN roles r ON r.id = u.rol_id
            WHERE u.activo = 1
              AND r.nombre = 'Ingeniero'
            ORDER BY u.nombre_completo ASC";
    return $pdo->query($sql)->fetchAll();
}

/**
 * Devuelve el nombre completo de un usuario por su ID (lookup para reportes).
 */
function obtenerNombreUsuario(PDO $pdo, int $id): string
{
    $stmt = $pdo->prepare("SELECT nombre_completo FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $fila = $stmt->fetchColumn();
    return $fila ?: '';
}

// ============================================================
// UTILIDADES
// ============================================================

/**
 * Escapa texto para su impresión segura en HTML.
 */
function escaparHtml(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}