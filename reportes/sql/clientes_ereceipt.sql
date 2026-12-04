-- Clientes E-Receipt (clientes creados en tienda el mismo dia de una compra con e-mail)
-- Origen: vyv_rptRepClienteEreceiptV2.rpt -> VYV_REPORT_GENERIC.SP_REPORTE_CLI_ERECEIPT
SELECT DISTINCT
       t2.store_no || ' - ' || t2.store_name                       AS TIENDA,
       c1.created_datetime                                         AS FECHA_CREACION,
       c1.info1                                                    AS RUT_CLIENTE,
       c1.first_name                                               AS NOMBRE,
       c1.last_name                                                AS APELLIDO,
       i1.bt_email                                                 AS EMAIL,
       c1.udf1_date                                                AS FECHA_NACIMIENTO,
       t2.store_no                                                 AS STORE_NO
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
 ORDER BY STORE_NO, FECHA_CREACION, RUT_CLIENTE
