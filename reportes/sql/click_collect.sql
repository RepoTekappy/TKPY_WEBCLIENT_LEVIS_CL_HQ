-- Click & Collect
-- Origen: vyv_rptClickCollect.rpt -> VYV_REPORT_GENERIC.SP_REPORTE_CC
-- Documentos OMS emitidos por las tiendas de e-commerce (constante TIENDAS_CC, antes fijo 16,46)
-- y retirados en la tienda indicada en UDF2_STRING. El filtro de tiendas aplica a la tienda de retiro.
SELECT t2.store_no || ' - ' || t2.store_name                       AS TIENDA_RETIRO,
       i1.created_datetime                                         AS FECHA_HORA,
       i1.pos_flag1                                                AS TIPO_DOC,
       i1.tracking_no                                              AS NUMERO_DOC,
       c1.info1                                                    AS RUT_CLIENTE,
       TRIM(c1.first_name || ' ' || c1.last_name)                  AS CLIENTE,
       i1.udf1_string                                              AS TIPO_VENTA,
       ROUND(i1.taken_amt / ((i1.tax_area_perc / 100) + 1))        AS NETO,
       i1.taken_amt - ROUND(i1.taken_amt / ((i1.tax_area_perc / 100) + 1)) AS IVA,
       i1.taken_amt                                                AS TOTAL,
       i1.notes_order                                              AS NOTAS_PEDIDO,
       i1.notes_general                                            AS NOTAS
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
 ORDER BY i1.store_no, i1.tracking_no
