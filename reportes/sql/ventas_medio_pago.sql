-- Ventas x Medio de Pago (comparacion de dos periodos)
-- Origen: vyv_rptVentasPagos.rpt -> VYV_REPORT_GENERIC.SP_VENTAS_PAGOS_DOS_PERIODOS
-- El procedimiento original leia tablas RPro9 (CMS.INVOICE) y creaba las vistas V_NRO_DIA_P1/P2
-- en la BBDD en cada ejecucion. Se reescribe sobre RPS.DOCUMENT / RPS.TENDER sin crear objetos.
-- Igual que el .rpt: una linea por tienda con Nro y Tienda, y por cada periodo el Total y el monto y % de
-- Efectivo (tipo 0), Credito (2), Debito (11) y Giftcard (10 y 15); al final la comparacion por medio de pago.
--   % = participacion del medio en el total de la tienda en el periodo.
--   Comparacion = (% periodo 2 / % periodo 1 * 100) - 100 (si el % del periodo 1 es 0: 0 o 100).
-- El Total incluye los demas medios de pago (si los hay). Las notas de credito restan.
WITH mov AS (
    SELECT d.store_no,
           TO_CHAR(d.store_name)                                   AS store_name,
           p.periodo,
           CASE
             WHEN t.tender_type = 0           THEN 'EF'
             WHEN t.tender_type = 2           THEN 'CR'
             WHEN t.tender_type = 11          THEN 'DE'
             WHEN t.tender_type IN (10, 15)   THEN 'GC'
             ELSE 'OT'
           END                                                     AS medio,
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
agg AS (
    SELECT store_no,
           MAX(store_name)                                                       AS store_name,
           SUM(CASE WHEN periodo = 1 THEN monto ELSE 0 END)                      AS tot_p1,
           SUM(CASE WHEN periodo = 1 AND medio = 'EF' THEN monto ELSE 0 END)     AS ef_p1,
           SUM(CASE WHEN periodo = 1 AND medio = 'CR' THEN monto ELSE 0 END)     AS cr_p1,
           SUM(CASE WHEN periodo = 1 AND medio = 'DE' THEN monto ELSE 0 END)     AS de_p1,
           SUM(CASE WHEN periodo = 1 AND medio = 'GC' THEN monto ELSE 0 END)     AS gc_p1,
           SUM(CASE WHEN periodo = 2 THEN monto ELSE 0 END)                      AS tot_p2,
           SUM(CASE WHEN periodo = 2 AND medio = 'EF' THEN monto ELSE 0 END)     AS ef_p2,
           SUM(CASE WHEN periodo = 2 AND medio = 'CR' THEN monto ELSE 0 END)     AS cr_p2,
           SUM(CASE WHEN periodo = 2 AND medio = 'DE' THEN monto ELSE 0 END)     AS de_p2,
           SUM(CASE WHEN periodo = 2 AND medio = 'GC' THEN monto ELSE 0 END)     AS gc_p2
      FROM mov
     GROUP BY store_no
),
part AS (
    SELECT a.*,
           CASE WHEN tot_p1 = 0 THEN 0 ELSE 100 * ef_p1 / tot_p1 END  AS pef_p1,
           CASE WHEN tot_p1 = 0 THEN 0 ELSE 100 * cr_p1 / tot_p1 END  AS pcr_p1,
           CASE WHEN tot_p1 = 0 THEN 0 ELSE 100 * de_p1 / tot_p1 END  AS pde_p1,
           CASE WHEN tot_p1 = 0 THEN 0 ELSE 100 * gc_p1 / tot_p1 END  AS pgc_p1,
           CASE WHEN tot_p2 = 0 THEN 0 ELSE 100 * ef_p2 / tot_p2 END  AS pef_p2,
           CASE WHEN tot_p2 = 0 THEN 0 ELSE 100 * cr_p2 / tot_p2 END  AS pcr_p2,
           CASE WHEN tot_p2 = 0 THEN 0 ELSE 100 * de_p2 / tot_p2 END  AS pde_p2,
           CASE WHEN tot_p2 = 0 THEN 0 ELSE 100 * gc_p2 / tot_p2 END  AS pgc_p2
      FROM agg a
)
SELECT p.store_no                                                  AS NRO,
       p.store_name                                                AS TIENDA,
       p.tot_p1 AS TOTAL_P1,
       p.ef_p1  AS EFECTIVO_P1, ROUND(p.pef_p1, 2) AS PART_EF_P1,
       p.cr_p1  AS CREDITO_P1,  ROUND(p.pcr_p1, 2) AS PART_CR_P1,
       p.de_p1  AS DEBITO_P1,   ROUND(p.pde_p1, 2) AS PART_DE_P1,
       p.gc_p1  AS GIFTCARD_P1, ROUND(p.pgc_p1, 2) AS PART_GC_P1,
       p.tot_p2 AS TOTAL_P2,
       p.ef_p2  AS EFECTIVO_P2, ROUND(p.pef_p2, 2) AS PART_EF_P2,
       p.cr_p2  AS CREDITO_P2,  ROUND(p.pcr_p2, 2) AS PART_CR_P2,
       p.de_p2  AS DEBITO_P2,   ROUND(p.pde_p2, 2) AS PART_DE_P2,
       p.gc_p2  AS GIFTCARD_P2, ROUND(p.pgc_p2, 2) AS PART_GC_P2,
       CASE WHEN p.pef_p1 = 0 THEN CASE WHEN p.pef_p2 = 0 THEN 0 ELSE 100 END
            ELSE ROUND(p.pef_p2 / p.pef_p1 * 100 - 100, 2) END     AS COMP_EF,
       CASE WHEN p.pcr_p1 = 0 THEN CASE WHEN p.pcr_p2 = 0 THEN 0 ELSE 100 END
            ELSE ROUND(p.pcr_p2 / p.pcr_p1 * 100 - 100, 2) END     AS COMP_CR,
       CASE WHEN p.pde_p1 = 0 THEN CASE WHEN p.pde_p2 = 0 THEN 0 ELSE 100 END
            ELSE ROUND(p.pde_p2 / p.pde_p1 * 100 - 100, 2) END     AS COMP_DE,
       CASE WHEN p.pgc_p1 = 0 THEN CASE WHEN p.pgc_p2 = 0 THEN 0 ELSE 100 END
            ELSE ROUND(p.pgc_p2 / p.pgc_p1 * 100 - 100, 2) END     AS COMP_GC
  FROM part p
 ORDER BY p.store_no
