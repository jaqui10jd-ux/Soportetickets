<?php
include("configs.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Soporte Técnico <?php echo(date("Y")) ?></title>
  <meta charset="utf-8">
  <META HTTP-EQUIV="REFRESH" CONTENT="20;URL=http:ver_tickets.php"> 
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
</head>
<body>

<form action="index.php" method="post" enctype="multipart/form-data" name="registro" id="registro">
<div class="container-fluid" al>
  <div class="row content" id="uno">
    <div class="col-sm-3 sidenav">
      <h4><img src="cmi.png" width="230" height="94"></h4>
       <h4 align="center">Departamento de Informática <?php echo(date("Y")) ?></h4>
      <br>
      <ul class="nav nav-pills nav-stacked">
        <li class="active"><a href="login.php">Generar Ticket</a></li>
        <li class="active"><a href="ver_tickets.php">Tickets Pendientes</a></li>
         <li class="active"><a href="admin.php">Administración</a></li>
      </ul><br>
      <div class="alert-danger">
       <ul class="nav nav-pills nav-stacked">
        <li class="alert-info"><a href="http://10.0.2.194/intranet">Salir</a></li>
      </ul>
      </div>
    </div>
    <div class="col-sm-9">
      <h4>&nbsp;</h4>
      <hr>
      <h2>Tickets de Soporte Activos ISSEMYM</h2>
      <h5><?php echo "La fecha actual es " . date("d") . " del " . date("m") . " de " . date("Y");
 ?></h5>
      <br>
      <div class="form-group">
      <table width="100%" class="table table-striped">
      <tr>
        <td width="20%"><span class="Estilo1">Solicitante</span></td>
        <td width="10%"><span class="Estilo1">Extensión</span></td>
        <td width="10%"><span class="Estilo1">Piso</span></td>
        <td width="15%"><span class="Estilo1">Area</span></td>
        <td width="30%"><span class="Estilo1">Problema</span></td>
		<td width="15%"><span class="Estilo1">Fecha</span></td>
		
      </tr>  
	  <?php
      $seleccionarticket = mysql_query("SELECT * FROM tickets_soporte where estatus='A' ORDER BY id ASC ");
	  while($mostrarticket = mysql_fetch_array($seleccionarticket))
		{
		?>
        <tr>
        <td><?=$mostrarticket['tsol']?></td>
        <td><?=$mostrarticket['text']?></td>
        <td><?=$mostrarticket['tpiso']?></td>
        <td><?=$mostrarticket['tarea']?></td>
        <td><?=$mostrarticket['tpro']?></td>
		<td><?=$mostrarticket['fecha']?></td>
		
        </tr>         
        <?php
        }
        ?>
     </table>  			         
      </div>
      <div class="row"><div class="col-sm-10">
        <div class="row">
            <div class="col-sm-2 text-center"></div>
            <div class="col-xs-10"><br>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</form>
</body>
</html>