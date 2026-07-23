<?php
require_once 'includes/auth.php';
require_once 'includes/funciones.php';
requerirAuth();

$pdoLocal = $pdo;

$usuario = usuarioActual();
$esAdmin = esAdministrador();

// Filtros combinables: estatus, usuario (asignado_a), fecha
$fechaFiltro = isset($_GET['fecha']) ? trim($_GET['fecha']) : '';
if ($fechaFiltro !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFiltro)) {
    $fechaFiltro = '';
}

// Filtro de estatus: 'pendientes' (A+B, default), 'A', 'B', 'C', 'todos' (A+B+C)
$estatusFiltro = isset($_GET['estatus']) ? trim($_GET['estatus']) : 'pendientes';
$estatusMap = [
    'pendientes' => ['A', 'B'],
    'A'          => ['A'],
    'B'          => ['B'],
    'C'          => ['C'],
    'todos'      => ['A', 'B', 'C'],
];
if (!isset($estatusMap[$estatusFiltro])) {
    $estatusFiltro = 'pendientes';
}
$estatusParaQuery = $estatusMap[$estatusFiltro];

// Filtro por usuario (asignado_a). Ingeniero no-admin: solo puede verse a sí mismo.
$usuarioFiltro = isset($_GET['usuario_id']) ? (int) $_GET['usuario_id'] : 0;
if (!$esAdmin) {
    // El ingeniero solo puede ver tickets asignados a él
    if ($usuarioFiltro !== 0 && $usuarioFiltro !== (int) $usuario['id']) {
        $usuarioFiltro = (int) $usuario['id'];
    }
}

$accion = $_REQUEST['accion'] ?? '';
$id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Mensaje de error de autorización (si viene de requerirRol())
$errAuth = $_SESSION['error_auth'] ?? '';
unset($_SESSION['error_auth']);

// Manejo de acciones POST (cerrar ticket)
if ($metodo === 'POST') {
    if ($accion === 'cerrar' && $id > 0) {
        // El técnico que se registra como `perit` (texto histórico).
        // Si el usuario es ingeniero, se fuerza a sí mismo; si es admin/jefe,
        // puede elegir del select.
        $tecnicoId = isset($_POST['tecnico_id']) ? (int) $_POST['tecnico_id'] : 0;
        $perit     = isset($_POST['perit'])     ? trim($_POST['perit'])    : '';
        $coment    = isset($_POST['coment'])    ? trim($_POST['coment'])   : '';

        if ($tecnicoId <= 0 || $perit === '' || $coment === '') {
            $_SESSION['error_auth'] = 'Completa todos los campos del cierre.';
            header('Location: admin.php?accion=cerrar&id=' . $id);
            exit;
        }

        // Ingeniero solo puede cerrar como él mismo
        if (!$esAdmin) {
            $tecnicoId = (int) $usuario['id'];
            $perit = $usuario['nombre_completo'];
        }

        cerrarTicket($pdoLocal, $id, $perit, $coment, $tecnicoId);
        header('Location: admin.php');
        exit;
    }
}

// Manejo de acciones GET
if ($metodo === 'GET') {
    if ($accion === 'atender' && $id > 0) {
        actualizarEstatusTicket($pdoLocal, $id, 'B', (int) $usuario['id']);
        header('Location: reporte.php?id=' . $id);
        exit;
    }

    if ($accion === 'imprimir' && $id > 0) {
        header('Location: reporte.php?id=' . $id);
        exit;
    }
}

// Tickets aplicando los filtros (estatus, usuario, fecha)
$tickets = obtenerTicketsFiltrados($pdoLocal, [
    'estatus'    => $estatusParaQuery,
    'usuario_id' => $usuarioFiltro > 0 ? $usuarioFiltro : null,
    'fecha'      => $fechaFiltro ?: null,
]);

// Conteos para tarjetas de resumen
$conteos = contarTicketsPorEstatus($pdoLocal);

// Datos del ticket que se está cerrando, si aplica
$ticketCerrar = null;
if ($accion === 'cerrar' && $id > 0) {
    $ticketCerrar = obtenerTicketPorId($pdoLocal, $id);
}

// Lista dinámica de técnicos (desde BD). Fallback a arreglo si la tabla no existe.
$tecnicos = [];
try {
    $tecnicos = obtenerTecnicos($pdoLocal);
} catch (Throwable $e) {
    $tecnicos = [];
}

// Lista de usuarios activos para el filtro por usuario (admin/jefe pueden filtrar por cualquiera)
$usuariosActivos = [];
if ($esAdmin) {
    try {
        $usuariosActivos = obtenerUsuarios($pdoLocal, true);
    } catch (Throwable $e) {
        $usuariosActivos = [];
    }
}

function textoEstatus(string $estatus): string
{
    return match ($estatus) {
        'A' => 'Abierto',
        'B' => 'En atención',
        'C' => 'Cerrado',
        default => $estatus,
    };
}

function claseBadgeEstatus(string $estatus): string
{
    return match ($estatus) {
        'A' => 'warning text-dark',
        'B' => 'info',
        'C' => 'success',
        default => 'secondary',
    };
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Panel - Departamento de informática</title>
  <meta content="" name="description">
  <meta content="" name="keywords">

  <!-- Favicons -->
   <link href="assets/img/favicon.png" rel="icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="assets/css/main.css" rel="stylesheet">

  <style>
    body { background: #f4f6f9; font-family: 'Poppins', 'Roboto', sans-serif; }
    .navbar-sup { background: #149ddd; }
    .navbar-sup .navbar-brand { font-weight: 600; }
    .nav-link-sup {
      color: rgba(255,255,255,0.85) !important;
      font-weight: 500;
      padding: 0.5rem 1rem !important;
      border-radius: 6px;
      transition: 0.2s;
    }
    .nav-link-sup:hover, .nav-link-sup.active {
      color: #fff !important;
      background: rgba(255,255,255,0.15);
    }
    .user-chip {
      color: #fff;
      font-size: 0.875rem;
      padding: 0.4rem 0.75rem;
      background: rgba(255,255,255,0.15);
      border-radius: 20px;
    }
    .card-stat {
      border: none;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.06);
      transition: 0.2s;
    }
    .card-stat:hover { transform: translateY(-2px); box-shadow: 0 4px 14px rgba(0,0,0,0.1); }
    .card-stat .stat-icon {
      width: 48px; height: 48px; border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.4rem;
    }
    .filter-bar {
      background: #fff;
      border-radius: 10px;
      padding: 1rem 1.25rem;
      box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    }
    .table-container { background: #fff; border-radius: 10px; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    .table > :not(caption) > * > * { padding: 0.75rem 0.6rem; }
    .btn-accion { padding: 0.25rem 0.55rem; font-size: 0.8rem; }
  </style>
</head>
<body class="index-page">

  <!-- Barra superior administrativa -->
  <nav class="navbar navbar-expand-lg navbar-dark navbar-sup">
    <div class="container-fluid">
      <span class="navbar-brand mb-0 h1">
        <i class="bi bi-headset"></i> Panel de Soporte
      </span>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navSup">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navSup">
        <ul class="navbar-nav me-auto">
          <li class="nav-item">
            <a class="nav-link nav-link-sup <?php echo $accion === '' ? 'active' : ''; ?>" href="admin.php">
              <i class="bi bi-list-task"></i> Pendientes
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link nav-link-sup" href="resueltos.php">
              <i class="bi bi-check2-all"></i> Resueltos
            </a>
          </li>
          <?php if ($esAdmin): ?>
          <li class="nav-item">
            <a class="nav-link nav-link-sup" href="usuarios.php">
              <i class="bi bi-people"></i> Usuarios
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link nav-link-sup" href="roles.php">
              <i class="bi bi-person-badge"></i> Roles
            </a>
          </li>
          <?php endif; ?>
        </ul>
        <div class="d-flex align-items-center gap-2">
          <span class="user-chip">
            <i class="bi bi-person-circle"></i>
            <?php echo escaparHtml($usuario['nombre_completo']); ?>
            <small class="text-white-50">· <?php echo escaparHtml($usuario['rol_nombre']); ?></small>
          </span>
          <a href="logout.php" class="btn btn-light btn-sm">
            <i class="bi bi-box-arrow-right"></i> Salir
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="container-fluid py-4">

    <?php if ($errAuth): ?>
      <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle"></i>
        <?php echo escaparHtml($errAuth); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- Tarjetas de resumen -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="card card-stat">
          <div class="card-body d-flex align-items-center">
            <div class="stat-icon bg-warning bg-opacity-25 text-warning me-3">
              <i class="bi bi-inbox"></i>
            </div>
            <div>
              <div class="text-muted small">Abiertos</div>
              <div class="fs-4 fw-bold"><?php echo (int) $conteos['A']; ?></div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card card-stat">
          <div class="card-body d-flex align-items-center">
            <div class="stat-icon bg-info bg-opacity-25 text-info me-3">
              <i class="bi bi-tools"></i>
            </div>
            <div>
              <div class="text-muted small">En atención</div>
              <div class="fs-4 fw-bold"><?php echo (int) $conteos['B']; ?></div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card card-stat">
          <div class="card-body d-flex align-items-center">
            <div class="stat-icon bg-success bg-opacity-25 text-success me-3">
              <i class="bi bi-check2-circle"></i>
            </div>
            <div>
              <div class="text-muted small">Cerrados</div>
              <div class="fs-4 fw-bold"><?php echo (int) $conteos['C']; ?></div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card card-stat">
          <div class="card-body d-flex align-items-center">
            <div class="stat-icon bg-primary bg-opacity-25 text-primary me-3">
              <i class="bi bi-clipboard-data"></i>
            </div>
            <div>
              <div class="text-muted small">Total</div>
              <div class="fs-4 fw-bold"><?php echo array_sum($conteos); ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filtros combinables: estatus, usuario, fecha -->
    <form method="get" class="filter-bar mb-4">
      <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
          <label for="estatus" class="form-label small text-muted mb-1">
            <i class="bi bi-funnel"></i> Estatus
          </label>
          <select id="estatus" name="estatus" class="form-select">
            <?php
              $opcionesEstatus = [
                  'pendientes' => 'Pendientes (Abierto + En atención)',
                  'A'           => 'Abierto',
                  'B'           => 'En atención',
                  'C'           => 'Cerrado',
                  'todos'       => 'Todos',
              ];
              foreach ($opcionesEstatus as $valor => $etiqueta) {
                  $sel = ($estatusFiltro === $valor) ? 'selected' : '';
                  echo "<option value=\"$valor\" $sel>$etiqueta</option>";
              }
            ?>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label for="usuario_id" class="form-label small text-muted mb-1">
            <i class="bi bi-person"></i> Asignado a
          </label>
          <select id="usuario_id" name="usuario_id" class="form-select">
            <option value="0">Todos</option>
            <?php if ($esAdmin): ?>
              <?php foreach ($usuariosActivos as $u): ?>
                <option value="<?php echo (int) $u['id']; ?>"
                  <?php echo $usuarioFiltro === (int) $u['id'] ? 'selected' : ''; ?>>
                  <?php echo escaparHtml($u['nombre_completo'] . ' (' . $u['rol_nombre'] . ')'); ?>
                </option>
              <?php endforeach; ?>
            <?php else: ?>
              <option value="<?php echo (int) $usuario['id']; ?>"
                <?php echo $usuarioFiltro === (int) $usuario['id'] ? 'selected' : ''; ?>>
                <?php echo escaparHtml($usuario['nombre_completo'] . ' (Yo)'); ?>
              </option>
            <?php endif; ?>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label for="fecha" class="form-label small text-muted mb-1">
            <i class="bi bi-calendar3"></i> Fecha de apertura
          </label>
          <input type="date" id="fecha" name="fecha" class="form-control"
                 value="<?php echo escaparHtml($fechaFiltro); ?>">
        </div>
        <div class="col-6 col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-primary flex-grow-1">
            <i class="bi bi-search"></i> Buscar
          </button>
          <a href="admin.php" class="btn btn-outline-secondary" title="Limpiar filtros">
            <i class="bi bi-arrow-counterclockwise"></i>
          </a>
        </div>
      </div>
      <?php if ($fechaFiltro || $estatusFiltro !== 'pendientes' || $usuarioFiltro > 0): ?>
      <div class="mt-3 d-flex flex-wrap gap-1">
        <?php if ($estatusFiltro !== 'pendientes'): ?>
          <span class="badge bg-light text-dark border">
            Estatus: <?php echo escaparHtml($opcionesEstatus[$estatusFiltro]); ?>
          </span>
        <?php endif; ?>
        <?php if ($usuarioFiltro > 0): ?>
          <?php
            $nombreFiltro = '';
            foreach ($usuariosActivos as $u) {
                if ((int) $u['id'] === $usuarioFiltro) { $nombreFiltro = $u['nombre_completo']; break; }
            }
            if (!$nombreFiltro && !$esAdmin) { $nombreFiltro = $usuario['nombre_completo']; }
          ?>
          <span class="badge bg-primary">
            Asignado a: <?php echo escaparHtml($nombreFiltro); ?>
          </span>
        <?php endif; ?>
        <?php if ($fechaFiltro): ?>
          <span class="badge bg-light text-dark border">
            Fecha: <?php echo escaparHtml(date('d/m/Y', strtotime($fechaFiltro))); ?>
          </span>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </form>

    <!-- Formulario de cierre (visible solo cuando se solicita cerrar un ticket) -->
    <?php if ($ticketCerrar): ?>
    <div class="row justify-content-center mb-4">
      <div class="col-lg-8">
        <div class="card shadow-sm">
          <div class="card-header bg-danger text-white">
            <h5 class="card-title mb-0">
              <i class="bi bi-check-circle"></i> Cerrar ticket #<?php echo escaparHtml((string)$ticketCerrar['id']); ?>
            </h5>
          </div>
          <div class="card-body">
            <form method="post" action="admin.php?accion=cerrar&id=<?php echo escaparHtml((string)$ticketCerrar['id']); ?>">
              <div class="mb-3">
                <label for="tecnico_id" class="form-label">Técnico que atendió</label>
                <select class="form-select" id="tecnico_id" name="tecnico_id" required
                        <?php echo $esAdmin ? '' : 'disabled'; ?>>
                  <option value="" selected disabled>Seleccione un técnico</option>
                  <?php foreach ($tecnicos as $t): ?>
                  <option value="<?php echo (int) $t['id']; ?>"
                    <?php echo !$esAdmin && (int) $t['id'] === (int) $usuario['id'] ? 'selected' : ''; ?>>
                    <?php echo escaparHtml($t['nombre_completo']); ?>
                  </option>
                  <?php endforeach; ?>
                </select>
                <?php if (empty($tecnicos)): ?>
                  <div class="form-text text-danger">
                    No hay técnicos registrados. Crea usuarios con rol Ingeniero desde la sección Usuarios.
                  </div>
                <?php endif; ?>
                <?php if (!$esAdmin): ?>
                  <input type="hidden" name="tecnico_id" value="<?php echo (int) $usuario['id']; ?>">
                  <input type="hidden" name="perit" value="<?php echo escaparHtml($usuario['nombre_completo']); ?>">
                  <div class="form-text">
                    Como ingeniero, el cierre se registrará a tu nombre.
                  </div>
                <?php else: ?>
                  <input type="hidden" name="perit" id="peritHidden" value="">
                <?php endif; ?>
              </div>
              <div class="mb-3">
                <label for="coment" class="form-label">Comentarios de cierre</label>
                <textarea class="form-control" id="coment" name="coment" rows="4" required></textarea>
              </div>
              <div class="d-flex justify-content-between">
                <a href="admin.php" class="btn btn-outline-secondary">
                  <i class="bi bi-x-lg"></i> Cancelar
                </a>
                <button type="submit" class="btn btn-danger">
                  <i class="bi bi-check-lg"></i> Guardar cierre
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Listado de tickets -->
    <div class="table-container">
      <h2 class="h5 mb-3">
        <i class="bi bi-list-task"></i>
        <?php
          $titulos = [
              'pendientes' => 'Tickets pendientes',
              'A'          => 'Tickets abiertos',
              'B'          => 'Tickets en atención',
              'C'          => 'Tickets cerrados',
              'todos'      => 'Todos los tickets',
          ];
          echo escaparHtml($titulos[$estatusFiltro] . ' (' . count($tickets) . ')');
        ?>
      </h2>
      <div class="table-responsive">
        <table class="table table-striped table-hover table-bordered align-middle">
          <thead class="table-light">
            <tr>
              <th>Reporte</th>
              <th>Estatus</th>
              <th>Fecha</th>
              <th>Solicitante</th>
              <th class="d-none d-md-table-cell">Extensión</th>
              <th class="d-none d-md-table-cell">Piso</th>
              <th class="d-none d-lg-table-cell">Área</th>
              <th>Problema</th>
              <th>Atendido por</th>
              <th class="text-center">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($tickets)): ?>
            <tr>
              <td colspan="10" class="text-center text-muted py-4">
                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                No hay tickets<?php echo $fechaFiltro ? ' para la fecha seleccionada' : ''; ?> con los filtros actuales.
              </td>
            </tr>
            <?php else: ?>
              <?php foreach ($tickets as $ticket): ?>
              <tr>
                <td class="fw-bold"><?php echo escaparHtml((string)$ticket['id']); ?></td>
                <td>
                  <span class="badge bg-<?php echo claseBadgeEstatus($ticket['estatus']); ?>">
                    <?php echo escaparHtml(textoEstatus($ticket['estatus'])); ?>
                  </span>
                </td>
                <td class="small"><?php echo escaparHtml(date('d/m/Y H:i', strtotime($ticket['fecha']))); ?></td>
                <td><?php echo escaparHtml($ticket['tsol']); ?></td>
                <td class="d-none d-md-table-cell"><?php echo escaparHtml($ticket['text']); ?></td>
                <td class="d-none d-md-table-cell"><?php echo escaparHtml($ticket['tpiso']); ?></td>
                <td class="d-none d-lg-table-cell"><?php echo escaparHtml($ticket['tarea']); ?></td>
                <td class="small text-truncate" style="max-width:280px;"><?php echo escaparHtml($ticket['tpro']); ?></td>
                <td class="small">
                  <?php if (!empty($ticket['asignado_a_nombre'])): ?>
                    <span class="badge bg-info text-dark">
                      <i class="bi bi-person"></i> <?php echo escaparHtml($ticket['asignado_a_nombre']); ?>
                    </span>
                  <?php elseif (!empty($ticket['cerrado_por_nombre'])): ?>
                    <span class="badge bg-success">
                      <i class="bi bi-check2"></i> <?php echo escaparHtml($ticket['cerrado_por_nombre']); ?>
                    </span>
                  <?php elseif (!empty($ticket['perit'])): ?>
                    <span class="badge bg-light text-dark border" title="Histórico (pre-migración)">
                      <i class="bi bi-clock-history"></i> <?php echo escaparHtml($ticket['perit']); ?>
                    </span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <div class="btn-group btn-group-sm" role="group">
                    <a href="admin.php?accion=imprimir&id=<?php echo (int) $ticket['id']; ?>"
                       class="btn btn-outline-secondary btn-accion" title="Imprimir">
                      <i class="bi bi-printer"></i>
                    </a>
                    <?php if ($ticket['estatus'] !== 'C'): ?>
                    <a href="admin.php?accion=atender&id=<?php echo (int) $ticket['id']; ?>"
                       class="btn btn-primary btn-accion" title="Atender">
                      <i class="bi bi-tools"></i> Atender
                    </a>
                    <a href="admin.php?accion=cerrar&id=<?php echo (int) $ticket['id']; ?>"
                       class="btn btn-danger btn-accion" title="Cerrar">
                      <i class="bi bi-check-circle"></i> Cerrar
                    </a>
                    <?php else: ?>
                    <a href="admin.php?accion=imprimir&id=<?php echo (int) $ticket['id']; ?>"
                       class="btn btn-outline-primary btn-accion" title="Ver / reimprimir">
                      <i class="bi bi-eye"></i> Ver
                    </a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS para el toggler del navbar y alertas -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script>
  // Cuando admin/jefe elige técnico del select, sincroniza el hidden perit con el nombre visible
  (function() {
    const sel = document.getElementById('tecnico_id');
    const peritHidden = document.getElementById('peritHidden');
    if (sel && peritHidden) {
      function syncPerit() {
        const opt = sel.options[sel.selectedIndex];
        peritHidden.value = opt ? opt.text : '';
      }
      sel.addEventListener('change', syncPerit);
      syncPerit();
    }
  })();
  </script>
</body>
</html>