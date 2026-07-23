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
<SCRIPT language="javascript">
function imprimir()
{ if ((navigator.appName == "Netscape")) { window.print() ;
}
else
{ var WebBrowser = '<OBJECT ID="WebBrowser1" WIDTH=0 HEIGHT=0 CLASSID="CLSID:8856F961-340A-11D0-A96B-00C04FD705A2"></OBJECT>';
document.body.insertAdjacentHTML('beforeEnd', WebBrowser); WebBrowser1.ExecWB(6, -1); WebBrowser1.outerHTML = "";
}
}
</SCRIPT>
<script>
function atender(x){
  document.location("reporte.php?id="+ x);
}
</script>  
</head>
<body onLoad="imprimir()">
 <?php 
 $reporte = $_REQUEST['id'];
 ?>
    <div class="col-sm-9">
      <h2><img src="cmi.png" width="161" height="55"></h2>
      <?php
	  
	  $enviarticket = mysql_query("UPDATE tickets_soporte set estatus='B' where id=".$reporte); 
	
      $seleccionarticket = mysql_query("SELECT * FROM tickets_soporte where id=".$reporte);
	  while($mostrarticket = mysql_fetch_array($seleccionarticket))
		{
		$id=$mostrarticket['id'];
		?>
      <div class="form-group">
        <table width="100%" class="table table-striped">
      <tr>
        <td width="34%"><span class="Estilo1">Solicitante: <?=$mostrarticket['tsol']?></span></td>
        <td colspan="2"><span class="Estilo1">Fecha: <?=$mostrarticket['fecha']?></span></td>
        <td width="22%"><span class="Estilo1">Reporte: <?=$mostrarticket['id']?></span></td>
        </tr> 
        <tr>
        <td><span class="Estilo1">Area: <?=$mostrarticket['tarea']?></span></td>
        <td width="21%"><span class="Estilo1">Piso: <?=$mostrarticket['tpiso']?></span></td>
        <td width="23%"><span class="Estilo1">Extensión: <?=$mostrarticket['text']?></span></td>
        <td>&nbsp;</td>
        </tr>
        <tr>
          <td colspan="4"><span class="Estilo1">Problema</span></td>
        </tr>
        <tr>
          <td colspan="4"><span class="Estilo1"><?=$mostrarticket['tpro']?></span></td>
        </tr>
        <tr>
          <td colspan="4">&nbsp;</td>
        </tr>
        <tr>
          <td colspan="4"><span class="Estilo1">Comentarios:</span></td>
        </tr>
        
        <tr>
          <td colspan="4">&nbsp;</td>
        </tr>
        <tr>
          <td colspan="2"><div align="center"><span class="Estilo1">Atendió</span></div></td>
          <td colspan="2"><div align="center"><span class="Estilo1">Solicitante</span></div></td>
        </tr>
        <tr>
          <td colspan="2">&nbsp;</td>
          <td colspan="2"><div align="center"><span class="Estilo1"><?=$mostrarticket['tsol']?></span></div></td>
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