<?php
require_once 'includes/auth.php';
require_once 'includes/funciones.php';
requerirAuth();

// La conexión PDO se obtiene al cargar funciones.php/config/db.php
$pdoLocal = $pdo;

$accion = $_REQUEST['accion'] ?? '';
$id = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Manejo de acciones POST (cerrar ticket)
if ($metodo === 'POST') {
    if ($accion === 'cerrar' && $id > 0) {
        $perit = $_POST['perit'] ?? '';
        $coment = $_POST['coment'] ?? '';
        cerrarTicket($pdoLocal, $id, $perit, $coment);
        header('Location: admin.php');
        exit;
    }
}

// Manejo de acciones GET
if ($metodo === 'GET') {
    if ($accion === 'atender' && $id > 0) {
        actualizarEstatusTicket($pdoLocal, $id, 'B');
        header('Location: reporte.php?id=' . $id);
        exit;
    }

    if ($accion === 'imprimir' && $id > 0) {
        header('Location: reporte.php?id=' . $id);
        exit;
    }
}

// Tickets activos (Abierto o En atención)
$tickets = obtenerTicketsPorEstatus($pdoLocal, ['A', 'B']);

// Datos del ticket que se está cerrando, si aplica
$ticketCerrar = null;
if ($accion === 'cerrar' && $id > 0) {
    $ticketCerrar = obtenerTicketPorId($pdoLocal, $id);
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

$tecnicos = [
    'Francisco Javier Díaz Ruiz',
    'Francisco Angeles Avila',
    'Giovanni San Juan Garduño',
    'Arturo Enrique Tapía Guadarrama',
    'Joaquin Camacho Lira',
    'Oscar Valdez Alegria',
    'Jacqueline Damian Pedraza',
    'Servicio Social',
];
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Departamento de informática</title>
  <meta content="" name="description">
  <meta content="" name="keywords">

  <!-- Favicons -->
   <link href="assets/img/favicon.png" rel="icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Raleway:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="assets/css/main.css" rel="stylesheet">

</head>
<script src="impresion.js"></script>
<body class="index-page">

  <!-- Barra superior administrativa -->
  <nav class="navbar navbar-expand-lg navbar-dark" style="background: var(--accent-color, #149ddd);">
    <div class="container-fluid">
      <span class="navbar-brand mb-0 h1">Panel de Administración</span>
      <div class="d-flex">
        <a href="logout.php" class="btn btn-light btn-sm">
          <i class="bi bi-box-arrow-right"></i> Cerrar sesión
        </a>
      </div>
    </div>
  </nav>

    <i class="header-toggle d-xl-none bi bi-list"></i>

    <!-- Panel de administración -->
    <section id="resume" class="contact section">

      <!-- Section Title -->
      <div class="table-container light-background">
        <h2 class="table-title">Tickets pendientes</h2>

        <div class="container">
          <!-- Formulario de cierre (visible solo cuando se solicita cerrar un ticket) -->
          <?php if ($ticketCerrar): ?>
          <div class="row justify-content-center mb-4">
            <div class="col-lg-8">
              <div class="card shadow-sm">
                <div class="card-header bg-danger text-white">
                  <h5 class="card-title mb-0">Cerrar ticket #<?php echo escaparHtml((string)$ticketCerrar['id']); ?></h5>
                </div>
                <div class="card-body">
                  <form method="post" action="admin.php?accion=cerrar&id=<?php echo escaparHtml((string)$ticketCerrar['id']); ?>">
                    <div class="mb-3">
                      <label for="perit" class="form-label">Técnico que atendió</label>
                      <select class="form-select" id="perit" name="perit" required>
                        <option value="" selected disabled>Seleccione un técnico</option>
                        <?php foreach ($tecnicos as $tecnico): ?>
                        <option value="<?php echo escaparHtml($tecnico); ?>"><?php echo escaparHtml($tecnico); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="mb-3">
                      <label for="coment" class="form-label">Comentarios de cierre</label>
                      <textarea class="form-control" id="coment" name="coment" rows="4" required></textarea>
                    </div>
                    <div class="d-flex justify-content-between">
                      <a href="admin.php" class="btn btn-outline-secondary">Cancelar</a>
                      <button type="submit" class="btn btn-danger">Guardar cierre</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
          <?php endif; ?>

          <!-- Listado de tickets -->
          <div class="row justify-content-center">
            <div class="col-12">
              <div class="table-responsive">
                <table class="table table-striped table-hover table-bordered align-middle">
                  <thead class="table-dark">
                    <tr>
                      <th>Reporte</th>
                      <th>Estatus</th>
                      <th>Fecha</th>
                      <th>Solicitante</th>
                      <th>Extensión</th>
                      <th>Piso</th>
                      <th>Área</th>
                      <th>Problema</th>
                      <th class="text-center">Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($tickets)): ?>
                    <tr>
                      <td colspan="9" class="text-center">No hay tickets pendientes.</td>
                    </tr>
                    <?php else: ?>
                      <?php foreach ($tickets as $ticket): ?>
                      <tr>
                        <td><?php echo escaparHtml((string)$ticket['id']); ?></td>
                        <td>
                          <span class="badge bg-<?php echo $ticket['estatus'] === 'A' ? 'warning text-dark' : 'info'; ?>">
                            <?php echo escaparHtml(textoEstatus($ticket['estatus'])); ?>
                          </span>
                        </td>
                        <td><?php echo escaparHtml(date('d/m/Y H:i', strtotime($ticket['fecha']))); ?></td>
                        <td><?php echo escaparHtml($ticket['tsol']); ?></td>
                        <td><?php echo escaparHtml($ticket['text']); ?></td>
                        <td><?php echo escaparHtml($ticket['tpiso']); ?></td>
                        <td><?php echo escaparHtml($ticket['tarea']); ?></td>
                        <td><?php echo escaparHtml($ticket['tpro']); ?></td>
                        <td class="text-center">
                          <div class="btn-group btn-group-sm" role="group" aria-label="Acciones">
                            <a href="admin.php?accion=imprimir&id=<?php echo escaparHtml((string)$ticket['id']); ?>" class="btn btn-secondary" title="Imprimir">
                              <i class="bi bi-printer"></i> Imprimir
                            </a>
                            <a href="admin.php?accion=atender&id=<?php echo escaparHtml((string)$ticket['id']); ?>" class="btn btn-primary" title="Atender">
                              <i class="bi bi-tools"></i> Atender
                            </a>
                            <a href="admin.php?accion=cerrar&id=<?php echo escaparHtml((string)$ticket['id']); ?>" class="btn btn-danger" title="Cerrar">
                              <i class="bi bi-check-circle"></i> Cerrar
                            </a>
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
        </div>
      </div>

    </section><!-- /pendientes Section -->
</body>
</html>
