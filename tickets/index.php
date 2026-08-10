<?php
session_start();
require_once 'includes/funciones.php';

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['inserta']) && $_POST['inserta'] === 'registrar') {
    $sol  = isset($_POST['sol'])  ? trim($_POST['sol'])  : '';
    $ext  = isset($_POST['ext'])  ? trim($_POST['ext'])  : '';
    $piso = isset($_POST['piso']) ? trim($_POST['piso']) : '';
    $area = isset($_POST['area']) ? trim($_POST['area']) : '';
    $pro  = isset($_POST['pro'])  ? trim($_POST['pro'])  : '';

    // Validación server-side: la extensión debe ser un entero >= 0.
    // La BD espera un INT en la columna `text`; si llega texto, el INSERT falla.
    if ($ext !== '' && !preg_match('/^\d+$/', $ext)) {
        $error = 'La extensión solo acepta números (0-9).';
        $ext = '';
    } elseif ($sol === '' || $ext === '' || $piso === '' || $area === '' || $pro === '') {
        $error = 'Por favor completa todos los campos requeridos.';
    } else {
        try {
            $id = insertarTicket($pdo, array(
                'tsol'  => $sol,
                'text'  => $ext,
                'tpiso' => $piso,
                'tarea' => $area,
                'tpro'  => $pro,
            ));

            $_SESSION['ticket_creado_id'] = (int) $id;
            header('Location: index.php');
            exit;
        } catch (Exception $e) {
            error_log('Error al insertar ticket: ' . $e->getMessage());
            $error = 'Ocurrió un error al registrar el ticket. Intente más tarde.';
        }
    }
}

$ticketCreadoId = 0;
if (isset($_SESSION['ticket_creado_id'])) {
    $ticketCreadoId = (int) $_SESSION['ticket_creado_id'];
    unset($_SESSION['ticket_creado_id']);
}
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

  <!-- Estilos propios para mantener la apariencia de los botones sin depender de la clase php-email-form -->
  <style>
    .contact form button[type="submit"],
    .contact form button[type="reset"] {
      color: var(--contrast-color);
      background: var(--accent-color);
      border: 0;
      padding: 10px 30px;
      transition: 0.4s;
      border-radius: 50px;
    }

    .contact form button[type="submit"]:hover,
    .contact form button[type="reset"]:hover {
      background: color-mix(in srgb, var(--accent-color), transparent 25%);
    }
  </style>

</head>
<script src="impresion.js"></script>

<body class="index-page">

<?php if ($ticketCreadoId > 0): ?>
  <!-- Card de éxito: ticket registrado -->
  <div class="container d-flex justify-content-center align-items-center min-vh-100">
    <div class="card shadow-lg p-4 text-center border-0" style="max-width: 420px; border-radius: 15px;">

      <div class="mb-3">
        <img src="assets/img/issemymlogo.png" style="width: 120px;" alt="ISSEMyM Logo"
             onerror="this.style.display='none'">
      </div>

      <i class="bi bi-check-circle-fill display-4 mb-2" style="color: var(--accent-color);"></i>

      <h5 class="fw-bold mb-2" style="color: #333;">¡Reporte Guardado!</h5>

      <p class="text-muted mb-3" style="font-size: 0.95rem;">
        Tu reporte se ha almacenado correctamente en el sistema.
      </p>

      <div class="p-3 mb-4 rounded-3" style="background-color: rgba(0, 0, 0, 0.04); border: 1px dashed var(--accent-color);">
        <small class="text-uppercase d-block fw-semibold text-muted" style="font-size: 0.75rem; letter-spacing: 1px;">No. de Reporte</small>
        <span class="fs-3 fw-bold" style="color: var(--accent-color);"><?php echo (int) $ticketCreadoId; ?></span>
      </div>

      <div class="d-flex gap-2 mb-3">
        <a href="reporte.php?id=<?php echo (int) $ticketCreadoId; ?>" class="btn text-white w-100 py-2 fw-medium" style="background: var(--accent-color); border-radius: 50px;">
          <i class="bi bi-printer"></i> Imprimir reporte
        </a>
        <a href="index.php" class="btn w-100 py-2 fw-medium" style="border: 1px solid var(--accent-color); color: var(--accent-color); border-radius: 50px; background: transparent;">
          <i class="bi bi-house"></i> Inicio
        </a>
      </div>

      <small class="text-muted d-block" style="font-size: 0.8rem;">
        Depto. Informática ISSEMyM Toluca
      </small>

    </div>
  </div>

  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/bootstrap-icons/bootstrap-icons.css"></script>
</body>
</html>
<?php exit; ?>
<?php endif; ?>

  <header id="header" class="header d-flex flex-column justify-content-center">

    <i class="header-toggle d-xl-none bi bi-list"></i>

              <nav id="navmenu" class="navmenu">
                <ul>
                  <li><a href="#hero"><i class="bi bi-house navicon"></i><span>Inicio</span></a></li>
                  <li><a href="#about"><i class="bi bi-person navicon"></i><span>Administración</span></a></li>
                  <li><a href="#contact"><i class="bi bi-envelope navicon"></i><span>Generar ticket</span></a></li>
                </ul>
              </nav>

            </header>

            <main class="main">

              <!-- Hero Section -->
              <section id="hero" class="hero section light-background">

                <img src="assets/img/compus.png" alt="">

                <div class="container" data-aos="zoom-out">
                  <div class="row justify-content-center">
                    <div class="col-lg-9">
                      <h2>Departamento de informática</h2>
                      <p> <span class="typed" data-typed-items="CENTRO MEDICO ISSEMYM, ">CENTRO MEDICO ISSEMYM</span><span class="typed-cursor typed-cursor--blink" aria-hidden="true"></span></p>
                    </div>
                  </div>
                </div>

              </section><!-- /Hero Section -->

          <?php if ($mensaje || $error): ?>
            <section class="section light-background py-3">
              <div class="container" data-aos="fade-up">
                <?php if ($mensaje): ?>
                  <div class="alert alert-success" role="alert">
                    <?php echo escaparHtml($mensaje); ?>
                  </div>
                <?php endif; ?>
                <?php if ($error): ?>
                  <div class="alert alert-danger" role="alert">
                    <?php echo escaparHtml($error); ?>
                  </div>
                <?php endif; ?>
              </div>
            </section>
          <?php endif; ?>

            <!-- /Administración -->
              <section id="about" class="about section">

                <!-- Section Title -->
              <div class="login-page light-background">
            <div class="login-card">
              <h2 class="login-title">Soporte Técnico</h2>
              <p class="login-subtitle">Ingresa tus credenciales para acceder</p>

              <?php if (isset($_GET['login_error']) && $_GET['login_error'] !== ''): ?>
                <div class="alert alert-danger" role="alert"
                     style="margin-bottom: 1rem; padding: 0.6rem 1rem; font-size: 0.9rem; border-radius: 8px;">
                  <i class="bi bi-exclamation-triangle"></i>
                  <?php echo htmlspecialchars($_GET['login_error'], ENT_QUOTES, 'UTF-8'); ?>
                </div>
              <?php endif; ?>

              <form action="login.php" method="post" class="login-form">
                <div class="form-group">
                  <label for="usu">Usuario</label>
                  <input type="text" id="usu" name="usu" placeholder="Nombre de usuario" required autofocus>
                </div>

                <div class="form-group">
                  <label for="pass">Contraseña</label>
                  <input type="password" id="pass" name="pass" placeholder="••••••••" required>
                </div>
              <button type="submit" class="btn-login">Iniciar Sesión</button>
              </form>
            </div>
          </div>



              </section><!-- /administracion Section -->



              <!-- Generar tickets -->
              <section id="contact" class="contact section">

                <!-- Section Title -->
                <div class="container section-title" data-aos="fade-up">
                  <h2>Generar ticket</h2>
                  <p>Soporte técnico </p>
                </div><!-- End Section Title -->

                <div class="container" data-aos="fade" data-aos-delay="100">

                  <div class="row gy-4">

                    <div class="col-lg-4">


                      <div class="info-item d-flex" data-aos="fade-up" data-aos-delay="300">
                        <i class="bi bi-telephone flex-shrink-0"></i>
                        <div>
                          <h3>Extensión informática</h3>
                          <p>1061051</p>
                          <p>Ing. Joaquín Camacho </p>

                          <p>1061049</p>
                          <p>Ing. Francisco Javier </p>
                        </div>
                      </div><!-- End Info Item -->

                        <div class="info-item d-flex" data-aos="fade-up" data-aos-delay="300">
                        <i class="bi bi-telephone flex-shrink-0"></i>
                        <div>
                          <h3>Extensión jefatura de informática</h3>
                          <p>1061048</p>
                          <p>Ing. Giovanni Garduño </p>

                        </div>
                      </div><!-- End Info Item -->



                    </div>

                    <div class="col-lg-8">
                      <form action="index.php" method="post" data-aos="fade-up" data-aos-delay="200">
                        <input type="hidden" name="inserta" value="registrar">
                        <div class="row gy-4">

                          <div class="col-md-6">
                            <input type="text" name="sol" class="form-control" placeholder="Nombre del solicitante" required>
                          </div>

                          <div class="col-md-6">
                            <input type="number" class="form-control" name="ext" placeholder="Extensión" required min="0" step="1" inputmode="numeric" pattern="[0-9]+" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                          </div>

                          <div class="col-md-12">
                              <select
                                class="form-control"
                                name="piso"
                                required
                                style="color: #999;"
                                onchange="this.style.color='#212529'">

                                <option value="" disabled selected hidden>Piso</option>
                                <option value="Planta Baja" style="color: #000;">Planta Baja</option>
                                <option value="Piso 1" style="color: #000;">Piso 1</option>
                                <option value="Piso 2" style="color: #000;">Piso 2</option>
                                <option value="Piso 3" style="color: #000;">Piso 3</option>
                                <option value="Piso 4" style="color: #000;">Piso 4</option>
                                <option value="Piso 5" style="color: #000;">Piso 5</option>
                              </select>
                            </div>

                          <div class="col-md-12">
                            <input type="text" class="form-control" name="area" placeholder="Area" required>
                          </div>

                          <div class="col-md-12">
                            <textarea class="form-control" name="pro" rows="6" placeholder="Problema" required></textarea>
                          </div>
                          <div class="col-md-12 text-center">
                            <button type="reset">Limpiar campos</button>
                            <button type="submit">Enviar ticket</button>
                          </div>

                        </div>
                      </form>
                    </div><!-- End Contact Form -->

                  </div>

                </div>

              </section><!-- /tickets Section -->


    <footer id="footer" class="footer position-relative light-background">

        <div class="footer-info">
          <div class="signup-link">
            <p>
              <strong>Departamento de informática CMI</strong>
              <span> | </span>
              <a href="#" class="accent-link">Toluca 2026</a>
            </p>
          </div>
        </div>

    </footer>

  </main>



  <!-- Scroll Top -->
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Preloader -->
  <div id="preloader"></div>

  <!-- Vendor JS Files -->
  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/php-email-form/validate.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/typed.js/typed.umd.js"></script>
  <script src="assets/vendor/purecounter/purecounter_vanilla.js"></script>
  <script src="assets/vendor/waypoints/noframework.waypoints.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
  <script src="assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
  <script src="assets/vendor/isotope-layout/isotope.pkgd.min.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>

  <!-- Main JS File -->
  <script src="assets/js/main.js"></script>

  <img src="assets/img/issemymlogo.png" alt="Logo" style="position: fixed; top: 20px; left: 25px; width: 100px; height: 30px; z-index: 9999;">

          </body>

</html>