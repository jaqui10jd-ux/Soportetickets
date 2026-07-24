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
    if ($usuarioFiltro !== 0 && $usuarioFiltro !== (int) $usuario['id']) {
        $usuarioFiltro = (int) $usuario['id'];
    }
}

$accion = $_REQUEST['accion'] ?? '';
$id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$errAuth = $_SESSION['error_auth'] ?? '';
unset($_SESSION['error_auth']);

// Manejo de acciones POST (cerrar ticket)
if ($metodo === 'POST') {
    if ($accion === 'cerrar' && $id > 0) {
        // El Administrador no cierra tickets; solo el ingeniero/jefe que lo tomó.
        if ($usuario['rol_nombre'] === 'Administrador') {
            $_SESSION['error_auth'] = 'Los administradores no cierran tickets. Asigna el ticket a un ingeniero desde la sección de asignación.';
            header('Location: admin.php');
            exit;
        }

        // Si el ticket ya tiene un dueño (asignado_a), solo él puede cerrarlo.
        $ticketPrevio = obtenerTicketPorId($pdoLocal, $id);
        if ($ticketPrevio && empty($ticketPrevio['asignado_a'])) {
            $_SESSION['error_auth'] = 'Primero atiende el ticket para tomarlo; luego podrás cerrarlo.';
            header('Location: admin.php');
            exit;
        }
        if ($ticketPrevio && (int) $ticketPrevio['asignado_a'] !== (int) $usuario['id']) {
            $dueno = obtenerNombreUsuario($pdoLocal, (int) $ticketPrevio['asignado_a']);
            $_SESSION['error_auth'] = 'Este ticket lo tomó ' . $dueno . '. Solo él/ella puede cerrarlo.';
            header('Location: admin.php');
            exit;
        }

        $tecnicoId = isset($_POST['tecnico_id']) ? (int) $_POST['tecnico_id'] : 0;
        $perit     = isset($_POST['perit'])     ? trim($_POST['perit'])    : '';
        $coment    = isset($_POST['coment'])    ? trim($_POST['coment'])   : '';

        if ($tecnicoId <= 0 || $perit === '' || $coment === '') {
            $_SESSION['error_auth'] = 'Completa todos los campos del cierre.';
            header('Location: admin.php?accion=cerrar&id=' . $id);
            exit;
        }

        // El dueño del ticket es quien cierra — forzamos que el técnico
        // registrado sea el usuario actual (no se puede cerrar a nombre de otro).
        $tecnicoId = (int) $usuario['id'];
        $perit = $usuario['nombre_completo'];

        cerrarTicket($pdoLocal, $id, $perit, $coment, $tecnicoId);
        header('Location: admin.php');
        exit;
    }
}

// Manejo de acciones GET
if ($metodo === 'GET') {
    if ($accion === 'atender' && $id > 0) {
        // Solo Ingeniero y Jefe de Informática pueden atender. El Administrador no.
        if ($usuario['rol_nombre'] === 'Administrador') {
            $_SESSION['error_auth'] = 'Los administradores no pueden atender tickets. Usa la sección de asignación para asignarlo a un ingeniero.';
            header('Location: admin.php');
            exit;
        }

        // Si el ticket ya tiene dueño, no se puede "atender" de nuevo.
        $ticketPrevio = obtenerTicketPorId($pdoLocal, $id);
        if ($ticketPrevio && !empty($ticketPrevio['asignado_a'])
            && (int) $ticketPrevio['asignado_a'] !== (int) $usuario['id']) {
            $dueno = obtenerNombreUsuario($pdoLocal, (int) $ticketPrevio['asignado_a']);
            $_SESSION['error_auth'] = 'Este ticket ya lo tomó ' . $dueno . '. Solo él/ella puede trabajarlo.';
            header('Location: admin.php');
            exit;
        }

        actualizarEstatusTicket($pdoLocal, $id, 'B', (int) $usuario['id']);
        header('Location: reporte.php?id=' . $id);
        exit;
    }

    if ($accion === 'imprimir' && $id > 0) {
        header('Location: reporte.php?id=' . $id);
        exit;
    }

    if ($accion === 'cerrar' && $id > 0) {
        // El Administrador no ve el formulario de cierre.
        if ($usuario['rol_nombre'] === 'Administrador') {
            $_SESSION['error_auth'] = 'Los administradores no cierran tickets.';
            header('Location: admin.php');
            exit;
        }

        $ticketPrevio = obtenerTicketPorId($pdoLocal, $id);
        // Si el ticket no tiene dueño, hay que atenderlo primero.
        if ($ticketPrevio && empty($ticketPrevio['asignado_a'])) {
            $_SESSION['error_auth'] = 'Primero atiende el ticket para tomarlo; luego podrás cerrarlo.';
            header('Location: admin.php');
            exit;
        }
        // Si el ticket tiene dueño y no es el usuario actual, bloquear.
        if ($ticketPrevio && (int) $ticketPrevio['asignado_a'] !== (int) $usuario['id']) {
            $dueno = obtenerNombreUsuario($pdoLocal, (int) $ticketPrevio['asignado_a']);
            $_SESSION['error_auth'] = 'Este ticket lo tomó ' . $dueno . '. Solo él/ella puede cerrarlo.';
            header('Location: admin.php');
            exit;
        }
    }
}

$tickets = obtenerTicketsFiltrados($pdoLocal, [
    'estatus'    => $estatusParaQuery,
    'usuario_id' => $usuarioFiltro > 0 ? $usuarioFiltro : null,
    'fecha'      => $fechaFiltro ?: null,
]);

$conteos = contarTicketsPorEstatus($pdoLocal);

$ticketCerrar = null;
if ($accion === 'cerrar' && $id > 0) {
    $ticketCerrar = obtenerTicketPorId($pdoLocal, $id);
}

$tecnicos = [];
try {
    $tecnicos = obtenerTecnicos($pdoLocal);
} catch (Throwable $e) {
    $tecnicos = [];
}

$usuariosActivos = [];
if ($esAdmin) {
    try {
        $usuariosActivos = obtenerUsuarios($pdoLocal, true);
    } catch (Throwable $e) {
        $usuariosActivos = [];
    }
}

$opcionesEstatus = [
    'pendientes' => 'Pendientes (Abierto + En atención)',
    'A'          => 'Abierto',
    'B'          => 'En atención',
    'C'          => 'Cerrado',
    'todos'      => 'Todos',
];

function textoEstatus(string $estatus): string
{
    return match ($estatus) {
        'A' => 'Abierto',
        'B' => 'En atención',
        'C' => 'Cerrado',
        default => $estatus,
    };
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Panel - Departamento de informática</title>

  <link href="assets/img/favicon.png" rel="icon">

  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">

  <link href="assets/css/main.css" rel="stylesheet">
  <link href="assets/css/panel.css" rel="stylesheet">
</head>
<body class="panel-page">

  <!-- Navbar superior estilo index.php -->
  <nav class="panel-nav">
    <div class="container-fluid d-flex align-items-center justify-content-between flex-wrap gap-2">
      <a class="panel-nav-brand" href="admin.php">
        <i class="bi bi-headset"></i>
        Panel de Soporte
      </a>

      <button class="btn btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#navPanel">
        <i class="bi bi-list"></i>
      </button>

      <div class="collapse navbar-collapse d-lg-flex align-items-center gap-3" id="navPanel">
        <ul class="navbar-nav d-flex flex-row flex-wrap gap-1 mb-0">
          <li class="nav-item">
            <a class="panel-nav-link <?php echo $accion === '' ? 'active' : ''; ?>" href="admin.php">
              <i class="bi bi-list-task"></i> Pendientes
            </a>
          </li>
          <li class="nav-item">
            <a class="panel-nav-link" href="resueltos.php">
              <i class="bi bi-check2-all"></i> Resueltos
            </a>
          </li>
          <?php if ($esAdmin): ?>
          <li class="nav-item">
            <a class="panel-nav-link" href="usuarios.php">
              <i class="bi bi-people"></i> Usuarios
            </a>
          </li>
          <li class="nav-item">
            <a class="panel-nav-link" href="roles.php">
              <i class="bi bi-person-badge"></i> Roles
            </a>
          </li>
          <?php endif; ?>
        </ul>

        <div class="d-flex align-items-center gap-2 ms-auto">
          <span class="panel-user-chip">
            <i class="bi bi-person-circle"></i>
            <?php echo escaparHtml($usuario['nombre_completo']); ?>
            <small>· <?php echo escaparHtml($usuario['rol_nombre']); ?></small>
          </span>
          <a href="logout.php" class="btn-logout">
            <i class="bi bi-box-arrow-right"></i> Salir
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="container-fluid py-4">

    <?php if ($errAuth): ?>
      <div class="alert alert-warning alert-dismissible fade show" role="alert" data-aos="fade-down">
        <i class="bi bi-exclamation-triangle"></i>
        <?php echo escaparHtml($errAuth); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- Titulo -->
    <div class="panel-section-title" data-aos="fade-up">
      <h2><i class="bi bi-speedometer2" style="color: var(--accent-color);"></i> Panel de Tickets</h2>
      <p>Gestión de tickets pendientes y resueltos del Departamento de Informática.</p>
    </div>

    <!-- Tarjetas de resumen -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="0">
        <div class="panel-card d-flex align-items-center">
          <div class="panel-stat-icon me-3"><i class="bi bi-inbox"></i></div>
          <div>
            <div class="panel-stat-label">Abiertos</div>
            <div class="panel-stat-value"><?php echo (int) $conteos['A']; ?></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="100">
        <div class="panel-card d-flex align-items-center">
          <div class="panel-stat-icon me-3"><i class="bi bi-tools"></i></div>
          <div>
            <div class="panel-stat-label">En atención</div>
            <div class="panel-stat-value"><?php echo (int) $conteos['B']; ?></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="200">
        <div class="panel-card d-flex align-items-center">
          <div class="panel-stat-icon me-3"><i class="bi bi-check2-circle"></i></div>
          <div>
            <div class="panel-stat-label">Cerrados</div>
            <div class="panel-stat-value"><?php echo (int) $conteos['C']; ?></div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="300">
        <div class="panel-card d-flex align-items-center">
          <div class="panel-stat-icon me-3"><i class="bi bi-clipboard-data"></i></div>
          <div>
            <div class="panel-stat-label">Total</div>
            <div class="panel-stat-value"><?php echo array_sum($conteos); ?></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filtros reactivos -->
    <form method="get" class="panel-filters mb-4" id="formFiltros" data-aos="fade-up">
      <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
          <label for="estatus"><i class="bi bi-funnel"></i> Estatus</label>
          <select id="estatus" name="estatus" class="form-select" autocomplete="off">
            <?php foreach ($opcionesEstatus as $valor => $etiqueta): ?>
              <option value="<?php echo escaparHtml($valor); ?>"
                <?php echo $estatusFiltro === $valor ? 'selected' : ''; ?>>
                <?php echo escaparHtml($etiqueta); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label for="usuario_id"><i class="bi bi-person"></i> Asignado a</label>
          <select id="usuario_id" name="usuario_id" class="form-select" autocomplete="off">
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
          <label for="fecha"><i class="bi bi-calendar3"></i> Fecha de apertura</label>
          <input type="date" id="fecha" name="fecha" class="form-control"
                 value="<?php echo escaparHtml($fechaFiltro); ?>" autocomplete="off">
        </div>
        <div class="col-6 col-md-3 d-flex gap-2">
          <button type="submit" class="btn-pill flex-grow-1">
            <i class="bi bi-search"></i> Buscar
          </button>
          <a href="admin.php" class="btn-pill-outline" title="Limpiar filtros">
            <i class="bi bi-arrow-counterclockwise"></i>
          </a>
        </div>
      </div>
      <?php if ($fechaFiltro || $estatusFiltro !== 'pendientes' || $usuarioFiltro > 0): ?>
      <div class="mt-3 d-flex flex-wrap gap-2">
        <?php if ($estatusFiltro !== 'pendientes'): ?>
          <span class="filter-chip">
            <i class="bi bi-funnel"></i>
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
          <span class="filter-chip">
            <i class="bi bi-person"></i>
            Asignado a: <?php echo escaparHtml($nombreFiltro); ?>
          </span>
        <?php endif; ?>
        <?php if ($fechaFiltro): ?>
          <span class="filter-chip">
            <i class="bi bi-calendar3"></i>
            Fecha: <?php echo escaparHtml(date('d/m/Y', strtotime($fechaFiltro))); ?>
          </span>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </form>

    <!-- Formulario de cierre -->
    <?php if ($ticketCerrar): ?>
    <div class="row justify-content-center mb-4" data-aos="fade-up">
      <div class="col-lg-8">
        <div class="panel-close-card">
          <div class="close-header">
            <i class="bi bi-check-circle"></i>
            Cerrar ticket #<?php echo escaparHtml((string)$ticketCerrar['id']); ?>
          </div>
          <div class="close-body">
            <form method="post" action="admin.php?accion=cerrar&id=<?php echo escaparHtml((string)$ticketCerrar['id']); ?>">
              <div class="mb-3">
                <label class="form-label">Técnico que cierra</label>
                <div class="form-control bg-light" readonly>
                  <i class="bi bi-person-check"></i>
                  <?php echo escaparHtml($usuario['nombre_completo']); ?>
                  <small class="text-muted">(tú)</small>
                </div>
                <input type="hidden" name="tecnico_id" value="<?php echo (int) $usuario['id']; ?>">
                <input type="hidden" name="perit" value="<?php echo escaparHtml($usuario['nombre_completo']); ?>">
                <div class="form-text">
                  <i class="bi bi-info-circle"></i>
                  Tomaste este ticket, por eso se cierra a tu nombre. Solo tú puedes cerrarlo.
                </div>
              </div>
              <div class="mb-3">
                <label for="coment" class="form-label">Comentarios de cierre</label>
                <textarea class="form-control" id="coment" name="coment" rows="4" required></textarea>
              </div>
              <div class="d-flex justify-content-between">
                <a href="admin.php" class="btn-accion btn-accion-outline">
                  <i class="bi bi-x-lg"></i> Cancelar
                </a>
                <button type="submit" class="btn-accion btn-accion-primary">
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
    <div class="panel-table" data-aos="fade-up">
      <h3>
        <i class="bi bi-list-task"></i>
        <?php
          $titulos = [
              'pendientes' => 'Tickets pendientes',
              'A'          => 'Tickets abiertos',
              'B'          => 'Tickets en atención',
              'C'          => 'Tickets cerrados',
              'todos'      => 'Todos los tickets',
          ];
          echo escaparHtml($titulos[$estatusFiltro]);
        ?>
        <span class="count"><?php echo count($tickets); ?></span>
      </h3>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Reporte</th>
              <th>Estatus</th>
              <th>Fecha</th>
              <th>Solicitante</th>
              <th class="d-none d-md-table-cell">Ext.</th>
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
              <td colspan="10">
                <div class="empty-state">
                  <i class="bi bi-inbox"></i>
                  No hay tickets<?php echo $fechaFiltro ? ' para la fecha seleccionada' : ''; ?> con los filtros actuales.
                </div>
              </td>
            </tr>
            <?php else: ?>
              <?php foreach ($tickets as $ticket): ?>
              <tr>
                <td class="fw-bold"><?php echo escaparHtml((string)$ticket['id']); ?></td>
                <td>
                  <span class="badge-estatus badge-estatus-<?php echo escaparHtml($ticket['estatus']); ?>">
                    <?php if ($ticket['estatus'] === 'A'): ?><i class="bi bi-flag"></i>
                    <?php elseif ($ticket['estatus'] === 'B'): ?><i class="bi bi-tools"></i>
                    <?php else: ?><i class="bi bi-check2"></i><?php endif; ?>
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
                    <span class="badge-rol">
                      <i class="bi bi-person"></i> <?php echo escaparHtml($ticket['asignado_a_nombre']); ?>
                    </span>
                  <?php elseif (!empty($ticket['cerrado_por_nombre'])): ?>
                    <span class="badge-rol" style="background: color-mix(in srgb, #198754 12%, transparent); color: #0f5132;">
                      <i class="bi bi-check2"></i> <?php echo escaparHtml($ticket['cerrado_por_nombre']); ?>
                    </span>
                  <?php elseif (!empty($ticket['perit'])): ?>
                    <span class="badge-rol" style="background: rgba(69,80,91,0.08); color: var(--default-color); opacity:0.75;" title="Histórico (pre-migración)">
                      <i class="bi bi-clock-history"></i> <?php echo escaparHtml($ticket['perit']); ?>
                    </span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <div class="btn-group btn-group-sm" role="group">
                    <a href="admin.php?accion=imprimir&id=<?php echo (int) $ticket['id']; ?>"
                       class="btn-accion btn-accion-outline" title="Imprimir / Ver">
                      <i class="bi bi-printer"></i>
                    </a>
                    <?php
                      // ¿Puede atender? Solo Ingeniero y Jefe. Se puede atender si:
                      //   * El ticket está Abierto (A) sin dueño, o
                      //   * El ticket está En atención (B) pero sin dueño (legacy,
                      //     pre-migración). En ese caso, "atender" = tomar el ticket.
                      $puedeAtender = $usuario['rol_nombre'] !== 'Administrador'
                          && in_array($ticket['estatus'], ['A', 'B'], true)
                          && empty($ticket['asignado_a']);
                      // ¿Puede cerrar? Solo el dueño del ticket cuando ya está
                      // En atención (B) y es mío. El flujo es: Atender → Cerrar.
                      $esDueno = !empty($ticket['asignado_a'])
                          && (int) $ticket['asignado_a'] === (int) $usuario['id'];
                      $puedeCerrar = $usuario['rol_nombre'] !== 'Administrador'
                          && $ticket['estatus'] === 'B'
                          && $esDueno;
                    ?>
                    <?php if ($puedeAtender): ?>
                    <a href="admin.php?accion=atender&id=<?php echo (int) $ticket['id']; ?>"
                       class="btn-accion btn-accion-primary" title="Atender (toma el ticket)">
                      <i class="bi bi-tools"></i> Atender
                    </a>
                    <?php endif; ?>
                    <?php if ($puedeCerrar): ?>
                    <a href="admin.php?accion=cerrar&id=<?php echo (int) $ticket['id']; ?>"
                       class="btn-accion btn-accion-danger" title="Cerrar ticket">
                      <i class="bi bi-check-circle"></i> Cerrar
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

  <!-- Overlay de "filtrando..." -->
  <div class="filtrando-overlay" id="filtrandoOverlay">
    <div class="spinner-border"></div>
    <span>Filtrando...</span>
  </div>

  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script>
  AOS.init({ duration: 600, once: true, offset: 60 });

  // Filtros reactivos: auto-submit con debounce
  (function() {
    const form = document.getElementById('formFiltros');
    if (!form) return;
    const overlay = document.getElementById('filtrandoOverlay');
    const inputs = form.querySelectorAll('select, input[type="date"]');

    let timer = null;
    inputs.forEach(el => {
      el.addEventListener('change', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
          if (overlay) overlay.classList.add('active');
          form.submit();
        }, 350);
      });
      if (el.tagName === 'INPUT') {
        el.addEventListener('input', () => {
          clearTimeout(timer);
          timer = setTimeout(() => {
            if (overlay) overlay.classList.add('active');
            form.submit();
          }, 600);
        });
      }
    });
  })();
  </script>
</body>
</html>