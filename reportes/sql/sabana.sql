-- Sabana (detalle de documentos con vendedor)
-- Origen: vyv_rptSabana.rpt -> VYV_REPORT_GENERIC.SP_REPORTE_SABANA
-- Mismas columnas y en el mismo orden que el .rpt: Num. Tienda, Nombre Tienda, Tipo Documento, Folio, Fecha,
-- RUT Cliente, Nombre Cliente, Apellido Cliente, UserName, Empleado, RUT Empleado, Unidades, IVA, NETO, TOTAL.
-- RUT_EMPLEADO: si el documento lo hizo el empleado generico (constante EMPLEADO_GENERICO_SID)
-- se busca el empleado por login; si no, por SID; si no se encuentra se usa la tabla opcional
-- EMPLOYEE_SABANA y, en ultimo caso, el login.
-- Diferencia con VyV: no incluye las ventas de giftcard (00 GIFTCARD) ni sus retractos
-- (01 GIFTCARD RETRACTO), que van en ventas_giftcard.sql.
SELECT i1.store_no                                                 AS NUM_TIENDA,
       i1.store_name                                               AS NOMBRE_TIENDA,
       i1.pos_flag1                                                AS TIPO_DOC,
       i1.tracking_no                                              AS FOLIO,
       i1.created_datetime                                         AS FECHA_HORA,
       c1.info1                                                    AS RUT_CLIENTE,
       c1.first_name                                               AS NOMBRE_CLIENTE,
       c1.last_name                                                AS APELLIDO_CLIENTE,
       i1.employee1_login_name                                     AS USERNAME,
       i1.employee1_full_name                                      AS EMPLEADO,
       NVL(CASE WHEN TO_CHAR(i1.employee1_sid) = :EMPLEADO_GENERICO_SID
                THEN (SELECT TO_CHAR(e.empl_no1) FROM rps.employee e
                       WHERE e.user_name = i1.employee1_login_name AND ROWNUM = 1)
                ELSE (SELECT TO_CHAR(e.empl_no1) FROM rps.employee e
                       WHERE e.sid = i1.employee1_sid AND ROWNUM = 1)
           END,
           NVL({{TABLA_EMPLOYEE_SABANA: (SELECT TO_CHAR(es.empl_no1) FROM #TABLA_EMPLOYEE_SABANA# es
                                          WHERE es.user_name = i1.employee1_login_name AND ROWNUM = 1)}}{{!TABLA_EMPLOYEE_SABANA: NULL}},
               TO_CHAR(i1.employee1_login_name)))                  AS RUT_EMPLEADO,
       -- CASE con condiciones (no "CASE i1.pos_flag1 WHEN ..."): POS_FLAG1 es NVARCHAR2 y el CASE simple
       -- contra textos VARCHAR2 da ORA-12704 (no coincide el juego de caracteres).
       CASE
         WHEN i1.pos_flag1 IN ('33 FACTURA ELECT', '39 BOLETA ELECT') THEN NVL(i1.sold_qty, 0) - NVL(i1.return_qty, 0)
         WHEN i1.pos_flag1 = '61 NOTA CRED ELECT'                     THEN 0 - NVL(i1.return_qty, 0)
         ELSE 0
       END                                                         AS UNIDADES,
       ROUND((NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0))
             - (NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0)) / :FACTOR_IVA)     AS IVA,
       (NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0))
         - ROUND((NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0))
                 - (NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0)) / :FACTOR_IVA) AS NETO,
       NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0) AS TOTAL
  FROM rps.document i1
  LEFT JOIN rps.customer c1 ON c1.sid = i1.bt_cuid AND c1.sbs_sid = i1.subsidiary_sid
 WHERE i1.status = 4
   AND i1.doc_no > 0
   AND i1.store_no > 0
   -- NVL: los documentos sin tipo (POS_FLAG1 nulo) se mantienen
   AND NVL(TRIM(i1.pos_flag1), '-') NOT IN ('00 GIFTCARD', '01 GIFTCARD RETRACTO')
   AND i1.sbs_no = :SBS
   AND i1.store_no IN (:TIENDAS)
   AND i1.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
   AND i1.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
 ORDER BY i1.store_no, i1.tracking_no
