<?php
require_once 'includes/auth.php';
require_once 'includes/funciones.php';
requerirAuth();

$pdoLocal = $pdo;

$usuario = usuarioActual();
$esAdmin = esAdministrador();

// Filtros combinables: estatus, usuario (asignado_a), fecha
// Preset de fecha activo: 'hoy', 'semana', 'semana-pasada', 'mes', '30',
// 'todos' (sin filtro de fecha), 'personalizado' (fecha_desde/fecha_hasta manuales).
$fechaPreset = isset($_GET['fecha_preset']) ? trim($_GET['fecha_preset']) : '';
$presetsValidos = array('hoy', 'semana', 'semana-pasada', 'mes', '30', 'todos', 'personalizado');
if (!in_array($fechaPreset, $presetsValidos, true)) {
    $fechaPreset = '';
}

$fechaDesde = isset($_GET['fecha_desde']) ? trim($_GET['fecha_desde']) : '';
$fechaHasta = isset($_GET['fecha_hasta']) ? trim($_GET['fecha_hasta']) : '';
if ($fechaDesde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) {
    $fechaDesde = '';
}
if ($fechaHasta !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
    $fechaHasta = '';
}

// Si no hay ningún filtro de fecha en la URL, default = semana actual (lun-dom).
// Calculamos el rango server-side para que el primer render ya traiga la semana.
function calcularRangoPreset($preset) {
    $hoyTs = strtotime('today');
    switch ($preset) {
        case 'hoy':
            $f = date('Y-m-d', $hoyTs);
            return array($f, $f);
        case 'semana':
            // Lunes de esta semana (ISO-8601: semana empieza lunes)
            $lunes = strtotime('monday this week', $hoyTs);
            $domingo = strtotime('+6 days', $lunes);
            return array(date('Y-m-d', $lunes), date('Y-m-d', $domingo));
        case 'semana-pasada':
            $lunesPas = strtotime('monday last week', $hoyTs);
            $domingoPas = strtotime('+6 days', $lunesPas);
            return array(date('Y-m-d', $lunesPas), date('Y-m-d', $domingoPas));
        case 'mes':
            $primero = strtotime('first day of this month', $hoyTs);
            $ultimo = strtotime('last day of this month', $hoyTs);
            return array(date('Y-m-d', $primero), date('Y-m-d', $ultimo));
        case '30':
            $desde = strtotime('-29 days', $hoyTs);
            return array(date('Y-m-d', $desde), date('Y-m-d', $hoyTs));
        case 'todos':
            return array('', '');
        default:
            return array('', '');
    }
}

// Determinar preset efectivo: por defecto, 'semana' (lunes-domingo de la semana actual).
// Si el usuario pulsa "Ver todos" o "Limpiar" en el DRP, queda en 'todos' (sin filtro).
$presetEfectivo = $fechaPreset !== '' ? $fechaPreset : 'semana';
// Si el preset es 'personalizado', respetamos fecha_desde/fecha_hasta tal cual vengan.
if ($presetEfectivo === 'personalizado') {
    // mantener $fechaDesde/$fechaHasta como vienen
} else {
    list($fechaDesde, $fechaHasta) = calcularRangoPreset($presetEfectivo);
}

$filtrosFechaParaQuery = array();
if ($presetEfectivo !== 'todos') {
    if ($fechaDesde !== '') $filtrosFechaParaQuery['fecha_desde'] = $fechaDesde;
    if ($fechaHasta !== '') $filtrosFechaParaQuery['fecha_hasta'] = $fechaHasta;
}

// Filtro de estatus: 'pendientes' (A+B, default), 'A', 'B', 'C', 'todos' (A+B+C)
$estatusFiltro = isset($_GET['estatus']) ? trim($_GET['estatus']) : 'pendientes';
$estatusMap = array(
    'pendientes' => array('A', 'B'),
    'A'          => array('A'),
    'B'          => array('B'),
    'C'          => array('C'),
    'todos'      => array('A', 'B', 'C'),
);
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

// Resumen textual del rango de fecha para mostrar en el trigger del date picker.
function resumenRangoFecha($preset, $fechaDesde, $fechaHasta) {
    if ($preset === 'todos') return 'Sin filtro de fecha (todos)';
    if ($preset === 'personalizado') {
        if ($fechaDesde && $fechaHasta) return date('d/m/Y', strtotime($fechaDesde)) . ' → ' . date('d/m/Y', strtotime($fechaHasta));
        if ($fechaDesde) return 'Desde ' . date('d/m/Y', strtotime($fechaDesde));
        if ($fechaHasta) return 'Hasta ' . date('d/m/Y', strtotime($fechaHasta));
        return 'Sin rango válido';
    }
    if ($fechaDesde && $fechaHasta) return date('d/m/Y', strtotime($fechaDesde)) . ' → ' . date('d/m/Y', strtotime($fechaHasta));
    return 'Sin rango';
}
$resumenFecha = resumenRangoFecha($presetEfectivo, $fechaDesde, $fechaHasta);

$accion = isset($_REQUEST['accion']) ? $_REQUEST['accion'] : '';
$id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;

$metodo = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

$errAuth = isset($_SESSION['error_auth']) ? $_SESSION['error_auth'] : '';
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

// --- Paginación server-side: 50 tickets por página -------------------
$porPagina = 50;
$pagina    = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($pagina < 1) $pagina = 1;

$filtrosParaQuery = array_merge(array(
    'estatus'    => $estatusParaQuery,
    'usuario_id' => $usuarioFiltro > 0 ? $usuarioFiltro : null,
), $filtrosFechaParaQuery);

$totalTickets  = contarTicketsFiltrados($pdoLocal, $filtrosParaQuery);
$totalPaginas  = $totalTickets > 0 ? (int) ceil($totalTickets / $porPagina) : 1;
if ($pagina > $totalPaginas) $pagina = $totalPaginas;
$offset = ($pagina - 1) * $porPagina;

$tickets = obtenerTicketsFiltrados($pdoLocal, $filtrosParaQuery, $porPagina, $offset);

// Query string base para los enlaces de paginación (preserva filtros).
$qsBase = http_build_query(array_filter(array(
    'estatus'     => $estatusFiltro !== 'pendientes' ? $estatusFiltro : null,
    'usuario_id'  => $usuarioFiltro > 0 ? $usuarioFiltro : null,
    'fecha_preset'=> $fechaPreset !== '' ? $fechaPreset : null,
    'fecha_desde' => ($presetEfectivo === 'personalizado' && $fechaDesde) ? $fechaDesde : null,
    'fecha_hasta' => ($presetEfectivo === 'personalizado' && $fechaHasta) ? $fechaHasta : null,
)));

function adminHrefPagina($p) {
    global $qsBase;
    $qs = $qsBase . ($qsBase !== '' ? '&' : '') . 'page=' . $p;
    return 'admin.php' . ($qs !== '' ? '?' . $qs : '');
}

$conteos = contarTicketsPorEstatus($pdoLocal);

$ticketCerrar = null;
if ($accion === 'cerrar' && $id > 0) {
    $ticketCerrar = obtenerTicketPorId($pdoLocal, $id);
}

$tecnicos = array();
try {
    $tecnicos = obtenerTecnicos($pdoLocal);
} catch (Exception $e) {
    $tecnicos = array();
}

$usuariosActivos = array();
if ($esAdmin) {
    try {
        $usuariosActivos = obtenerUsuarios($pdoLocal, true);
    } catch (Exception $e) {
        $usuariosActivos = array();
    }
}

$opcionesEstatus = array(
    'pendientes' => 'Pendientes (Abierto + En atención)',
    'A'          => 'Abierto',
    'B'          => 'En atención',
    'C'          => 'Cerrado',
    'todos'      => 'Todos',
);

function textoEstatus($estatus)
{
    switch ($estatus) {
        case 'A': return 'Abierto';
        case 'B': return 'En atención';
        case 'C': return 'Cerrado';
        default: return $estatus;
    }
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
        <!-- Estatus (combobox buscable) -->
        <div class="col-12 col-md-3">
          <label><i class="bi bi-funnel"></i> Estatus</label>
          <div class="combo" data-name="estatus">
            <button type="button" class="combo-trigger" data-toggle="combo" aria-haspopup="listbox" aria-expanded="false">
              <span class="combo-label"><i class="bi bi-funnel"></i> <span class="combo-text"></span></span>
              <i class="bi bi-chevron-down combo-caret"></i>
            </button>
            <div class="combo-panel">
              <div class="combo-search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" class="combo-search" placeholder="Buscar estatus..." autocomplete="off">
              </div>
              <div class="combo-list" role="listbox">
                <?php foreach ($opcionesEstatus as $valor => $etiqueta): ?>
                  <div class="combo-option" data-value="<?php echo escaparHtml($valor); ?>" role="option">
                    <span><?php echo escaparHtml($etiqueta); ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <input type="hidden" name="estatus" value="<?php echo escaparHtml($estatusFiltro); ?>">
          </div>
        </div>

        <!-- Asignado a (combobox buscable) -->
        <div class="col-12 col-md-3">
          <label><i class="bi bi-person"></i> Asignado a</label>
          <div class="combo" data-name="usuario_id">
            <button type="button" class="combo-trigger" data-toggle="combo" aria-haspopup="listbox" aria-expanded="false">
              <span class="combo-label"><i class="bi bi-person-circle"></i> <span class="combo-text"></span></span>
              <i class="bi bi-chevron-down combo-caret"></i>
            </button>
            <div class="combo-panel">
              <div class="combo-search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" class="combo-search" placeholder="Buscar técnico o nombre..." autocomplete="off">
              </div>
              <div class="combo-list" role="listbox">
                <div class="combo-option" data-value="0" role="option">
                  <i class="bi bi-people"></i>
                  <span>Todos</span>
                </div>
                <?php if ($esAdmin): ?>
                  <?php foreach ($usuariosActivos as $u): ?>
                    <div class="combo-option" data-value="<?php echo (int) $u['id']; ?>" role="option">
                      <i class="bi bi-person"></i>
                      <span><?php echo escaparHtml($u['nombre_completo']); ?></span>
                      <span class="combo-opt-meta"><?php echo escaparHtml($u['rol_nombre']); ?></span>
                    </div>
                  <?php endforeach; ?>
                <?php else: ?>
                  <div class="combo-option" data-value="<?php echo (int) $usuario['id']; ?>" role="option">
                    <i class="bi bi-person"></i>
                    <span><?php echo escaparHtml($usuario['nombre_completo']); ?></span>
                    <span class="combo-opt-meta">Yo</span>
                  </div>
                <?php endif; ?>
              </div>
            </div>
            <input type="hidden" name="usuario_id" value="<?php echo (int) $usuarioFiltro; ?>">
          </div>
        </div>

        <!-- Fecha de apertura: un solo calendario con selección de rango -->
        <div class="col-12 col-md-4">
          <label><i class="bi bi-calendar3"></i> Fecha de apertura</label>
          <div class="drp" data-target="admin" data-allow-todos="1">
            <button type="button" class="drp-trigger" data-toggle="drp" aria-haspopup="dialog" aria-expanded="false">
              <i class="bi bi-calendar3 drp-icon"></i>
              <span class="drp-label">
                <span class="drp-text"><?php echo escaparHtml($resumenFecha); ?></span>
              </span>
              <i class="bi bi-chevron-down drp-caret"></i>
            </button>
            <div class="drp-popover" role="dialog">
              <div class="drp-presets">
                <button type="button" data-preset="hoy" class="<?php echo $presetEfectivo === 'hoy' ? 'active' : ''; ?>"><i class="bi bi-calendar-event"></i> Hoy</button>
                <button type="button" data-preset="semana" class="<?php echo $presetEfectivo === 'semana' ? 'active' : ''; ?>"><i class="bi bi-calendar-week"></i> Esta semana</button>
                <button type="button" data-preset="semana-pasada" class="<?php echo $presetEfectivo === 'semana-pasada' ? 'active' : ''; ?>"><i class="bi bi-calendar-week-fill"></i> Semana pasada</button>
                <button type="button" data-preset="mes" class="<?php echo $presetEfectivo === 'mes' ? 'active' : ''; ?>"><i class="bi bi-calendar3"></i> Este mes</button>
                <button type="button" data-preset="30" class="<?php echo $presetEfectivo === '30' ? 'active' : ''; ?>"><i class="bi bi-calendar-range"></i> 30 días</button>
                <button type="button" data-preset="todos" class="<?php echo $presetEfectivo === 'todos' ? 'active' : ''; ?>"><i class="bi bi-inboxes"></i> Ver todos</button>
              </div>
              <div class="drp-cal">
                <div class="drp-cal-header">
                  <button type="button" class="drp-prev" title="Mes anterior"><i class="bi bi-chevron-left"></i></button>
                  <span class="drp-cal-title"></span>
                  <button type="button" class="drp-next" title="Mes siguiente"><i class="bi bi-chevron-right"></i></button>
                </div>
                <div class="drp-weekdays">
                  <span>L</span><span>M</span><span>X</span><span>J</span><span>V</span><span>S</span><span>D</span>
                </div>
                <div class="drp-days"></div>
              </div>
              <div class="drp-foot">
                <span class="drp-range-text"></span>
                <button type="button" class="drp-clear">Limpiar</button>
              </div>
            </div>
            <input type="hidden" name="fecha_desde" value="<?php echo escaparHtml($fechaDesde); ?>">
            <input type="hidden" name="fecha_hasta" value="<?php echo escaparHtml($fechaHasta); ?>">
            <input type="hidden" name="fecha_preset" value="<?php echo escaparHtml($presetEfectivo); ?>">
          </div>
        </div>

        <div class="col-12 col-md-2 d-flex gap-2">
          <button type="submit" class="btn-pill flex-grow-1">
            <i class="bi bi-search"></i> Buscar
          </button>
          <a href="admin.php" class="btn-pill-outline" title="Limpiar filtros">
            <i class="bi bi-arrow-counterclockwise"></i>
          </a>
        </div>
      </div>
      <?php
        $hayFiltrosActivos = $estatusFiltro !== 'pendientes'
            || $usuarioFiltro > 0
            || $presetEfectivo !== 'todos';
      ?>
      <?php if ($hayFiltrosActivos): ?>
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
        <?php if ($presetEfectivo !== 'todos'): ?>
          <span class="filter-chip">
            <i class="bi bi-calendar-range"></i>
            <?php echo escaparHtml($resumenFecha); ?>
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
          $titulos = array(
              'pendientes' => 'Tickets pendientes',
              'A'          => 'Tickets abiertos',
              'B'          => 'Tickets en atención',
              'C'          => 'Tickets cerrados',
              'todos'      => 'Todos los tickets',
          );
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
                  No hay tickets<?php echo ($presetEfectivo !== 'todos' && ($fechaDesde || $fechaHasta)) ? ' para el rango seleccionado' : ''; ?> con los filtros actuales.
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
                          && in_array($ticket['estatus'], array('A', 'B'), true)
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

      <?php if ($totalPaginas > 1): ?>
      <nav class="paginacion" aria-label="Paginación de tickets">
        <span class="pag-info">Página <strong><?php echo $pagina; ?></strong> de <strong><?php echo $totalPaginas; ?></strong> · <?php echo $totalTickets; ?> tickets</span>
        <ul class="pag-lista">
          <li class="pag-item<?php echo $pagina <= 1 ? ' disabled' : ''; ?>">
            <a class="pag-link" href="<?php echo escaparHtml(adminHrefPagina(max(1, $pagina - 1))); ?>" aria-label="Anterior"<?php echo $pagina <= 1 ? ' tabindex="-1" aria-disabled="true"' : ''; ?>>&laquo;</a>
          </li>
          <?php
          // Mostrar ventana de páginas alrededor de la actual para no dibujar 50 botones.
          $inicio = max(1, $pagina - 4);
          $fin    = min($totalPaginas, $pagina + 4);
          if ($inicio > 1) {
              echo '<li class="pag-item"><a class="pag-link" href="' . escaparHtml(adminHrefPagina(1)) . '">1</a></li>';
              if ($inicio > 2) echo '<li class="pag-ellipsis"><span>…</span></li>';
          }
          for ($p = $inicio; $p <= $fin; $p++) {
              $activo = $p === $pagina ? ' active' : '';
              echo '<li class="pag-item' . $activo . '"><a class="pag-link" href="' . escaparHtml(adminHrefPagina($p)) . '">' . $p . '</a></li>';
          }
          if ($fin < $totalPaginas) {
              if ($fin < $totalPaginas - 1) echo '<li class="pag-ellipsis"><span>…</span></li>';
              echo '<li class="pag-item"><a class="pag-link" href="' . escaparHtml(adminHrefPagina($totalPaginas)) . '">' . $totalPaginas . '</a></li>';
          }
          ?>
          <li class="pag-item<?php echo $pagina >= $totalPaginas ? ' disabled' : ''; ?>">
            <a class="pag-link" href="<?php echo escaparHtml(adminHrefPagina(min($totalPaginas, $pagina + 1))); ?>" aria-label="Siguiente"<?php echo $pagina >= $totalPaginas ? ' tabindex="-1" aria-disabled="true"' : ''; ?>>&raquo;</a>
          </li>
        </ul>
      </nav>
      <?php endif; ?>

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

  (function() {
    const form = document.getElementById('formFiltros');
    if (!form) return;
    const overlay = document.getElementById('filtrandoOverlay');
    let timer = null;
    const submitForm = (delay) => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        if (overlay) overlay.classList.add('active');
        form.submit();
      }, delay || 350);
    };

    // ---------- Combobox buscable ----------
    document.querySelectorAll('.combo').forEach(combo => {
      const trigger = combo.querySelector('.combo-trigger');
      const panel = combo.querySelector('.combo-panel');
      const search = combo.querySelector('.combo-search');
      const list = combo.querySelector('.combo-list');
      const hidden = combo.querySelector('input[type="hidden"]');
      const labelText = combo.querySelector('.combo-text');
      const options = Array.from(combo.querySelectorAll('.combo-option'));

      const syncLabel = () => {
        const sel = options.find(o => o.dataset.value === hidden.value);
        if (sel) {
          labelText.textContent = sel.querySelector('span').textContent.trim();
        } else {
          labelText.textContent = '—';
        }
      };
      const markSelected = () => {
        options.forEach(o => {
          o.classList.toggle('selected', o.dataset.value === hidden.value);
        });
      };
      syncLabel(); markSelected();

      const open = () => {
        document.querySelectorAll('.combo.open').forEach(c => c !== combo && c.classList.remove('open'));
        combo.classList.add('open');
        trigger.setAttribute('aria-expanded', 'true');
        if (search) {
          search.value = '';
          filterOptions('');
          setTimeout(() => search.focus(), 30);
        }
      };
      const close = () => {
        combo.classList.remove('open');
        trigger.setAttribute('aria-expanded', 'false');
      };

      trigger.addEventListener('click', (e) => {
        e.preventDefault();
        combo.classList.contains('open') ? close() : open();
      });

      const filterOptions = (q) => {
        q = q.toLowerCase().trim();
        let firstVisible = null;
        options.forEach(o => {
          const txt = o.textContent.toLowerCase();
          const match = !q || txt.includes(q);
          o.style.display = match ? '' : 'none';
          o.classList.remove('active');
          if (match && !firstVisible) firstVisible = o;
        });
        if (firstVisible) firstVisible.classList.add('active');
        // Mensaje de vacío
        let empty = combo.querySelector('.combo-empty');
        const anyVisible = options.some(o => o.style.display !== 'none');
        if (!anyVisible) {
          if (!empty) {
            empty = document.createElement('div');
            empty.className = 'combo-empty';
            empty.textContent = 'Sin coincidencias';
            list.appendChild(empty);
          }
          empty.style.display = '';
        } else if (empty) {
          empty.style.display = 'none';
        }
        return firstVisible;
      };

      if (search) {
        search.addEventListener('input', () => filterOptions(search.value));
        search.addEventListener('keydown', (e) => {
          const visible = options.filter(o => o.style.display !== 'none');
          let idx = visible.findIndex(o => o.classList.contains('active'));
          if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (idx < visible.length - 1) idx++;
            else idx = 0;
            visible.forEach(o => o.classList.remove('active'));
            if (visible[idx]) {
              visible[idx].classList.add('active');
              visible[idx].scrollIntoView({ block: 'nearest' });
            }
          } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (idx > 0) idx--;
            else idx = visible.length - 1;
            visible.forEach(o => o.classList.remove('active'));
            if (visible[idx]) {
              visible[idx].classList.add('active');
              visible[idx].scrollIntoView({ block: 'nearest' });
            }
          } else if (e.key === 'Enter') {
            e.preventDefault();
            if (visible[idx]) visible[idx].click();
          } else if (e.key === 'Escape') {
            e.preventDefault();
            close(); trigger.focus();
          }
        });
      }

      options.forEach(o => {
        o.addEventListener('click', () => {
          hidden.value = o.dataset.value;
          syncLabel(); markSelected();
          close();
          submitForm(200);
        });
      });

      // Cerrar al clic fuera
      document.addEventListener('click', (e) => {
        if (!combo.contains(e.target)) close();
      });
    });

    // ---------- Date range picker (un solo calendario) ----------
    initDrp(document.querySelector('.drp[data-target="admin"]'));

    function initDrp(drp) {
      if (!drp) return;
      const trigger = drp.querySelector('.drp-trigger');
      const popover = drp.querySelector('.drp-popover');
      const titleEl = drp.querySelector('.drp-cal-title');
      const daysEl = drp.querySelector('.drp-days');
      const rangeText = drp.querySelector('.drp-range-text');
      const prevBtn = drp.querySelector('.drp-prev');
      const nextBtn = drp.querySelector('.drp-next');
      const clearBtn = drp.querySelector('.drp-clear');
      const presetBtns = drp.querySelectorAll('.drp-presets button');
      const desdeInput = drp.querySelector('input[name="fecha_desde"]');
      const hastaInput = drp.querySelector('input[name="fecha_hasta"]');
      const presetInput = drp.querySelector('input[name="fecha_preset"]');
      const triggerText = drp.querySelector('.drp-text');
      const allowTodos = drp.dataset.allowTodos === '1';
      const meses = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

      const fmt = (d) => {
        const y = d.getFullYear(), m = String(d.getMonth()+1).padStart(2,'0'), day = String(d.getDate()).padStart(2,'0');
        return `${y}-${m}-${day}`;
      };
      const parse = (s) => s ? new Date(s + 'T00:00:00') : null;
      const sameDay = (a, b) => a && b && a.getFullYear()===b.getFullYear() && a.getMonth()===b.getMonth() && a.getDate()===b.getDate();
      const fmtShort = (s) => { const d = parse(s); return d ? String(d.getDate()).padStart(2,'0') + '/' + String(d.getMonth()+1).padStart(2,'0') + '/' + d.getFullYear() : ''; };

      let viewDate = parse(desdeInput.value) || new Date();
      viewDate = new Date(viewDate.getFullYear(), viewDate.getMonth(), 1);
      let rangeStart = parse(desdeInput.value);
      let rangeEnd = parse(hastaInput.value);
      let hoverDate = null;

      const computeRange = (preset) => {
        const hoy = new Date();
        const y = hoy.getFullYear(), m = hoy.getMonth(), d = hoy.getDate();
        let desde = new Date(y, m, d), hasta = new Date(y, m, d);
        switch (preset) {
          case 'hoy': break;
          case 'semana': {
            const dia = hoy.getDay();
            const diffLunes = (dia === 0 ? -6 : 1 - dia);
            desde = new Date(y, m, d + diffLunes);
            hasta = new Date(y, m, d + diffLunes + 6);
            break;
          }
          case 'semana-pasada': {
            const dia = hoy.getDay();
            const diffLunes = (dia === 0 ? -6 : 1 - dia);
            desde = new Date(y, m, d + diffLunes - 7);
            hasta = new Date(y, m, d + diffLunes - 1);
            break;
          }
          case 'mes':
            desde = new Date(y, m, 1);
            hasta = new Date(y, m + 1, 0);
            break;
          case '30':
            desde = new Date(y, m, d - 29);
            hasta = new Date(y, m, d);
            break;
          case 'todos':
            return [null, null];
          default:
            return null;
        }
        return [fmt(desde), fmt(hasta)];
      };

      const render = () => {
        titleEl.textContent = meses[viewDate.getMonth()] + ' ' + viewDate.getFullYear();
        const first = new Date(viewDate.getFullYear(), viewDate.getMonth(), 1);
        const last = new Date(viewDate.getFullYear(), viewDate.getMonth() + 1, 0);
        let firstWeekday = first.getDay() - 1;
        if (firstWeekday < 0) firstWeekday = 6;
        const today = new Date(); today.setHours(0,0,0,0);
        let html = '';
        for (let i = 0; i < firstWeekday; i++) html += '<div class="drp-day empty"></div>';
        for (let d = 1; d <= last.getDate(); d++) {
          const date = new Date(viewDate.getFullYear(), viewDate.getMonth(), d);
          const iso = fmt(date);
          let cls = 'drp-day';
          if (sameDay(date, today)) cls += ' today';
          if (rangeStart && sameDay(date, rangeStart)) cls += ' start';
          if (rangeEnd && sameDay(date, rangeEnd)) cls += ' end';
          if (rangeStart && rangeEnd && date > rangeStart && date < rangeEnd) cls += ' in-range';
          if (rangeStart && !rangeEnd && hoverDate && date > rangeStart && date <= hoverDate) cls += ' preview';
          html += `<div class="${cls}" data-date="${iso}">${d}</div>`;
        }
        daysEl.innerHTML = html;
        // Texto de rango
        if (rangeStart && rangeEnd) rangeText.textContent = fmtShort(fmt(rangeStart)) + ' → ' + fmtShort(fmt(rangeEnd));
        else if (rangeStart) rangeText.textContent = 'Inicio: ' + fmtShort(fmt(rangeStart)) + ' (elige fecha final)';
        else rangeText.textContent = 'Selecciona un rango en el calendario';
      };

      const open = () => {
        document.querySelectorAll('.drp.open').forEach(d => d !== drp && d.classList.remove('open'));
        document.querySelectorAll('.combo.open').forEach(c => c.classList.remove('open'));
        drp.classList.add('open');
        trigger.setAttribute('aria-expanded', 'true');
        // Sincronizar desde el form para descartar medias selecciones previas
        rangeStart = parse(desdeInput.value);
        rangeEnd = parse(hastaInput.value);
        const base = rangeStart || new Date();
        viewDate = new Date(base.getFullYear(), base.getMonth(), 1);
        render();
      };
      const close = () => {
        drp.classList.remove('open');
        trigger.setAttribute('aria-expanded', 'false');
        hoverDate = null;
      };

      trigger.addEventListener('click', (e) => {
        e.preventDefault();
        drp.classList.contains('open') ? close() : open();
      });

      prevBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        viewDate = new Date(viewDate.getFullYear(), viewDate.getMonth() - 1, 1);
        render();
      });
      nextBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        viewDate = new Date(viewDate.getFullYear(), viewDate.getMonth() + 1, 1);
        render();
      });

      daysEl.addEventListener('click', (e) => {
        const cell = e.target.closest('.drp-day:not(.empty)');
        if (!cell) return;
        e.stopPropagation(); // evita que el click llegue al document-handler (render() reemplaza el target)
        const date = parse(cell.dataset.date);
        if (!rangeStart || (rangeStart && rangeEnd)) {
          // Primera selección (o reinicio tras un rango completo)
          rangeStart = date; rangeEnd = null;
          render();
        } else {
          // Segunda selección: completa el rango, aplica y cierra
          if (date < rangeStart) { rangeEnd = rangeStart; rangeStart = date; }
          else { rangeEnd = date; }
          desdeInput.value = fmt(rangeStart);
          hastaInput.value = fmt(rangeEnd);
          presetInput.value = 'personalizado';
          triggerText.textContent = fmtShort(fmt(rangeStart)) + ' → ' + fmtShort(fmt(rangeEnd));
          presetBtns.forEach(b => b.classList.toggle('active', b.dataset.preset === 'personalizado'));
          render();
          close();
          submitForm(150);
        }
      });
      daysEl.addEventListener('mouseover', (e) => {
        const cell = e.target.closest('.drp-day:not(.empty)');
        if (!cell || !rangeStart || rangeEnd) return;
        hoverDate = parse(cell.dataset.date);
        render();
      });

      presetBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const preset = btn.dataset.preset;
          if (preset === 'todos' && !allowTodos) return;
          presetBtns.forEach(b => b.classList.toggle('active', b === btn));
          const r = computeRange(preset);
          if (preset === 'todos') {
            desdeInput.value = ''; hastaInput.value = ''; presetInput.value = 'todos';
            triggerText.textContent = 'Sin filtro de fecha (todos)';
            close();
            submitForm(120);
            return;
          }
          if (r === null) return;
          desdeInput.value = r[0]; hastaInput.value = r[1]; presetInput.value = preset;
          rangeStart = parse(r[0]); rangeEnd = parse(r[1]);
          triggerText.textContent = fmtShort(r[0]) + ' → ' + fmtShort(r[1]);
          viewDate = new Date(rangeStart.getFullYear(), rangeStart.getMonth(), 1);
          render();
          close();
          submitForm(120);
        });
      });

      clearBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        // En admin.php el default es "todos" (sin filtro de fecha).
        rangeStart = null; rangeEnd = null; hoverDate = null;
        desdeInput.value = ''; hastaInput.value = ''; presetInput.value = 'todos';
        triggerText.textContent = 'Sin filtro de fecha (todos)';
        presetBtns.forEach(b => b.classList.toggle('active', b.dataset.preset === 'todos'));
        render();
        close();
        submitForm(120);
      });

      document.addEventListener('click', (e) => {
        if (!drp.contains(e.target)) close();
      });
    }
  })();
  </script>
</body>
</html>