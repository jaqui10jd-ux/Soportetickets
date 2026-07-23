<?php
include("configs.php");
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <meta http-equiv="REFRESH" content="10;URL=informatica.php">
  <title>Atención de Tickets - Soporte Técnico</title>

  <!-- Favicons -->
  <link href="Images/favicon.png" rel="icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="css/main.css" rel="stylesheet">

  <script src="jquery.min.js"></script>
  <script>
    function myAjax(x) {
      $.ajax({
        success: function(html) {
          window.location.href = "cerrar.php?id=" + x;
        }
      });
    }

    function atender(x) {
      window.location.href = "reporte.php?id=" + x;
    }

    function cerrar(x) {
      window.location.href = "cerrar.php?id=" + x;
    }
  </script>
</head>

<body class="index-page">

  <!-- Header / Navigation Sidebar -->
  <header id="header" class="header d-flex flex-column justify-content-center">
    <i class="header-toggle d-xl-none bi bi-list"></i>
    <nav id="navmenu" class="navmenu">
      <ul>
        <li><a href="index.php#hero"><i class="bi bi-house navicon"></i><span>Inicio</span></a></li>
        <li><a href="admin.php" class="active"><i class="bi bi-person navicon"></i><span>Administración</span></a></li>
        <li><a href="index.php#contact"><i class="bi bi-envelope navicon"></i><span>Generar ticket</span></a></li>
        <li><a href="ver_tickets.php"><i class="bi bi-file-earmark-text navicon"></i><span>Tickets pendientes</span></a></li>
      </ul>
    </nav>
  </header>

  <main class="main">

    <section id="resume" class="contact section">
      <div class="container section-title" data-aos="fade-up">
        <h2>Atención de Tickets</h2>
        <p><i class="bi bi-clock me-1"></i> Fecha actual: <?php echo date("d/m/Y"); ?></p>
      </div>

      <div class="container">
        <form action="tickets_soporte.php" method="post" enctype="multipart/form-data" name="registro" id="registro">
          <div class="table-container light-background p-4 rounded shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2 class="table-title mb-0">Tickets Activos y en Proceso</h2>
             
            </div>

            <div class="table-responsive">
              <table class="table custom-table table-hover align-middle">
                <thead>
                  <tr>
                    <th>Acción</th>
                    <th>Reporte</th>
                    <th>Estatus</th>
                    <th>Fecha</th>
                    <th>Solicitante</th>
                    <th>Extensión</th>
                    <th>Piso</th>
                    <th>Área</th>
                    <th>Problema</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  $seleccionarticket = mysql_query("SELECT * FROM tickets_soporte WHERE estatus='A' OR estatus='B' ORDER BY id ASC");

                  if ($seleccionarticket && mysql_num_rows($seleccionarticket) > 0) {
                    while ($mostrarticket = mysql_fetch_array($seleccionarticket)) {
                      $id = $mostrarticket['id'];
                      $estatus = $mostrarticket['estatus'];
                  ?>
                      <tr>
                        <td>
                          <button type="button" class="btn btn-sm btn-danger" onclick="myAjax(<?php echo $id; ?>)">
                            <i ></i> Cerrar
                          </button>
                        </td>
                        <td><strong>#<?=$mostrarticket['id']?></strong></td>
                        <td>
                          <?php if ($estatus == 'A'): ?>
                            <span class="badge bg-warning text-dark">Pendiente (A)</span>
                          <?php elseif ($estatus == 'B'): ?>

                             <?php else: ?>
                            <span class="badge bg-secondary"><?=$estatus?></span>
                          <?php endif; ?>
                        </td>
                        <td><?=$mostrarticket['fecha']?></td>
                        <td><?=$mostrarticket['tsol']?></td>
                        <td><?=$mostrarticket['text']?></td>
                        <td><?=$mostrarticket['tpiso']?></td>
                        <td><?=$mostrarticket['tarea']?></td>
                        <td><?=$mostrarticket['tpro']?></td>
                      </tr>
                  <?php
                    }
                  } else {
                  ?>
                    <tr>
                      <td colspan="9" class="text-center py-4 text-muted">
                        <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                        No hay tickets pendientes de atención en este momento.
                      </td>
                    </tr>
                  <?php
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </form>
      </div>
    </section>

    <!-- Footer -->
    <footer id="footer" class="footer position-relative light-background">
      <div class="footer-info text-center">
        <div class="signup-link">
          <p class="mb-0">
            <strong>Departamento de informática CMI</strong>
            <span> | </span>
            <a href="#" class="accent-link">Toluca <?php echo date("Y"); ?></a>
          </p>
        </div>
      </div>
    </footer>

  </main>

  <!-- Logo ISSEMyM Fijo -->
  <img src="Images/issemymlogo.png" alt="Logo ISSEMyM" style="position: fixed; top: 20px; left: 25px; width: 100px; height: 30px; z-index: 9999;">

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="js/main.js"></script>

  <script>
    // Inicialización de animaciones AOS
    AOS.init();
  </script>

</body>
</html>-
