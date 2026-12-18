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

## Cómo se registra un pago dividido

En **Recaudación de Servicios** (`kservicios/view/ren_caja`):

1. Seleccionar el contribuyente y la emisión que se va a cobrar.
2. En FORMA DE PAGO marcar **Pagar con varias formas de pago**. Aparecen dos líneas (efectivo y transferencia); se pueden agregar más con **+ Agregar forma de pago** o quitar con **x**.
3. Llenar el monto de cada línea. Para depósito, transferencia y cheque, también el número de documento, el banco y la fecha. El resumen muestra la suma y cuánto falta o sobra.
4. **Guardar** y **Autorizar** como siempre.

Al guardar, el servidor (`kservicios/model/Model-ren_cajas.php`) valida:
- al menos dos formas de pago, cada una con monto mayor a 0,00;
- la suma de las formas de pago igual al monto a pagar;
- una sola emisión cargada. Si hay varias, se cobran por separado: el pago dividido se enlaza a una venta y así lo leen el cierre de caja y la factura.

Qué hace el sistema con cada parte:
- **Guardar:** la primera forma de pago queda en el pago principal (el que se enlaza a la emisión). Las demás se guardan como filas nuevas, todas con `id_ren_movimiento` = la emisión.
- **Guardar de nuevo:** reemplaza las partes. Si se desmarca la opción, las partes se borran y queda un pago normal.
- **Autorizar** activa todas las partes; **Anular** las borra; **Revertir** (supervisor) las revierte junto con el pago principal.
- **Cierre de caja:** toma todas las partes, porque cierra los pagos por sesión y fecha.

## Pruebas

- **Resumen de pagos.** Datos de prueba: un pago por 2 ventas de $43,38 y la venta dividida.
  - Ahora: efectivo 113,76 y transferencia 1.269,81, que suman 1.383,57, igual al total de ventas del día.
  - Antes: 2.680,38 en total con `sum(total)`, y efectivo 200,52 con `sum(monto)`.
- **XML de la factura:**
  - venta dividida: dos `<pago>` (20 por 1269.81 y 01 por 27.00);
  - venta normal: igual que antes;
  - partes que no suman el total: un solo pago.
- **Pantalla de caja**, flujo completo contra PostgreSQL:
  - guardar con suma incorrecta → rechazado con mensaje;
  - guardar con 2 partes y luego con 3 → quedan 2 y luego 3 filas enlazadas a la emisión;
  - volver a pago normal → una sola fila, sin enlace;
  - autorizar → partes activas, emisión en `P`, la vista da 1.269,81 + 27,00;
  - anular → se borran todas las partes;
  - revertir como supervisor → todas las partes revertidas, emisión en `B`;
  - dos emisiones cargadas → rechazado.
- **Interfaz en navegador:** el resumen muestra cuánto falta y luego "completo", el JSON se envía con el formulario y desmarcar limpia las partes.
- `php -l` sin errores en PHP 5.6, 7.4 y 8.3.
