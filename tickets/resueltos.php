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

// Preset de fecha: 'hoy', 'semana', 'semana-pasada', 'mes', '30', 'todos', 'personalizado'.
$fechaPreset = isset($_GET['fecha_preset']) ? trim($_GET['fecha_preset']) : '';
$presetsValidos = array('hoy', 'semana', 'semana-pasada', 'mes', '30', 'todos', 'personalizado');
if (!in_array($fechaPreset, $presetsValidos, true)) {
    $fechaPreset = '';
}

function calcularRangoPresetResueltos($preset) {
    $hoyTs = strtotime('today');
    switch ($preset) {
        case 'hoy':
            $f = date('Y-m-d', $hoyTs);
            return array($f, $f);
        case 'semana':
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

// Default: 'semana' (lunes-domingo de la semana actual).
// Si el usuario pulsa "Ver todos" o "Limpiar", queda en 'todos' (sin filtro).
$presetEfectivo = $fechaPreset !== '' ? $fechaPreset : 'semana';
if ($presetEfectivo !== 'personalizado') {
    list($fechaDesde, $fechaHasta) = calcularRangoPresetResueltos($presetEfectivo);
}

function resumenRangoFechaResueltos($preset, $fechaDesde, $fechaHasta) {
    if ($preset === 'todos') return 'Sin filtro de fecha (todos)';
    if ($preset === 'personalizado') {
        if ($fechaDesde && $fechaHasta) return date('d/m/Y', strtotime($fechaDesde)) . ' → ' . date('d/m/Y', strtotime($fechaHasta));
        if ($fechaDesde) return 'Desde ' . date('d/m/Y', strtotime($fechaDesde));
        if ($fechaHasta) return 'Hasta ' . date('d/m/Y', strtotime($fechaHasta));
        return 'Selecciona un rango';
    }
    if ($fechaDesde && $fechaHasta) return date('d/m/Y', strtotime($fechaDesde)) . ' → ' . date('d/m/Y', strtotime($fechaHasta));
    return 'Sin rango';
}
$resumenFecha = resumenRangoFechaResueltos($presetEfectivo, $fechaDesde, $fechaHasta);

$filtros = array();
if ($fechaDesde)  $filtros['fecha_desde']  = $fechaDesde;
if ($fechaHasta)  $filtros['fecha_hasta']  = $fechaHasta;
if ($ingenieroId > 0) $filtros['ingeniero_id'] = $ingenieroId;

$tecnicos = obtenerTecnicos($pdo);

if (!$esAdmin) {
  $tecnicosFiltrados = array();
  foreach ($tecnicos as $t) {
    if ((int) $t['id'] === (int) $usuario['id']) {
      $tecnicosFiltrados[] = $t;
    }
  }
  $tecnicos = array_values($tecnicosFiltrados);
  $ingenieroId = (int) $usuario['id'];
  $filtros['ingeniero_id'] = $ingenieroId;
}

// --- Paginación server-side: 50 tickets por página -------------------
$porPagina = 50;
$pagina    = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($pagina < 1) $pagina = 1;

$totalTickets = contarTicketsResueltos($pdo, $filtros);
$totalPaginas = $totalTickets > 0 ? (int) ceil($totalTickets / $porPagina) : 1;
if ($pagina > $totalPaginas) $pagina = $totalPaginas;
$offset = ($pagina - 1) * $porPagina;

$tickets = obtenerTicketsResueltos($pdo, $filtros, $porPagina, $offset);

// Query string base para los enlaces de paginación (preserva filtros).
$qsBase = http_build_query(array_filter(array(
    'ingeniero_id' => $ingenieroId > 0 ? $ingenieroId : null,
    'fecha_preset' => $fechaPreset !== '' ? $fechaPreset : null,
    'fecha_desde'  => ($presetEfectivo === 'personalizado' && $fechaDesde) ? $fechaDesde : null,
    'fecha_hasta'  => ($presetEfectivo === 'personalizado' && $fechaHasta) ? $fechaHasta : null,
)));

function resueltosHrefPagina($p) {
    global $qsBase;
    $qs = $qsBase . ($qsBase !== '' ? '&' : '') . 'page=' . $p;
    return 'resueltos.php' . ($qs !== '' ? '?' . $qs : '');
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
        <!-- Ingeniero (combobox buscable) -->
        <div class="col-12 col-md-3">
          <label><i class="bi bi-person"></i> Ingeniero</label>
          <div class="combo" data-name="ingeniero_id">
            <button type="button" class="combo-trigger" data-toggle="combo" aria-haspopup="listbox" aria-expanded="false">
              <span class="combo-label"><i class="bi bi-person-circle"></i> <span class="combo-text"></span></span>
              <i class="bi bi-chevron-down combo-caret"></i>
            </button>
            <div class="combo-panel">
              <div class="combo-search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" class="combo-search" placeholder="Buscar ingeniero..." autocomplete="off">
              </div>
              <div class="combo-list" role="listbox">
                <div class="combo-option" data-value="0" role="option">
                  <i class="bi bi-people"></i>
                  <span>Todos</span>
                </div>
                <?php foreach ($tecnicos as $t): ?>
                <div class="combo-option" data-value="<?php echo (int) $t['id']; ?>" role="option">
                  <i class="bi bi-person"></i>
                  <span><?php echo escaparHtml($t['nombre_completo']); ?></span>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
            <input type="hidden" name="ingeniero_id" value="<?php echo (int) $ingenieroId; ?>">
          </div>
        </div>

        <!-- Fecha resolución: un solo calendario con selección de rango -->
        <div class="col-12 col-md-7">
          <label><i class="bi bi-calendar3"></i> Fecha de resolución</label>
          <div class="drp" data-target="resueltos">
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
      <?php if ($presetEfectivo !== 'todos' || $ingenieroId > 0): ?>
      <div class="mt-3 d-flex flex-wrap gap-2">
        <?php if ($presetEfectivo !== 'todos'): ?>
          <span class="filter-chip"><i class="bi bi-calendar-range"></i> <?php echo escaparHtml($resumenFecha); ?></span>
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
              <td class="d-none d-md-table-cell small text-truncate" style="max-width:240px;" title="<?php echo escaparHtml(isset($t['coment']) ? $t['coment'] : ''); ?>">
                <?php echo escaparHtml(isset($t['coment']) ? $t['coment'] : ''); ?>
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

      <?php if ($totalPaginas > 1): ?>
      <nav class="paginacion" aria-label="Paginación de tickets resueltos">
        <span class="pag-info">Página <strong><?php echo $pagina; ?></strong> de <strong><?php echo $totalPaginas; ?></strong> · <?php echo $totalTickets; ?> tickets resueltos</span>
        <ul class="pag-lista">
          <li class="pag-item<?php echo $pagina <= 1 ? ' disabled' : ''; ?>">
            <a class="pag-link" href="<?php echo escaparHtml(resueltosHrefPagina(max(1, $pagina - 1))); ?>" aria-label="Anterior"<?php echo $pagina <= 1 ? ' tabindex="-1" aria-disabled="true"' : ''; ?>>&laquo;</a>
          </li>
          <?php
          $inicio = max(1, $pagina - 4);
          $fin    = min($totalPaginas, $pagina + 4);
          if ($inicio > 1) {
              echo '<li class="pag-item"><a class="pag-link" href="' . escaparHtml(resueltosHrefPagina(1)) . '">1</a></li>';
              if ($inicio > 2) echo '<li class="pag-ellipsis"><span>…</span></li>';
          }
          for ($p = $inicio; $p <= $fin; $p++) {
              $activo = $p === $pagina ? ' active' : '';
              echo '<li class="pag-item' . $activo . '"><a class="pag-link" href="' . escaparHtml(resueltosHrefPagina($p)) . '">' . $p . '</a></li>';
          }
          if ($fin < $totalPaginas) {
              if ($fin < $totalPaginas - 1) echo '<li class="pag-ellipsis"><span>…</span></li>';
              echo '<li class="pag-item"><a class="pag-link" href="' . escaparHtml(resueltosHrefPagina($totalPaginas)) . '">' . $totalPaginas . '</a></li>';
          }
          ?>
          <li class="pag-item<?php echo $pagina >= $totalPaginas ? ' disabled' : ''; ?>">
            <a class="pag-link" href="<?php echo escaparHtml(resueltosHrefPagina(min($totalPaginas, $pagina + 1))); ?>" aria-label="Siguiente"<?php echo $pagina >= $totalPaginas ? ' tabindex="-1" aria-disabled="true"' : ''; ?>>&raquo;</a>
          </li>
        </ul>
      </nav>
      <?php endif; ?>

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
    let timer = null;
    const submitForm = (delay) => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        if (overlay) overlay.classList.add('active');
        form.submit();
      }, delay || 350);
    };

    // ---------- Combobox buscable (Ingeniero) ----------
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

      document.addEventListener('click', (e) => {
        if (!combo.contains(e.target)) close();
      });
    });

    // ---------- Date range picker (un solo calendario) ----------
    initDrp(document.querySelector('.drp[data-target="resueltos"]'));

    function initDrp(drp) {
      if (!drp) return;
      const trigger = drp.querySelector('.drp-trigger');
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
        e.stopPropagation();
        const date = parse(cell.dataset.date);
        if (!rangeStart || (rangeStart && rangeEnd)) {
          rangeStart = date; rangeEnd = null;
          render();
        } else {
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
        // En resueltos el default es "todos" (sin filtro de fecha).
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