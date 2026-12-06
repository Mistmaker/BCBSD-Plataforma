# Recaudación: contabilización de especies y del IVA de capacitaciones

## 1. Especies: cierre de caja $48,00 y asiento $0,33 (08/10/2026)

**Qué pasó.** La venta 77299 (16 formularios a $3,00 = $48,00) se registró, pero no se hizo el
**envío a pago**, así que quedó en estado `E`.

- El cierre de caja cuenta las ventas en estado `E` y en estado `P`, y además multiplicaba la cantidad por **$3 fijo en el código**.
- La contabilización solo toma las ventas `P`, así que el asiento 15029 salió solo con el costo de impresión de 11 permisos (11 × $0,03 = $0,33, cuentas de orden 921/911) y la caja en 0,00.
- Además, la contabilización marcó también la venta `E` como contabilizada. Por eso nunca iba a entrar en un asiento.

El caso se reprodujo con los datos de ese día: el código anterior genera exactamente el asiento 15029.

**Corrección** (`kservicios/model/Model-Contabilizar_especie.php`, `reportes/reporteDiarioEspecie.php`,
`reportes/inventarios-factura.php`):

| | Antes | Ahora |
|---|---|---|
| Ventas sin envío a pago el día que se contabiliza | se ignoraban y quedaban marcadas como contabilizadas | no se contabiliza; el sistema lista las ventas pendientes para enviarlas a pago o anularlas |
| Ventas que se marcan como contabilizadas | todas las del día | solo las cobradas (`P`) que entraron al asiento |
| Día sin ventas cobradas | línea de caja en 0,00 | sin línea de caja |
| Cierre de caja | cantidad × $3 fijo | valor unitario y total registrados, con aviso de las especies pendientes de envío a pago |

**Datos del 08/10/2026.** Usar `sql/2026-12_correccion_especies_20261008.sql`:

1. Verificar la venta y la numeración de la serie.
2. Si el dinero se cobró, pasar la venta a `P` sin contabilizar.
3. Volver a contabilizar el 08/10/2026 desde la pantalla. Se genera un asiento complementario con $48,00 (113.13.01 / 623.01.12.02 / caja 111.01.01) y $1,76 de costo en cuentas de orden. El asiento 15029 no se modifica.

## 2. IVA de capacitaciones

Las capacitaciones son el único servicio con IVA. La emisión (`ajax_ren_emision_manual.php`) ya separa la base y el 15 %; el problema estaba al contabilizar:

- **Contabilización del día** (`Model-Contabilizar_proceso01.php`): el asiento usaba solo la base, y **el IVA se perdía**. Con $135,00 cobrados, la cuenta por cobrar recibía $117,39 y el cobro posterior le acreditaba $135,00. La cuenta por cobrar quedaba descuadrada en $17,61.
- **Depósito o recaudación** (`Model-Contabilizar_proceso.php`): el IVA se registraba **como ingreso**.

**Ahora** (ejemplo: dos capacitaciones por $100,00 y $35,00 y una inspección de $50,00, sin IVA):

| Cuenta | Debe | Haber |
|---|---|---|
| 113.13.12 Cuentas por cobrar capacitaciones (base + IVA) | 135,00 | |
| 623.01.08 Ingreso capacitaciones (base) | | 117,39 |
| Cuenta de IVA por pagar configurada | | 17,61 |
| 113.13.02 / 623.01.02 Inspección (sin cambios) | 50,00 | 50,00 |

La línea de IVA es la diferencia entre los montos ya redondeados, así que el asiento siempre cuadra al centavo. Los servicios sin IVA no cambian.

**Configuración necesaria.** `rentas.ren_cuenta` ya tiene la fila de tipo `iva`, pero con `-`. Hay que poner la cuenta de IVA por pagar del plan de cuentas (debe existir en `co_plan_ctas` del año):

```sql
UPDATE rentas.ren_cuenta SET cuenta = '<cuenta IVA por pagar>', partida = '-' WHERE tipo = 'iva';
```

Mientras no esté configurada, un día con IVA no se contabiliza: el sistema avisa en vez de generar un asiento incompleto. Los días sin IVA se contabilizan como siempre.
