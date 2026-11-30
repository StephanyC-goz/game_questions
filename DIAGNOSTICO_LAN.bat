@echo off
echo === Direcciones y adaptadores ===
ipconfig
echo === Puerto 8000 ===
netstat -ano | findstr ":8000"
echo === Prueba HTTP local ===
curl.exe --max-time 5 -I http://127.0.0.1:8000/
echo === Perfil de red ===
powershell -NoProfile -Command "Get-NetConnectionProfile | Format-Table Name,NetworkCategory,IPv4Connectivity"
echo Si el puerto no escucha en 0.0.0.0, inicia INICIAR_LAN.bat.
echo Desde el otro equipo: Test-NetConnection IP_DEL_SERVIDOR -Port 8000
pause
