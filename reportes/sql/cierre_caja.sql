-- Cierre Caja (detalle de pagos con datos de tarjeta)
-- Origen: vyv_rptCierreCajaDinamicoConNumTarj.rpt -> VYV_REPORT_GENERIC.SP_GENERAL_CIERRE_CAJA
-- Igual que VyV:
--   * una linea por documento y medio de pago (los pagos iguales del documento se suman, ej: efectivo y vuelto)
--   * medio de pago con los nombres del .rpt (@Nombre Pago): Efectivo, Tarjeta de Credito, Tarjeta de Debito,
--     GiftCard, Central Credit, Cheque; el resto con el nombre del pago en Prism
--   * detalle de tarjeta (@det_tarjeta) y Neto / IVA por pago = monto / (1 + % impuesto del documento)
-- En notas de credito el pago siempre resta.
-- Tienda como en el SP de VyV: solo el nombre de la tienda en RPS.STORE (T2.STORE_NAME); se ordena por numero de tienda.
-- Detalle de tarjeta de credito con la marca como el SP: (Crédito) MasterCard-8646-3-Aut:763445.
SELECT x.TIENDA, x.FECHA, x.FECHA_HORA, x.TIPO_DOC, x.FOLIO, x.RUT_CLIENTE, x.CLIENTE,
       x.MEDIO_PAGO, x.DET_TARJETA,
       x.MONTO / (1 + x.TASA / 100)                                AS NETO,
       x.MONTO - x.MONTO / (1 + x.TASA / 100)                      AS IVA,
       x.MONTO, x.DOC_SID
  FROM (SELECT v.store_no, v.TIENDA, v.FECHA, v.FECHA_HORA, v.TIPO_DOC, v.FOLIO, v.RUT_CLIENTE, v.CLIENTE,
               v.MEDIO_PAGO, v.DET_TARJETA, v.TASA, v.DOC_SID,
               SUM(v.monto)                                        AS MONTO,
               MIN(v.tender_pos)                                   AS tender_pos
          FROM (SELECT d.store_no,
                       NVL(TO_CHAR(s.store_name), TO_CHAR(d.store_name)) AS TIENDA,
                       TRUNC(d.created_datetime)                   AS FECHA,
                       d.created_datetime                          AS FECHA_HORA,
                       d.pos_flag1                                 AS TIPO_DOC,
                       NVL(d.tracking_no, TO_CHAR(d.doc_no))       AS FOLIO,
                       TO_CHAR(c.info1)                            AS RUT_CLIENTE,
                       TRIM(TO_CHAR(c.first_name) || ' ' || TO_CHAR(c.last_name)) AS CLIENTE,
                       TO_CHAR(d.sid)                              AS DOC_SID,
                       NVL(d.tax_area_perc, 19)                    AS TASA,
                       CASE
                         WHEN t.sid IS NULL       THEN 'Sin pago'
                         WHEN t.tender_type = 11  THEN 'Tarjeta de Débito'
                         WHEN t.tender_type = 2   THEN 'Tarjeta de Crédito'
                         WHEN t.tender_type = 0   THEN 'Efectivo'
                         WHEN t.tender_type = 1   THEN 'Cheque'
                         WHEN t.tender_type = 15  THEN 'GiftCard'
                         WHEN t.tender_type = 17  THEN 'Central Credit'
                         ELSE TO_CHAR(t.tender_name)
                       END                                         AS MEDIO_PAGO,
                       CASE
                         WHEN t.tender_type = 2 THEN
                           (SELECT '(Crédito) ' || TO_CHAR(NVL(tcc.card_type_name, tcc.eftdata7)) || '-' || TO_CHAR(tcc.eftdata2) || '-' || TO_CHAR(tcc.eftdata3)
                                   || '-Aut:' || TO_CHAR(tcc.auth_code)
                              FROM rps.tender_credit_card tcc
                             WHERE tcc.tender_sid = t.sid AND ROWNUM = 1)
                         WHEN t.tender_type = 11 THEN
                           (SELECT '(Débito) -' || TO_CHAR(tdc.eftdata2) || '-00-Aut:' || TO_CHAR(tdc.auth_code)
                              FROM rps.tender_debit_card tdc
                             WHERE tdc.tender_sid = t.sid AND ROWNUM = 1)
                       END                                         AS DET_TARJETA,
                       CASE WHEN d.pos_flag1 = '61 NOTA CRED ELECT' THEN -ABS(NVL(t.amount, 0))
                            ELSE NVL(t.amount, 0) END              AS monto,
                       NVL(t.tender_pos, 0)                        AS tender_pos
                  FROM rps.document d
                  LEFT JOIN rps.tender t   ON t.doc_sid = d.sid
                  LEFT JOIN rps.customer c ON c.sid = d.bt_cuid AND c.sbs_sid = d.subsidiary_sid
                  LEFT JOIN rps.store s    ON s.store_no = d.store_no AND s.sbs_sid = d.subsidiary_sid
                 WHERE d.status = 4
                   AND d.doc_no > 0
                   AND d.sbs_no = :SBS
                   AND d.store_no IN (:TIENDAS)
                   AND d.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
                   AND d.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
               ) v
         GROUP BY v.store_no, v.TIENDA, v.FECHA, v.FECHA_HORA, v.TIPO_DOC, v.FOLIO, v.RUT_CLIENTE, v.CLIENTE,
                  v.MEDIO_PAGO, v.DET_TARJETA, v.TASA, v.DOC_SID
       ) x
 ORDER BY x.store_no, x.FECHA_HORA, x.FOLIO, x.tender_pos
