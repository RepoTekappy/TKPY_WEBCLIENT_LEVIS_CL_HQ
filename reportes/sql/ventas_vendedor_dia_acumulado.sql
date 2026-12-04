-- Ventas Vendedor x Dia Acumulado
-- Origen: vyv_rptVentasXVendedorDiaAcumulado.rpt -> VYV_REPORT_GENERIC.SP_VENTAS_VENDEDOR_DIA
-- Misma base que "Ventas Vendedor x Dia" (el .rpt calculaba el acumulado); aqui el acumulado
-- (venta y unidades) se calcula en la query, por vendedor, dia a dia dentro del rango.
SELECT x.TIENDA, x.VENDEDOR, x.NOMBRE_VENDEDOR, x.FECHA,
       x.BOLETAS, x.FACTURAS, x.NOTAS_CREDITO, x.UNIDADES, x.TOTAL,
       SUM(x.UNIDADES) OVER (PARTITION BY x.TIENDA, x.VENDEDOR ORDER BY x.FECHA) AS UNIDADES_ACUM,
       SUM(x.TOTAL)    OVER (PARTITION BY x.TIENDA, x.VENDEDOR ORDER BY x.FECHA) AS TOTAL_ACUM
  FROM (SELECT v.store_no,
               v.tienda                                            AS TIENDA,
               v.fecha                                             AS FECHA,
               v.vendedor                                          AS VENDEDOR,
               MAX(v.nombre_vendedor)                              AS NOMBRE_VENDEDOR,
               SUM(CASE WHEN v.pos_flag1 = '39 BOLETA ELECT'    THEN 1 ELSE 0 END) AS BOLETAS,
               SUM(CASE WHEN v.pos_flag1 = '33 FACTURA ELECT'   THEN 1 ELSE 0 END) AS FACTURAS,
               SUM(CASE WHEN v.pos_flag1 = '61 NOTA CRED ELECT' THEN 1 ELSE 0 END) AS NOTAS_CREDITO,
               SUM(CASE WHEN v.pos_flag1 = '61 NOTA CRED ELECT'
                        THEN 0 - v.return_qty - v.excluidos
                        ELSE v.sold_qty - v.return_qty - v.excluidos END) AS UNIDADES,
               SUM(v.total)                                        AS TOTAL
          FROM (SELECT d.store_no,
                       d.store_no || ' - ' || d.store_name         AS tienda,
                       TRUNC(d.created_datetime)                   AS fecha,
                       d.employee1_login_name                      AS vendedor,
                       d.employee1_full_name                       AS nombre_vendedor,
                       d.pos_flag1,
                       NVL(d.sold_qty, 0)                          AS sold_qty,
                       NVL(d.return_qty, 0)                        AS return_qty,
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
       ) x
 ORDER BY x.store_no, x.VENDEDOR, x.FECHA
