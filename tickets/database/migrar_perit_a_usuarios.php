<?php
/**
 * Migración de tickets históricos: liga perit (texto) → cerrado_por y asignado_a (FK a usuarios.id).
 *
 * PROBLEMA:
 *   Los tickets cerrados antes de la migración de usuarios/roles tienen:
 *     - perit = "Francisco Javier Díaz Ruiz" (texto)
 *     - cerrado_por = NULL
 *     - asignado_a  = NULL
 *   Por eso el filtro "por ingeniero" en admin.php / resueltos.php no los retorna.
 *
 * SOLUCIÓN:
 *   Para cada valor único de perit, buscar un usuario cuyo nombre_completo
 *   coincida (case-insensitive, sin espacios extra). Si matchea, setear
 *   cerrado_por y asignado_a al ID del usuario en todos los tickets con ese perit.
 *
 * MODO SEGURO:
 *   --dry-run    Solo reporta, no modifica.
 *   (sin flag)   Aplica los UPDATEs.
 *
 * USO:
 *   php migrar_perit_a_usuarios.php --dry-run
 *   php migrar_perit_a_usuarios.php
 */

require dirname(__FILE__) . '/../config/db.php';

$dryRun = in_array('--dry-run', $argv, true);

echo "=== Migración perit → cerrado_por / asignado_a ===\n";
echo "Modo: " . ($dryRun ? "DRY-RUN (no modifica)" : "APLICAR cambios") . "\n\n";

// Mapeo manual para typos/variantes conocidos que no matchean exacto.
$mapeoManual = array(
    'Jaqueline Damian Pedraza' => 8,  // Jacqueline (con c) → id=8
);

// Traer todos los usuarios con su nombre normalizado para matcheo rápido.
$usuarios = $pdo->query("SELECT id, LOWER(TRIM(nombre_completo)) AS nombre_norm, nombre_completo
                         FROM usuarios")->fetchAll();
$porNombre = array();
foreach ($usuarios as $u) {
    $porNombre[$u['nombre_norm']] = (int) $u['id'];
}

// Traer valores únicos de perit en tickets cerrados con cerrado_por NULL.
$perits = $pdo->query("SELECT perit, COUNT(*) AS n
                       FROM tickets_soporte
                       WHERE estatus = 'C'
                         AND perit IS NOT NULL AND perit <> ''
                         AND cerrado_por IS NULL
                       GROUP BY perit
                       ORDER BY n DESC")->fetchAll();

echo "Valores únicos de perit a procesar: " . count($perits) . "\n\n";

$totalMigrados = 0;
$totalSinMatch = 0;

foreach ($perits as $r) {
    $perit   = $r['perit'];
    $n       = (int) $r['n'];
    $peritNorm = strtolower(trim($perit));

    $usuarioId = isset($porNombre[$peritNorm]) ? $porNombre[$peritNorm] : (isset($mapeoManual[$perit]) ? $mapeoManual[$perit] : null);

    if ($usuarioId === null) {
        echo "  SIN MATCH: [{$perit}] -> {$n} tickets (queda con cerrado_por=NULL)\n";
        $totalSinMatch += $n;
        continue;
    }

    if ($dryRun) {
        echo "  MATCH: [{$perit}] -> usuario_id={$usuarioId} ({$n} tickets)\n";
        $totalMigrados += $n;
        continue;
    }

    // Aplicar el UPDATE: setear cerrado_por y asignado_a donde perit = X y los FK estén NULL.
    $sql = "UPDATE tickets_soporte
            SET cerrado_por = ?, asignado_a = COALESCE(asignado_a, ?)
            WHERE estatus = 'C'
              AND perit = ?
              AND cerrado_por IS NULL";

    // Verificar primero que el usuario_id existe en la tabla usuarios.
    // Si no existe (p.ej. mapeo manual obsoleto o usuario borrado), reportarlo
    // y saltar este perit en vez de abortar toda la migración con un 1452.
    $check = $pdo->prepare("SELECT 1 FROM usuarios WHERE id = ?");
    $check->execute(array($usuarioId));
    if (!$check->fetchColumn()) {
        echo "  FK INVALIDA: [{$perit}] -> usuario_id={$usuarioId} NO existe en `usuarios` ({$n} tickets saltados)\n";
        $totalSinMatch += $n;
        continue;
    }

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($usuarioId, $usuarioId, $perit));
        $afectadas = $stmt->rowCount();
        $totalMigrados += $afectadas;
        echo "  APLICADO: [{$perit}] -> usuario_id={$usuarioId} ({$afectadas} filas actualizadas)\n";
    } catch (PDOException $e) {
        echo "  ERROR al aplicar [{$perit}] -> usuario_id={$usuarioId}: " . $e->getMessage() . "\n";
        $totalSinMatch += $n;
    }
}

echo "\nResumen:\n";
echo "  Migrados (con match): $totalMigrados tickets\n";
echo "  Sin match (quedan NULL): $totalSinMatch tickets\n";
if ($dryRun) {
    echo "\nRe-ejecuta sin --dry-run para aplicar.\n";
}