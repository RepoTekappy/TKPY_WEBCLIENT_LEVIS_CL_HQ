-- Cierre Contabilidad (tambien lo usa Cierre Contabilidad con Tipo Doc.)
-- Origen: vyv_rptCierreContabilidad.rpt / vyv_rptCierreConTipoDoc.rpt -> VYV_REPORT_GENERIC.SP_GENERAL_CIERRE_CAJA
-- Igual que el .rpt: una linea por documento y medio de pago (el SP agrupa por documento + tipo y nombre de pago)
-- con Fecha, N° Boleta, Cliente, M. Pago, Monto Pagado, Tienda, Monto Neto, IVA, Bruto y N° Pedido.
--   @Neto = @Monto / (1 + TAX_PERC / 100), con TAX_PERC = NVL(tax_area_perc, 19); @IVA = @Monto - @Neto.
--   @Cliente = nombre + ' ' + apellido.  N° Pedido (SO_NO) = COMMENT1 solo en la tienda 45, como el SP.
-- Medio de pago con los nombres del .rpt (@Nombre Pago): tarjetas de credito como "Tarjeta de Credito" salvo
-- los pagos particulares (CSHOP, RAPPY, CANJE, DCOEMP, TRANSF, JSCO, PYAON). Las notas de credito restan.
SELECT v.TIENDA, v.FECHA, v.TIPO_DOC, v.FOLIO, v.CLIENTE, v.MEDIO_PAGO, v.DOC_SID, v.PEDIDO,
       SUM(v.monto)                                                AS MONTO_PAGADO,
       SUM(v.monto / (1 + v.tasa / 100))                           AS NETO,
       SUM(v.monto - v.monto / (1 + v.tasa / 100))                 AS IVA,
       SUM(v.monto)                                                AS MONTO
  FROM (SELECT d.store_no,
               d.store_name                                        AS TIENDA,
               d.created_datetime                                  AS FECHA,
               NVL(d.pos_flag1, 'Sin tipo')                        AS TIPO_DOC,
               d.tracking_no                                       AS FOLIO,
               TRIM(c.first_name || ' ' || c.last_name)            AS CLIENTE,
               TO_CHAR(d.sid)                                      AS DOC_SID,
               CASE WHEN d.store_no = 45 THEN TO_CHAR(d.comment1) END AS PEDIDO,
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
          LEFT JOIN rps.tender t   ON t.doc_sid = d.sid
          LEFT JOIN rps.customer c ON c.sid = d.bt_cuid AND c.sbs_sid = d.subsidiary_sid
         WHERE d.status = 4
           AND d.doc_no > 0
           AND d.sbs_no = :SBS
           AND d.store_no IN (:TIENDAS)
           AND d.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
           AND d.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
       ) v
 GROUP BY v.store_no, v.TIENDA, v.FECHA, v.TIPO_DOC, v.FOLIO, v.CLIENTE, v.MEDIO_PAGO, v.DOC_SID, v.PEDIDO
 ORDER BY v.store_no, v.FECHA, v.FOLIO, v.MEDIO_PAGO
