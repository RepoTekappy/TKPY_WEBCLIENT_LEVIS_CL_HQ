-- Libro de Ventas
-- Origen: vyv_rptLibro_Ventas.rpt -> VYV_REPORT_GENERIC.SP_VENTAS_RPRO9_GENERIC_REPORT
-- Un registro por documento, ordenado por tipo de documento y folio. Igual que el .rpt:
--   IVA   = ROUND(total / 1.19 * 0.19)   (@Tax)
--   Neto  = total - IVA                  (@Neto)
--   Cliente = apellido + nombre          (@Cliente)
--   No se incluyen los tipos de documento que empiezan con "0" (ingresos / egresos de tienda).
-- Las notas de credito van con signo negativo.
-- Tienda como en VyV: codigo de tienda del documento + "-" + nombre de RPS.STORE (ej. "J009-LEVIS PLAZA OESTE"),
-- y las tiendas ordenadas por ese codigo. Si el documento no tiene codigo se usa el numero de tienda.
SELECT v.tienda                                   AS TIENDA,
       v.tipo_doc                                 AS TIPO_DOC,
       v.fecha_hora                               AS FECHA_HORA,
       v.folio                                    AS FOLIO,
       v.rut_cliente                              AS RUT_CLIENTE,
       v.cliente                                  AS CLIENTE,
       v.total - ROUND(v.total / :FACTOR_IVA * (:FACTOR_IVA - 1)) AS NETO,
       ROUND(v.total / :FACTOR_IVA * (:FACTOR_IVA - 1))           AS IVA,
       v.total                                    AS TOTAL,
       v.doc_sid                                  AS DOC_SID
  FROM (SELECT NVL(TO_CHAR(d.store_code), TO_CHAR(d.store_no)) || '-'
                 || NVL(TO_CHAR(s.store_name), TO_CHAR(d.store_name))    AS tienda,
               NVL(TO_CHAR(d.store_code), TO_CHAR(d.store_no))       AS codigo_tienda,
               d.store_no,
               d.pos_flag1                                         AS tipo_doc,
               d.created_datetime                                  AS fecha_hora,
               NVL(d.tracking_no, TO_CHAR(d.doc_no))               AS folio,
               TO_CHAR(d.sid)                                      AS doc_sid,
               TO_CHAR(c.info1)                                    AS rut_cliente,
               TRIM(TO_CHAR(c.last_name) || ' ' || TO_CHAR(c.first_name)) AS cliente,
               CASE WHEN d.pos_flag1 = '61 NOTA CRED ELECT'
                    THEN -ABS(NVL((SELECT SUM(t.amount) FROM rps.tender t WHERE t.doc_sid = d.sid), 0))
                    ELSE NVL((SELECT SUM(t.amount) FROM rps.tender t WHERE t.doc_sid = d.sid), 0) END AS total
          FROM rps.document d
          LEFT JOIN rps.customer c ON c.sid = d.bt_cuid AND c.sbs_sid = d.subsidiary_sid
          LEFT JOIN rps.store s    ON s.store_no = d.store_no AND s.sbs_sid = d.subsidiary_sid
         WHERE d.status = 4
           AND d.doc_no > 0
           AND (d.pos_flag1 IS NULL OR SUBSTR(d.pos_flag1, 1, 1) <> '0')
           AND d.sbs_no = :SBS
           AND d.store_no IN (:TIENDAS)
           AND d.created_datetime >= TO_DATE(:FECHA_DESDE, 'YYYY-MM-DD')
           AND d.created_datetime <  TO_DATE(:FECHA_HASTA, 'YYYY-MM-DD') + 1
           {{TIPO_DOC: AND d.pos_flag1 IN (:TIPO_DOC)}}
       ) v
 ORDER BY v.codigo_tienda, v.store_no, v.tipo_doc,
          CASE WHEN REGEXP_LIKE(v.folio, '^[0-9]+$') THEN TO_NUMBER(v.folio) END, v.folio
