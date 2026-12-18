-- Ventas x Vendedor
-- Origen: vyv_rpt_Venta_Vendedor_Generico.rpt -> VYV_REPORT_GENERIC.SP_SALES_GENERIC_REPORT
-- El procedimiento original leia tablas RPro9 (CMS.INVOICE_V). Se reescribe sobre las tablas
-- de Prism (RPS.DOCUMENT) con los mismos criterios de SP_VENTAS_VENDEDOR_DIA, totalizado por
-- vendedor para el rango y con el % de participacion en la venta de la tienda.
-- Tienda como en el .rpt de VyV: codigo-nombre (ej. J009-LEVIS PLAZA OESTE), tiendas ordenadas por codigo.
SELECT x.TIENDA, x.VENDEDOR, x.NOMBRE_VENDEDOR, x.BOLETAS, x.FACTURAS, x.NOTAS_CREDITO,
       x.UNIDADES, x.UNIDAD_PROMEDIO, x.MONTO_PROMEDIO, x.NETO, x.IVA, x.TOTAL,
       CASE WHEN SUM(x.TOTAL) OVER (PARTITION BY x.TIENDA) = 0 THEN 0
            ELSE ROUND(100 * x.TOTAL / SUM(x.TOTAL) OVER (PARTITION BY x.TIENDA), 2)
       END                                                         AS PARTICIPACION
  FROM (SELECT v.store_no,
               v.codigo_tienda,
               v.tienda                                            AS TIENDA,
               v.vendedor                                          AS VENDEDOR,
               MAX(v.nombre_vendedor)                              AS NOMBRE_VENDEDOR,
               SUM(CASE WHEN v.pos_flag1 = '39 BOLETA ELECT'    THEN 1 ELSE 0 END) AS BOLETAS,
               SUM(CASE WHEN v.pos_flag1 = '33 FACTURA ELECT'   THEN 1 ELSE 0 END) AS FACTURAS,
               SUM(CASE WHEN v.pos_flag1 = '61 NOTA CRED ELECT' THEN 1 ELSE 0 END) AS NOTAS_CREDITO,
               SUM(CASE WHEN v.pos_flag1 = '61 NOTA CRED ELECT'
                        THEN 0 - v.return_qty - v.excluidos
                        ELSE v.sold_qty - v.return_qty - v.excluidos END) AS UNIDADES,
               ROUND(AVG(v.sold_qty - v.return_qty - v.excluidos), 2) AS UNIDAD_PROMEDIO,
               ROUND(AVG(v.total), 2)                              AS MONTO_PROMEDIO,
               SUM(v.total) - ROUND(SUM(v.total - v.total / :FACTOR_IVA)) AS NETO,
               ROUND(SUM(v.total - v.total / :FACTOR_IVA))         AS IVA,
               SUM(v.total)                                        AS TOTAL
          FROM (SELECT d.store_no,
                       NVL(TO_CHAR(d.store_code), TO_CHAR(d.store_no))  AS codigo_tienda,
                       NVL(TO_CHAR(d.store_code), TO_CHAR(d.store_no)) || '-' || TO_CHAR(d.store_name) AS tienda,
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
         GROUP BY v.store_no, v.codigo_tienda, v.tienda, v.vendedor
       ) x
 ORDER BY x.codigo_tienda, x.store_no, x.TOTAL DESC
