<?php
/**
 * Funciones / utilidades reutilizables para el sistema de tickets.
 *
 * Todas las consultas a la base de datos usan PDO prepared statements.
 *
 * Portado a PHP 5.2.6: sin sintaxis short array, sin ??, sin type hints de
 * retorno, sin Throwable (se usa Exception), sin password_hash nativo (usar
 * compat.php). PDO si esta disponible en 5.2.
 */

require_once dirname(__FILE__) . '/../config/db.php';
require_once dirname(__FILE__) . '/../compat.php';

// ============================================================
// TICKETS
// ============================================================

/**
 * Obtiene tickets filtrados por estatus.
 *
 * @param PDO $pdo Conexión PDO activa.
 * @param mixed $estatus Estatus o lista de estatus ('A', array('A','B'), etc.)
 * @return array Listado de tickets coincidentes.
 */
function obtenerTicketsPorEstatus(PDO $pdo, $estatus)
{
    $params = array();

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
        $params = array($estatus);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

/**
 * Obtiene tickets filtrados por estatus y por fecha de apertura (día exacto).
 */
function obtenerTicketsPorEstatusYFecha(PDO $pdo, $estatus, $fecha)
{
    $params = is_array($estatus) ? array_values($estatus) : array($estatus);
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
 */
function obtenerTicketsFiltrados(PDO $pdo, $filtros = array(), $limit = null, $offset = 0)
{
    $estatus = isset($filtros['estatus']) ? $filtros['estatus'] : array('A', 'B');
    $params = is_array($estatus) ? array_values($estatus) : array($estatus);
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
 */
function contarTicketsFiltrados(PDO $pdo, $filtros = array())
{
    $estatus = isset($filtros['estatus']) ? $filtros['estatus'] : array('A', 'B');
    $params = is_array($estatus) ? array_values($estatus) : array($estatus);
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
function obtenerTicketPorId(PDO $pdo, $id)
{
    $sql = "SELECT id, tsol, text, tpiso, tarea, tpro, estatus, fecha, fechater, coment, perit, asignado_a, cerrado_por
            FROM tickets_soporte
            WHERE id = ?
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array($id));

    $ticket = $stmt->fetch();

    return $ticket ? $ticket : null;
}

/**
 * Inserta un nuevo ticket con estatus 'A' y registra historial 'creado'.
 */
function insertarTicket(PDO $pdo, $datos, $usuario_id = null)
{
    $sql = "INSERT INTO tickets_soporte (tsol, text, tpiso, tarea, tpro, estatus, fecha)
            VALUES (?, ?, ?, ?, ?, 'A', NOW())";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array(
        isset($datos['tsol'])  ? $datos['tsol']  : null,
        isset($datos['text'])  ? $datos['text']  : null,
        isset($datos['tpiso']) ? $datos['tpiso'] : null,
        isset($datos['tarea']) ? $datos['tarea'] : null,
        isset($datos['tpro'])  ? $datos['tpro']  : null,
    ));

    $id = (int) $pdo->lastInsertId();
    registrarHistorial($pdo, $id, $usuario_id, 'creado', null);
    return $id;
}

/**
 * Actualiza el estatus de un ticket y registra historial.
 */
function actualizarEstatusTicket(PDO $pdo, $id, $estatus, $usuario_id = null, $comentario = null)
{
    $stmtPrev = $pdo->prepare("SELECT estatus FROM tickets_soporte WHERE id = ?");
    $stmtPrev->execute(array($id));
    $estatusPrevio = $stmtPrev->fetchColumn();

    $stmtAsig = $pdo->prepare("SELECT asignado_a FROM tickets_soporte WHERE id = ?");
    $stmtAsig->execute(array($id));
    $asignadoActual = $stmtAsig->fetchColumn();

    if ($estatus === 'B' && $usuario_id !== null && empty($asignadoActual)) {
        $esNuevaAsignacion = ($estatusPrevio === 'A' || $estatusPrevio === 'B');
        $sql = "UPDATE tickets_soporte
                SET estatus = ?, asignado_a = ?
                WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($estatus, $usuario_id, $id));
        if ($esNuevaAsignacion) {
            registrarHistorial($pdo, $id, $usuario_id, 'asignado', $comentario);
        }
        registrarHistorial($pdo, $id, $usuario_id, 'en_atencion', $comentario);
    } else {
        $sql = "UPDATE tickets_soporte SET estatus = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($estatus, $id));
        if ($estatus === 'B') {
            registrarHistorial($pdo, $id, $usuario_id, 'en_atencion', $comentario);
        }
    }

    return $stmt->rowCount() > 0;
}

/**
 * Cierra un ticket guardando los datos de cierre.
 */
function cerrarTicket(PDO $pdo, $id, $perit, $coment, $usuario_id = null)
{
    $sql = "UPDATE tickets_soporte
            SET estatus = 'C', perit = ?, coment = ?, fechater = NOW(), cerrado_por = ?
            WHERE id = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array($perit, $coment, $usuario_id, $id));

    registrarHistorial($pdo, $id, $usuario_id, 'cerrado', $coment);

    return $stmt->rowCount() > 0;
}

/**
 * Obtiene los tickets cerrados (estatus='C') aplicando filtros opcionales.
 */
function obtenerTicketsResueltos(PDO $pdo, $filtros = array(), $limit = null, $offset = 0)
{
    $sql = "SELECT t.id, t.tsol, t.tarea, t.fecha, t.fechater, t.perit, t.coment,
                   t.cerrado_por, t.asignado_a,
                   COALESCE(u_cerr.nombre_completo, t.perit) AS resuelto_por,
                   u_asig.nombre_completo AS asignado_a_nombre
            FROM tickets_soporte t
            LEFT JOIN usuarios u_cerr ON u_cerr.id = t.cerrado_por
            LEFT JOIN usuarios u_asig ON u_asig.id = t.asignado_a
            WHERE t.estatus = 'C'";

    $params = array();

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
 * Cuenta cuántos tickets resueltos hay con los mismos filtros.
 */
function contarTicketsResueltos(PDO $pdo, $filtros = array())
{
    $sql = "SELECT COUNT(*) FROM tickets_soporte t WHERE t.estatus = 'C'";
    $params = array();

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
 */
function contarTicketsPorEstatus(PDO $pdo)
{
    $sql = "SELECT estatus, COUNT(*) AS n FROM tickets_soporte GROUP BY estatus";
    $stmt = $pdo->query($sql);
    $out = array('A' => 0, 'B' => 0, 'C' => 0);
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
function registrarHistorial(PDO $pdo, $ticket_id, $usuario_id, $accion, $comentario = null)
{
    try {
        $sql = "INSERT INTO tickets_historial (ticket_id, usuario_id, accion, comentario, fecha)
                VALUES (?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($ticket_id, $usuario_id, $accion, $comentario));
    } catch (Exception $e) {
        error_log('registrarHistorial falló: ' . $e->getMessage());
    }
}

/**
 * Devuelve el historial completo de un ticket, con el nombre del usuario.
 */
function obtenerHistorialTicket(PDO $pdo, $ticket_id)
{
    try {
        $sql = "SELECT h.accion, h.comentario, h.fecha,
                       u.nombre_completo AS usuario_nombre
                FROM tickets_historial h
                LEFT JOIN usuarios u ON u.id = h.usuario_id
                WHERE h.ticket_id = ?
                ORDER BY h.fecha ASC, h.id ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($ticket_id));
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return array();
    }
}

// ============================================================
// ROLES
// ============================================================

function obtenerRoles(PDO $pdo)
{
    $sql = "SELECT r.id, r.nombre, r.descripcion, r.es_seed, r.created_at,
                   (SELECT COUNT(*) FROM usuarios u WHERE u.rol_id = r.id) AS total_usuarios
            FROM roles r
            ORDER BY r.es_seed DESC, r.nombre ASC";
    return $pdo->query($sql)->fetchAll();
}

function obtenerRolPorId(PDO $pdo, $id)
{
    $stmt = $pdo->prepare("SELECT id, nombre, descripcion, es_seed FROM roles WHERE id = ?");
    $stmt->execute(array($id));
    $fila = $stmt->fetch();
    return $fila ? $fila : null;
}

function crearRol(PDO $pdo, $nombre, $descripcion = '')
{
    $stmt = $pdo->prepare("INSERT INTO roles (nombre, descripcion, es_seed, created_at) VALUES (?, ?, 0, NOW())");
    $stmt->execute(array(trim($nombre), trim($descripcion)));
    return (int) $pdo->lastInsertId();
}

function actualizarRol(PDO $pdo, $id, $nombre, $descripcion)
{
    $stmt = $pdo->prepare("UPDATE roles SET nombre = ?, descripcion = ? WHERE id = ?");
    $stmt->execute(array(trim($nombre), trim($descripcion), $id));
    return $stmt->rowCount() > 0;
}

/**
 * Elimina un rol. Aplica reglas de seguridad.
 * Lanza InvalidArgumentException si se viola una regla.
 */
function eliminarRol(PDO $pdo, $id, $usuarioActualId)
{
    $rol = obtenerRolPorId($pdo, $id);
    if (!$rol) {
        throw new InvalidArgumentException('El rol no existe.');
    }
    if ((int) $rol['es_seed'] === 1) {
        throw new InvalidArgumentException('Los roles del sistema (seed) no se pueden eliminar.');
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE rol_id = ?");
    $stmt->execute(array($id));
    if ((int) $stmt->fetchColumn() > 0) {
        throw new InvalidArgumentException('No se puede eliminar: hay usuarios con este rol.');
    }

    $stmt = $pdo->prepare("DELETE FROM roles WHERE id = ?");
    $stmt->execute(array($id));
    return $stmt->rowCount() > 0;
}

// ============================================================
// USUARIOS
// ============================================================

function obtenerUsuarios(PDO $pdo, $soloActivos = false)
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

function obtenerUsuarioPorId(PDO $pdo, $id)
{
    $sql = "SELECT u.id, u.usuario, u.password_hash, u.nombre_completo, u.rol_id, u.activo, u.es_seed,
                   r.nombre AS rol_nombre
            FROM usuarios u
            INNER JOIN roles r ON r.id = u.rol_id
            WHERE u.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array($id));
    $fila = $stmt->fetch();
    return $fila ? $fila : null;
}

function crearUsuario(PDO $pdo, $usuario, $password, $nombreCompleto, $rolId)
{
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, password_hash, nombre_completo, rol_id, activo, es_seed, created_at, updated_at)
                           VALUES (?, ?, ?, ?, 1, 0, NOW(), NOW())");
    $stmt->execute(array(trim($usuario), $hash, trim($nombreCompleto), $rolId));
    return (int) $pdo->lastInsertId();
}

/**
 * Actualiza un usuario. Si $nuevoPassword es null o vacío, no se cambia la contraseña.
 */
function actualizarUsuario(PDO $pdo, $id, $nombreCompleto, $rolId, $activo, $nuevoPassword = null)
{
    if ($nuevoPassword !== null && $nuevoPassword !== '') {
        $hash = password_hash($nuevoPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE usuarios
                               SET nombre_completo = ?, rol_id = ?, activo = ?, password_hash = ?
                               WHERE id = ?");
        $stmt->execute(array(trim($nombreCompleto), $rolId, $activo, $hash, $id));
    } else {
        $stmt = $pdo->prepare("UPDATE usuarios
                               SET nombre_completo = ?, rol_id = ?, activo = ?
                               WHERE id = ?");
        $stmt->execute(array(trim($nombreCompleto), $rolId, $activo, $id));
    }
    return $stmt->rowCount() > 0;
}

/**
 * Desactiva (soft delete) un usuario. Aplica reglas de seguridad.
 * Lanza InvalidArgumentException si se viola una regla.
 */
function desactivarUsuario(PDO $pdo, $id, $usuarioActualId)
{
    if ($id === $usuarioActualId) {
        throw new InvalidArgumentException('No puedes desactivar tu propia cuenta.');
    }

    $u = obtenerUsuarioPorId($pdo, $id);
    if (!$u) {
        throw new InvalidArgumentException('El usuario no existe.');
    }

    // Si es admin o jefe, verificar que quede al menos uno activo
    if (in_array($u['rol_nombre'], array('Administrador', 'Jefe de Informática'), true)) {
        $sql = "SELECT COUNT(*) FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE u.activo = 1 AND r.nombre IN ('Administrador', 'Jefe de Informática')";
        $totalActivos = (int) $pdo->query($sql)->fetchColumn();
        if ($totalActivos <= 1) {
            throw new InvalidArgumentException('No se puede desactivar: debe quedar al menos un Administrador o Jefe activo.');
        }
    }

    $stmt = $pdo->prepare("UPDATE usuarios SET activo = 0 WHERE id = ?");
    $stmt->execute(array($id));
    return $stmt->rowCount() > 0;
}

function activarUsuario(PDO $pdo, $id)
{
    $stmt = $pdo->prepare("UPDATE usuarios SET activo = 1 WHERE id = ?");
    $stmt->execute(array($id));
    return $stmt->rowCount() > 0;
}

/**
 * Devuelve los usuarios activos con rol 'Ingeniero' (id + nombre_completo).
 */
function obtenerTecnicos(PDO $pdo)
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
function obtenerNombreUsuario(PDO $pdo, $id)
{
    $stmt = $pdo->prepare("SELECT nombre_completo FROM usuarios WHERE id = ?");
    $stmt->execute(array($id));
    $fila = $stmt->fetchColumn();
    return $fila ? $fila : '';
}

// ============================================================
// UTILIDADES
// ============================================================

/**
 * Escapa texto para su impresión segura en HTML.
 */
function escaparHtml($texto)
{
    return htmlspecialchars($texto === null ? '' : $texto, ENT_QUOTES, 'UTF-8');
}