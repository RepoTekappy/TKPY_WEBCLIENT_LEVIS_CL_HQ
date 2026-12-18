-- Ventas x Producto
-- Origen: vyv_rptVentasProducto.rpt -> VYV_REPORT_GENERIC.SP_VENTAS_PRODUCTO
-- El procedimiento original leia tablas RPro9 (CMS.INVOICE / CMS.INVC_ITEM). Se reescribe sobre
-- las tablas de Prism (RPS.DOCUMENT / RPS.DOCUMENT_ITEM). Igual que el .rpt: una linea por producto (ALU)
-- con Descripcion, Color y Talla, ordenado por ALU. En Levi's la descripcion del producto esta en
-- DESCRIPTION2. Unidades y monto netos de devoluciones. Filtros opcionales de caja y RUT de cliente excluido.
-- Tienda como en el .rpt de VyV: solo el nombre de la tienda (@Tienda = STORE_NAME); se ordena por numero de tienda.
SELECT TO_CHAR(d.store_name)                                       AS TIENDA,
       TO_CHAR(di.alu)                                             AS ALU,
       MAX(TO_CHAR(i.description2))                                AS DESCRIPCION,
       MAX(TO_CHAR(i.attribute))                                   AS COLOR,
       MAX(TO_CHAR(i.item_size))                                   AS TALLA,
       SUM(CASE WHEN di.item_type = 1 THEN di.qty ELSE di.qty * -1 END)            AS UNIDADES,
       SUM(CASE WHEN di.item_type = 1 THEN 1 ELSE -1 END * di.qty * NVL(di.price, 0)) AS MONTO
  FROM rps.document d
  JOIN rps.document_item di     ON di.doc_sid = d.sid
  LEFT JOIN rps.invn_sbs_item i ON i.sid = di.invn_sbs_item_sid
 WHERE d.status = 4
   AND d.doc_no > 0
   AND d.sbs_no = :SBS
   AND d.store_no IN (:TIENDAS)
   AND d.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
   AND d.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
   {{WKS: AND d.workstation_no IN (:WKS)}}
   {{RUT_EXCLUIDO: AND NOT EXISTS (SELECT 1
                                     FROM rps.customer c
                                    WHERE c.sid = d.bt_cuid
                                      AND UPPER(c.info1) = UPPER(:RUT_EXCLUIDO))}}
 GROUP BY d.store_no, d.store_name, TO_CHAR(di.alu)
 ORDER BY d.store_no, TO_CHAR(di.alu)
