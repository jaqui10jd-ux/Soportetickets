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
if (strtolower($_REQUEST["inserta"])=="ingresar") {

	if(empty($_POST['usu'])) {
	?>
    <script type="text/javascript">
	alert("El campo usuario pueden quedar Vacios,Verifique");
	replace.window.location("admin.php");
    </script>
    <?php
   
	}
	if(empty($_POST['pass'])) {
	?>
    <script type="text/javascript">
    alert("El campo contraseña no pueden quedar Vacios,Verifique");
	window.location("admin.php");
   </script>
    <?php
   
	}	
	else{
	     $dia = date("Y/m/d H:i:s");
		 
	    if ($_POST['usu'] == "map10")
		    {
				include("vista.php");

			}
		 
		}

}
else
{
?>
<form action="admin.php" method="post" enctype="multipart/form-data" name="registro" id="registro">
<div class="container-fluid" al>
  <div class="row content" id="uno">
     <div class="col-sm-3 sidenav">
      <h4><img src="cmi.png" width="230" height="94"></h4>
      <h4 align="center">Informática 2016</h4>
      <br>
      <ul class="nav nav-pills nav-stacked">
        <li class="active"><a href="index.php">Generar Ticket</a></li>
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
      <h5><span class="glyphicon glyphicon-time"></span> <?php
      echo "La fecha actual es " . date("d") . " del " . date("m") . " de " . date("Y");
 ?></h5>
      <br>
      <div class="form-group">
            <table width="50%">
            <tr>
            <td>
  			<label for="inputlg">Usuario</label>            </td>
            <td>
            <input class="form-control input-lg" id="usu" name="usu" type="text">	        </td>
            </tr>
            <tr>
            <td>
            <label for="inputlg">Contraseña</label>            </td>
            <td>
            <input class="form-control input-lg" id="pass" name="pass" type="password" size="40">            </td>
            </tr>
         </table>
         <br>         
          <table width="50%">
            <tr>
              <td width="20%">              </td>
              <td width="80%">
               <input type="submit" name="inserta" value="Ingresar" class="btn btn-primary">              </td>
           </tr>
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
<?php
}
?>