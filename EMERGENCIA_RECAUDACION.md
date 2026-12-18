# Arreglo de emergencia: Recaudación (especies e IVA de capacitaciones)

Rama `claude/emergencia-recaudacion`, creada sobre el **código original** (commit inicial `ca2393e3`), sin las mejoras de
seguridad, PHP 8, auditoría, Excel ni reportería. Solo usa funciones del código original. Revisado con `php -l` en
PHP 5.6 y 7.4, y probado en PHP 7.4 con los modelos originales contra PostgreSQL.

## Archivos que se reemplazan en el servidor (5)

| Archivo | Cambio |
|---|---|
| `kservicios/model/Model-Contabilizar_proceso01.php` | Contabilización del día: IVA a 113.81.02 (debe) / 213.81.01 (haber) |
| `kservicios/model/Model-Contabilizar_proceso.php` | Depósito: emisión igual; recaudación acredita la CxC por la base y la 113.81.02 por el IVA; la caja recibe el total |
| `kservicios/model/Model-Contabilizar_especie.php` | No contabiliza un día con especies sin envío a pago (las lista); solo marca las cobradas |
| `reportes/inventarios-factura.php` | Cierre de caja de especies: valores reales y especies pendientes |
| `reportes/reporteDiarioEspecie.php` | Cierre de caja: ya no `cantidad × 3`; aviso de especies sin envío a pago |

**Auxiliares (beneficiario).** La aprobación del asiento exige auxiliar en las cuentas marcadas así en el plan de
cuentas (113.81.02 y 213.81.01). El proceso registra el auxiliar de cada línea de IVA con el beneficiario de
`rentas.ren_cuenta` tipo `iva` (columna `idprov`): el SRI, RUC 1760013210001 (lo configura el script).

## Base de datos

`sql/2026-12_emergencia_recaudacion.sql`, en orden:

- **A.** Configura las cuentas del IVA en `rentas.ren_cuenta` (tipo `iva`): `cuenta` = 113.81.02, `ccuenta` = 213.81.01.
- **B.** Lista las capacitaciones con la emisión ya contabilizada y el cobro pendiente, que se ajustan a mano.
- **C.** Especies del 08/10/2026: verificación y corrección de la venta 77299.

## Asientos resultantes (capacitaciones $100 + $35, inspección $50)

| Asiento | Cuenta | Debe | Haber |
|---|---|---|---|
| Emisión | 113.13.12 / 623.01.08 (base) | 117,39 | 117,39 |
| | 113.13.02 / 623.01.02 | 50,00 | 50,00 |
| | 113.81.02 CxC IVA ventas | 17,61 | |
| | 213.81.01 CxP IVA | | 17,61 |
| Recaudación | 111.01.01 Caja | 185,00 | |
| | 113.13.12 / 113.13.02 | | 117,39 / 50,00 |
| | 113.81.02 CxC IVA ventas | | 17,61 |
