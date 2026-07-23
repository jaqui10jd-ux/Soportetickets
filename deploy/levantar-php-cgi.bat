@echo off
REM ============================================================
REM Levanta php-cgi como servidor FastCGI en 127.0.0.1:9000
REM para que nginx (puerto 83) pueda ejecutar PHP.
REM
REM Doble clic para arrancar. Cierra esta ventana para detenerlo.
REM Si se cae y aparece "502 Bad Gateway" en http://localhost:83/,
REM vuelve a ejecutar este .bat.
REM ============================================================

title php-cgi FastCGI en 127.0.0.1:9000

echo.
echo  [php-cgi] Iniciando en 127.0.0.1:9000 ...
echo  [php-cgi] Cierra esta ventana para detener el servicio.
echo  [php-cgi] Si aparece 502 Bad Gateway en el navegador,
echo  [php-cgi] vuelve a ejecutar este .bat.
echo.

C:\xampp\php\php-cgi.exe -b 127.0.0.1:9000 -c C:\xampp\php\php.ini

echo.
echo  [php-cgi] El proceso se detuvo. Presiona una tecla para cerrar.
pause >nul