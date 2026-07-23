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
 <link href="calendario/css/calendario.css" type="text/css" rel="stylesheet">
<script src="calendario/js/calendar.js" type="text/javascript"></script>
<script src="calendario/js/calendar-es.js" type="text/javascript"></script>
<script src="calendario/js/calendar-setup.js" type="text/javascript"></script>
<script language='javascript' src="popcalendar.js"></script>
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
<?php
if (strtolower($_REQUEST["inserta"])=="buscar") {

	if(empty($_POST['fecIni'])) {
	?>
    <script type="text/javascript">
	alert("Elige una Fecha para Buscar");
	window.location("vista.php");
    </script>
    <?php
	}
	else{
		?>
        
	  <form action="vista.php" method="post" enctype="multipart/form-data" name="registro" id="registro">
<div class="container-fluid" al>
 
    <div class="col-sm-9">
      <h4>&nbsp;</h4>
      <hr>
      <h2>Tickets Resueltos por el Area de Informatica CMI Toluca</h2>
   
      <br>
      <div class="form-group">
    
       <input name="fecIni" type="date"  size="10" class="alert-info" size="15"/>
        <input type="submit" name="inserta" value="Buscar" class="btn btn-primary">
   
      </div>
      <div class="form-group">
      <table width="100%" class="table table-striped">
      <tr>
        <td width="25%"><span class="Estilo1">Solicitante</span></td>
        <td width="10%"><span class="Estilo1">Extensión</span></td>
        <td width="10%"><span class="Estilo1">Piso</span></td>
        <td width="15%"><span class="Estilo1">Area</span></td>
        <td width="40%"><span class="Estilo1">Problema</span></td>
      </tr>  
	  <?php
	  $hoy = $_POST['fecIni']; 
	   $hoy2 = $_POST['fecIni']; 
	  
	  $hoy=$hoy . " " . "00:00";
	   $hoy2=$hoy2 . " " . "23:59";
	   $imp="Tickets del dia " . $hoy;
	   echo("<br>");
	  echo($imp);
      $seleccionarticket = mysql_query("SELECT * FROM tickets_soporte where fecha between '".$hoy."' and '".$hoy2."'  ORDER BY id ASC ");
	  while($mostrarticket = mysql_fetch_array($seleccionarticket))
		{
		?>
        <tr>
        <td><?php echo($mostrarticket['tsol']);?></td>
        <td><?php echo($mostrarticket['text']);?></td>
        <td><?php echo($mostrarticket['tpiso']);?></td>
        <td><?php echo($mostrarticket['tarea']);?></td>
        <td><?php echo($mostrarticket['tpro']);?></td>
        </tr>         
        <?php
        }
        ?>
     </table>  			         
      </div>
      <div class="row"><div class="col-sm-10">
        <div class="row">
          <div class="col-xs-10"><br>
          </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<div class="col-sm-2 text-center"></div>
  </form>			         
   
      	 <?php 	

    }
}
else
{
?>
<form action="vista.php" method="post" enctype="multipart/form-data" name="registro" id="registro">
<div class="container-fluid" al>
 
    <div class="col-sm-9">
      <h4>&nbsp;</h4>
      <hr>
      <h2>Tickets Resueltos por el Area de Informatica CMI Toluca</h2>
     
      <br>
      <div class="form-group">
    
       <input name="fecIni" type="date"  size="10" class="alert-info" size="15"/>
       <input type="submit" name="inserta" value="Buscar" class="btn btn-primary">
   
      </div>
      <div class="form-group">
      <table width="100%" class="table table-striped">
      <tr>
        <td width="25%"><span class="Estilo1">Solicitante</span></td>
        <td width="10%"><span class="Estilo1">Extensión</span></td>
        <td width="10%"><span class="Estilo1">Piso</span></td>
        <td width="15%"><span class="Estilo1">Area</span></td>
        <td width="40%"><span class="Estilo1">Problema</span></td>
      </tr>  
	  <?php
	  $hoy = date("Y/m/d"); 
	  $hoy2 = date("Y/m/d"); 
	  
	  $hoy=$hoy . " " . "00:00";
	   $hoy2=$hoy2 . " " . "23:59";
	    $imp="Tickets del dia " . $hoy;
	    echo("<br>");
	  echo($imp);
      $seleccionarticket = mysql_query("SELECT * FROM tickets_soporte where fecha between '".$hoy."' and '".$hoy2."'  ORDER BY id ASC ");
	  while($mostrarticket = mysql_fetch_array($seleccionarticket))
		{
		?>
        <tr>
          <td><?php echo($mostrarticket['tsol']);?></td>
        <td><?php echo($mostrarticket['text']);?></td>
        <td><?php echo($mostrarticket['tpiso']);?></td>
        <td><?php echo($mostrarticket['tarea']);?></td>
        <td><?php echo($mostrarticket['tpro']);?></td>
        </tr>         
        <?php
        }
        ?>
     </table>  			         
      </div>
      <div class="row"><div class="col-sm-10">
        <div class="row">
          <div class="col-xs-10"><br>
          </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<div class="col-sm-2 text-center"></div>
  </form>
</body>
</html>
<?php
}
?>