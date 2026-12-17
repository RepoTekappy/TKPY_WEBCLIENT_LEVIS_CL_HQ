-- Click & Collect
-- Origen: vyv_rptClickCollect.rpt -> VYV_REPORT_GENERIC.SP_REPORTE_CC
-- Pedidos OMS emitidos en las tiendas Click & Collect (constante TIENDAS_CC, antes fijo 16 y 46), agrupados por
-- la tienda de retiro (UDF2_STRING, que el SP llama STORE_NO_EMISION). Igual que el .rpt: Fecha, Folio,
-- Nombre Cliente, RUT Cliente, Pedido (NOTES_ORDER), Neto, IVA y Total, y la cantidad de pedidos.
--   TOTAL = TAKEN_AMT; NETO = ROUND(TOTAL / (1 + TAX_AREA_PERC / 100)); IVA = TOTAL - NETO.
SELECT t2.store_no || ' - ' || t2.store_name                       AS TIENDA_RETIRO,
       i1.created_datetime                                         AS FECHA_HORA,
       i1.tracking_no                                              AS NUMERO_DOC,
       TRIM(c1.first_name || ' ' || c1.last_name)                  AS CLIENTE,
       c1.info1                                                    AS RUT_CLIENTE,
       i1.notes_order                                              AS PEDIDO,
       ROUND(i1.taken_amt / ((i1.tax_area_perc / 100) + 1))        AS NETO,
       i1.taken_amt - ROUND(i1.taken_amt / ((i1.tax_area_perc / 100) + 1)) AS IVA,
       i1.taken_amt                                                AS TOTAL,
       TO_CHAR(i1.sid)                                             AS DOC_SID
  FROM rps.document i1
  JOIN rps.store t2         ON TO_CHAR(t2.store_no) = i1.udf2_string AND t2.sbs_sid = i1.subsidiary_sid
  LEFT JOIN rps.customer c1 ON c1.sid = i1.bt_cuid AND c1.sbs_sid = i1.subsidiary_sid
 WHERE i1.origin_application = 'OMS'
   AND i1.store_no IN (:TIENDAS_CC)
   AND i1.status = 4
   AND i1.doc_no > 0
   AND i1.udf1_string <> 'RETIRO_TIENDA_PREP_CD'
   AND i1.sbs_no = :SBS
   AND t2.store_no IN (:TIENDAS)
   AND i1.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
   AND i1.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
 ORDER BY t2.store_no, i1.tracking_no
