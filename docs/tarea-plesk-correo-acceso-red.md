# Tarea programada en Plesk: correo de acceso de una red

Este envío es puntual. Sirve para mandar el correo de acceso Assistec a los talleres activos de una red que aún no lo han recibido, por ejemplo los importados el 20 de diciembre de 2026.

No hay pantalla en WordPress. Plesk llama a una URL cada 5 minutos y cada llamada envía como máximo 10 correos.

## Antes de crear la tarea

1. Despliega en producción estos archivos del tema `Assistectheme`:
   - `enviar-correo-acceso-red.php`
   - `correo-acceso-cron.php`
   - `functions.php`
   - `importacion-talleres-csv.php`
2. En WordPress, **Usuarios**, confirma el ID del usuario de la red. Ese ID es el mismo que los talleres tienen en `taller_id_padre`.
3. Abre `wordpress/wp-content/themes/Assistectheme/enviar-correo-acceso-red.php` y comprueba:
   - `ASSISTEC_CRON_CORREO_RED_ID`: ID de la red. Ahora está en `2032`.
   - `ASSISTEC_CRON_CORREO_CLAVE`: clave de la URL. No la publiques.
4. Si el ID de la red no es `2032`, cámbialo en esa constante y vuelve a desplegar el archivo.

No hace falta desactivar el cron de WordPress. Esta tarea no usa `wp-cron.php`.

## Crear la tarea en Plesk

1. Entra en Plesk del dominio `assistec.es`.
2. Ve a **Sitios web y dominios**.
3. Abre **Tareas programadas**.
4. Pulsa **Añadir tarea**.
5. Tipo de tarea: **Obtener una URL**.
6. URL:

```text
https://assistec.es/wp-content/themes/Assistectheme/enviar-correo-acceso-red.php?key=assistec-correo-acceso-7f3c9e2a1b84d6f0
```

7. Ejecutar: cada 5 minutos. En estilo cron:

```text
*/5 * * * *
```

8. Guarda la tarea y déjala activa.

Si Plesk pide una descripción, puedes usar: `Assistec correo acceso red`.

## Qué hace cada llamada

- Comprueba la clave. Sin la clave correcta responde `Forbidden` y no envía nada.
- Busca talleres `um_taller` de esa red, en estado activa, sin la marca `_assistec_correo_acceso_enviado = 1`.
- Envía como máximo 10 correos de acceso.
- Marca como enviado solo si el correo ha salido bien.
- Si un envío falla, ese taller no se marca y entra en un lote posterior.

La respuesta de la URL es un texto como:

```text
Lote terminado. Enviados=10. Errores=0. Pendientes=98.
```

Cuando no queda nadie:

```text
Cola vacía. No hay talleres pendientes de correo de acceso.
```

## Cómo comprobar el envío

El log está en el servidor:

```text
wordpress/wp-content/uploads/assistec-import-talleres/correo-acceso-red2032.log
```

Si cambias el ID de la red, el nombre del archivo cambia con ese ID.

Cada línea lleva la hora UTC, el email, el `user_id` y si el envío fue `OK` o `ERROR`. Al final de cada lote aparece el resumen de enviados, errores y pendientes.

También se puede mirar en phpMyAdmin, base de WordPress, tabla `TDIpcdWkF_usermeta`:

- `meta_key` = `_assistec_correo_acceso_enviado`
- `meta_value` = `1`

Esos usuarios ya recibieron el correo y no se les reenvía.

## Cuándo parar la tarea

Cuando el log diga que la cola está vacía, o cuando la URL responda que no hay pendientes, desactiva o borra la tarea en Plesk.

Si la dejas activa, las siguientes llamadas no enviarán nada, pero seguirán consultando la URL cada 5 minutos.

## Si hay que enviar a otra red más adelante

1. Cambia `ASSISTEC_CRON_CORREO_RED_ID` en `enviar-correo-acceso-red.php`.
2. Despliega el archivo.
3. Vuelve a activar la tarea de Plesk con la misma URL.
4. Revisa el log nuevo, con el ID de esa red.
