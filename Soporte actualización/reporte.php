<?php
include("configs.php");

$reporte = isset($_REQUEST['id']) ? $_REQUEST['id'] : 0;

// Actualizar estatus del ticket a 'B' (Atendido/En proceso)
if (!empty($reporte)) {
    mysql_query("UPDATE tickets_soporte SET estatus='B' WHERE id=" . intval($reporte));
}

// Consultar los datos del ticket
$seleccionarticket = mysql_query("SELECT * FROM tickets_soporte WHERE id=" . intval($reporte));
$mostrarticket = mysql_fetch_array($seleccionarticket);
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ticket de Soporte Técnico #<?=$mostrarticket['id']?></title>

  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      padding: 20px;
      color: #333;
      line-height: 1.5;
      background: #fff;
    }

    .ticket-container {
      max-width: 680px;
      margin: 0 auto;
      border: 1px dashed #bbb;
      border-radius: 8px;
      padding: 25px;
    }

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

    .comentarios-box {
      border: 1px dashed #cbd5e0;
      border-radius: 4px;
      height: 40px;
      background-color: #fff;
      margin-bottom: 25px;
    }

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

    @media print {
      body {
        padding: 0;
        background: #fff;
      }

      .ticket-container {
        border: 1px dashed #777;
        padding: 15px;
      }

      .problema-box {
        background-color: #fffaf0 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }

      .info-table td.label {
        background-color: #fafbfc !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
    }
  </style>

  <script>
    function imprimirYRegresar() {
      // Dispara el diálogo de impresión del navegador
      window.print();
      
      // Una vez cerrado el diálogo de impresión, redirige de vuelta
      setTimeout(function() {
        window.location.href = "ver_tickets.php";
      }, 500);
    }
  </script>
</head>

<body onload="imprimirYRegresar()">

  <?php if ($mostrarticket): ?>
    <div class="ticket-container">
      <table class="header-table">
        <tr>
          <td class="header-title">
            <h1>Ticket de Soporte</h1>
            <h2>Departamento de Informática</h2>
          </td>
          <td>
            <img class="logo-reporte" src="Images/issemymlogo.png" alt="Logo ISSEMyM">
          </td>
        </tr>
      </table>

      <table class="info-table">
        <tr>
          <td class="label">Fecha:</td>
          <td class="valor"><?=$mostrarticket['fecha']?></td>
          <td class="label">No. Reporte:</td>
          <td class="valor"><?=$mostrarticket['id']?></td>
        </tr>
        <tr>
          <td class="label">Solicitante:</td>
          <td class="valor"><?=$mostrarticket['tsol']?></td>
          <td class="label">Extensión:</td>
          <td class="valor"><?=$mostrarticket['text']?></td>
        </tr>
        <tr>
          <td class="label">Área:</td>
          <td class="valor"><?=$mostrarticket['tarea']?></td>
          <td class="label">Piso:</td>
          <td class="valor"><?=$mostrarticket['tpiso']?></td>
        </tr>
      </table>

      <div class="seccion-titulo">Descripción del Problema</div>
      <div class="problema-box">
        <?=$mostrarticket['tpro']?>
      </div>

      <div class="seccion-titulo">Notas de Diagnóstico / Comentarios del Servicio</div>
      <div class="comentarios-box"></div>

      <table class="firmas-table">
        <tr>
          <td>
            <div class="linea-firma">Firma del Solicitante</div>
            <div class="subtitulo-firma"><?=$mostrarticket['tsol']?></div>
          </td>
          <td>
            <div class="linea-firma">Firma del Técnico</div>
            <div class="subtitulo-firma">Responsable del Servicio</div>
          </td>
        </tr>
      </table>
    </div>
  <?php else: ?>
    <p style="text-align:center; padding-top: 40px;">No se encontró información del ticket solicitado.</p>
  <?php endif; ?>

</body>

</html>