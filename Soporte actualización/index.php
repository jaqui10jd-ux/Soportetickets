<?php
include("configs.php");
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Departamento de Informática - Generar Ticket</title>
  <meta content="" name="description">
  <meta content="" name="keywords">

  <!-- Favicons -->
  <link href="Images/favicon.png" rel="icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@300;400;500;600;700&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">

  <!-- Main CSS File -->
  <link href="css/main.css" rel="stylesheet">
  <!-- C:\Users\al222\Downloads\Soporteedit\Soporte\css\main.css -->
  <script src="impresion.js"></script>
</head>

<body class="index-page">

<?php
if (isset($_REQUEST["inserta"]) && strtolower($_REQUEST["inserta"]) == "registrar") {

  if (empty($_POST['sol']) || empty($_POST['piso']) || empty($_POST['area']) || empty($_POST['pro'])) {
    ?>
    <script type="text/javascript">
      alert("Por favor verifica los campos obligatorios.");
      window.location.href = "index.php";
    </script>
    <?php
  } else {
    $dia = date("Y/m/d H:i:s");
    $enviarticket = mysql_query("INSERT INTO tickets_soporte (tsol,text,tpiso,tarea,tpro,estatus,fecha) values ('".$_POST['sol']."', '".$_POST['ext']."', '".$_POST['piso']."', '".$_POST['area']."', '".$_POST['pro']."','A','".$dia."')");
    $enviarticke = mysql_query("SELECT max(id) as id FROM tickets_soporte");
    
    if ($id = mysql_fetch_array($enviarticke)) {
      ?>
      <div class="container d-flex justify-content-center align-items-center min-vh-100">
        <div class="card shadow-lg p-4 text-center border-0" style="max-width: 420px; border-radius: 15px;">
          
          <div class="mb-3">
            <img src="Images/issemymlogo.png" style="width: 120px;" alt="ISSEMYM Logo">
          </div>

          <i class="bi bi-check-circle-fill display-4 mb-2" style="color: var(--accent-color);"></i>

          <h5 class="fw-bold mb-2" style="color: #333;">¡Reporte Guardado!</h5>
          
          <p class="text-muted mb-3" style="font-size: 0.95rem;">
            Tu reporte se ha almacenado correctamente en el sistema.
          </p>

          <div class="p-3 mb-4 rounded-3" style="background-color: rgba(0, 0, 0, 0.04); border: 1px dashed var(--accent-color);">
            <small class="text-uppercase d-block fw-semibold text-muted" style="font-size: 0.75rem; letter-spacing: 1px;">No. de Reporte</small>
            <span class="fs-3 fw-bold" style="color: var(--accent-color);"><?=$id['id']?></span>
          </div>

          <a href="index.php" class="btn text-white w-100 py-2 mb-3 fw-medium" style="background: var(--accent-color); border-radius: 50px;">
            Regresar al inicio
          </a>

          <small class="text-muted d-block" style="font-size: 0.8rem;">
            Depto. Informática ISSEMYM Toluca
          </small>

        </div>
      </div>
      <?php
    }
  }
} else {
?>

  <header id="header" class="header d-flex flex-column justify-content-center">
    <i class="header-toggle d-xl-none bi bi-list"></i>
    <nav id="navmenu" class="navmenu">
      <ul>
        <li><a href="index.php#hero"><i class="bi bi-house navicon"></i><span>Inicio</span></a></li>
        <li><a href="admin.php"><i class="bi bi-person navicon"></i><span>Administración</span></a></li>
        <li><a href="index.php#contact" class="active"><i class="bi bi-envelope navicon"></i><span>Generar ticket</span></a></li>
        <li><a href="ver_tickets.php"><i class="bi bi-file-earmark-text navicon"></i><span>Tickets pendientes</span></a></li>
      </ul>
    </nav>
  </header>

  <main class="main">

    <!-- Hero Section -->
    <section id="hero" class="hero section light-background">
      <img src="Images/compus.png" alt="">
      <div class="container" data-aos="zoom-out">
        <div class="row justify-content-center">
          <div class="col-lg-9">
            <h2>Departamento de informática</h2>
            <p><span class="typed" data-typed-items="CENTRO MEDICO ISSEMYM, ">CENTRO MEDICO ISSEMYM</span><span class="typed-cursor typed-cursor--blink" aria-hidden="true"></span></p>
          </div>
        </div>
      </div>
    </section>

    <!-- Generar tickets -->
    <section id="contact" class="contact section">
      <div class="container section-title" data-aos="fade-up">
        <h2>Generar ticket</h2>
        <p>Soporte técnico - <?php echo "Fecha: " . date("d/m/Y"); ?></p>
      </div>

      <div class="container" data-aos="fade" data-aos-delay="100">
        <div class="row gy-4">

          <div class="col-lg-4">
            <div class="info-item d-flex" data-aos="fade-up" data-aos-delay="300">
              <i class="bi bi-telephone flex-shrink-0"></i>
              <div>
                <h3>Extensión informática</h3>
                <p>1061051 - Ing. Joaquín Camacho</p>
                <p>1061049 - Ing. Francisco Javier</p>
              </div>
            </div>

            <div class="info-item d-flex" data-aos="fade-up" data-aos-delay="300">
              <i class="bi bi-telephone flex-shrink-0"></i>
              <div>
                <h3>Extensión jefatura de informática</h3>
                <p>1061048 - Ing. Giovanni Garduño</p>
              </div>
            </div>
          </div>

          <div class="col-lg-8">
            <form action="index.php" method="post" enctype="multipart/form-data" class="php-email-form-custom" data-aos="fade-up" data-aos-delay="200">
              <div class="row gy-4">

                <div class="col-md-6">
                  <input type="text" name="sol" class="form-control" placeholder="  Nombre del solicitante" required>
                </div>

                <div class="col-md-6">
                  <input type="text" class="form-control" name="ext" placeholder="Extensión">
                </div>

                <div class="col-md-12">
                  <select class="form-control" name="piso" required style="color: #999;" onchange="this.style.color='#212529'">
                    <option value="" disabled selected hidden>  Piso</option>
                    <option value="Planta Baja" style="color: #000;">Planta Baja</option>
                    <option value="Piso 1" style="color: #000;">Piso 1</option>
                    <option value="Piso 2" style="color: #000;">Piso 2</option>
                    <option value="Piso 3" style="color: #000;">Piso 3</option>
                    <option value="Piso 4" style="color: #000;">Piso 4</option>
                    <option value="Piso 5" style="color: #000;">Piso 5</option>
                  </select>
                </div>

                <div class="col-md-12">
                  <input type="text" class="form-control" name="area" placeholder="  Área" required>
                </div>

                <div class="col-md-12">
                  <textarea class="form-control" name="pro" rows="6" placeholder="  Descripción del problema" required></textarea>
                </div>

                <div class="col-md-12 text-center">
                  <button type="reset" class="btn btn-secondary me-2">Limpiar campos</button>
                  <input type="submit" name="inserta" value="Registrar" class="btn btn-primary" style="background: var(--accent-color); border: 0; padding: 10px 30px; border-radius: 50px; color: #fff;">
                </div>

              </div>
            </form>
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

  <!-- Scroll Top -->
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/typed.js/typed.umd.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>

  <!-- Main JS File -->
  <script src="js/main.js"></script>
  
  <img src="Images/issemymlogo.png" alt="Logo" style="position: fixed; top: 20px; left: 25px; width: 100px; height: 30px; z-index: 9999;">

</body>
</html>
<?php
}
?>