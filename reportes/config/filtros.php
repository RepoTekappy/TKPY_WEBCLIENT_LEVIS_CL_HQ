<?php
/**
 * Catalogo de filtros (equivalente a REP_FILTRO / REP_TIPO_FILTRO del antiguo sistema VyV).
 *
 * tipo:
 *   select       -> lista de un valor           (bind :NOMBRE)
 *   multiselect  -> lista de varios valores     (bind :NOMBRE expandido a :NOMBRE_0, :NOMBRE_1 ...)
 *   rango_fecha  -> fecha desde / hasta         (binds :NOMBRE_DESDE y :NOMBRE_HASTA, texto 'YYYY-MM-DD')
 *   texto        -> caja de texto               (bind :NOMBRE)
 *
 * valida  : numero | texto   (para select / multiselect / texto)
 * sql     : consulta que entrega las opciones (columnas ID, TEXTO y opcional SID).
 *           Puede usar binds de otros filtros indicados en 'depende'.
 * opciones: lista fija de opciones (en lugar de sql).
 * defecto_sesion: subsidiarysid | storesid -> el front preselecciona la opcion cuyo SID
 *                 coincide con la sesion de Prism.
 */
return array(

    'SBS' => array(
        'titulo'   => 'Subsidiaria',
        'tipo'     => 'select',
        'valida'   => 'numero',
        'requerido'=> true,
        'defecto_sesion' => 'subsidiarysid',
        'sql'      => "SELECT TO_CHAR(s.sbs_no) AS ID,
                              s.sbs_no || ' - ' || s.sbs_name AS TEXTO,
                              TO_CHAR(s.sid) AS SID
                         FROM rps.subsidiary s
                        ORDER BY s.sbs_no",
    ),

    'TIENDAS' => array(
        'titulo'   => 'Tiendas',
        'tipo'     => 'multiselect',
        'valida'   => 'numero',
        // Sin seleccionar = todas las tiendas ACTIVAS de la subsidiaria (lo resuelve api/reportes.php).
        // En instalaciones de TIENDA el servidor la fija en la tienda de la sesion.
        'requerido'=> false,
        'ayuda'    => 'Sin seleccionar = todas las tiendas activas',
        'depende'  => array('SBS'),
        'defecto_sesion' => 'storesid',
        // Solo tiendas activas (RPS.STORE.ACTIVE = 1, mismo criterio que usaba VYV_REPORT_GENERIC).
        'sql'      => "SELECT TO_CHAR(t.store_no) AS ID,
                              t.store_no || ' - ' || t.store_name AS TEXTO,
                              TO_CHAR(t.sid) AS SID
                         FROM rps.store t
                         JOIN rps.subsidiary s ON s.sid = t.sbs_sid
                        WHERE s.sbs_no = :SBS
                          AND t.active = 1
                        ORDER BY t.store_no",
    ),

    'FECHA' => array(
        'titulo'   => 'Rango Fecha',
        'tipo'     => 'rango_fecha',
        'requerido'=> true,
    ),

    'PERIODO1' => array(
        'titulo'   => 'Periodo 1',
        'tipo'     => 'rango_fecha',
        'requerido'=> true,
    ),

    'PERIODO2' => array(
        'titulo'   => 'Periodo 2',
        'tipo'     => 'rango_fecha',
        'requerido'=> true,
    ),

    'WKS' => array(
        'titulo'   => 'Caja (Workstation)',
        'tipo'     => 'multiselect',
        'valida'   => 'numero',
        'requerido'=> false,
        'depende'  => array('SBS', 'TIENDAS'),
        // Cajas con movimiento en los ultimos 90 dias en las tiendas elegidas.
        'sql'      => "SELECT TO_CHAR(d.workstation_no) AS ID,
                              'Caja ' || d.workstation_no AS TEXTO
                         FROM rps.document d
                        WHERE d.sbs_no = :SBS
                          AND d.store_no IN (:TIENDAS)
                          AND d.created_datetime >= TRUNC(SYSDATE) - 90
                          AND d.workstation_no IS NOT NULL
                        GROUP BY d.workstation_no
                        ORDER BY d.workstation_no",
    ),

    'TIPO_DOC' => array(
        'titulo'   => 'Tipo Documento',
        'tipo'     => 'multiselect',
        'valida'   => 'texto',
        'requerido'=> false,
        // Antes se obtenia con SELECT DISTINCT POS_FLAG1 FROM RPS.DOCUMENT (recorria toda la tabla).
        'opciones' => array(
            array('ID' => '33 FACTURA ELECT',  'TEXTO' => '33 Factura electronica'),
            array('ID' => '39 BOLETA ELECT',   'TEXTO' => '39 Boleta electronica'),
            array('ID' => '61 NOTA CRED ELECT','TEXTO' => '61 Nota de credito electronica'),
        ),
    ),

    'RUT_EXCLUIDO' => array(
        'titulo'   => 'RUT cliente excluido',
        'tipo'     => 'texto',
        'valida'   => 'texto',
        'requerido'=> false,
        'placeholder' => 'Ninguno (ej: 11111111-1)',
        'vacio'    => 'Ninguno',   // texto en PDF / Excel / pantalla cuando se deja vacio
    ),

    'RUT' => array(
        'titulo'   => 'RUT funcionario',
        'tipo'     => 'texto',
        'valida'   => 'texto',
        'requerido'=> false,
        'placeholder' => 'Vacio = todos',
    ),
);
