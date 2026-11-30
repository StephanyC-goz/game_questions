@echo off
setlocal EnableExtensions
cd /d "%~dp0"
if not exist artisan (
 echo ERROR: Falta Laravel. Ejecuta INSTALAR.bat primero.
 exit /b 1
)
where git >nul 2>nul || goto error
where php >nul 2>nul || goto error
where npm >nul 2>nul || goto error
php -r "exit(PHP_VERSION_ID >= 80300 ? 0 : 1);" || goto error
node -e "process.exit(Number(process.versions.node.split('.')[0]) >= 24 ? 0 : 1)" || goto error
git pull --ff-only origin main || goto error
call composer install --no-interaction --prefer-dist || goto error
php artisan migrate --force || goto error
call npm install || goto error
call npm run build || goto error
php artisan optimize:clear || goto error
echo Cojud actualizado. Recarga el navegador.
exit /b 0
:error
echo La actualizacion se detuvo. Revisa el mensaje anterior. No borres archivos.
exit /b 1
