<?php
include("configs.php");
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Administración - Soporte Técnico</title>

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
</head>

<body class="index-page">

<?php
if (isset($_REQUEST["inserta"]) && strtolower($_REQUEST["inserta"]) == "ingresar") {

  if (empty($_POST['usu']) || empty($_POST['pass'])) {
    ?>
    <script type="text/javascript">
      alert("Los campos usuario y contraseña no pueden quedar vacíos.");
      window.location.href = "admin.php";
    </script>
    <?php
  } else {
    if ($_POST['usu'] == "map10") {
      require_once("vista.php");
    } else {
      ?>
      <script type="text/javascript">
        alert("Credenciales incorrectas.");
        window.location.href = "admin.php";
      </script>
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
        <li><a href="index.php#contact"><i class="bi bi-envelope navicon"></i><span>Generar ticket</span></a></li>
        <li><a href="admin.php"><i class="bi bi-person navicon"></i><span>Administración</span></a></li>
        <li><a href="ver_tickets.php" class="active"><i class="bi bi-file-earmark-text navicon"></i><span>Tickets pendientes</span></a></li>
      </ul>
    </nav>
  </header>

  <main class="main">

    <section id="about" class="about section">
      <div class="login-page light-background d-flex justify-content-center align-items-center" style="min-height: 80vh;">
        <div class="login-card p-4 shadow rounded bg-white" style="max-width: 400px; width: 100%;">
          <h2 class="login-title text-center">Soporte Técnico</h2>
          <p class="login-subtitle text-center text-muted">Ingresa tus credenciales para acceder</p>
          
          <form action="admin.php" method="post" enctype="multipart/form-data" class="login-form">
            <div class="form-group mb-3">
              <label for="usu" class="form-label">Usuario</label>
              <input type="text" id="usu" name="usu" class="form-control" placeholder="Nombre de usuario" required>
            </div>
            
            <div class="form-group mb-4">
              <label for="pass" class="form-label">Contraseña</label>
              <input type="password" id="pass" name="pass" class="form-control" placeholder="••••••••" required>
            </div>  

            <input type="submit" name="inserta" value="Ingresar" class="btn btn-primary w-100" style="background: var(--accent-color); border: 0; padding: 10px; border-radius: 50px;">
          </form>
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

  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="js/main.js"></script>

</body>
</html>
<?php
}
?>