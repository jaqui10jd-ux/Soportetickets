<?php
require_once 'includes/auth.php';
require_once 'includes/funciones.php';

// Si ya está autenticado, enviarlo directamente al panel.
if (estaAutenticado()) {
    header('Location: admin.php');
    exit;
}

$error = '';

/**
 * Intenta autenticar al usuario contra la tabla `usuarios` de la BD.
 * Devuelve true si las credenciales son válidas y el usuario está activo.
 * Devuelve null si la tabla no existe o está vacía (señal para usar fallback).
 * Devuelve false si la tabla existe pero las credenciales no coinciden.
 *
 * @param string $usuario
 * @param string $password
 * @return bool|null
 */
function autenticarConBD(string $usuario, string $password): ?bool
{
    global $pdo;

    try {
        // Verificar que la tabla exista y tenga al menos una fila.
        $stmt = $pdo->query("SELECT COUNT(*) AS n FROM usuarios");
        $n = (int) $stmt->fetchColumn();
        if ($n === 0) {
            return null; // Señal: usar fallback hardcodeado
        }

        $sql = "SELECT u.id, u.usuario, u.password_hash, u.nombre_completo, u.rol_id, u.activo, r.nombre AS rol_nombre
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE u.usuario = ?
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuario]);
        $fila = $stmt->fetch();

        if (!$fila) {
            return false;
        }
        if ((int) $fila['activo'] !== 1) {
            return false;
        }
        if (!password_verify($password, $fila['password_hash'])) {
            return false;
        }

        // Poblar sesión
        $_SESSION['autenticado']     = true;
        $_SESSION['usuario_id']      = (int) $fila['id'];
        $_SESSION['usuario']         = $fila['usuario'];
        $_SESSION['nombre_completo'] = $fila['nombre_completo'];
        $_SESSION['rol_id']          = (int) $fila['rol_id'];
        $_SESSION['rol_nombre']      = $fila['rol_nombre'];

        return true;
    } catch (Throwable $e) {
        // Si la tabla no existe o falla la consulta, devolvemos null para
        // permitir el fallback hardcodeado y no bloquear producción.
        error_log('auth BD falló: ' . $e->getMessage());
        return null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = isset($_POST['usu']) ? trim($_POST['usu']) : '';
    $password = isset($_POST['pass']) ? $_POST['pass'] : '';

    if ($usuario === '' || $password === '') {
        header('Location: index.php?login_error=' . urlencode('Captura usuario y contraseña.') . '#about');
        exit;
    }

    $res = autenticarConBD($usuario, $password);

    if ($res === true) {
        header('Location: admin.php');
        exit;
    }

    if ($res === null) {
        // Fallback defensivo: la migración aún no se aplica. Se acepta
        // admin/admin123 hardcoded para no bloquear el acceso.
        if ($usuario === 'admin' && $password === 'admin123') {
            $_SESSION['autenticado']     = true;
            $_SESSION['usuario_id']      = 0;
            $_SESSION['usuario']         = 'admin';
            $_SESSION['nombre_completo'] = 'Administrador';
            $_SESSION['rol_id']          = 0;
            $_SESSION['rol_nombre']      = 'Administrador';
            header('Location: admin.php');
            exit;
        }
        header('Location: index.php?login_error=' . urlencode('Usuario o contraseña incorrectos.') . '#about');
        exit;
    }

    header('Location: index.php?login_error=' . urlencode('Usuario o contraseña incorrectos.') . '#about');
    exit;
}

// Si llegamos aquí por GET (no POST), redirigir al index — el login se hace
// desde la card de la sección #about del index.php.
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Location: index.php#about');
    exit;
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
      background: linear-gradient(135deg, #149ddd 0%, #0a6e94 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1rem;
    }
    .login-card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.15);
      padding: 2.5rem 2rem;
      width: 100%;
      max-width: 400px;
    }
    .login-title {
      text-align: center;
      margin-bottom: 0.5rem;
      font-weight: 700;
      color: #149ddd;
    }
    .login-sub {
      text-align: center;
      margin-bottom: 1.75rem;
      color: #6c757d;
      font-size: 0.95rem;
    }
    .btn-login {
      width: 100%;
      padding: 0.75rem;
      border: 0;
      border-radius: 50px;
      color: #fff;
      background: #149ddd;
      font-weight: 600;
      transition: 0.3s;
    }
    .btn-login:hover {
      background: #0f7a9c;
      transform: translateY(-1px);
    }
    .form-control:focus {
      border-color: #149ddd;
      box-shadow: 0 0 0 0.2rem rgba(20, 157, 221, 0.2);
    }
    .login-logo {
      display: block;
      margin: 0 auto 1rem;
      max-height: 56px;
    }
  </style>
</head>
<body>

  <div class="login-card">
    <img src="assets/img/issemymlogo.png" alt="ISSEMyM" class="login-logo"
         onerror="this.style.display='none'">
    <h2 class="login-title">Soporte Técnico</h2>
    <p class="login-sub">Ingresa tus credenciales para acceder</p>

    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert">
        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <form action="login.php" method="post" autocomplete="off">
      <div class="mb-3">
        <label for="usu" class="form-label">Usuario</label>
        <input type="text" class="form-control" id="usu" name="usu"
               placeholder="Nombre de usuario" required autofocus
               value="<?php echo htmlspecialchars($usuario ?? '', ENT_QUOTES, 'UTF-8'); ?>">
      </div>

      <div class="mb-4">
        <label for="pass" class="form-label">Contraseña</label>
        <input type="password" class="form-control" id="pass" name="pass"
               placeholder="••••••••" required>
      </div>

      <button type="submit" class="btn-login">Iniciar Sesión</button>
    </form>

    <div class="text-center mt-3">
      <a href="index.php" class="text-decoration-none small">Volver al inicio</a>
    </div>
  </div>

</body>
</html>