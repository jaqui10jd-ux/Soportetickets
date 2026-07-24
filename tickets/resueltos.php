<?php
require_once 'includes/auth.php';
require_once 'includes/funciones.php';
requerirAuth();

$usuario = usuarioActual();
$esAdmin = esAdministrador();

$fechaDesde  = isset($_GET['fecha_desde'])  ? trim($_GET['fecha_desde'])  : '';
$fechaHasta  = isset($_GET['fecha_hasta'])  ? trim($_GET['fecha_hasta'])  : '';
$ingenieroId = isset($_GET['ingeniero_id']) ? (int) $_GET['ingeniero_id'] : 0;

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) $fechaDesde = '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) $fechaHasta = '';

$filtros = [];
if ($fechaDesde)  $filtros['fecha_desde']  = $fechaDesde;
if ($fechaHasta)  $filtros['fecha_hasta']  = $fechaHasta;
if ($ingenieroId > 0) $filtros['ingeniero_id'] = $ingenieroId;

$tickets = obtenerTicketsResueltos($pdo, $filtros);

$tecnicos = obtenerTecnicos($pdo);

if (!$esAdmin) {
  $tecnicos = array_values(array_filter($tecnicos, function($t) use ($usuario) {
    return (int) $t['id'] === (int) $usuario['id'];
  }));
  $ingenieroId = (int) $usuario['id'];
  $filtros['ingeniero_id'] = $ingenieroId;
  $tickets = obtenerTicketsResueltos($pdo, $filtros);
}

$totalMostrados = count($tickets);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Tickets resueltos - Panel de Soporte</title>
  <link href="assets/img/favicon.png" rel="icon">
  <link href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">
  <link href="assets/css/panel.css" rel="stylesheet">
</head>
<body class="panel-page">

  <nav class="panel-nav">
    <div class="container-fluid d-flex align-items-center justify-content-between flex-wrap gap-2">
      <a class="panel-nav-brand" href="admin.php">
        <i class="bi bi-headset"></i> Panel de Soporte
      </a>
      <button class="btn btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#navPanel">
        <i class="bi bi-list"></i>
      </button>
      <div class="collapse navbar-collapse d-lg-flex align-items-center gap-3" id="navPanel">
        <ul class="navbar-nav d-flex flex-row flex-wrap gap-1 mb-0">
          <li class="nav-item"><a class="panel-nav-link" href="admin.php"><i class="bi bi-list-task"></i> Pendientes</a></li>
          <li class="nav-item"><a class="panel-nav-link active" href="resueltos.php"><i class="bi bi-check2-all"></i> Resueltos</a></li>
          <?php if ($esAdmin): ?>
          <li class="nav-item"><a class="panel-nav-link" href="usuarios.php"><i class="bi bi-people"></i> Usuarios</a></li>
          <li class="nav-item"><a class="panel-nav-link" href="roles.php"><i class="bi bi-person-badge"></i> Roles</a></li>
          <?php endif; ?>
        </ul>
        <div class="d-flex align-items-center gap-2 ms-auto">
          <span class="panel-user-chip">
            <i class="bi bi-person-circle"></i>
            <?php echo escaparHtml($usuario['nombre_completo']); ?>
            <small>· <?php echo escaparHtml($usuario['rol_nombre']); ?></small>
          </span>
          <a href="logout.php" class="btn-logout"><i class="bi bi-box-arrow-right"></i> Salir</a>
        </div>
      </div>
    </div>
  </nav>

  <div class="container-fluid py-4">

    <div class="panel-section-title" data-aos="fade-up">
      <h2><i class="bi bi-check2-all" style="color: var(--accent-color);"></i> Tickets resueltos</h2>
      <p>Historial de tickets atendidos y cerrados, con filtros por fecha e ingeniero.</p>
    </div>

    <!-- Filtros reactivos -->
    <form method="get" class="panel-filters mb-4 no-print" id="formFiltros" data-aos="fade-up">
      <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
          <label for="fecha_desde"><i class="bi bi-calendar-event"></i> Resuelto desde</label>
          <input type="date" id="fecha_desde" name="fecha_desde" class="form-control"
                 value="<?php echo escaparHtml($fechaDesde); ?>" autocomplete="off">
        </div>
        <div class="col-6 col-md-3">
          <label for="fecha_hasta"><i class="bi bi-calendar-event"></i> Resuelto hasta</label>
          <input type="date" id="fecha_hasta" name="fecha_hasta" class="form-control"
                 value="<?php echo escaparHtml($fechaHasta); ?>" autocomplete="off">
        </div>
        <div class="col-12 col-md-3">
          <label for="ingeniero_id"><i class="bi bi-person"></i> Ingeniero</label>
          <select id="ingeniero_id" name="ingeniero_id" class="form-select" autocomplete="off">
            <option value="0">Todos</option>
            <?php foreach ($tecnicos as $t): ?>
            <option value="<?php echo (int) $t['id']; ?>" <?php echo $ingenieroId === (int) $t['id'] ? 'selected' : ''; ?>>
              <?php echo escaparHtml($t['nombre_completo']); ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
          <button type="submit" class="btn-pill flex-grow-1">
            <i class="bi bi-funnel"></i> Filtrar
          </button>
          <a href="resueltos.php" class="btn-pill-outline" title="Limpiar filtros">
            <i class="bi bi-arrow-counterclockwise"></i>
          </a>
          <button type="button" class="btn-pill-outline" onclick="window.print()" title="Imprimir">
            <i class="bi bi-printer"></i>
          </button>
        </div>
      </div>
      <?php if ($fechaDesde || $fechaHasta || $ingenieroId): ?>
      <div class="mt-3 d-flex flex-wrap gap-2">
        <?php if ($fechaDesde): ?>
          <span class="filter-chip"><i class="bi bi-calendar-event"></i> Desde: <?php echo escaparHtml(date('d/m/Y', strtotime($fechaDesde))); ?></span>
        <?php endif; ?>
        <?php if ($fechaHasta): ?>
          <span class="filter-chip"><i class="bi bi-calendar-event"></i> Hasta: <?php echo escaparHtml(date('d/m/Y', strtotime($fechaHasta))); ?></span>
        <?php endif; ?>
        <?php if ($ingenieroId):
            $nombreIng = '';
            foreach ($tecnicos as $t) { if ((int) $t['id'] === $ingenieroId) { $nombreIng = $t['nombre_completo']; break; } }
        ?>
          <span class="filter-chip"><i class="bi bi-person"></i> Ingeniero: <?php echo escaparHtml($nombreIng); ?></span>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </form>

    <div class="panel-table" data-aos="fade-up">
      <h3>
        <i class="bi bi-list"></i> Resultado
        <span class="count"><?php echo $totalMostrados; ?></span>
      </h3>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Solicitante</th>
              <th class="d-none d-md-table-cell">Área</th>
              <th class="d-none d-lg-table-cell">Abierto</th>
              <th>Resuelto</th>
              <th>Resuelto por</th>
              <th class="d-none d-md-table-cell">Comentario</th>
              <th class="text-center no-print">Ver</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($tickets)): ?>
            <tr><td colspan="8">
              <div class="empty-state">
                <i class="bi bi-inbox"></i>
                No hay tickets resueltos con esos filtros.
              </div>
            </td></tr>
            <?php else: foreach ($tickets as $t): ?>
            <tr>
              <td class="fw-bold"><?php echo (int) $t['id']; ?></td>
              <td><?php echo escaparHtml($t['tsol']); ?></td>
              <td class="d-none d-md-table-cell small"><?php echo escaparHtml($t['tarea']); ?></td>
              <td class="d-none d-lg-table-cell small"><?php echo $t['fecha'] ? escaparHtml(date('d/m/Y H:i', strtotime($t['fecha']))) : ''; ?></td>
              <td class="small"><?php echo $t['fechater'] ? escaparHtml(date('d/m/Y H:i', strtotime($t['fechater']))) : '<span class="text-muted">—</span>'; ?></td>
              <td>
                <?php if (!empty($t['resuelto_por'])): ?>
                  <span class="badge-rol"><i class="bi bi-person-check"></i> <?php echo escaparHtml($t['resuelto_por']); ?></span>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td class="d-none d-md-table-cell small text-truncate" style="max-width:240px;" title="<?php echo escaparHtml($t['coment'] ?? ''); ?>">
                <?php echo escaparHtml($t['coment'] ?? ''); ?>
              </td>
              <td class="text-center no-print">
                <a href="reporte.php?id=<?php echo (int) $t['id']; ?>" class="btn-accion btn-accion-outline" title="Ver ticket">
                  <i class="bi bi-eye"></i>
                </a>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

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