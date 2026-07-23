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

// Al imprimir un ticket abierto se pasa automáticamente a "En atención"
// y se asigna al usuario logueado (si lo hay).
if ($ticket && $ticket['estatus'] === 'A' && $usuarioLogueado) {
    actualizarEstatusTicket($pdo, $id, 'B', (int) $usuarioLogueado['id']);
    $ticket['estatus']    = 'B';
    $ticket['asignado_a'] = (int) $usuarioLogueado['id'];
    // Refrescar el ticket para que asignado_a tenga el valor correcto
    $ticket = obtenerTicketPorId($pdo, $id);
}

// Resolver el nombre del técnico (preferimos FK; fallback a perit histórico)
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

// Historial del ticket (solo se muestra en pantalla, no en impresión)
$historial = $usuarioLogueado ? obtenerHistorialTicket($pdo, $id) : [];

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

function textoAccionHistorial(string $accion): string
{
    return match ($accion) {
        'creado'      => 'Creado',
        'asignado'    => 'Asignado',
        'en_atencion' => 'En atención',
        'cerrado'     => 'Cerrado',
        default       => ucfirst($accion),
    };
}

?><!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ticket de Soporte Técnico - ISSEMyM</title>

  <!-- Bootstrap básico -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      background: #f8f9fa;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .ticket-container {
      max-width: 800px;
      margin: 30px auto;
      background: #fff;
      padding: 40px;
      border: 1px solid #dee2e6;
      box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    .ticket-header {
      text-align: center;
      border-bottom: 2px solid #149ddd;
      padding-bottom: 15px;
      margin-bottom: 25px;
    }

    .ticket-header img {
      max-height: 60px;
      margin-bottom: 10px;
    }

    .ticket-title {
      color: #149ddd;
      font-weight: 700;
      margin-bottom: 5px;
    }

    .table th {
      width: 35%;
      background: #f1f5f9;
      font-weight: 600;
    }

    .firma {
      border-top: 1px solid #000;
      margin-top: 90px;
      padding-top: 10px;
      text-align: center;
    }

    .firma p {
      margin-bottom: 4px;
    }

    .historial-panel { margin-top: 30px; padding-top: 20px; border-top: 1px dashed #ccc; }
    .historial-panel h6 { color: #149ddd; font-weight: 600; }
    .timeline-item { padding-left: 1.25rem; position: relative; margin-bottom: 0.9rem; }
    .timeline-item::before {
      content: ''; position: absolute; left: 0; top: 6px;
      width: 10px; height: 10px; border-radius: 50%;
      background: #149ddd;
    }
    .timeline-item::after {
      content: ''; position: absolute; left: 4px; top: 18px; bottom: -14px;
      width: 2px; background: #e0e0e0;
    }
    .timeline-item:last-child::after { display: none; }
    .timeline-accion { font-weight: 600; color: #333; }
    .timeline-meta { font-size: 0.85rem; color: #6c757d; }

    @media print {
      body { background: #fff; }
      .no-print { display: none !important; }
      .ticket-container { border: none; box-shadow: none; margin: 0; padding: 10px 0; }
      .historial-panel { display: none !important; }
      a { text-decoration: none !important; color: #000 !important; }
    }
  </style>
</head>

<body>
  <div class="container ticket-container">
    <div class="ticket-header">
      <img src="assets/img/issemymlogo.png" alt="Logo ISSEMyM" onerror="this.style.display='none'">
      <h2 class="ticket-title">Ticket de Soporte Técnico</h2>
      <p class="mb-0 text-muted">Centro Médico ISSEMyM</p>
    </div>

    <?php if (!$ticket): ?>
      <div class="alert alert-warning" role="alert">
        Ticket no encontrado.
      </div>

      <div class="mt-4 text-center no-print">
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
      ?>
      <table class="table table-bordered">
        <tbody>
          <tr>
            <th>Fecha</th>
            <td><?php echo escaparHtml($fecha); ?></td>
          </tr>
          <tr>
            <th>No. Reporte</th>
            <td><?php echo escaparHtml((string)$ticket['id']); ?></td>
          </tr>
          <tr>
            <th>Solicitante</th>
            <td><?php echo escaparHtml($ticket['tsol']); ?></td>
          </tr>
          <tr>
            <th>Extensión</th>
            <td><?php echo escaparHtml($ticket['text']); ?></td>
          </tr>
          <tr>
            <th>Área</th>
            <td><?php echo escaparHtml($ticket['tarea']); ?></td>
          </tr>
          <tr>
            <th>Piso</th>
            <td><?php echo escaparHtml($ticket['tpiso']); ?></td>
          </tr>
          <tr>
            <th>Descripción del Problema</th>
            <td><?php echo nl2br(escaparHtml($ticket['tpro'])); ?></td>
          </tr>
          <?php if ($ticket['estatus'] === 'C'): ?>
          <tr>
            <th>Comentarios / Diagnóstico</th>
            <td><?php echo nl2br(escaparHtml($ticket['coment'])); ?></td>
          </tr>
          <?php endif; ?>
          <tr>
            <th>Estatus</th>
            <td>
              <span class="badge bg-<?php echo escaparHtml($estatusClase); ?>">
                <?php echo escaparHtml($estatusTexto); ?>
              </span>
            </td>
          </tr>
        </tbody>
      </table>

      <div class="row mt-5">
        <div class="col-6">
          <div class="firma">
            <p class="fw-bold mb-0">Firma del Solicitante</p>
            <p class="small text-muted"><?php echo escaparHtml($ticket['tsol']); ?></p>
          </div>
        </div>
        <div class="col-6">
          <div class="firma">
            <p class="fw-bold mb-0">Firma del Técnico</p>
            <p class="small text-muted">
              <?php echo $nombreTecnico !== '' ? escaparHtml($nombreTecnico) : '________________________'; ?>
            </p>
          </div>
        </div>
      </div>

      <?php if (!empty($historial)): ?>
      <div class="historial-panel no-print">
        <h6><i class="bi bi-clock-history"></i> Historial del ticket</h6>
        <?php foreach ($historial as $h): ?>
          <div class="timeline-item">
            <div class="timeline-accion">
              <?php echo escaparHtml(textoAccionHistorial($h['accion'])); ?>
              <?php if (!empty($h['usuario_nombre'])): ?>
                <span class="text-muted fw-normal">— <?php echo escaparHtml($h['usuario_nombre']); ?></span>
              <?php endif; ?>
            </div>
            <?php if (!empty($h['comentario'])): ?>
              <div class="small text-muted"><?php echo escaparHtml($h['comentario']); ?></div>
            <?php endif; ?>
            <div class="timeline-meta">
              <?php echo escaparHtml(date('d/m/Y H:i', strtotime($h['fecha']))); ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="mt-4 text-center no-print">
        <button type="button" class="btn btn-primary" onclick="window.print()">
          <i class="bi bi-printer"></i> Imprimir
        </button>
        <a href="admin.php" class="btn btn-outline-secondary ms-2">Volver al panel</a>
        <a href="index.php" class="btn btn-outline-primary ms-2">Volver al inicio</a>
      </div>
    <?php endif; ?>
  </div>
</body>

</html>