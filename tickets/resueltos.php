<?php
require_once 'includes/auth.php';
require_once 'includes/funciones.php';
requerirAuth();

$usuario = usuarioActual();
$esAdmin = esAdministrador();

// Filtros
$fechaDesde  = isset($_GET['fecha_desde'])  ? trim($_GET['fecha_desde'])  : '';
$fechaHasta  = isset($_GET['fecha_hasta'])  ? trim($_GET['fecha_hasta'])  : '';
$ingenieroId = isset($_GET['ingeniero_id']) ? (int) $_GET['ingeniero_id'] : 0;

// Validación de formato
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) $fechaDesde = '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) $fechaHasta = '';

$filtros = [];
if ($fechaDesde)  $filtros['fecha_desde']  = $fechaDesde;
if ($fechaHasta)  $filtros['fecha_hasta']  = $fechaHasta;
if ($ingenieroId > 0) $filtros['ingeniero_id'] = $ingenieroId;

$tickets = obtenerTicketsResueltos($pdo, $filtros);

// Ingenieros para el select de filtro (para ingeniero no-admin, solo su propio id)
$tecnicos = obtenerTecnicos($pdo);

// Si el usuario logueado no es admin/jefe, solo puede ver sus propios resueltos.
if (!$esAdmin) {
  $tecnicos = array_values(array_filter($tecnicos, function($t) use ($usuario) {
    return (int) $t['id'] === (int) $usuario['id'];
  }));
  // Forzar filtro por su propio ID aunque el query no lo pida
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
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { background: #f4f6f9; font-family: 'Poppins', sans-serif; }
    .navbar-sup { background: #149ddd; }
    .nav-link-sup { color: rgba(255,255,255,0.85) !important; font-weight: 500; padding: 0.5rem 1rem !important; border-radius: 6px; transition: 0.2s; }
    .nav-link-sup:hover, .nav-link-sup.active { color: #fff !important; background: rgba(255,255,255,0.15); }
    .user-chip { color: #fff; font-size: 0.875rem; padding: 0.4rem 0.75rem; background: rgba(255,255,255,0.15); border-radius: 20px; }
    .filters-card { background: #fff; border-radius: 10px; padding: 1.25rem; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    .panel { background: #fff; border-radius: 10px; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    .table > :not(caption) > * > * { padding: 0.7rem 0.55rem; }
    .table td { font-size: 0.92rem; }
    .badge-rol { background: #e3f2fd; color: #149ddd; }
    @media print {
      .navbar-sup, .filters-card .btn, .no-print { display: none !important; }
      body { background: #fff; }
      .panel { box-shadow: none; padding: 0; }
    }
  </style>
</head>
<body>

  <nav class="navbar navbar-expand-lg navbar-dark navbar-sup">
    <div class="container-fluid">
      <span class="navbar-brand mb-0 h1"><i class="bi bi-headset"></i> Panel de Soporte</span>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navSup">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navSup">
        <ul class="navbar-nav me-auto">
          <li class="nav-item"><a class="nav-link nav-link-sup" href="admin.php"><i class="bi bi-list-task"></i> Pendientes</a></li>
          <li class="nav-item"><a class="nav-link nav-link-sup active" href="resueltos.php"><i class="bi bi-check2-all"></i> Resueltos</a></li>
          <?php if ($esAdmin): ?>
          <li class="nav-item"><a class="nav-link nav-link-sup" href="usuarios.php"><i class="bi bi-people"></i> Usuarios</a></li>
          <li class="nav-item"><a class="nav-link nav-link-sup" href="roles.php"><i class="bi bi-person-badge"></i> Roles</a></li>
          <?php endif; ?>
        </ul>
        <div class="d-flex align-items-center gap-2">
          <span class="user-chip"><i class="bi bi-person-circle"></i> <?php echo escaparHtml($usuario['nombre_completo']); ?>
            <small class="text-white-50">· <?php echo escaparHtml($usuario['rol_nombre']); ?></small>
          </span>
          <a href="logout.php" class="btn btn-light btn-sm"><i class="bi bi-box-arrow-right"></i> Salir</a>
        </div>
      </div>
    </div>
  </nav>

  <div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
      <h2 class="h4 mb-0"><i class="bi bi-check2-all"></i> Tickets resueltos</h2>
      <button type="button" class="btn btn-outline-secondary no-print" onclick="window.print()">
        <i class="bi bi-printer"></i> Imprimir
      </button>
    </div>

    <!-- Filtros -->
    <form method="get" class="filters-card mb-4 no-print">
      <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
          <label class="form-label small text-muted mb-1">Resuelto desde</label>
          <input type="date" name="fecha_desde" class="form-control" value="<?php echo escaparHtml($fechaDesde); ?>">
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small text-muted mb-1">Resuelto hasta</label>
          <input type="date" name="fecha_hasta" class="form-control" value="<?php echo escaparHtml($fechaHasta); ?>">
        </div>
        <div class="col-12 col-md-3">
          <label class="form-label small text-muted mb-1">Ingeniero</label>
          <select name="ingeniero_id" class="form-select">
            <option value="0">Todos</option>
            <?php foreach ($tecnicos as $t): ?>
            <option value="<?php echo (int) $t['id']; ?>" <?php echo $ingenieroId === (int) $t['id'] ? 'selected' : ''; ?>>
              <?php echo escaparHtml($t['nombre_completo']); ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> Filtrar</button>
          <a href="resueltos.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
      </div>
      <?php if ($fechaDesde || $fechaHasta || $ingenieroId): ?>
      <div class="mt-3 d-flex flex-wrap gap-1">
        <?php if ($fechaDesde): ?><span class="badge bg-light text-dark border">Desde: <?php echo escaparHtml(date('d/m/Y', strtotime($fechaDesde))); ?></span><?php endif; ?>
        <?php if ($fechaHasta): ?><span class="badge bg-light text-dark border">Hasta: <?php echo escaparHtml(date('d/m/Y', strtotime($fechaHasta))); ?></span><?php endif; ?>
        <?php if ($ingenieroId): ?>
          <?php
            $nombreIng = '';
            foreach ($tecnicos as $t) { if ((int) $t['id'] === $ingenieroId) { $nombreIng = $t['nombre_completo']; break; } }
          ?>
          <span class="badge badge-rol">Ingeniero: <?php echo escaparHtml($nombreIng); ?></span>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </form>

    <div class="panel">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="text-muted small"><i class="bi bi-list"></i> <?php echo $totalMostrados; ?> ticket(s) resuelto(s)</span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-light">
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
            <tr><td colspan="8" class="text-center text-muted py-5">
              <i class="bi bi-inbox fs-3 d-block mb-2"></i>
              No hay tickets resueltos con esos filtros.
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
                  <span class="badge badge-rol"><i class="bi bi-person-check"></i> <?php echo escaparHtml($t['resuelto_por']); ?></span>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td class="d-none d-md-table-cell small text-truncate" style="max-width:240px;" title="<?php echo escaparHtml($t['coment'] ?? ''); ?>">
                <?php echo escaparHtml($t['coment'] ?? ''); ?>
              </td>
              <td class="text-center no-print">
                <a href="reporte.php?id=<?php echo (int) $t['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Ver ticket">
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

  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>