# Cojud — hoja de ruta y verificación

## Entrega actual
- Catálogo: favoritos, valoraciones, reportes y moderación.
- Estudio: progreso persistente por cuenta e historial en perfil.
- Creación: recuperación de borrador local, protección de partidas existentes.
- Presentación: informes existentes, acceso compartible y estado de conexión.
- Juego: bloqueo de respuestas simultáneas y ocultación de aciertos hasta revelación; reconexión de cuentas.
- Diseño: tema claro/oscuro inicial, navegación por teclado y movimiento reducido.
- Perfil: avatar, biografía, XP calculado a partir de actividad real, cuatro logros.
- Administración: métricas y reportes; no gestión completa de roles.
- Laragon: actualización sin reinstalar y sin regenerar APP_KEY existente.

## Verificación local
Ejecutar desde Laragon con PHP 8.4 y Node 24: ACTUALIZAR.bat. Si falla, no ejecutar migrate:fresh.
Probar registro, perfil, catálogo, valoración, reportes, lección y progreso, editor y vista previa, partida con dos navegadores, informe y exportación.
Ejecutar php artisan test con una base de datos de pruebas aislada (SQLite en memoria). No apuntar pruebas a la base real.
Las pruebas nuevas son propuestas de regresión; no se han ejecutado todavía en Laragon.

## Pendientes
- Identidad visual completa, mascota, personalización de temas de juego y audio.
- Preguntas multimedia, respuesta escrita, ordenamiento, relación, encuestas, nube de palabras y otros tipos; requieren actualizar modelo de datos, evaluación y protocolo de partidas conjuntamente.
- Modos equipos, supervivencia, carrera, escape room y ruleta.
- WebSockets, QR local, control remoto, moderación de participantes y modo espectador.
- Tutor IA, mapas conceptuales, resúmenes, repaso espaciado, calendario y recomendaciones.
- Comentarios públicos moderados, amigos, grupos, aulas, tareas y mensajería.
- Editor colaborativo, historial de versiones y banco de preguntas.
- Administración de usuarios y roles, límites de API, auditoría de seguridad y carga.
- Integración PPTX/Canva, PWA, copias de seguridad, CI de instalación completa, dominio y HTTPS.
No utilizar la cuenta de administrador de demostración en un servidor público. Cambiar su contraseña y configurar APP_DEBUG=false antes de desplegar.
