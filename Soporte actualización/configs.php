<?php
$servidor = "localhost";
$usuario = "root"; 
$clave = "Cm1t0luc4!";
$dbnombre = "ticket";
$conecta = mysql_connect($servidor, $usuario, $clave) or die("No se ha podido conectar con el servidor MySQL. Inténtalo mas tarde.");
mysql_select_db($dbnombre, $conecta);
?>