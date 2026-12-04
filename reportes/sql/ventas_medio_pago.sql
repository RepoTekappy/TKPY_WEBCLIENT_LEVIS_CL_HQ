-- Ventas x Medio de Pago (comparacion de dos periodos)
-- Origen: vyv_rptVentasPagos.rpt -> VYV_REPORT_GENERIC.SP_VENTAS_PAGOS_DOS_PERIODOS
-- El procedimiento original leia tablas RPro9 (CMS.INVOICE) y creaba las vistas V_NRO_DIA_P1/P2
-- en la BBDD en cada ejecucion. Se reescribe sobre RPS.DOCUMENT / RPS.TENDER sin crear objetos.
-- Igual que el .rpt: por tienda, Efectivo (tipo 0), Credito (2), Debito (11) y Giftcard (10 y 15) siempre
-- presentes; % = participacion del medio en el total de la tienda en el periodo;
-- Comparacion = (% periodo 2 / % periodo 1 * 100) - 100 (si el % del periodo 1 es 0: 0 o 100).
-- Otros medios de pago se muestran con su nombre. Las notas de credito restan.
WITH mov AS (
    SELECT d.store_no,
           d.store_no || ' - ' || d.store_name                     AS tienda,
           CASE
             WHEN t.tender_type = 0           THEN 'Efectivo'
             WHEN t.tender_type = 2           THEN 'Crédito'
             WHEN t.tender_type = 11          THEN 'Débito'
             WHEN t.tender_type IN (10, 15)   THEN 'Giftcard'
             ELSE NVL(TO_CHAR(t.tender_name), 'Otro')
           END                                                     AS medio,
           CASE
             WHEN t.tender_type = 0           THEN 1
             WHEN t.tender_type = 2           THEN 2
             WHEN t.tender_type = 11          THEN 3
             WHEN t.tender_type IN (10, 15)   THEN 4
             ELSE 5
           END                                                     AS orden,
           p.periodo,
           CASE WHEN d.pos_flag1 = '61 NOTA CRED ELECT' THEN -ABS(NVL(t.amount, 0))
                ELSE NVL(t.amount, 0) END                          AS monto
      FROM rps.document d
      JOIN rps.tender t ON t.doc_sid = d.sid
      JOIN (SELECT 1 AS periodo,
                   TO_DATE(:PERIODO1_DESDE, 'YYYY-MM-DD')     AS desde,
                   TO_DATE(:PERIODO1_HASTA, 'YYYY-MM-DD') + 1 AS hasta
              FROM dual
            UNION ALL
            SELECT 2,
                   TO_DATE(:PERIODO2_DESDE, 'YYYY-MM-DD'),
                   TO_DATE(:PERIODO2_HASTA, 'YYYY-MM-DD') + 1
              FROM dual) p
        ON d.created_datetime >= p.desde AND d.created_datetime < p.hasta
     WHERE d.status = 4
       AND d.doc_no > 0
       AND d.sbs_no = :SBS
       AND d.store_no IN (:TIENDAS)
),
base AS (
    SELECT t.store_no, t.tienda, m.medio, m.orden
      FROM (SELECT DISTINCT store_no, tienda FROM mov) t
     CROSS JOIN (SELECT 'Efectivo' AS medio, 1 AS orden FROM dual UNION ALL
                 SELECT 'Crédito', 2 FROM dual UNION ALL
                 SELECT 'Débito', 3 FROM dual UNION ALL
                 SELECT 'Giftcard', 4 FROM dual) m
    UNION
    SELECT DISTINCT store_no, tienda, medio, orden FROM mov
),
agg AS (
    SELECT b.store_no, b.tienda, b.medio, b.orden,
           NVL(SUM(CASE WHEN m.periodo = 1 THEN m.monto END), 0)   AS monto_p1,
           NVL(SUM(CASE WHEN m.periodo = 2 THEN m.monto END), 0)   AS monto_p2
      FROM base b
      LEFT JOIN mov m ON m.store_no = b.store_no AND m.medio = b.medio
     GROUP BY b.store_no, b.tienda, b.medio, b.orden
),
part AS (
    SELECT a.*,
           CASE WHEN SUM(a.monto_p1) OVER (PARTITION BY a.store_no) = 0 THEN 0
                ELSE 100 * a.monto_p1 / SUM(a.monto_p1) OVER (PARTITION BY a.store_no) END AS part_p1,
           CASE WHEN SUM(a.monto_p2) OVER (PARTITION BY a.store_no) = 0 THEN 0
                ELSE 100 * a.monto_p2 / SUM(a.monto_p2) OVER (PARTITION BY a.store_no) END AS part_p2
      FROM agg a
)
SELECT p.tienda                                                    AS TIENDA,
       p.medio                                                     AS MEDIO_PAGO,
       p.monto_p1                                                  AS MONTO_P1,
       ROUND(p.part_p1, 2)                                         AS PART_P1,
       p.monto_p2                                                  AS MONTO_P2,
       ROUND(p.part_p2, 2)                                         AS PART_P2,
       CASE WHEN p.part_p1 = 0 THEN CASE WHEN p.part_p2 = 0 THEN 0 ELSE 100 END
            ELSE ROUND(p.part_p2 / p.part_p1 * 100 - 100, 2) END   AS COMPARACION
  FROM part p
 ORDER BY p.store_no, p.orden, p.medio
