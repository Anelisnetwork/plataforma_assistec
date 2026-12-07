# Cambios de objetivos Assistec

Confirmado por Manuel Báez. El chatbot no se toca. Las tres fórmulas se mantienen. En los 35 talleres el dato actual es eficacia 80 %, ocupación 90 % y rendimiento 95 %. Hay que cambiar ocupación y rendimiento; eficacia ya está en 80 %.

| Concepto en pantalla | Fórmula | Campo | Ahora | Objetivo |
|---|---|---|---|---|
| Eficacia/Productividad | horas facturadas / horas de presencia | `ta_objeficacia` / `da_objeficacia` | 80 % | 80 % |
| Ocupación | horas fichadas en OR / horas de presencia | `ta_objproductividad` / `da_objproductividad` | 90 % | 95 % |
| Eficiencia/Rendimiento | horas facturadas / horas fichadas en OR | `ta_objrendimiento` / `da_objrendimiento` | 95 % | 90 % |

El campo que hoy se llama productividad es la ocupación: pasa de 90 % a 95 %. Rendimiento hace el cambio inverso: pasa de 95 % a 90 %.

Los objetivos solo están en dos tablas:

- `talleres`: objetivo vigente del taller (`ta_objeficacia`, `ta_objproductividad`, `ta_objrendimiento`).
- `datos_actividad`: copia del mes, hecha al crear el registro (`da_objeficacia`, `da_objproductividad`, `da_objrendimiento`).

No hay que renombrar columnas.

## 1. Dato en base de datos

Actualizar los dos objetivos vigentes. Los meses ya guardados conservan su copia en `datos_actividad`: ocupación 90 % y rendimiento 95 %.

```sql
UPDATE talleres
SET ta_objproductividad = 95,
    ta_objrendimiento = 90
WHERE ta_objproductividad = 90
  AND ta_objrendimiento = 95;
```

Esos valores se copian a `da_objproductividad` y `da_objrendimiento` solo cuando alguien guarda por primera vez un mes en Datos del mes (`core/includes/edita_datomensual.php`). Cada taller los recibirá en el primer mes que cree después del cambio. Volver a guardar un mes ya creado no actualiza los objetivos.

Quien vaya atrasado grabará 95 % de ocupación y 90 % de rendimiento en un mes pasado (Alibrandi en febrero de 2026, Manuel Báez en mayo). Si los objetivos nuevos deben valer solo desde un mes concreto, el `INSERT` de `core/includes/edita_datomensual.php` tiene que seguir guardando 90 % y 95 % en los meses anteriores a ese corte.

## 2. Etiquetas de la ficha del taller

No hace falta. `pages/secc_editar_taller.php` no se muestra: no existe el módulo `talleres` y la ruta vuelve al inicio. Los números se cambian con el `UPDATE` del apartado 1. El detalle está en el apartado 5.

## 3. El 0,9 fijo de tiempo no productivo

En el acumulado, Capacidad teórica no usa el objetivo guardado. Multiplica las horas potenciales por 0,9, es decir, da por hecho que solo el 90 % del tiempo es productivo. Ese 90 % es la ocupación antigua.

Con la ocupación nueva, el 95 %, ese cálculo debería multiplicar por 0,95. Si se cambia el dato en `talleres` y se deja el 0,9, Capacidad teórica, Desviación y % desviación siguen saliendo como si el objetivo fuera el 90 %.

Sitios con el 0,9 escrito a mano:

- `pages/secc_acumulado_gestion_data.php`, línea 3. Se ve en `https://cuadrodemando.assistec.es/ratios_acumulados/acumulado_gestion/2026/`.
- `core/metodos/getRatios.php`, línea 83. No es una pantalla: responde en `https://cuadrodemando.assistec.es/api/getRatios/`.
- `core/core_funks/core_usuarios.php`, línea 163, dentro de `parse_taller_datos_acumulado`. Se calcula al entrar y se guarda en la sesión. Ninguna pantalla del cuadro de mando lo muestra.

El informe mensual ya lo hace bien: usa el objetivo del mes (`da_objproductividad / 100`) en lugar de un 0,9 fijo.

## 4. Qué revisar en cada URL

Una página carga si el módulo existe, el rango lo tiene en `ru_acceso_mod` y, si lleva sección, esa sección cuelga del módulo. Si no, la ruta pinta la home.

Hay que revisar estas cinco. En cada una, el texto de ahora y el que debería verse.

### Inicio

`https://cuadrodemando.assistec.es/inicio/`

La ven los cuatro rangos. La tarjeta ya se titula Eficacia/Productividad y el subtítulo ya dice `(horas facturadas/horas presencia)`. Eso se queda.

| Dónde se ve | Ahora | Debería poner |
|---|---|---|
| Título del gráfico de barras de esa tarjeta (`includes/js_inicio.php`) | Eficacia (N meses) | Eficacia/Productividad (N meses) |
| Columna del Excel del botón Descargar informe (`core/includes/informe_eficacia.php`) | Eficacia | Eficacia/Productividad |

### Listados

`https://cuadrodemando.assistec.es/listados/`

Solo la ve Super-Admin. Administrador, Estándar y Autorizado caen en la home. Los mismos nombres salen en el Excel al generar el listado (`core/includes/listado_filtros.php`).

| Ahora | Debería poner |
|---|---|
| Productividad | Ocupación |
| Eficacia | Eficacia/Productividad |
| Rendimiento | Eficiencia/Rendimiento |

### Acumulado de gestión

`https://cuadrodemando.assistec.es/ratios_acumulados/acumulado_gestion/2026/`

La ven Administrador, Estándar y Autorizado. Super-Admin cae en la home.

En el cuadro de la izquierda, la tercera fila es la única que cambia. Ocupación y Eficacia/Productividad se quedan. Capacidad teórica cambia de cálculo (apartado 3), no de rótulo.

En la columna de la derecha, el primer gráfico muestra el título encima de las barras y la leyenda debajo. El título sale en gris. Ocupación, en la leyenda, se queda.

| Dónde se ve | Ahora | Debería poner |
|---|---|---|
| Tercera fila del cuadro izquierdo (`pages/secc_acumulado_gestion.php`) | Rendimiento | Eficiencia/Rendimiento |
| Título del primer gráfico de la derecha (`includes/js_acumulado_gestion.php`) | Ocupación / Eficacia / Rendimiento (%) | Ocupación / Eficacia/Productividad / Eficiencia/Rendimiento (%) |
| Leyenda de ese gráfico, debajo de las barras (`includes/datos_stats.php`, serie `acum_gest_1`) | Eficacia | Eficacia/Productividad |
| Leyenda de ese gráfico | Rendimiento | Eficiencia/Rendimiento |

### Datos del mes y su PDF

`https://cuadrodemando.assistec.es/datos_del_mes/`

La ven Administrador, Estándar y Autorizado. Super-Admin cae en la home. El formulario de datos no muestra estos rótulos. El texto está en el PDF que se abre al guardar un mes nuevo (`includes/pdf_infome_mensual.php`).

| Ahora | Debería poner |
|---|---|
| Eficacia | Eficacia/Productividad |

### Informe del mes

`https://cuadrodemando.assistec.es/informes_del_mes/informe_de_gestion/`

La ven Administrador, Estándar y Autorizado. Super-Admin cae en la home. Ocupación y Eficacia/Productividad ya están bien (`pages/secc_informe_de_gestion.php`).

| Ahora | Debería poner |
|---|---|
| Rendimiento | Eficiencia/Rendimiento |

## 5. URL que no hay que revisar

Nunca cargan. El módulo no existe y los cuatro rangos ven la home. Los textos de esos archivos no salen en pantalla.

- `https://cuadrodemando.assistec.es/km0/informe_de_gestion_de_partida/` — `pages/secc_informe_de_gestion_de_partida.php`
- `https://cuadrodemando.assistec.es/talleres/editar_taller/1721/` — `pages/secc_editar_taller.php`

Tampoco hay pantalla para la serie «Productividad (%)» de `includes/datos_stats.php`, ni para `core/includes/informe_productividad.php` ni para `core/includes/informe_rendimiento.php`.

`includes/pdf_infome_mensual_OLD.php` es la versión vieja del PDF. No entra en este cambio salvo que siga generándose.
