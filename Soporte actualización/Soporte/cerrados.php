<?php
include("configs.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Soporte Técnico 2016</title>
  <meta charset="utf-8">
  <META HTTP-EQUIV="REFRESH" CONTENT="10;URL=http:cerrados.php"> 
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
  document.location("imprimircerra.php?id="+ x);
}
</script>  
</head>
<body>

<form action="tickets_soporte.php" method="post" enctype="multipart/form-data" name="registro" id="registro">
    <div class="col-sm-9">
      <h4><img src="cmi.png" width="187" height="81"></h4>
      <hr>
      <h2>Tickets Cerrados Informatica-ISSEMYM</h2>
      <h5><span class="glyphicon glyphicon-time"></span> <?php echo "La fecha actual es " . date("d") . " del " . date("m") . " de " . date("Y");
 ?> </h5>
      <br>
      <div class="form-group">
      <table width="100%" class="table table-striped"> 
      <tr>
        <td><span class="Estilo1"></span></td>
        <td width="6%"><span class="Estilo1">Reporte</span></td>
        <td width="11%"><span class="Estilo1">Apertura</span></td>
        <td width="11%"><span class="Estilo1">Cierre</span></td>
        <td width="13%"><span class="Estilo1">Solicitante</span></td>
        <td width="19%"><span class="Estilo1">Problema</span></td>
        <td width="19%"><span class="Estilo1">Comentario</span></td>
        <td width="14%"><span class="Estilo1">Atendió</span></td>
        </tr>  
	  <?php
      $seleccionarticket = mysql_query("SELECT * FROM tickets_soporte where estatus='C' ORDER BY id ASC ");
	  while($mostrarticket = mysql_fetch_array($seleccionarticket))
		{
		$id=$mostrarticket['id'];
		?>
        <tr>
        <td width="7%"><button type="button" class="btn btn-primary" onClick="atender(<? echo($id); ?>)">Imprimir</button></td>  
        <td><?=$mostrarticket['id']?></td>
        <td><?=$mostrarticket['fecha']?></td>
        <td><?=$mostrarticket['fechater']?></td>
        <td><?=$mostrarticket['tsol']?></td>
        <td><?=$mostrarticket['tpro']?></td>
        <td><?=$mostrarticket['coment']?></td>
        <td><?=$mostrarticket['perit']?></td>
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