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

**Datos del 08/10/2026.** Usar `sql/2026-12_recaudacion_especies_iva.sql`, parte C:

1. Verificar la venta y la numeración de la serie.
2. Si el dinero se cobró, pasar la venta a `P` sin contabilizar.
3. Volver a contabilizar el 08/10/2026 desde la pantalla. Se genera un asiento complementario con $48,00 (113.13.01 / 623.01.12.02 / caja 111.01.01) y $1,76 de costo en cuentas de orden. El asiento 15029 no se modifica.

## 2. IVA de capacitaciones

Las capacitaciones son el único servicio con IVA. La emisión (`ajax_ren_emision_manual.php`) ya separa la base y el 15 %; el problema estaba al contabilizar:

- **Contabilización del día** (`Model-Contabilizar_proceso01.php`): el asiento usaba solo la base, y **el IVA se perdía**.
- **Depósito o recaudación** (`Model-Contabilizar_proceso.php`): el IVA se registraba **como ingreso**.

Hasta ahora el IVA se agregaba a mano en cada asiento. El sistema ahora genera esas mismas líneas, con las dos cuentas que se usaban a mano. Es el mismo esquema que el arreglo de emergencia ya aplicado y verificado en producción.

**Emisión** (ejemplo: capacitación de $100,00 + IVA $15,00):

| Cuenta | Debe | Haber |
|---|---:|---:|
| Cuenta por cobrar del servicio (solo base) | 100,00 | |
| Ingreso del servicio (solo base) | | 100,00 |
| 113.81.02 CxC IVA ventas (auxiliar: SRI) | 15,00 | |
| 213.81.01 CxP IVA (auxiliar: SRI) | | 15,00 |

**Recaudación (depósito):**

| Cuenta | Debe | Haber |
|---|---:|---:|
| Caja / bancos (base + IVA) | 115,00 | |
| Cuenta por cobrar del servicio (base) | | 100,00 |
| 113.81.02 CxC IVA ventas (auxiliar: SRI) | | 15,00 |

- La línea de IVA es la diferencia entre los montos ya redondeados: el asiento siempre cuadra al centavo.
- Las cuentas 113.81.02 y 213.81.01 llevan auxiliar en el plan de cuentas, y la aprobación del asiento lo exige. El sistema registra en `co_asiento_aux` el beneficiario configurado: el SRI, RUC 1760013210001.
- Los servicios sin IVA no cambian.

**Configuración necesaria** (`sql/2026-12_recaudacion_especies_iva.sql`, parte A):

```sql
UPDATE rentas.ren_cuenta SET cuenta = '113.81.02', ccuenta = '213.81.01', partida = '-' WHERE tipo = 'iva';
UPDATE rentas.ren_cuenta SET idprov = '1760013210001' WHERE tipo = 'iva';
```

Mientras no esté configurada, un día con IVA no se contabiliza: el sistema avisa en vez de generar un asiento incompleto. Los días sin IVA se contabilizan como siempre.

**Capacitaciones en tránsito** (parte B): son las que tienen la emisión contabilizada con el código anterior y el cobro aún pendiente. Su emisión no registró el IVA en la 113.81.02, así que se ajustan a mano, como se venía haciendo. En producción la consulta solo devolvió movimientos de 2025 ya cerrados y anulados: no hubo nada que ajustar.

**Pendiente conocido (sin cambio).** El cobro de emisiones de **años anteriores** registra solo la base (no toca la 113.81.02). Si se cobra una capacitación emitida en otro año, el IVA se ajusta a mano.
