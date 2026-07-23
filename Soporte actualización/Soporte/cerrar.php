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
  </style>
</head>
<body>
<?php

if (strtolower($_REQUEST["inserta"])=="registrar") {

	
	if(empty($_POST['piso'])) {
	?>
    <script type="text/javascript">
    alert("Tienes que elegir a una persona, Verifica");
	window.location("cerrar.php?id=" + <?php echo $_POST['reporte'] ?> );
   </script>
    <?php
	}
	if(empty($_POST['pro'])) {
	?>
    <script type="text/javascript">
	alert("Recuerda mencionar que fue lo que hiciste");
	window.location("cerrar.php?id=" + <?php echo $_POST['reporte'] ?>);
   </script>
    <?php
	}
	else{
	//echo $_POST['reporte'];
	     $dia = date("Y/m/d H:i:s");
		 
	   $enviarticket = mysql_query("UPDATE tickets_soporte set estatus='C',coment='".$_POST['pro']."',perit='".$_POST['piso']."',fechater='".$dia."' where id=".$_POST['reporte']); 
	   
		/*$final=mysql_query("SELECT * as id FROM tickets_soporte where id=".  $_POST['reporte']);
		 
		 if($id = mysql_fetch_array($final))
		 {*/
		 ?>
         <h4 align="center"><img src="cmi.png"></h4>
         <?php
		echo('<br><br><br><h4 align="center"><div class="alert alert-info"><strong>Tu Reporte ha sido Almacenado Correctamente</strong></div></h4>');
		//  echo('<br><br><br><h4 align="center"><div class="alert alert-danger"><strong>Tu No de Reporte es '.$id['id'].'</strong></div></h4>');
		  echo('<br><br><br><h4 align="center"><div class="alert alert-success"><strong><a href="informatica.php">Regresar</a></strong></div></h4>');
		  echo('<br><br><br><h4 align="center"><div class="alert alert-warning"><strong>Depto.Informatica 2016 CMI Toluca</strong></div></h4>');
		  
		//}

    }
}
else
{
$reporte = $_REQUEST['id'];
?>

<form action="cerrar.php" method="post" enctype="multipart/form-data" name="registro" id="registro">
     <div class="col-sm-9">
      <h4>&nbsp;</h4>
      <hr>
      <h2>Soporte Tecnico ISSEMYM</h2>
      <h5><span class="glyphicon glyphicon-time"></span> <?php echo "La fecha actual es " . date("d") . " del " . date("m") . " de " . date("Y");
 ?></h5>
      <br>
      <div class="form-group">
  			<label for="inputlg">Atendió</label>
            <select class="form-control input-lg" id="piso" name="piso" >
            <option>-- Elige una Opción --</option>
            <option>Francisco Javier Díaz Ruiz</option>
	    <option>Francisco Angeles Avila</option>
            <option>Giovanni San Juan Garduño</option>
            <option>Israel García Rodriguez</option>
            <option>Joaquin Camacho Lira</option>
            <option>Oscar Valdez Alegria</option>
            <option>Servicio Social</option>
                        </select>
            <input type="hidden" name="reporte" value="<?php echo $reporte  ?>">
            <label for="inputlg">Comentarios</label>
            <textarea class="form-control input-lg" id="pro" name="pro" rows="6"></textarea>  
            <br>
           <input type="submit" name="inserta" value="Registrar" class="btn btn-primary">
             <button type="reset" class="btn btn-primary">Limpiar Campos</button>           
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
</form>
</body>
</html>
<?php
}
?>