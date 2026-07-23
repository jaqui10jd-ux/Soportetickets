<?php
include("configs.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Soporte Técnico <?php echo(date("Y")) ?></title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="bootstrap.min.css">
  
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">

  <title>Informatica <?php echo(date("Y")) ?></title>
  <meta content="" name="description">
  <meta content="" name="keywords">

  <!-- Favicons -->
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <!-- Google Fonts -->
  <link href="https://fonts.gstatic.com" rel="preconnect">
  <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
  <link href="assets/vendor/quill/quill.snow.css" rel="stylesheet">
  <link href="assets/vendor/quill/quill.bubble.css" rel="stylesheet">
  <link href="assets/vendor/remixicon/remixicon.css" rel="stylesheet">
  <link href="assets/vendor/simple-datatables/style.css" rel="stylesheet">


  <link href="assets/css/style.css" rel="stylesheet">

  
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

	if(empty($_POST['sol'])) {
	?>
    <script type="text/javascript">
	alert("Los campos con * pueden quedar Vacios,Verifique");
	window.location("index.php");
    </script>
    <?php
	}
	if(empty($_POST['piso'])) {
	?>
    <script type="text/javascript">
    alert("Los campos con * pueden quedar Vacios,Verifique");
	window.location("index.php");
   </script>
    <?php
	}
	if(empty($_POST['area'])) {
	?>
    <script type="text/javascript">
	alert("Los campos con * pueden quedar Vacios,Verifique");
	window.location("index.php");
   </script>
    <?php
	}
	if(empty($_POST['pro'])) {
	?>
    <script type="text/javascript">
	alert("Los campos con * pueden quedar Vacios,Verifique");
	window.location("index.php");
   </script>
    <?php
	}
	else{
	     $dia = date("Y/m/d H:i:s");
		 //$dia = datetime();
	     $enviarticket = mysql_query("INSERT INTO tickets_soporte (tsol,text,tpiso,tarea,tpro,estatus,fecha) values ('".$_POST['sol']."', '".$_POST['ext']."', '".$_POST['piso']."', '".$_POST['area']."', '".$_POST['pro']."','A','".$dia."')");
		 $enviarticke=mysql_query("SELECT max(id) as id FROM tickets_soporte");
		 
		 if($id = mysql_fetch_array($enviarticke))
		 {
		 ?>
         <h4 align="center"><img src="cmi.png"></h4>
         <?php
		  echo('<br><br><br><h4 align="center"><div class="alert alert-info"><strong>Tu Reporte ha sido Almacenado Correctamente</strong></div></h4>');
		  echo('<br><br><br><h4 align="center"><div class="alert alert-danger"><strong>Tu No de Reporte es '.$id['id'].'</strong></div></h4>');
		  echo('<br><br><br><h4 align="center"><div class="alert alert-success"><strong><a href="index.php">Regresar</a></strong></div></h4>');
		  echo('<br><br><br><h4 align="center"><div class="alert alert-warning"><strong>Depto.Informatica 2016 CMI Toluca</strong></div></h4>');
		  
		}

    }
}
else
{
?>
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
      <h2>Soporte Técnico ISSEMYM</h2>
      <h5><?php echo "La fecha actual es " . date("d") . " del " . date("m") . " de " . date("Y");
 ?></h5>
      <br>
      <div class="form-group">
  			<label for="inputlg">* Solicitante</label>
            <input class="form-control input-lg"  name="sol" type="text" id="validationDefault01" required>
	        <label for="inputlg">* Extensión</label>
            <input class="form-control input-lg" id="validationDefault02" required name="ext" type="text" size="40">
            <label for="inputlg">* Piso</label>
            <select class="form-control input-lg" id="validationDefault03" required name="piso" >
            <option selected="selected" disabled="disabled">-- Elige una Opción --</option>
            <option>Piso 5</option>
            <option>Piso 4</option>
            <option>Piso 3</option>
            <option>Piso 2</option>
            <option>Piso 1</option>
            <option>Planta Baja</option>
            </select>
            <label for="inputlg">* Area</label>
            <input class="form-control input-lg" id="validationDefault04" required name="area" type="text" size="40">
            <label for="inputlg">* Problema</label>
            <textarea class="form-control input-lg" id="validationDefault05" required name="pro" rows="6"></textarea>  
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
  </div>
</div>
</form>
</body>
</html>
<?php
}
?>