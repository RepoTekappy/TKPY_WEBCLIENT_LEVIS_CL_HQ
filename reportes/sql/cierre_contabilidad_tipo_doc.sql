-- Cierre Contabilidad con Tipo Documento
-- Origen: vyv_rptCierreConTipoDoc.rpt -> VYV_REPORT_GENERIC.SP_GENERAL_CIERRE_CAJA
-- Total por tienda, dia, tipo de documento y medio de pago, con Neto e IVA. Mismos nombres de medio de pago
-- que Cierre Contabilidad (@Nombre Pago del .rpt). Las notas de credito restan.
SELECT v.TIENDA, v.FECHA, v.TIPO_DOC, v.MEDIO_PAGO,
       COUNT(DISTINCT v.doc_sid)                                   AS DOCUMENTOS,
       SUM(v.monto / (1 + v.tasa / 100))                           AS NETO,
       SUM(v.monto - v.monto / (1 + v.tasa / 100))                 AS IVA,
       SUM(v.monto)                                                AS MONTO
  FROM (SELECT d.store_no,
               d.store_no || ' - ' || d.store_name                 AS TIENDA,
               TRUNC(d.created_datetime)                           AS FECHA,
               NVL(d.pos_flag1, 'Sin tipo')                        AS TIPO_DOC,
               d.sid                                               AS doc_sid,
               NVL(d.tax_area_perc, 19)                            AS tasa,
               CASE
                 WHEN t.sid IS NULL       THEN 'Sin pago'
                 WHEN t.tender_type = 11  THEN 'Tarjeta de Débito'
                 WHEN t.tender_type = 2   THEN
                   CASE UPPER(TRIM(TO_CHAR(t.tender_name)))
                     WHEN 'CSHOP'  THEN 'CornerShop'
                     WHEN 'RAPPY'  THEN 'Rappi'
                     WHEN 'CANJE'  THEN 'Canje'
                     WHEN 'DCOEMP' THEN 'Descuento empleado'
                     WHEN 'TRANSF' THEN 'Transferencia'
                     WHEN 'JSCO'   THEN 'Justo Scotiabank'
                     WHEN 'PYAON'  THEN 'PedidosYa Online'
                     ELSE 'Tarjeta de Crédito'
                   END
                 WHEN t.tender_type = 0   THEN 'Efectivo'
                 WHEN t.tender_type = 1   THEN 'Cheque'
                 WHEN t.tender_type = 15  THEN 'GiftCard'
                 WHEN t.tender_type = 17  THEN 'Central Credit'
                 ELSE TO_CHAR(t.tender_name)
               END                                                 AS MEDIO_PAGO,
               CASE WHEN d.pos_flag1 = '61 NOTA CRED ELECT' THEN -ABS(NVL(t.amount, 0))
                    ELSE NVL(t.amount, 0) END                      AS monto
          FROM rps.document d
          LEFT JOIN rps.tender t ON t.doc_sid = d.sid
         WHERE d.status = 4
           AND d.doc_no > 0
           AND d.sbs_no = :SBS
           AND d.store_no IN (:TIENDAS)
           AND d.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
           AND d.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
       ) v
 GROUP BY v.store_no, v.TIENDA, v.FECHA, v.TIPO_DOC, v.MEDIO_PAGO
 ORDER BY v.store_no, v.FECHA, v.TIPO_DOC, v.MEDIO_PAGO
