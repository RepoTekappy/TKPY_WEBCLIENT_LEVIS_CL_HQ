-- Self Checkout (documentos emitidos por autoatencion)
-- Origen: vyv_rptSelfCheckout.rpt -> VYV_REPORT_GENERIC.SP_REPORTE_SELFCHECKOUT
SELECT i1.store_no || ' - ' || i1.store_name                       AS TIENDA,
       i1.pos_flag1                                                AS TIPO_DOC,
       i1.tracking_no                                              AS NUMERO_DOC,
       i1.created_datetime                                         AS FECHA_HORA,
       c1.info1                                                    AS RUT_CLIENTE,
       TRIM(c1.first_name || ' ' || c1.last_name)                  AS CLIENTE,
       i1.employee1_login_name                                     AS LOGIN_VENDEDOR,
       i1.employee1_full_name                                      AS VENDEDOR,
       (SELECT e.empl_no1 FROM rps.employee e WHERE e.sid = i1.employee1_sid AND ROWNUM = 1) AS RUT_EMPLEADO,
       -- CASE con condiciones (no "CASE i1.pos_flag1 WHEN ..."): POS_FLAG1 es NVARCHAR2 y el CASE simple
       -- contra textos VARCHAR2 da ORA-12704 (no coincide el juego de caracteres).
       CASE
         WHEN i1.pos_flag1 IN ('33 FACTURA ELECT', '39 BOLETA ELECT') THEN NVL(i1.sold_qty, 0) - NVL(i1.return_qty, 0)
         WHEN i1.pos_flag1 = '61 NOTA CRED ELECT'                     THEN 0 - NVL(i1.return_qty, 0)
         ELSE 0
       END                                                         AS UNIDADES,
       (NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0))
         - ROUND((NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0))
                 - (NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0)) / :FACTOR_IVA) AS NETO,
       ROUND((NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0))
             - (NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0)) / :FACTOR_IVA)     AS IVA,
       NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0) AS TOTAL,
       i1.notes_order                                              AS NOTAS_PEDIDO,
       i1.notes_general                                            AS NOTAS
  FROM rps.document i1
  LEFT JOIN rps.customer c1 ON c1.sid = i1.bt_cuid AND c1.sbs_sid = i1.subsidiary_sid
 WHERE i1.status = 4
   AND i1.doc_no > 0
   AND i1.store_no > 0
   AND i1.origin_application = 'AUTOATENCION'
   AND i1.sbs_no = :SBS
   AND i1.store_no IN (:TIENDAS)
   AND i1.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
   AND i1.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
 ORDER BY i1.store_no, i1.tracking_no
