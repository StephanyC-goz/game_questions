@echo off
setlocal EnableExtensions
cd /d "%~dp0"
if not exist artisan (echo Falta instalar Laravel. & exit /b 1)
echo Direcciones IPv4 disponibles:
ipconfig
echo.
set "LANIP="
set /p "LANIP=Escribe la IPv4 de Wi-Fi o Ethernet: "
powershell -NoProfile -Command "$ip=$env:LANIP; if($ip -notmatch '^\d{1,3}(\.\d{1,3}){3}$' -or -not (Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue | Where-Object IPAddress -eq $ip) -or $ip -like '127.*'){exit 1}"
if errorlevel 1 (echo IP no valida o no pertenece a este equipo. & exit /b 1)
set "COJUD_LAN_URL=http://%LANIP%:8000"
set "APP_URL=%COJUD_LAN_URL%"
set "APP_DEBUG=false"
set "SESSION_SECURE_COOKIE=false"
php artisan config:clear || exit /b 1
if exist public\hot del public\hot
if not exist public\build\manifest.json (echo Falta compilar. Ejecuta ACTUALIZAR.bat. & exit /b 1)
echo.
echo Comparte %COJUD_LAN_URL%
echo Abre esa misma direccion en tu navegador, no localhost.
echo Si no conecta, comprueba Firewall privado y aislamiento Wi-Fi.
php artisan serve --host=0.0.0.0 --port=8000
