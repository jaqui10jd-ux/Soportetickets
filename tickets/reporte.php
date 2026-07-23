<?php
require_once 'includes/funciones.php';

// Identificador del ticket
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: admin.php');
    exit;
}

$ticket = obtenerTicketPorId($pdo, $id);

// Al imprimir un ticket abierto se pasa automáticamente a "En atención"
if ($ticket && $ticket['estatus'] === 'A') {
    actualizarEstatusTicket($pdo, $id, 'B');
    $ticket['estatus'] = 'B';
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

  <!-- Bootstrap básico -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">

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

    @media print {
      body {
        background: #fff;
      }

      .no-print {
        display: none !important;
      }

      .ticket-container {
        border: none;
        box-shadow: none;
        margin: 0;
        padding: 10px 0;
      }

      a {
        text-decoration: none !important;
        color: #000 !important;
      }
    }
  </style>
</head>

<body>
  <div class="container ticket-container">
    <div class="ticket-header">
      <img src="assets/img/issemymlogo.png" alt="Logo ISSEMyM">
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
              <?php echo $ticket['estatus'] === 'C' ? escaparHtml($ticket['perit']) : '________________________'; ?>
            </p>
          </div>
        </div>
      </div>

      <div class="mt-4 text-center no-print">
        <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir</button>
        <a href="admin.php" class="btn btn-outline-secondary ms-2">Volver al panel</a>
        <a href="index.php" class="btn btn-outline-primary ms-2">Volver al inicio</a>
      </div>
    <?php endif; ?>
  </div>
</body>

</html>
