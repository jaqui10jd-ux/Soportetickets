<?php
require_once 'includes/auth.php';

// Si ya está autenticado, enviarlo directamente al panel.
if (estaAutenticado()) {
    header('Location: admin.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = isset($_POST['usu']) ? trim($_POST['usu']) : '';
    $password = isset($_POST['pass']) ? $_POST['pass'] : '';

    // Credenciales de desarrollo local. Cambiar en producción.
    if ($usuario === 'admin' && $password === 'admin123') {
        $_SESSION['autenticado'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $error = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Iniciar sesión - Departamento de informática</title>

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">

  <style>
    body {
      background: #f6f6f6;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .login-card {
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.08);
      padding: 2rem;
      width: 100%;
      max-width: 400px;
    }
    .login-title {
      text-align: center;
      margin-bottom: 1.5rem;
      font-weight: 600;
    }
    .btn-login {
      width: 100%;
      padding: 0.75rem;
      border: 0;
      border-radius: 50px;
      color: var(--contrast-color, #fff);
      background: var(--accent-color, #149ddd);
      transition: 0.4s;
    }
    .btn-login:hover {
      background: #0f7a9c;
    }
  </style>
</head>
<body>

  <div class="login-card">
    <h2 class="login-title">Soporte Técnico</h2>
    <p class="text-center text-muted">Ingresa tus credenciales para acceder</p>

    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert">
        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <form action="login.php" method="post">
      <div class="mb-3">
        <label for="usu" class="form-label">Usuario</label>
        <input type="text" class="form-control" id="usu" name="usu" placeholder="Nombre de usuario" required autofocus>
      </div>

      <div class="mb-4">
        <label for="pass" class="form-label">Contraseña</label>
        <input type="password" class="form-control" id="pass" name="pass" placeholder="••••••••" required>
      </div>

      <button type="submit" class="btn-login">Iniciar Sesión</button>
    </form>

    <div class="text-center mt-3">
      <a href="index.php" class="text-decoration-none small">Volver al inicio</a>
    </div>
  </div>

</body>
</html>
