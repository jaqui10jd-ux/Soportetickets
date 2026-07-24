<?php
require_once 'includes/auth.php';
require_once 'includes/funciones.php';

// Si no está autenticado, se permite ver el reporte (es la página de impresión
// pública de un ticket) pero no se registrará atención a ningún usuario.
$usuarioLogueado = usuarioActual();

// Identificador del ticket
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: admin.php');
    exit;
}

$ticket = obtenerTicketPorId($pdo, $id);

// Al imprimir un ticket abierto se pasa automáticamente a "En atención".
// Si hay usuario logueado y NO es Administrador, se le asigna el ticket
// (es el ingeniero/jefe que lo tomó). El admin no toma tickets, solo asigna.
if ($ticket && $ticket['estatus'] === 'A') {
    $idAsignar = ($usuarioLogueado && $usuarioLogueado['rol_nombre'] !== 'Administrador')
        ? (int) $usuarioLogueado['id']
        : null;
    actualizarEstatusTicket($pdo, $id, 'B', $idAsignar);
    $ticket = obtenerTicketPorId($pdo, $id);
}

// Resolver el nombre del técnico que aparece en la firma:
//   1. Si el ticket tiene asignado_a (FK), mostrar ese nombre.
//   2. Si no, y el ticket está cerrado con perit histórico, mostrar perit (legacy).
//   3. Si no, línea en blanco.
$nombreTecnico = '';
if ($ticket) {
    if (!empty($ticket['asignado_a'])) {
        $nombreTecnico = obtenerNombreUsuario($pdo, (int) $ticket['asignado_a']);
    }
    if ($nombreTecnico === '' && !empty($ticket['cerrado_por'])) {
        $nombreTecnico = obtenerNombreUsuario($pdo, (int) $ticket['cerrado_por']);
    }
    if ($nombreTecnico === '' && !empty($ticket['perit'])) {
        $nombreTecnico = $ticket['perit'];
    }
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

function claseEstatus(string $estatus): string
{
    return match ($estatus) {
        'A' => 'warning text-dark',
        'B' => 'info',
        'C' => 'success',
        default => 'secondary',
    };
}
?><!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ticket de Soporte Técnico - ISSEMyM</title>

  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      padding: 20px;
      color: #333;
      line-height: 1.5;
      background: #f8f9fa;
    }

    .ticket-container {
      max-width: 680px;
      margin: 0 auto;
      background: #fff;
      border: 1px dashed #bbb;
      border-radius: 8px;
      padding: 25px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    /* Cabecera: título a la izquierda, logo a la derecha */
    .header-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }
    .header-table td {
      vertical-align: middle;
      border: none;
      padding: 0;
    }
    .header-title h1 {
      font-size: 20px;
      color: #1a365d;
      margin: 0 0 4px 0;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .header-title h2 {
      font-size: 13px;
      color: #f25d27;
      margin: 0;
      font-weight: 600;
    }
    .logo-reporte {
      max-width: 140px;
      height: auto;
      display: block;
      margin-left: auto;
    }

    /* Grid de información */
    .info-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }
    .info-table td {
      padding: 8px 10px;
      border-bottom: 1px solid #f0f0f0;
      font-size: 12.5px;
    }
    .label {
      font-weight: bold;
      color: #4a5568;
      background-color: #fafbfc;
      width: 20%;
    }
    .valor {
      color: #2d3748;
      width: 30%;
    }

    /* Secciones de bloques de texto */
    .seccion-titulo {
      font-size: 11px;
      font-weight: bold;
      text-transform: uppercase;
      color: #4a5568;
      margin: 15px 0 6px 0;
      letter-spacing: 0.5px;
    }
    .problema-box {
      background-color: #fffaf0;
      border-left: 4px solid #f25d27;
      padding: 12px 15px;
      font-size: 13px;
      border-radius: 0 4px 4px 0;
      margin-bottom: 15px;
      min-height: 40px;
    }

    /* Espacio para comentarios del técnico */
    .comentarios-box {
      border: 1px dashed #cbd5e0;
      border-radius: 4px;
      min-height: 60px;
      background-color: #fff;
      margin-bottom: 25px;
      padding: 10px 14px;
      font-size: 12.5px;
      color: #2d3748;
      white-space: pre-wrap;
    }
    .comentarios-box.vacio {
      padding: 0;
      min-height: 60px;
    }

    /* Firmas */
    .firmas-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 45px;
    }
    .firmas-table td {
      width: 50%;
      text-align: center;
      border: none;
      padding: 0 25px;
    }
    .linea-firma {
      border-top: 1.5px solid #a0aec0;
      padding-top: 6px;
      font-size: 11.5px;
      font-weight: bold;
      color: #4a5568;
    }
    .subtitulo-firma {
      font-size: 10px;
      color: #718096;
      margin-top: 2px;
    }
    .nombre-tecnico {
      font-size: 12.5px;
      color: #2d3748;
      margin-bottom: 6px;
      min-height: 18px;
    }

    /* Barra de estatus + acciones (solo en pantalla, no en impresión) */
    .acciones-reporte {
      max-width: 680px;
      margin: 20px auto 0;
      text-align: center;
    }
    .acciones-reporte .btn {
      border-radius: 50px;
      padding: 8px 24px;
    }

    @media print {
      body { padding: 0; background: #fff; }
      .ticket-container { border: 1px dashed #777; padding: 15px; box-shadow: none; }
      .no-print { display: none !important; }
      .acciones-reporte { display: none !important; }
      .problema-box { background-color: #fffaf0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .info-table td.label { background-color: #fafbfc !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      a { text-decoration: none !important; color: #000 !important; }
    }
  </style>
</head>

<body>
  <?php if (!$ticket): ?>
    <div class="ticket-container">
      <div class="alert alert-warning" role="alert">Ticket no encontrado.</div>
    </div>
    <div class="acciones-reporte no-print">
      <a href="admin.php" class="btn btn-outline-secondary">Volver al panel</a>
      <a href="index.php" class="btn btn-outline-primary ms-2">Volver al inicio</a>
    </div>
  <?php else: ?>
    <?php
      $fecha = strtotime($ticket['fecha'])
        ? date('d/m/Y H:i', strtotime($ticket['fecha']))
        : escaparHtml($ticket['fecha']);
      $estatusTexto = textoEstatus($ticket['estatus']);
      $estatusClase = claseEstatus($ticket['estatus']);
      $tieneComent = !empty($ticket['coment']);
    ?>
    <div class="ticket-container">

      <!-- CABECERA PRINCIPAL -->
      <table class="header-table">
        <tr>
          <td class="header-title">
            <h1>Ticket de Soporte</h1>
            <h2>Departamento de informática</h2>
          </td>
          <td>
            <img class="logo-reporte" src="assets/img/issemymlogo.png" alt="Logo ISSEMyM"
                 onerror="this.style.display='none'">
          </td>
        </tr>
      </table>

      <!-- DETALLES DEL TICKET -->
      <table class="info-table">
        <tr>
          <td class="label">Fecha:</td>
          <td class="valor"><?php echo escaparHtml($fecha); ?></td>
          <td class="label">No. Reporte:</td>
          <td class="valor"><?php echo escaparHtml((string)$ticket['id']); ?></td>
        </tr>
        <tr>
          <td class="label">Solicitante:</td>
          <td class="valor"><?php echo escaparHtml($ticket['tsol']); ?></td>
          <td class="label">Extensión:</td>
          <td class="valor"><?php echo escaparHtml($ticket['text']); ?></td>
        </tr>
        <tr>
          <td class="label">Área:</td>
          <td class="valor"><?php echo escaparHtml($ticket['tarea']); ?></td>
          <td class="label">Piso:</td>
          <td class="valor"><?php echo escaparHtml($ticket['tpiso']); ?></td>
        </tr>
        <tr>
          <td class="label">Estatus:</td>
          <td class="valor">
            <span class="badge bg-<?php echo escaparHtml($estatusClase); ?>">
              <?php echo escaparHtml($estatusTexto); ?>
            </span>
          </td>
          <td class="label">Atendió:</td>
          <td class="valor">
            <?php echo $nombreTecnico !== '' ? escaparHtml($nombreTecnico) : '<span class="text-muted">Sin asignar</span>'; ?>
          </td>
        </tr>
      </table>

      <!-- DESCRIPCIÓN DEL PROBLEMA -->
      <div class="seccion-titulo">Descripción del Problema</div>
      <div class="problema-box">
        <?php echo nl2br(escaparHtml($ticket['tpro'])); ?>
      </div>

      <!-- COMENTARIOS / DIAGNÓSTICO -->
      <div class="seccion-titulo">Notas de Diagnóstico / Comentarios del Servicio</div>
      <?php if ($tieneComent): ?>
        <div class="comentarios-box"><?php echo nl2br(escaparHtml($ticket['coment'])); ?></div>
      <?php else: ?>
        <div class="comentarios-box vacio"></div>
      <?php endif; ?>

      <!-- SECCIÓN DE FIRMAS -->
      <table class="firmas-table">
        <tr>
          <td>
            <div class="nombre-tecnico"><?php echo escaparHtml($ticket['tsol']); ?></div>
            <div class="linea-firma">Firma del Solicitante</div>
            <div class="subtitulo-firma">Conformidad de Atención</div>
          </td>
          <td>
            <div class="nombre-tecnico">
              <?php echo $nombreTecnico !== '' ? escaparHtml($nombreTecnico) : ''; ?>
            </div>
            <div class="linea-firma">Firma del Técnico</div>
            <div class="subtitulo-firma">Responsable del Servicio</div>
          </td>
        </tr>
      </table>

    </div>

    <div class="acciones-reporte no-print">
      <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir</button>
      <a href="admin.php" class="btn btn-outline-secondary ms-2">Volver al panel</a>
      <a href="index.php" class="btn btn-outline-primary ms-2">Volver al inicio</a>
    </div>
  <?php endif; ?>
</body>

</html>