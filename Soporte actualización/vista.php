<?php
include("configs.php");

// Determinamos si hay fecha seleccionada vía POST o asignamos la de hoy por defecto
$fecIni = !empty($_POST['fecIni']) ? $_POST['fecIni'] : date("Y-m-d");

$hoy = $fecIni . " 00:00";
$hoy2 = $fecIni . " 23:59";
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Tickets Resueltos - Soporte Técnico</title>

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

  <!-- Estilos con la paleta personalizada -->
  <style>
    :root {
      --color-primary: #F25D27;
      --color-primary-dark: #F24E29;
      --color-primary-soft: #F28D77;
      --color-bg-light: #F2F2F2;
      --color-dark: #262626;
    }

    body {
      color: var(--color-dark);
    }

    .section-title h2 {
      color: var(--color-dark);
      font-weight: 700;
      border-bottom: 3px solid var(--color-primary);
      display: inline-block;
      padding-bottom: 6px;
    }

    .custom-card {
      background-color: #ffffff;
      border-radius: 12px;
      border-top: 4px solid var(--color-primary);
      box-shadow: 0 4px 15px rgba(38, 38, 38, 0.08);
    }

    .form-control-custom {
      border: 2px solid var(--color-primary-soft);
      border-radius: 8px;
      padding: 8px 14px;
      color: var(--color-dark);
      font-weight: 500;
      transition: all 0.3s ease;
    }

    .form-control-custom:focus {
      border-color: var(--color-primary);
      box-shadow: 0 0 0 0.25rem rgba(242, 93, 39, 0.25);
    }

    /* Tabla con la Paleta de Colores */
    .table-styled {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
      border-radius: 8px;
      overflow: hidden;
    }

    .table-styled thead tr {
      background-color: var(--color-primary);
      color: #ffffff;
      text-align: left;
    }

    .table-styled th {
      padding: 14px 16px;
      font-weight: 600;
      font-size: 0.95rem;
      letter-spacing: 0.5px;
      border: none;
    }

    .table-styled td {
      padding: 12px 16px;
      border-bottom: 1px solid var(--color-bg-light);
      vertical-align: middle;
      color: var(--color-dark);
    }

    .table-styled tbody tr:nth-of-type(even) {
      background-color: var(--color-bg-light);
    }

    .table-styled tbody tr:hover {
      background-color: rgba(242, 141, 119, 0.15);
      transition: background-color 0.2s ease-in-out;
    }

    .badge-ext {
      background-color: var(--color-bg-light);
      color: var(--color-dark);
      font-weight: 600;
      padding: 6px 10px;
      border-radius: 6px;
    }

    .badge-date {
      background-color: var(--color-primary-soft);
      color: #ffffff;
      font-weight: 500;
      padding: 5px 12px;
      border-radius: 20px;
    }


    
  </style>
</head>

<body class="index-page">

  <!-- Logo ISSEMyM Fijo -->
  <img src="Images/issemymlogo.png" alt="Logo ISSEMyM" style="position: fixed; top: 20px; left: 25px; width: 100px; height: 30px; z-index: 9999;">

  <!-- Header / Navigation Sidebar -->
  <header id="header" class="header d-flex flex-column justify-content-center">
    <i class="header-toggle d-xl-none bi bi-list"></i>
    <nav id="navmenu" class="navmenu">
      <ul>
        <li><a href="index.php#hero"><i class="bi bi-house navicon"></i><span>Inicio</span></a></li>
        <li><a href="admin.php"><i class="bi bi-person navicon"></i><span>Administración</span></a></li>
        <li><a href="index.php#contact"><i class="bi bi-envelope navicon"></i><span>Generar ticket</span></a></li>
        <li><a href="ver_tickets.php" class="active"><i class="bi bi-file-earmark-text navicon"></i><span>Tickets pendientes</span></a></li>
      </ul>
    </nav>
  </header>

  <main class="main">

    <section id="resume" class="contact section">
      <div class="container section-title text-center" data-aos="fade-up">
        <h2>Tickets Resueltos</h2>
        <p class="mt-2 text-muted"><i class="bi bi-building me-1" style="color: var(--color-primary);"></i> Área de Informática CMI Toluca</p>
      </div>

      <div class="container" data-aos="fade-up" data-aos-delay="100">
        <div class="custom-card p-4">
          
          <!-- Filtro por Fecha -->
          <form action="vista.php" method="post" name="registro" id="registro" class="mb-4">
            <div class="row align-items-center g-3">
              <div class="col-auto">
                <label for="fecIni" class="form-label fw-bold mb-0" style="color: var(--color-dark);">
                  <i class="bi bi-calendar-event me-1" style="color: var(--color-primary);"></i> Selecciona una fecha:
                </label>
              </div>
              <div class="col-auto">
                <input name="fecIni" id="fecIni" type="date" class="form-control form-control-custom" value="<?php echo htmlspecialchars($fecIni); ?>" onchange="this.form.submit()" required />
              </div>
            </div>
          </form>

          <!-- Encabezado del reporte -->
          <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h5 class="mb-0 fw-bold" style="color: var(--color-dark);">
              <i class="bi bi-journal-check me-2" style="color: var(--color-primary);"></i> Reporte de atención
            </h5>
            <span class="badge-date">
              Día: <?php echo date("d/m/Y", strtotime($fecIni)); ?>
            </span>
          </div>

          <!-- Tabla Estilizada con la Paleta -->
          <div class="table-responsive">
            <table class="table-styled">
              <thead>
                <tr>
                  <th style="width: 22%;">Solicitante</th>
                  <th style="width: 12%;">Extensión</th>
                  <th style="width: 10%;">Piso</th>
                  <th style="width: 20%;">Área</th>
                  <th style="width: 36%;">Problema</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $seleccionarticket = mysql_query("SELECT * FROM tickets_soporte WHERE fecha BETWEEN '" . $hoy . "' AND '" . $hoy2 . "' ORDER BY id ASC");

                if ($seleccionarticket && mysql_num_rows($seleccionarticket) > 0) {
                  while ($mostrarticket = mysql_fetch_array($seleccionarticket)) {
                ?>
                    <tr>
                      <td><strong><?php echo htmlspecialchars($mostrarticket['tsol']); ?></strong></td>
                      <td><span class="badge-ext"><?php echo htmlspecialchars($mostrarticket['text']); ?></span></td>
                      <td><?php echo htmlspecialchars($mostrarticket['tpiso']); ?></td>
                      <td><?php echo htmlspecialchars($mostrarticket['tarea']); ?></td>
                      <td><?php echo htmlspecialchars($mostrarticket['tpro']); ?></td>
                    </tr>
                <?php
                  }
                } else {
                ?>
                  <tr>
                    <td colspan="5" class="text-center py-5 text-muted">
                      <i class="bi bi-inbox fs-1 d-block mb-2" style="color: var(--color-primary-soft);"></i>
                      No se encontraron tickets registrados para la fecha seleccionada.
                    </td>
                  </tr>
                <?php
                }
                ?>
              </tbody>
            </table>
          </div>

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

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="js/main.js"></script>

  <script>
    AOS.init();
  </script>

</body>
</html>