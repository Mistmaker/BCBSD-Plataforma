-- =====================================================================================
-- Recaudación: IVA de capacitaciones y especies del 08/10/2026
-- (mismo script que el arreglo de emergencia aplicado en producción; si ya se ejecutó allá,
--  la PARTE A solo vuelve a dejar los mismos valores y las PARTES B y C ya no hacen falta)
--
-- Ejecutar en este orden, revisando cada resultado.
--   PARTE A: cuentas del IVA de capacitaciones (obligatorio antes de contabilizar días con IVA)
--   PARTE B: capacitaciones en tránsito (emisión ya contabilizada con el código anterior)
--   PARTE C: venta de especies del 08/10/2026
-- =====================================================================================

-- PARTE A: cuentas del IVA ---------------------------------------------------------------
--   cuenta  = 113.81.02 CxC IVA ventas  : debe en la emisión, haber en la recaudación
--   ccuenta = 213.81.01 CxP IVA         : haber en la emisión
-- (las mismas que se registraban a mano; deben existir en co_plan_ctas del año)
SELECT cuenta, detalle FROM co_plan_ctas WHERE anio = '2026' AND trim(cuenta) IN ('113.81.02', '213.81.01');

UPDATE rentas.ren_cuenta SET cuenta = '113.81.02', ccuenta = '213.81.01', partida = '-' WHERE tipo = 'iva';
-- Beneficiario (auxiliar) de las líneas de IVA: el SRI
SELECT idprov, razon FROM par_ciu WHERE trim(idprov) = '1760013210001';   -- debe existir
UPDATE rentas.ren_cuenta SET idprov = '1760013210001' WHERE tipo = 'iva';
SELECT tipo, cuenta, ccuenta, idprov FROM rentas.ren_cuenta WHERE tipo = 'iva';
-- debe decir: UPDATE 1   (si dice UPDATE 0, la fila no existe:)
-- INSERT INTO rentas.ren_cuenta (tipo, cuenta, ccuenta, partida, sesion, idprov)
--      VALUES ('iva', '113.81.02', '213.81.01', '-', 'jasapas', '2360003540001');

-- PARTE B: capacitaciones con la emisión ya contabilizada (código anterior) y el cobro aún no.
-- Con el arreglo, el cobro acredita la CxC por la base y la 113.81.02 por el IVA; como su emisión
-- no registró el IVA en la 113.81.02, esos casos se ajustan a mano (como se venía haciendo).
-- Si no sale nada, no hay que hacer nada.
SELECT c.id_ren_movimiento, c.creacion, c.sesion, c.estado, c.conta, sum(d.costo) AS base, sum(d.monto_iva) AS iva, sum(d.total) AS total
  FROM rentas.ren_movimiento c
  JOIN rentas.ren_movimiento_det d ON d.id_ren_movimiento = c.id_ren_movimiento
 WHERE c.modulo <> 'especies' AND c.conta = 'S' AND coalesce(d.monto_iva, 0) > 0
 GROUP BY c.id_ren_movimiento, c.creacion, c.sesion, c.estado, c.conta
 ORDER BY c.creacion;

-- PARTE C: Corrección de la venta de especies del 08/10/2026 que no se contabilizó
--
-- Caso: el cierre de caja del 08/10/2026 (wparedes) muestra 16 formularios por $48,00,
-- pero el asiento 15029 (comprobante 01999-2026) solo registró $0,33 (costo de impresión
-- de 11 permisos, cuentas de orden 921/911) y la caja 111.01.01 en 0,00.
--
-- Causa: la venta 77299 (16 formularios, $48,00) quedó en estado 'E' (registrada, sin
-- "envío a pago"). El cierre de caja cuenta los estados E y P; la contabilización solo P.
-- Además, la contabilización marcó también esa venta como contabilizada (conta = 'P'),
-- por lo que nunca iba a entrar en un asiento.
--
-- Uso: ejecutar el PASO 1 y revisar. Solo si el dinero de los 16 formularios se cobró
-- realmente, ejecutar el PASO 2 y luego, desde Recaudación > Contabilización, contabilizar
-- de nuevo el día 08/10/2026: se generará un asiento complementario solo con esa venta
-- ($48,00 de ingreso y caja + $1,76 de costo en cuentas de orden). El asiento 15029 no se toca.
-- El período de octubre 2026 debe estar abierto.
-- =====================================================================================

-- PARTE C - PASO 1: verificación ------------------------------------------------------------------

-- 1.a La venta pendiente (debe salir estado E, conta P, total 48.00)
SELECT c.id_ren_movimiento, c.estado, c.conta, c.creacion, c.fechap, c.comprobante, c.secuencial,
       c.base0 AS cantidad, c.total, d.total AS total_detalle
  FROM rentas.ren_movimiento c
  JOIN rentas.ren_movimiento_det d ON d.id_ren_movimiento = c.id_ren_movimiento
 WHERE c.id_ren_movimiento = 77299;

-- 1.b Numeración: como no se hizo el "envío a pago", la serie de formularios no avanzó.
--     Revisar que ninguna otra venta haya usado los números 256176 a 256191.
SELECT c.id_ren_movimiento, c.estado, c.creacion, c.sesion, c.comprobante, c.secuencial, c.base0 AS cantidad
  FROM rentas.ren_movimiento c
  JOIN rentas.ren_movimiento_det d ON d.id_ren_movimiento = c.id_ren_movimiento
 WHERE c.modulo = 'especies' AND d.idproducto_ser = 13
   AND c.id_ren_movimiento <> 77299
   AND trim(c.comprobante) ~ '^[0-9]+$'
   AND trim(c.comprobante)::bigint <= 256191
   AND trim(coalesce(nullif(trim(c.secuencial), ''), c.comprobante))::bigint >= 256176
 ORDER BY c.comprobante;

SELECT idproducto_ser, inicio, fin, actual, estado FROM rentas.ren_serie_espe WHERE idproducto_ser = 13;

-- 1.c Otras ventas de especies que hayan quedado igual (estado E pero ya marcadas como contabilizadas)
SELECT c.creacion, c.sesion, count(*) AS ventas, sum(c.base0) AS especies, sum(c.total) AS total
  FROM rentas.ren_movimiento c
 WHERE c.modulo = 'especies' AND c.estado = 'E' AND c.conta <> 'N'
 GROUP BY c.creacion, c.sesion
 ORDER BY c.creacion;

-- PARTE C - PASO 2: corrección (solo si los $48,00 se cobraron) ------------------------------------
BEGIN;

-- lo mismo que hace el "envío a pago" (Model-ren_tramites_espe.php, envio), con la fecha del día de la venta,
-- y se deja pendiente de contabilizar
UPDATE rentas.ren_movimiento
   SET estado     = 'P',
       fechap     = '2026-10-08',
       secuencial = (trim(comprobante)::bigint + base0::bigint - 1)::text,
       conta      = 'N'
 WHERE id_ren_movimiento = 77299
   AND estado = 'E';
-- debe decir: UPDATE 1

COMMIT;

-- Si en 1.b la serie (actual) no pasó de 256191, avanzarla para que no se repitan números:
-- UPDATE rentas.ren_serie_espe SET actual = 256192 WHERE estado = 'S' AND idproducto_ser = 13 AND actual < 256192;
