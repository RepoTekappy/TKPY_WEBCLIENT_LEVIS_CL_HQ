-- Ventas Vendedor x Dia Acumulado
-- Origen: vyv_rptVentasXVendedorDiaAcumulado.rpt -> VYV_REPORT_GENERIC.SP_VENTAS_VENDEDOR_DIA
-- Igual que el .rpt: mismas lineas que Ventas Vendedor x Dia (una por tienda, dia y colaborador) pero agrupadas
-- por colaborador, con Fecha, Factura, Boleta, Notas Cred., Ticket promedio (monto y unidad), Unidades, Neto,
-- IVA y Total, y el total de cada colaborador.
-- Tienda como en el .rpt de VyV: solo el nombre de la tienda (@Tienda = STORE_NAME); se ordena por numero de tienda.
SELECT v.tienda                                                    AS TIENDA,
       v.fecha                                                     AS FECHA,
       v.vendedor                                                  AS VENDEDOR,
       MAX(v.nombre_vendedor)                                      AS NOMBRE_VENDEDOR,
       SUM(CASE WHEN v.pos_flag1 = '39 BOLETA ELECT'    THEN 1 ELSE 0 END) AS BOLETAS,
       SUM(CASE WHEN v.pos_flag1 = '33 FACTURA ELECT'   THEN 1 ELSE 0 END) AS FACTURAS,
       SUM(CASE WHEN v.pos_flag1 = '61 NOTA CRED ELECT' THEN 1 ELSE 0 END) AS NOTAS_CREDITO,
       SUM(CASE WHEN v.pos_flag1 = '61 NOTA CRED ELECT'
                THEN 0 - v.return_qty - v.excluidos
                ELSE v.sold_qty - v.return_qty - v.excluidos END)  AS UNIDADES,
       ROUND(AVG(v.sold_qty - v.return_qty - v.excluidos), 2)      AS UNIDAD_PROMEDIO,
       ROUND(AVG(v.total), 2)                                      AS MONTO_PROMEDIO,
       SUM(v.total) - ROUND(SUM(v.total - v.total / :FACTOR_IVA))  AS NETO,
       ROUND(SUM(v.total - v.total / :FACTOR_IVA))                 AS IVA,
       SUM(v.total)                                                AS TOTAL
  FROM (SELECT d.store_no,
               TO_CHAR(d.store_name)                               AS tienda,
               TRUNC(d.created_datetime)                           AS fecha,
               d.employee1_login_name                              AS vendedor,
               d.employee1_full_name                               AS nombre_vendedor,
               d.pos_flag1,
               NVL(d.sold_qty, 0)                                  AS sold_qty,
               NVL(d.return_qty, 0)                                AS return_qty,
               NVL(d.transaction_total_amt, 0) + NVL(d.rounding_offset, 0) AS total,
               NVL((SELECT SUM(CASE WHEN di.item_type = 1 THEN di.qty ELSE di.qty * -1 END)
                                     FROM rps.document_item di
                                    WHERE di.doc_sid = d.sid
                                      AND di.alu IN (:PRODUCTOS_EXCLUIDOS)), 0) AS excluidos
          FROM rps.document d
         WHERE d.status = 4
           AND d.pos_flag1 IN ('61 NOTA CRED ELECT', '39 BOLETA ELECT', '33 FACTURA ELECT')
           AND d.sbs_no = :SBS
           AND d.store_no IN (:TIENDAS)
           AND d.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
           AND d.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
       ) v
 GROUP BY v.store_no, v.tienda, v.fecha, v.vendedor
 ORDER BY v.store_no, v.vendedor, v.fecha
