function imprimirFila(boton) {

  const fila = boton.closest('tr');
  const celdas = fila.getElementsByTagName('td');
  

  const solicitante = celdas[0].innerText;
  const extension = celdas[1].innerText;
  const piso = celdas[2].innerText;
  const area = celdas[3].innerText;
  const problema = celdas[4].innerText;
  const fecha = celdas[5].innerText;

 
  const ventanaImpresion = window.open('', '_blank', 'height=700,width=850');


  ventanaImpresion.document.write(`
    <!DOCTYPE html>
    <html>
      <head>
        <title>Ticket de Soporte Técnico</title>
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
            box-shadow: none;
          }
          
          /* Tabla de cabecera para alinear título e imagen a la derecha */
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
            margin-left: auto; /* Forzar alineación derecha */
          }

          /* Grid de información mediante tabla estructurada */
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
          
          /* Espacio en blanco para comentarios del técnico */
          .comentarios-box {
            border: 1px dashed #cbd5e0;
            border-radius: 4px;
            height: 60px;
            background-color: #fff;
            margin-bottom: 25px;
          }

          /* Estructura para las firmas inferiores */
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

          /* Optimización de propiedades de impresión */
          @media print {
            body { padding: 0; background: #fff; }
            .ticket-container { border: 1px dashed #777; padding: 15px; }
            .problema-box { background-color: #fffaf0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .info-table td.label { background-color: #fafbfc !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
          }
        </style>
      </head>
      <body>
        <div class="ticket-container">
          
          <!-- CABECERA PRINCIPAL -->
          <table class="header-table">
            <tr>
              <td class="header-title">
                <h1>Ticket de Soporte</h1>
                <h2>Departamento de informática</h2>
              </td>
              <td>
                <img class="logo-reporte" src="assets/img/issemymlogo.png" alt="Logo ISSEMyM">
              </td>
            </tr>
          </table>
          
          <!-- DETALLES DEL TICKET -->
          <table class="info-table">
            <tr>
              <td class="label">Fecha:</td>
              <td class="valor">${fecha}</td>
               <td class="label">No. Reporte:</td>
              <td class="valor">1</td>
              
            </tr>
            <tr>
              <td class="label">Solicitante:</td>
              <td class="valor">${solicitante}</td>
              <td class="label">Extensión:</td>
              <td class="valor">${extension}</td>
              
            </tr>
            <tr>
              <td class="label">Área:</td>
              <td class="valor">${area}</td>
              <td class="label">Piso:</td>
              <td class="valor">${piso}</td>
            </tr>
          </table>
          
          <!-- DESCRIPCIÓN DEL PROBLEMA -->
          <div class="seccion-titulo">Descripción del Problema</div>
          <div class="problema-box">
            ${problema}
          </div>
          
          <!-- ESPACIO REQUERIDO PARA COMENTARIOS ADICIONALES -->
          <div class="seccion-titulo">Notas de Diagnóstico / Comentarios del Servicio</div>
          <div class="comentarios-box"></div>
          
          <!-- SECCIÓN DE FIRMAS -->
          <table class="firmas-table">
            <tr>
              <td>
                <div class="linea-firma">Firma del Solicitante</div>
                <div class="subtitulo-firma">Conformidad de Atención</div>
              </td>
              <td>
                <div class="linea-firma">Firma del Técnico</div>
                <div class="subtitulo-firma">Responsable del Servicio</div>
              </td>
            </tr>
          </table>

        </div>
      </body>
    </html>
  `);

 
  ventanaImpresion.document.close();
  ventanaImpresion.focus();
  
  setTimeout(() => {
    ventanaImpresion.print();
    ventanaImpresion.close();
  }, 400);
}