-- Arqueo Caja
-- Origen: vyv_rpt_ArqueoCajaCLSC.rpt -> VYV_REPORT_GENERIC.SP_VENTAS_PAGOS
-- Detalle de pagos por caja, con los textos del .rpt:
--   MEDIO_PAGO   (@Nombre Pago):   Efectivo, Tarjeta Credito, Tarjeta de Debito, Cheque; el resto con el nombre del pago
--   DETALLE_PAGO (@Detalle Pagos): "Tarjeta de Debito Nro: 1234" (ultimos 4), "Tarjeta Visa Nro: 1234", "Efectivo"
-- Sin pagos registrados el documento sale como Efectivo en 0 (igual que VyV). Las notas de credito restan.
SELECT d.store_no || ' - ' || d.store_name                         AS TIENDA,
       'Caja ' || d.workstation_no                                 AS CAJA,
       d.created_datetime                                          AS FECHA_HORA,
       d.pos_flag1                                                 AS TIPO_DOC,
       NVL(d.tracking_no, TO_CHAR(d.doc_no))                       AS FOLIO,
       TO_CHAR(d.employee1_full_name)                              AS VENDEDOR,
       TO_CHAR(d.sid)                                              AS DOC_SID,
       CASE
         WHEN t.sid IS NULL OR t.tender_type = 0 THEN 'Efectivo'
         WHEN t.tender_type = 11 THEN 'Tarjeta de Débito'
         WHEN t.tender_type = 2  THEN 'Tarjeta Crédito'
         WHEN t.tender_type = 1  THEN 'Cheque'
         ELSE TO_CHAR(t.tender_name)
       END                                                         AS MEDIO_PAGO,
       CASE
         WHEN t.sid IS NULL OR t.tender_type = 0 THEN 'Efectivo'
         WHEN t.tender_type = 11 THEN 'Tarjeta de Débito Nro: ' || SUBSTR(TO_CHAR(td.card_no), -4)
         WHEN t.tender_type = 2  THEN 'Tarjeta ' || TO_CHAR(t.tender_name) || ' Nro: ' || TO_CHAR(tc.card_no)
         WHEN t.tender_type = 1  THEN 'Cheque'
         ELSE TO_CHAR(t.tender_name)
       END                                                         AS DETALLE_PAGO,
       CASE WHEN d.pos_flag1 = '61 NOTA CRED ELECT' THEN -ABS(NVL(t.amount, 0))
            ELSE NVL(t.amount, 0) END                              AS MONTO
  FROM rps.document d
  LEFT JOIN rps.tender t              ON t.doc_sid = d.sid
  LEFT JOIN rps.tender_credit_card tc ON tc.tender_sid = t.sid
  LEFT JOIN rps.tender_debit_card td  ON td.tender_sid = t.sid
 WHERE d.status = 4
   AND d.sbs_no = :SBS
   AND d.store_no IN (:TIENDAS)
   AND d.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
   AND d.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
   {{WKS: AND d.workstation_no IN (:WKS)}}
   {{TIPO_DOC: AND d.pos_flag1 IN (:TIPO_DOC)}}
 ORDER BY d.store_no, d.workstation_no, d.created_datetime, FOLIO, t.tender_pos
