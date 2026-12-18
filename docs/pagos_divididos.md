# Pagos divididos y resumen de pagos

## Caso

La venta 78097 ($1.296,81, servicio de prevención) se cobró con dos formas de pago: transferencia $1.269,81 y efectivo $27,00.

`ren_movimiento` solo guarda un `id_renpago`. Por eso:
- se registraron dos pagos (4059 y 4060), enlazados a la venta con la columna nueva `ren_movimiento_pago.id_ren_movimiento`;
- la vista `view_ren_diario_pagos` se amplió con una segunda parte para esos pagos.

## Problema en los reportes

La vista devuelve:

- **Pago normal:** una fila por cada venta que cubre el pago. Al emitir el comprobante, un pago se asigna a todas las ventas cargadas del cliente, así que el `monto` del pago se repite.
- **Pago dividido:** una fila por cada parte, así que el `total` de la venta se repite.

| | Pago de $86,76 por 2 ventas | Venta de $1.296,81 pagada en 2 partes |
|---|---|---|
| `sum(total)` | 86,76 ✔ | 2.593,62 ✘ |
| `sum(monto)` | 173,52 ✘ | 1.296,81 ✔ |
| `sum(valor)` (nuevo) | 86,76 ✔ | 1.296,81 ✔ |

En producción hay pagos que cubren varias ventas. Así lo mostró la consulta del 18/12/2026, con los pagos 3285, 3230, 1477, 793 y otros.

## Cambios

- **`sql/2026-12_pagos_divididos.sql`:**
  - agrega la columna `valor` a `rentas.view_ren_diario_pagos`: total de la venta en pagos normales, monto de la parte en pagos divididos;
  - agrega la columna `id_ren_movimiento` si no existe;
  - incluye consultas de verificación y de cuadre diario.
- **Resumen de pagos** (`kservicios/model/Model-resumenpago.php`) y **cierre de caja** (`reportes/inventarios-factura.php`): suman `valor`.
- **XML de la factura** (`facturae/_crearXMLFactura.php`):
  - si la venta tiene partes de pago (`id_ren_movimiento`) que suman el importe total, informa un `<pago>` por cada parte (efectivo `01`, las demás `20`);
  - si no, informa un solo pago, como antes;
  - ya no hay IDs fijos en el código.
- **Acciones de personal** (`reportes/accion.php`): con el motivo CESACIÓN DE FUNCIONES no se muestra la situación propuesta.

## Cómo registrar un pago dividido (hasta que caja lo permita desde la pantalla)

1. Registrar el cobro normal. La venta queda con `id_renpago` = pago principal.
2. Ajustar el `monto` del pago principal a su parte. Crear una fila por cada otra forma de pago, con el mismo cliente, fecha, sesión y parte.
3. Poner `id_ren_movimiento` = la venta en **todas** las filas del pago dividido.

## Pruebas

- **Resumen de pagos.** Datos de prueba: un pago por 2 ventas de $43,38 y la venta dividida.
  - Ahora: efectivo 113,76 y transferencia 1.269,81, que suman 1.383,57, igual al total de ventas del día.
  - Antes: 2.680,38 en total con `sum(total)`, y efectivo 200,52 con `sum(monto)`.
- **XML de la factura:**
  - venta dividida: dos `<pago>` (20 por 1269.81 y 01 por 27.00);
  - venta normal: igual que antes;
  - partes que no suman el total: un solo pago.
- `php -l` sin errores en PHP 5.6, 7.4 y 8.3.
