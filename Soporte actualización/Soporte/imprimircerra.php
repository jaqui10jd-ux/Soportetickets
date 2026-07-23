<?php
include("configs.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Soporte Técnico 2016</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="bootstrap.min.css">
  <script src="jquery.min.js"></script>
  <script src="bootstrap.min.js"></script>
  <style>
    /* Set height of the grid so .sidenav can be 100% (adjust if needed) */
    .row.content {height: 1500px}
    
    /* Set gray background color and 100% height */
    .sidenav {
      background-color: #f1f1f1;
      height: 100%;
    }
    
    /* Set black background color, white text and some padding */
    footer {
      background-color: #555;
      color: white;
      padding: 15px;
    }
    
    /* On small screens, set height to 'auto' for sidenav and grid */
    @media screen and (max-width: 767px) {
      .sidenav {
        height: auto;
        padding: 15px;
      }
      .row.content {height: auto;} 
    }
  .Estilo1 {
	color: #000000;
	font-weight: bold;
}
  </style>

<script>
function atender(x){
  document.location("reporte.php?id="+ x);
}
</script>  
</head>
<body>
 <?php $reporte = $_REQUEST['id']; ?>
    <div class="col-sm-9">
      <h2><img src="cmi.png" width="161" height="55"></h2>
      <?php
      $seleccionarticket = mysql_query("SELECT * FROM tickets_soporte where id=".$reporte);
	  while($mostrarticket = mysql_fetch_array($seleccionarticket))
		{
		$id=$mostrarticket['id'];
		?>
      <div class="form-group">
        <table width="100%" class="table table-striped">
      <tr>
        <td colspan="2"><span class="Estilo1">Solicitante: <?php=$mostrarticket['tsol']?></span></td>
        <td><span class="Estilo1">Fecha apertura: <?php=$mostrarticket['fecha']?></span></td>
        <td width="22%"><span class="Estilo1">Reporte: <?php=$mostrarticket['id']?></span></td>
        </tr> 
        <tr>
        <td width="15%"><span class="Estilo1">Area: <?php=$mostrarticket['tarea']?></span></td>
        <td width="19%"><span class="Estilo1">Piso:
            <?php=$mostrarticket['tpiso']?>
        </span></td>
        <td><span class="Estilo1">Fecha cierre _ : 
          <?php=$mostrarticket['fechater']?>
        </span></td>
        <td><span class="Estilo1">Extensión:
            <?php=$mostrarticket['text']?>
        </span></td>
        </tr>
        <tr>
          <td colspan="4"><span class="Estilo1">Solicitante: 
            <?php=$mostrarticket['tsol']?>
          </span></td>
        </tr>
        <tr>
          <td colspan="4"><span class="Estilo1">Problema:
              <?php=$mostrarticket['tpro']?>
          </span></td>
        </tr>
        <tr>
          <td colspan="4"><span class="Estilo1">Comentarios: 
              <?php=$mostrarticket['coment']?>
          </span></td>
        </tr>
        <tr>
          <td colspan="4"><span class="Estilo1">Estatus: 
            <?php=$mostrarticket['estatus']?>
          </span></td>
        </tr>
        
        <tr>
          <td colspan="4"><span class="Estilo1">Atendió: 
            <?php=$mostrarticket['perit']?>
          </span></td>
        </tr>         
        <?php
        }
        ?>
     </table>  			         
      </div>
    <!--  <div class="row"><div class="col-sm-10">
        <div class="row">
            <div class="col-sm-2 text-center"></div>
            <div class="col-xs-10"></div>
        </div>
      </div> -->
  </div>
    </div>
  </div>
</div>
</body>
</html>