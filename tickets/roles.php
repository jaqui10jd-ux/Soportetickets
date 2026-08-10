<?php
require_once 'includes/auth.php';
require_once 'includes/funciones.php';
requerirRol(array('Administrador', 'Jefe de Informática'));

$usuario = usuarioActual();
$esAdmin = esAdministrador();

$accion = isset($_REQUEST['accion']) ? $_REQUEST['accion'] : '';
$id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
$mensaje = '';
$mensajeError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accionPost = isset($_POST['accion']) ? $_POST['accion'] : '';
    $nombre = trim(isset($_POST['nombre']) ? $_POST['nombre'] : '');
    $descripcion = trim(isset($_POST['descripcion']) ? $_POST['descripcion'] : '');

    try {
        if ($accionPost === 'crear') {
            if ($nombre === '') {
                throw new InvalidArgumentException('El nombre es obligatorio.');
            }
            crearRol($pdo, $nombre, $descripcion);
            $mensaje = 'Rol creado correctamente.';
        } elseif ($accionPost === 'editar') {
            $idRol = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
            if ($idRol <= 0) {
                throw new InvalidArgumentException('ID inválido.');
            }
            if ($nombre === '') {
                throw new InvalidArgumentException('El nombre es obligatorio.');
            }
            $rolActual = obtenerRolPorId($pdo, $idRol);
            if (!$rolActual) {
                throw new InvalidArgumentException('El rol no existe.');
            }
            if ((int) $rolActual['es_seed'] === 1 && $rolActual['nombre'] !== $nombre) {
                $nombre = $rolActual['nombre'];
                $mensajeError = 'Los roles del sistema no pueden renombrarse. Descripción actualizada.';
            }
            actualizarRol($pdo, $idRol, $nombre, $descripcion);
            if ($mensajeError === '') {
                $mensaje = 'Rol actualizado correctamente.';
            }
        } elseif ($accionPost === 'eliminar') {
            $idRol = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
            eliminarRol($pdo, $idRol, (int) $usuario['id']);
            $mensaje = 'Rol eliminado correctamente.';
        }
    } catch (Exception $e) {
        $mensajeError = $e->getMessage();
    }
}

$roles = obtenerRoles($pdo);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Roles - Panel de Soporte</title>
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
      <a class="panel-nav-brand" href="admin.php"><i class="bi bi-headset"></i> Panel de Soporte</a>
      <button class="btn btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#navPanel">
        <i class="bi bi-list"></i>
      </button>
      <div class="collapse navbar-collapse d-lg-flex align-items-center gap-3" id="navPanel">
        <ul class="navbar-nav d-flex flex-row flex-wrap gap-1 mb-0">
          <li class="nav-item"><a class="panel-nav-link" href="admin.php"><i class="bi bi-list-task"></i> Pendientes</a></li>
          <li class="nav-item"><a class="panel-nav-link" href="resueltos.php"><i class="bi bi-check2-all"></i> Resueltos</a></li>
          <?php if ($esAdmin): ?>
          <li class="nav-item"><a class="panel-nav-link" href="usuarios.php"><i class="bi bi-people"></i> Usuarios</a></li>
          <li class="nav-item"><a class="panel-nav-link active" href="roles.php"><i class="bi bi-person-badge"></i> Roles</a></li>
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
      <h2><i class="bi bi-person-badge" style="color: var(--accent-color);"></i> Roles</h2>
      <p>Define los roles del sistema y quién puede acceder a cada módulo.</p>
    </div>

    <div class="d-flex justify-content-end mb-3" data-aos="fade-up">
      <button type="button" class="btn-pill" data-bs-toggle="modal" data-bs-target="#modalRol" data-accion="crear">
        <i class="bi bi-plus-lg"></i> Nuevo rol
      </button>
    </div>

    <?php if ($mensaje): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert" data-aos="fade-down">
        <i class="bi bi-check-circle"></i> <?php echo escaparHtml($mensaje); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
    <?php if ($mensajeError): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert" data-aos="fade-down">
        <i class="bi bi-exclamation-triangle"></i> <?php echo escaparHtml($mensajeError); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="panel-table" data-aos="fade-up">
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Nombre</th>
              <th>Descripción</th>
              <th>Tipo</th>
              <th class="text-center">Usuarios</th>
              <th class="text-center">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($roles)): ?>
            <tr><td colspan="5">
              <div class="empty-state"><i class="bi bi-person-badge"></i>No hay roles registrados.</div>
            </td></tr>
            <?php else: foreach ($roles as $r): ?>
            <tr>
              <td class="fw-bold"><?php echo escaparHtml($r['nombre']); ?></td>
              <td class="small text-muted"><?php echo escaparHtml($r['descripcion']); ?></td>
              <td>
                <?php if ((int) $r['es_seed'] === 1): ?>
                  <span class="badge-rol" style="background: rgba(69,80,91,0.1); color: var(--heading-color);">
                    <i class="bi bi-shield-lock"></i> Sistema
                  </span>
                <?php else: ?>
                  <span class="badge-rol"><i class="bi bi-stars"></i> Personalizado</span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <span class="badge-rol"><?php echo (int) $r['total_usuarios']; ?></span>
              </td>
              <td class="text-center">
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn-accion btn-accion-outline"
                          data-bs-toggle="modal" data-bs-target="#modalRol"
                          data-accion="editar"
                          data-id="<?php echo (int) $r['id']; ?>"
                          data-nombre="<?php echo escaparHtml($r['nombre']); ?>"
                          data-descripcion="<?php echo escaparHtml($r['descripcion']); ?>"
                          data-seed="<?php echo (int) $r['es_seed']; ?>"
                          title="Editar">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <?php if ((int) $r['es_seed'] === 1): ?>
                    <button type="button" class="btn-accion btn-accion-outline" disabled title="Los roles del sistema no se pueden eliminar">
                      <i class="bi bi-trash"></i>
                    </button>
                  <?php elseif ((int) $r['total_usuarios'] > 0): ?>
                    <button type="button" class="btn-accion btn-accion-outline" disabled title="Tiene usuarios asignados">
                      <i class="bi bi-trash"></i>
                    </button>
                  <?php else: ?>
                    <button type="button" class="btn-accion btn-accion-danger" data-bs-toggle="modal" data-bs-target="#modalEliminar"
                            data-id="<?php echo (int) $r['id']; ?>"
                            data-nombre="<?php echo escaparHtml($r['nombre']); ?>"
                            title="Eliminar">
                      <i class="bi bi-trash"></i>
                    </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Modal crear/editar -->
  <div class="modal fade" id="modalRol" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="post" action="roles.php">
          <div class="modal-header bg-panel">
            <h5 class="modal-title"><i class="bi bi-person-badge"></i> <span id="modalTitulo">Nuevo rol</span></h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="accion" id="modalAccion" value="crear">
            <input type="hidden" name="id" id="modalId" value="0">
            <input type="hidden" name="es_seed" id="modalEsSeed" value="0">
            <div class="mb-3">
              <label class="form-label">Nombre *</label>
              <input type="text" class="form-control" name="nombre" id="modalNombre" required maxlength="50">
              <div class="form-text" id="modalNombreHelp">Nombre único del rol.</div>
            </div>
            <div class="mb-3">
              <label class="form-label">Descripción</label>
              <textarea class="form-control" name="descripcion" id="modalDescripcion" rows="3" maxlength="255"></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn-accion btn-accion-outline" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn-accion btn-accion-primary"><i class="bi bi-check-lg"></i> Guardar</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal eliminar -->
  <div class="modal fade" id="modalEliminar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="post" action="roles.php">
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="id" id="eliminarId">
          <div class="modal-header bg-panel" style="background: #dc3545 !important;">
            <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Eliminar rol</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            ¿Seguro que deseas eliminar el rol <strong id="eliminarNombre"></strong>?
            <div class="text-muted small mt-2">Esta acción no se puede deshacer.</div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn-accion btn-accion-outline" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn-accion btn-accion-danger"><i class="bi bi-trash"></i> Eliminar</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script>
  AOS.init({ duration: 600, once: true, offset: 60 });
  (function() {
    const modalRol = document.getElementById('modalRol');
    if (modalRol) {
      modalRol.addEventListener('show.bs.modal', function(event) {
        const btn = event.relatedTarget;
        if (!btn) return;
        const accion = btn.dataset.accion;
        document.getElementById('modalTitulo').textContent = accion === 'editar' ? 'Editar rol' : 'Nuevo rol';
        document.getElementById('modalAccion').value = accion;
        document.getElementById('modalId').value = btn.dataset.id || 0;
        document.getElementById('modalNombre').value = btn.dataset.nombre || '';
        document.getElementById('modalDescripcion').value = btn.dataset.descripcion || '';
        const esSeed = parseInt(btn.dataset.seed || '0', 10);
        document.getElementById('modalEsSeed').value = esSeed;
        const nombreInput = document.getElementById('modalNombre');
        nombreInput.readOnly = esSeed === 1;
        document.getElementById('modalNombreHelp').textContent = esSeed === 1
          ? 'Los roles del sistema no pueden renombrarse.'
          : 'Nombre único del rol.';
      });
    }
    const modalEliminar = document.getElementById('modalEliminar');
    if (modalEliminar) {
      modalEliminar.addEventListener('show.bs.modal', function(event) {
        const btn = event.relatedTarget;
        if (!btn) return;
        document.getElementById('eliminarId').value = btn.dataset.id;
        document.getElementById('eliminarNombre').textContent = btn.dataset.nombre;
      });
    }
  })();
  </script>
</body>
</html>