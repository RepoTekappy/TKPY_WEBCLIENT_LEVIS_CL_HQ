-- Ventas Giftcard (reporte nuevo, no existia en VyV)
-- Igual a la Sabana (sabana.sql) pero solo con los documentos de giftcard, segun POS_FLAG1:
-- ventas ('00 GIFTCARD') y retractos ('01 GIFTCARD RETRACTO').
-- Estas ventas no tienen folio, unidades, NETO ni IVA, por lo que esas columnas no van; solo el TOTAL.
-- Los retractos van siempre con el TOTAL en negativo (-ABS), venga como venga el signo en el documento.
-- RUT_EMPLEADO: mismo criterio de la Sabana (empleado generico por login, el resto por SID, luego la tabla
-- opcional EMPLOYEE_SABANA y, en ultimo caso, el login).
SELECT i1.store_no                                                 AS NUM_TIENDA,
       i1.store_name                                               AS NOMBRE_TIENDA,
       i1.pos_flag1                                                AS TIPO_DOC,
       i1.created_datetime                                         AS FECHA_HORA,
       c1.info1                                                    AS RUT_CLIENTE,
       c1.first_name                                               AS NOMBRE_CLIENTE,
       c1.last_name                                                AS APELLIDO_CLIENTE,
       i1.employee1_login_name                                     AS USERNAME,
       i1.employee1_full_name                                      AS EMPLEADO,
       NVL(CASE WHEN TO_CHAR(i1.employee1_sid) = :EMPLEADO_GENERICO_SID
                THEN (SELECT TO_CHAR(e.empl_no1) FROM rps.employee e
                       WHERE e.user_name = i1.employee1_login_name AND ROWNUM = 1)
                ELSE (SELECT TO_CHAR(e.empl_no1) FROM rps.employee e
                       WHERE e.sid = i1.employee1_sid AND ROWNUM = 1)
           END,
           NVL({{TABLA_EMPLOYEE_SABANA: (SELECT TO_CHAR(es.empl_no1) FROM #TABLA_EMPLOYEE_SABANA# es
                                          WHERE es.user_name = i1.employee1_login_name AND ROWNUM = 1)}}{{!TABLA_EMPLOYEE_SABANA: NULL}},
               TO_CHAR(i1.employee1_login_name)))                  AS RUT_EMPLEADO,
       CASE WHEN TRIM(i1.pos_flag1) = '01 GIFTCARD RETRACTO'
            THEN -ABS(NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0))
            ELSE NVL(i1.transaction_total_amt, 0) + NVL(i1.rounding_offset, 0)
       END                                                         AS TOTAL
  FROM rps.document i1
  LEFT JOIN rps.customer c1 ON c1.sid = i1.bt_cuid AND c1.sbs_sid = i1.subsidiary_sid
 WHERE i1.status = 4
   AND i1.doc_no > 0
   AND i1.store_no > 0
   AND TRIM(i1.pos_flag1) IN ('00 GIFTCARD', '01 GIFTCARD RETRACTO')
   AND i1.sbs_no = :SBS
   AND i1.store_no IN (:TIENDAS)
   AND i1.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
   AND i1.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
 ORDER BY i1.store_no, i1.created_datetime
