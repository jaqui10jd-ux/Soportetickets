<?php
include("configs.php");
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <meta http-equiv="REFRESH" content="20;URL=ver_tickets.php">
  <title>Tickets Pendientes - Soporte Técnico</title>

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
  
  <!-- Script de Impresión JS -->
  <script src="css/impresion.js"></script>
</head>

<body class="index-page">

  <header id="header" class="header d-flex flex-column justify-content-center">
    <i class="header-toggle d-xl-none bi bi-list"></i>
    <nav id="navmenu" class="navmenu">
      <ul>
        <li><a href="index.php#hero"><i class="bi bi-house navicon"></i><span>Inicio</span></a></li>
        <li><a href="index.php#contact"><i class="bi bi-envelope navicon"></i><span>Generar ticket</span></a></li>
        <li><a href="admin.php"><i class="bi bi-person navicon"></i><span>Administración</span></a></li>
        <li><a href="ver_tickets.php" class="active"><i class="bi bi-file-earmark-text navicon"></i><span>Tickets pendientes</span></a></li>
      </ul>
    </nav>
  </header>

  <main class="main">

    <section id="resume" class="contact section">
      <div class="container section-title" data-aos="fade-up">
        <h2>Tickets Activos</h2>
        <p>Fecha actual: <?php echo date("d/m/Y"); ?></p>
      </div>

      <div class="container">
        <div class="table-container light-background p-4 rounded shadow-sm">
          
          <!-- Encabezado con botón alineado a la izquierda del título -->
          <div class="d-flex align-items-center mb-3">
            <a href="http://10.0.0.230:8091/Soporte/informatica.php" class="btn btn-secondary me-3" style="border-radius: 50px; padding: 8px 20px;">
              <i class="bi bi-arrow-left me-1"></i> Informática
            </a>
            <h2 class="table-title mb-0">Tickets pendientes de informática</h2>
          </div>

          <table class="table custom-table table-hover">
            <thead>
              <tr>
                <th>Solicitante</th>
                <th>Extensión</th>
                <th>Piso</th>
                <th>Área</th>
                <th>Problema</th>
                <th>Fecha</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $seleccionarticket = mysql_query("SELECT * FROM tickets_soporte WHERE estatus='A' ORDER BY id ASC");
              
              if ($seleccionarticket && mysql_num_rows($seleccionarticket) > 0) {
                while($mostrarticket = mysql_fetch_array($seleccionarticket)) {
              ?>
                  <tr>
                    <td><?=$mostrarticket['tsol']?></td>
                    <td><?=$mostrarticket['text']?></td>
                    <td><?=$mostrarticket['tpiso']?></td>
                    <td><?=$mostrarticket['tarea']?></td>
                    <td><?=$mostrarticket['tpro']?></td>
                    <td><?=$mostrarticket['fecha']?></td>
                    <td>
                      <button type="button" class="btn btn-primary" style="background: var(--accent-color); border: 0; padding: 10px 30px; border-radius: 50px; color: #fff;" onclick="imprimirFila(this, <?=$mostrarticket['id']?>)">
                        Imprimir ticket
                      </button>
                    </td>
                  </tr>
              <?php
                }
              } else {
              ?>
                <tr>
                  <td colspan="7" class="text-center py-3">No hay tickets pendientes actualmente.</td>
                </tr>
              <?php
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <footer id="footer" class="footer position-relative light-background">
      <div class="footer-info">
        <div class="signup-link">
          <p>
            <strong>Departamento de informática CMI</strong> 
            <span> | </span>
            <a href="#" class="accent-link">Toluca <?php echo date("Y"); ?></a>
          </p>
        </div>
      </div>
    </footer>

  </main>

  <img src="Images/issemymlogo.png" alt="Logo" style="position: fixed; top: 20px; left: 25px; width: 100px; height: 30px; z-index: 9999;">

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="js/main.js"></script>
  
  <script>
    // Inicialización de animaciones AOS
    AOS.init();
  </script>

</body>
</html>