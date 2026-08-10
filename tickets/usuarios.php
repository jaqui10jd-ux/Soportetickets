<?php
require_once 'includes/auth.php';
require_once 'includes/funciones.php';
requerirRol(array('Administrador', 'Jefe de Informática'));

$usuario = usuarioActual();
$esAdmin = esAdministrador();

$mensaje = '';
$mensajeError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accionPost = isset($_POST['accion']) ? $_POST['accion'] : '';
    try {
        if ($accionPost === 'crear') {
            $u = trim(isset($_POST['usuario']) ? $_POST['usuario'] : '');
            $p = isset($_POST['password']) ? $_POST['password'] : '';
            $n = trim(isset($_POST['nombre_completo']) ? $_POST['nombre_completo'] : '');
            $r = (int) (isset($_POST['rol_id']) ? $_POST['rol_id'] : 0);
            if ($u === '' || $p === '' || $n === '' || $r <= 0) {
                throw new InvalidArgumentException('Completa todos los campos obligatorios.');
            }
            if (strlen($p) < 4) {
                throw new InvalidArgumentException('La contraseña debe tener al menos 4 caracteres.');
            }
            crearUsuario($pdo, $u, $p, $n, $r);
            $mensaje = 'Usuario creado correctamente.';
        } elseif ($accionPost === 'editar') {
            $idu = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
            $n = trim(isset($_POST['nombre_completo']) ? $_POST['nombre_completo'] : '');
            $r = (int) (isset($_POST['rol_id']) ? $_POST['rol_id'] : 0);
            $a = (int) (isset($_POST['activo']) ? $_POST['activo'] : 0);
            $p = isset($_POST['password']) ? $_POST['password'] : '';
            if ($idu <= 0 || $n === '' || $r <= 0) {
                throw new InvalidArgumentException('Datos inválidos.');
            }
            $target = obtenerUsuarioPorId($pdo, $idu);
            if (!$target) {
                throw new InvalidArgumentException('El usuario no existe.');
            }
            if ($a === 0 && in_array($target['rol_nombre'], array('Administrador', 'Jefe de Informática'), true)) {
                $sql = "SELECT COUNT(*) FROM usuarios u INNER JOIN roles r ON r.id = u.rol_id
                        WHERE u.activo = 1 AND r.nombre IN ('Administrador', 'Jefe de Informática')";
                $totalActivos = (int) $pdo->query($sql)->fetchColumn();
                if ($totalActivos <= 1) {
                    throw new InvalidArgumentException('No se puede desactivar: debe quedar al menos un Administrador o Jefe activo.');
                }
            }
            if ($idu === (int) $usuario['id'] && $a === 0) {
                throw new InvalidArgumentException('No puedes desactivar tu propia cuenta.');
            }
            actualizarUsuario($pdo, $idu, $n, $r, $a, $p !== '' ? $p : null);
            $mensaje = 'Usuario actualizado correctamente.';
        } elseif ($accionPost === 'desactivar') {
            $idu = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
            desactivarUsuario($pdo, $idu, (int) $usuario['id']);
            $mensaje = 'Usuario desactivado.';
        } elseif ($accionPost === 'activar') {
            $idu = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
            activarUsuario($pdo, $idu);
            $mensaje = 'Usuario activado.';
        }
    } catch (Exception $e) {
        $mensajeError = $e->getMessage();
    }
}

$usuarios = obtenerUsuarios($pdo, false);
$roles = obtenerRoles($pdo);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Usuarios - Panel de Soporte</title>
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
          <li class="nav-item"><a class="panel-nav-link active" href="usuarios.php"><i class="bi bi-people"></i> Usuarios</a></li>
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
      <h2><i class="bi bi-people" style="color: var(--accent-color);"></i> Usuarios</h2>
      <p>Administra los ingenieros y supervisores que atienden tickets.</p>
    </div>

    <div class="d-flex justify-content-end mb-3" data-aos="fade-up">
      <button type="button" class="btn-pill" data-bs-toggle="modal" data-bs-target="#modalUsuario" data-accion="crear">
        <i class="bi bi-plus-lg"></i> Nuevo usuario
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
              <th>Usuario</th>
              <th>Nombre completo</th>
              <th>Rol</th>
              <th class="text-center">Estado</th>
              <th class="text-center">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($usuarios)): ?>
            <tr><td colspan="5">
              <div class="empty-state"><i class="bi bi-people"></i>No hay usuarios registrados.</div>
            </td></tr>
            <?php else: foreach ($usuarios as $u): ?>
            <tr class="<?php echo (int) $u['activo'] === 1 ? '' : 'opacity-50'; ?>">
              <td class="fw-bold">
                <?php echo escaparHtml($u['usuario']); ?>
                <?php if ((int) $u['es_seed'] === 1): ?>
                  <span class="badge-rol" style="background: rgba(69,80,91,0.1); color: var(--heading-color);" title="Usuario del sistema">
                    <i class="bi bi-shield-lock"></i>
                  </span>
                <?php endif; ?>
              </td>
              <td><?php echo escaparHtml($u['nombre_completo']); ?></td>
              <td><span class="badge-rol"><?php echo escaparHtml($u['rol_nombre']); ?></span></td>
              <td class="text-center">
                <?php if ((int) $u['activo'] === 1): ?>
                  <span class="badge-estatus badge-estatus-C"><i class="bi bi-check-circle"></i> Activo</span>
                <?php else: ?>
                  <span class="badge-rol" style="background: rgba(69,80,91,0.1); color: var(--default-color);">
                    <i class="bi bi-pause-circle"></i> Inactivo
                  </span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn-accion btn-accion-outline"
                          data-bs-toggle="modal" data-bs-target="#modalUsuario"
                          data-accion="editar"
                          data-id="<?php echo (int) $u['id']; ?>"
                          data-usuario="<?php echo escaparHtml($u['usuario']); ?>"
                          data-nombre="<?php echo escaparHtml($u['nombre_completo']); ?>"
                          data-rol="<?php echo (int) $u['rol_id']; ?>"
                          data-activo="<?php echo (int) $u['activo']; ?>"
                          title="Editar">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <?php if ((int) $u['activo'] === 1): ?>
                    <form method="post" action="usuarios.php" class="d-inline">
                      <input type="hidden" name="accion" value="desactivar">
                      <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                      <button type="submit" class="btn-accion btn-accion-outline"
                              style="border-color: #f0ad4e; color: #f0ad4e;"
                              <?php echo ((int) $u['id'] === (int) $usuario['id']) ? 'disabled title="No puedes desactivarte"' : 'title="Desactivar"'; ?>>
                        <i class="bi bi-pause-circle"></i>
                      </button>
                    </form>
                  <?php else: ?>
                    <form method="post" action="usuarios.php" class="d-inline">
                      <input type="hidden" name="accion" value="activar">
                      <input type="hidden" name="id" value="<?php echo (int) $u['id']; ?>">
                      <button type="submit" class="btn-accion btn-accion-outline"
                              style="border-color: #198754; color: #198754;"
                              title="Activar">
                        <i class="bi bi-play-circle"></i>
                      </button>
                    </form>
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
  <div class="modal fade" id="modalUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="post" action="usuarios.php">
          <div class="modal-header bg-panel">
            <h5 class="modal-title"><i class="bi bi-person"></i> <span id="modalTitulo">Nuevo usuario</span></h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="accion" id="modalAccion" value="crear">
            <input type="hidden" name="id" id="modalId" value="0">
            <div class="mb-3">
              <label class="form-label">Usuario (login) *</label>
              <input type="text" class="form-control" name="usuario" id="modalUsuarioLogin" required maxlength="50">
            </div>
            <div class="mb-3">
              <label class="form-label">Nombre completo *</label>
              <input type="text" class="form-control" name="nombre_completo" id="modalNombre" required maxlength="150">
            </div>
            <div class="mb-3">
              <label class="form-label">Rol *</label>
              <select class="form-select" name="rol_id" id="modalRol" required>
                <option value="">Seleccione un rol</option>
                <?php foreach ($roles as $r): ?>
                <option value="<?php echo (int) $r['id']; ?>"><?php echo escaparHtml($r['nombre']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Contraseña</label>
              <input type="password" class="form-control" name="password" id="modalPassword" autocomplete="new-password">
              <div class="form-text" id="modalPasswordHelp">Mínimo 4 caracteres.</div>
            </div>
            <div class="mb-3" id="modalActivoWrap" style="display:none;">
              <label class="form-label">Estado</label>
              <select class="form-select" name="activo" id="modalActivo">
                <option value="1">Activo</option>
                <option value="0">Inactivo</option>
              </select>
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

  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script>
  AOS.init({ duration: 600, once: true, offset: 60 });
  (function() {
    const modal = document.getElementById('modalUsuario');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', function(event) {
      const btn = event.relatedTarget;
      if (!btn) return;
      const accion = btn.dataset.accion;
      const esEditar = accion === 'editar';
      document.getElementById('modalTitulo').textContent = esEditar ? 'Editar usuario' : 'Nuevo usuario';
      document.getElementById('modalAccion').value = accion;
      document.getElementById('modalId').value = btn.dataset.id || 0;
      document.getElementById('modalUsuarioLogin').value = btn.dataset.usuario || '';
      document.getElementById('modalUsuarioLogin').readOnly = esEditar;
      document.getElementById('modalNombre').value = btn.dataset.nombre || '';
      document.getElementById('modalRol').value = btn.dataset.rol || '';
      document.getElementById('modalPassword').value = '';
      document.getElementById('modalPasswordHelp').textContent = esEditar
        ? 'Dejar en blanco para mantener la contraseña actual.'
        : 'Mínimo 4 caracteres. Obligatorio al crear.';
      document.getElementById('modalPassword').required = !esEditar;
      document.getElementById('modalActivoWrap').style.display = esEditar ? '' : 'none';
      document.getElementById('modalActivo').value = btn.dataset.activo || '1';
    });
  })();
  </script>
</body>
</html>