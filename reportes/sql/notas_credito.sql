-- Notas de Credito
-- Origen: vyv_rptNotasCreditoV2.rpt -> VYV_REPORT_GENERIC.SP_REPORTE_NOTA_CREDITO
SELECT i1.store_no || ' - ' || i1.store_name                       AS TIENDA,
       i1.created_datetime                                         AS FECHA_HORA,
       i1.tracking_no                                              AS NUMERO_DOC,
       c1.info1                                                    AS RUT_CLIENTE,
       TRIM(c1.first_name || ' ' || c1.last_name)                  AS CLIENTE,
       i2.store_no || ' - ' || i2.store_name                       AS TIENDA_ORIGEN,
       i2.pos_flag1                                                AS TIPO_DOC_ORIGEN,
       i2.tracking_no                                              AS NUMERO_DOC_ORIGEN,
       ROUND((i1.given_amt * -1) / ((i1.tax_area_perc / 100) + 1)) AS NETO,
       (i1.given_amt * -1)
         - ROUND((i1.given_amt * -1) / ((i1.tax_area_perc / 100) + 1)) AS IVA,
       (i1.given_amt * -1)                                         AS TOTAL,
       i2.notes_order                                              AS NOTAS_PEDIDO,
       i2.notes_general                                            AS NOTAS
  FROM rps.document i1
  JOIN rps.document i2      ON i2.sid = i1.ref_sale_sid
  LEFT JOIN rps.customer c1 ON c1.sid = i1.bt_cuid AND c1.sbs_sid = i1.subsidiary_sid
 WHERE i1.pos_flag1 = '61 NOTA CRED ELECT'
   AND i1.status = 4
   AND i1.sbs_no = :SBS
   AND i1.store_no IN (:TIENDAS)
   AND i1.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
   AND i1.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
 ORDER BY i1.store_no, i2.store_no, i1.tracking_no, i2.tracking_no
