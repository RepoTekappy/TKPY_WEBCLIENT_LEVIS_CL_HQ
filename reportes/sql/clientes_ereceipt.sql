-- Clientes E-Receipt
-- Origen: vyv_rptRepClienteEreceiptV2.rpt -> VYV_REPORT_GENERIC.SP_REPORTE_CLI_ERECEIPT
-- Clientes creados en tienda (no API ni OMS) el mismo dia de un documento con e-mail (e-receipt).
-- Igual que el .rpt: TIENDA, NOMBRE TIENDA, FECHA, RUT, CLIENTE (nombre + apellido), EMAIL y FEC. NACIMIENTO.
SELECT DISTINCT
       t2.store_no                                                 AS NUM_TIENDA,
       t2.store_name                                               AS NOMBRE_TIENDA,
       c1.created_datetime                                         AS FECHA_CREACION,
       c1.info1                                                    AS RUT_CLIENTE,
       c1.first_name || ' ' || c1.last_name                        AS CLIENTE,
       i1.bt_email                                                 AS EMAIL,
       c1.udf1_date                                                AS FECHA_NACIMIENTO
  FROM rps.document i1
  JOIN rps.store t2    ON t2.sid = i1.store_sid AND t2.sbs_sid = i1.subsidiary_sid
  JOIN rps.customer c1 ON c1.sid = i1.bt_cuid AND c1.sbs_sid = i1.subsidiary_sid AND c1.store_sid = t2.sid
 WHERE c1.origin_application NOT IN ('API', 'OMS')
   AND TRUNC(c1.created_datetime) = TRUNC(i1.created_datetime)
   AND i1.bt_email IS NOT NULL
   AND i1.sbs_no = :SBS
   AND t2.store_no IN (:TIENDAS)
   AND i1.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
   AND i1.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
 ORDER BY NUM_TIENDA, FECHA_CREACION, RUT_CLIENTE
