-- =====================================================================================
-- Pagos divididos (una venta cobrada con varias formas de pago, p. ej. efectivo + transferencia)
-- y resumen de pagos del cierre de caja.
--
-- Cómo se registra un pago dividido: una fila en rentas.ren_movimiento_pago por cada forma de
-- pago, todas con id_ren_movimiento = la venta; la venta (ren_movimiento.id_renpago) apunta a
-- una de ellas. Ejemplo: venta 78097 ($1.296,81) = pago 4059 transferencia $1.269,81
-- + pago 4060 efectivo $27,00.
--
-- La vista rentas.view_ren_diario_pagos devuelve:
--   * pago normal  : una fila por cada venta que cubre el pago (el monto del pago se repite);
--   * pago dividido: una fila por cada parte (el total de la venta se repite).
-- Por eso ni sum(total) ni sum(monto) sirven para todos los casos. La columna nueva "valor"
-- toma en cada caso el dato correcto (total de la venta / monto de la parte) y los reportes
-- suman "valor".
-- =====================================================================================

-- 1. Columna del pago dividido (en producción ya existe; no hace nada si está)
ALTER TABLE rentas.ren_movimiento_pago ADD COLUMN IF NOT EXISTS id_ren_movimiento integer;

-- 2. Vista con la columna "valor" (las columnas existentes quedan igual y en el mismo orden)
CREATE OR REPLACE VIEW rentas.view_ren_diario_pagos AS
 SELECT a.formapago,
    a.tipopago,
    a.monto,
    a.idbanco,
    a.cuenta,
    a.fecha_pago,
    a.sesion,
    a.fechad,
    a.fcreacion,
    a.id_par_ciu,
    a.parte,
    a.activo,
    a.cierre,
    a.reverso,
    a.fecha_reverso,
    a.sesion_reverso,
    a.hora,
    pc.nombre AS banco,
    rm.estado,
    rm.id_ren_movimiento,
    rm.id_rubro,
    rm.total,
    rm.conta,
    a.id_renpago,
    rm.total AS valor
   FROM rentas.ren_movimiento_pago a
     JOIN rentas.ren_movimiento rm ON rm.id_renpago = a.id_renpago AND a.fecha_pago = rm.fechap
     LEFT JOIN par_catalogo pc ON pc.idcatalogo = a.idbanco
  WHERE a.id_ren_movimiento IS NULL
UNION ALL
 SELECT a.formapago,
    a.tipopago,
    a.monto,
    a.idbanco,
    a.cuenta,
    a.fecha_pago,
    a.sesion,
    a.fechad,
    a.fcreacion,
    a.id_par_ciu,
    a.parte,
    a.activo,
    a.cierre,
    a.reverso,
    a.fecha_reverso,
    a.sesion_reverso,
    a.hora,
    pc.nombre AS banco,
    rm.estado,
    rm.id_ren_movimiento,
    rm.id_rubro,
    rm.total,
    rm.conta,
    a.id_renpago,
    a.monto AS valor
   FROM rentas.ren_movimiento_pago a
     JOIN rentas.ren_movimiento rm ON rm.id_ren_movimiento = a.id_ren_movimiento AND a.fecha_pago = rm.fechap
     LEFT JOIN par_catalogo pc ON pc.idcatalogo = a.idbanco
  WHERE a.id_ren_movimiento IS NOT NULL;

-- 3. Verificación
--  3.a Pago dividido del 11/12: dos filas, transferencia 1269.81 y efectivo 27.00
SELECT id_renpago, formapago, monto, total, valor FROM rentas.view_ren_diario_pagos WHERE id_ren_movimiento = 78097;
--  3.b Pagos que cubren varias ventas: "valor" suma el total de las ventas, no el monto repetido
SELECT id_renpago, max(monto) AS monto, count(*) AS ventas, sum(monto) AS suma_monto, sum(valor) AS suma_valor
  FROM rentas.view_ren_diario_pagos GROUP BY id_renpago HAVING count(*) > 1 ORDER BY id_renpago DESC LIMIT 10;
--  3.c Cuadre de un día: lo cobrado por ventas debe ser igual a lo que suma el resumen de pagos
--      (cambie la fecha)
SELECT (SELECT sum(total) FROM rentas.ren_movimiento WHERE fechap = '2026-12-11' AND estado = 'P' AND id_renpago > 0) AS ventas,
       (SELECT sum(valor) FROM rentas.view_ren_diario_pagos WHERE fecha_pago = '2026-12-11' AND estado = 'P') AS resumen_pagos;
