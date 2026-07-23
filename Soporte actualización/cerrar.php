<?php
include("configs.php");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cierre de Ticket - Soporte Técnico CMI</title>

  <!-- Fuentes tipográficas alineadas al sistema -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">

  <!-- Bootstrap 5 CSS -->
  <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.css">

  <style>
    :root {
      --accent-color: #0563bb; /* Color de acento alineado a tu sistema */
      --contrast-color: #ffffff;
      --bg-light: #f4f6f9;
      --card-bg: #ffffff;
      --text-main: #212529;
      --text-muted: #6c757d;
    }

    body {
      font-family: 'Poppins', 'Roboto', sans-serif;
      background-color: var(--bg-light);
      color: var(--text-main);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      padding: 20px;
      margin: 0;
    }

    .ticket-card {
      background: var(--card-bg);
      border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
      width: 100%;
      max-width: 650px;
      padding: 40px;
      margin: 20px 0;
    }

    .header-logo {
      text-align: center;
      margin-bottom: 25px;
    }

    .header-logo img {
      max-width: 140px;
      height: auto;
    }

    .ticket-title {
      font-size: 24px;
      font-weight: 700;
      color: var(--text-main);
      text-align: center;
      margin-bottom: 5px;
    }

    .ticket-date {
      font-size: 13px;
      color: var(--text-muted);
      text-align: center;
      margin-bottom: 30px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
    }

    .form-label {
      font-weight: 600;
      font-size: 14px;
      color: #333;
      margin-bottom: 8px;
    }

    .form-control, .form-select {
      border-radius: 10px;
      padding: 12px 16px;
      font-size: 14px;
      border: 1px solid #ced4da;
      transition: all 0.3s ease;
      background-color: #fdfdfd;
    }

    .form-control:focus, .form-select:focus {
      border-color: var(--accent-color);
      box-shadow: 0 0 0 0.25rem rgba(5, 99, 187, 0.15);
      background-color: #fff;
    }

    /* Estilos del botón solicitados */
    .btn-custom {
      background: var(--accent-color);
      border: 0;
      padding: 10px 30px;
      border-radius: 50px;
      color: var(--contrast-color);
      font-weight: 500;
      font-size: 15px;
      transition: all 0.3s ease;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .btn-custom:hover {
      opacity: 0.9;
      color: var(--contrast-color);
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(5, 99, 187, 0.25);
    }

    .btn-secondary-custom {
      background: #e9ecef;
      border: 0;
      padding: 10px 30px;
      border-radius: 50px;
      color: #495057;
      font-weight: 500;
      font-size: 15px;
      transition: all 0.3s ease;
    }

    .btn-secondary-custom:hover {
      background: #dee2e6;
      color: #212529;
    }

    .actions-group {
      display: flex;
      gap: 15px;
      justify-content: center;
      margin-top: 30px;
      flex-wrap: wrap;
    }

    .alert-custom {
      border-radius: 12px;
      padding: 20px;
      text-align: center;
      border: none;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    footer {
      text-align: center;
      font-size: 12px;
      color: var(--text-muted);
      margin-top: 20px;
    }
  </style>
</head>
<body>

<div class="ticket-card">
  <div class="header-logo">
    <img src="assets/img/issemymlogo.png" alt="Logo ISSEMYM" onerror="this.onerror=null; this.src='cmi.png';">
  </div>

<?php
if (isset($_REQUEST["inserta"]) && strtolower($_REQUEST["inserta"]) == "registrar") {

    if (empty($_POST['piso'])) {
        ?>
        <script type="text/javascript">
            alert("Tienes que elegir a una persona, verifica.");
            window.location.href = "cerrar.php?id=<?php echo $_POST['reporte']; ?>";
        </script>
        <?php
        exit();
    }
    
    if (empty($_POST['pro'])) {
        ?>
        <script type="text/javascript">
            alert("Recuerda mencionar qué fue lo que realizaste.");
            window.location.href = "cerrar.php?id=<?php echo $_POST['reporte']; ?>";
        </script>
        <?php
        exit();
    } else {
        $dia = date("Y/m/d H:i:s");
        
        // Actualización de estado en BD
        $enviarticket = mysql_query("UPDATE tickets_soporte set estatus='C', coment='".$_POST['pro']."', perit='".$_POST['piso']."', fechater='".$dia."' where id=".$_POST['reporte']); 
        ?>
        
        <div class="alert alert-success alert-custom">
          <i class="bi bi-check-circle-fill fs-1 text-success mb-2 d-block"></i>
          <h4 class="fw-bold mb-2">¡Reporte Finalizado!</h4>
          <p class="mb-0 text-muted">El ticket <strong>#<?php echo $_POST['reporte']; ?></strong> ha sido cerrado y almacenado correctamente.</p>
        </div>

        <div class="actions-group">
          <a href="informatica.php" class="btn btn-custom text-decoration-none">
            <i class="bi bi-arrow-left"></i> Regresar al panel
          </a>
        </div>
        <?php
    }
} else {
    $reporte = isset($_REQUEST['id']) ? $_REQUEST['id'] : '';
?>

  <h2 class="ticket-title">Finalizar Ticket <?php echo htmlspecialchars($reporte); ?></h2>
  <div class="ticket-date">
    <i class="bi bi-calendar3"></i> 
    <?php echo "Fecha actual: " . date("d") . " / " . date("m") . " / " . date("Y"); ?>
  </div>

  <form action="cerrar.php" method="post" enctype="multipart/form-data" name="registro" id="registro">
    <input type="hidden" name="reporte" value="<?php echo htmlspecialchars($reporte); ?>">

    <div class="mb-4">
      <label for="piso" class="form-label">Atendió / Técnico Asignado</label>
      <select class="form-select" id="piso" name="piso" required>
        <option value="" disabled selected>Selecciona un técnico</option>
        <option value="Francisco Javier Díaz Ruiz">Francisco Javier Díaz Ruiz</option>
        <option value="Francisco Angeles Avila">Francisco Angeles Avila</option>
        <option value="Giovanni San Juan Garduño">Giovanni San Juan Garduño</option>
        <option value="Arturo Enrique Tapía Guadarrama">Arturo Enrique Tapía Guadarrama</option>
        <option value="Joaquin Camacho Lira">Joaquin Camacho Lira</option>
        <option value="Oscar Valdez Alegria">Oscar Valdez Alegria</option>
        <option value="Jaqueline Damian Pedraza">Jaqueline Damian Pedraza</option>
        <option value="Servicio Social">Servicio Social</option>
      </select>
    </div>

    <div class="mb-4">
      <label for="pro" class="form-label">Comentarios / Solución Aplicada</label>
      <textarea class="form-control" id="pro" name="pro" rows="5" placeholder="Describe brevemente las acciones realizadas para solucionar el problema..." required></textarea>
    </div>

    <div class="actions-group">
      <!-- Botón principal estilizado como indicaste -->
      <button type="submit" name="inserta" value="Registrar" class="btn btn-custom">
        <i class="bi bi-check2-circle"></i> Registrar y Cerrar
      </button>

      <!-- Botón de limpieza estilizado acorde -->
      <button type="reset" class="btn btn-secondary-custom">
        Limpiar Campos
      </button>
    </div>
  </form>

<?php
}
?>
</div>

<footer>
  Departamento de Informática | CMI Toluca 2026
</footer>

<!-- Vendor JS -->
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>