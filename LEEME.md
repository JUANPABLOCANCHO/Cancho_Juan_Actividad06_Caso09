# Actividad 06 - Caso 09

Devolución de equipos audiovisuales. Taller de Programación Web, VI ciclo, IESTP Benjamín Franklin.
Estudiante: Juan Pablo Cancho Carcasi. Docente: Ing. Fernando Leandro Flores Coayla.

## Instalación

1. Copiar `retorno_caso09` en `C:\xampp\htdocs`.
2. Iniciar Apache y MySQL en XAMPP. Se necesita PHP 8.1 o superior con PDO MySQL y MySQLi, y Composer.
3. En phpMyAdmin importar `sql/01-esquema.sql`. Seleccionar `retorno_caso09`, importar `02-datos.sql` y `03-resumen.sql` en ese orden. Los datos son ficticios. No volver a importarlos sobre una instalación que ya tenga registros. `04-verificacion.sql` solo contiene consultas.
4. En CMD, ejecutar `cd /d C:\xampp\htdocs\retorno_caso09`, `composer validate` y `composer install`. Si PHP no está en PATH usar el PHP de XAMPP. No se necesita instalar Odoo.
5. Abrir `http://localhost/retorno_caso09/public/index.php`.

Si la conexión local es distinta, copiar `config/ejemplo.php` a `config/local.php` y ajustar los valores. No subir ese archivo a Git. El usuario root sin contraseña es solo para XAMPP local. El reloj de prueba y los datos ficticios no deben usarse en producción.

## Cuentas de demostración

Todas usan la clave `Demo09!`.

| Centro | Sur | Rol |
|---|---|---|
| asistente_centro | asistente_sur | Asistente |
| encargado_centro | encargado_sur | Encargado |
| auditoria_centro | auditoria_sur | Auditoría |
| encargado_centro2 | - | Segundo encargado para concurrencia |

## Uso

El asistente crea una tanda, indica el documento de retorno, las series, fecha real, condición y descripción. El encargado consulta la solicitud, la confirma o la devuelve con motivo. Una solicitud devuelta se reenvía por su autor. El sistema conserva cada versión y movimiento. Auditoría consulta su sede y filtra por fechas; el CSV y el HTML utilizan las mismas filas del procedimiento `resumen_local`. Los documentos se identifican por referencia, no se almacenan archivos adjuntos.

### P01 desde el navegador

En los datos iniciales hay dos expedientes de A9, ambos En revisión, versión 1. Ingresar como `encargado_centro`.

- R-1: C1 conforme, retorno real 22/12/2026 16:15. Registrar retorno. Esperar S/ 0, C1 Disponible, contrato Abierto.
- R-2: C2 dañada, visor roto, retorno real 22/12/2026 17:16. Registrar retorno. Esperar S/ 24, C2 Revision, contrato Cerrado.
- Guardar capturas reales de ambas tandas. Ejecutar las consultas de `sql/04-verificacion.sql`.
- Entrar como `auditoria_centro`, consultar del 22/12/2026 al 22/12/2026, exportar CSV. Esperar dos equipos y S/ 24 de total.

## Pruebas por CMD

Desde la carpeta original:

```cmd
C:\xampp\php\php.exe pruebas\reglas.php
C:\xampp\php\php.exe pruebas\integracion.php --reiniciar
C:\xampp\php\php.exe pruebas\consulta_mysqli.php A9 3
```

`integracion.php --reiniciar` borra y reconstruye exclusivamente `retorno_caso09_pruebas`, no la base original. Necesita permisos locales para crear bases y triggers y `proc_open` para P08. Ejecuta escenarios independientes y deja la base de pruebas con la variación de 20 minutos. No ejecutarlo si desea conservar resultados anteriores en esa base.

Para preparar una prueba manual aislada, ejecutar `C:\xampp\php\php.exe pruebas\preparar.php --reiniciar P05` (cambiar P05 por la prueba elegida). Crear una copia de la carpeta como `retorno_caso09_demo`, copiar `config/ejemplo.php` a `config/local.php` en esa copia y cambiar solo `database` a `retorno_caso09_pruebas`. Mantener el original con `retorno_caso09`. Usar el navegador en `http://localhost/retorno_caso09_demo/public/index.php`. La copia debe tener `vendor` generado con Composer.

Para variar la tolerancia desde el navegador, preparar `VAR`, cambiar `tolerancia` a 20 en la configuración local del demo y repetir R-1 y R-2. El límite pasa de 16:15 a 16:20; C1 S/ 0, C2 S/ 12. No cambiar la tolerancia del sistema original.

## Organización

- `public`: acceso y estilos.
- `src`: controlador, servicio, reglas, repositorio y reportes.
- `vistas`: formularios y tablas.
- `sql`: esquema, datos, procedimiento y verificación.
- `pruebas`: escenarios, reglas, integración y MySQLi.
- `diagramas`: tres diagramas ajustados en Mermaid.

No publicar `vendor`, `config/local.php` ni contraseñas reales. Las cuentas de prueba están descritas aquí. Registrar en evidencias el commit real de GitHub y resultados obtenidos en XAMPP.
