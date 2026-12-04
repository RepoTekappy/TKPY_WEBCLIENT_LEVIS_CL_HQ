<?php
/**
 * Catalogo de reportes (reemplaza REP_CABECERA / REP_DETALLE / REP_DETALLE_FILTRO / REP_CONSULTA
 * del antiguo sistema VyV y el diseno de los .rpt de Crystal Reports).
 *
 * Por reporte:
 *   titulo       nombre en el menu y en el encabezado del PDF / Excel
 *   grupo        seccion del menu
 *   orden        orden en el menu (mismo ORDEN de REP_CABECERA)
 *   activo       true / false
 *   tienda       true -> se muestra en instalaciones de TIENDA; false -> solo en HQ (en HQ se ven todos)
 *   sql          archivo dentro de reportes/sql
 *   filtros      claves de config/filtros.php, en el orden en que se muestran
 *   formato      formato sugerido al abrir el reporte: pantalla | pdf | excel
 *   orientacion  PDF: P (vertical) | L (horizontal)
 *   requiere     flags de 'tablas_opcionales' que deben existir para listar el reporte
 *   agrupar      quiebres (con subtotal) -> array('campo' => 'X', 'titulo' => 'Y', 'tipo' => 'fecha')
 *                'campos' => array('A','B') arma la etiqueta "A - B"
 *   columnas     array('campo','titulo','tipo','ancho','total')
 *                tipo: texto | entero | moneda | decimal | porcentaje | fecha | fechahora | hora
 *                ancho: peso relativo del ancho de la columna (PDF y Excel)
 *                total: true -> suma en subtotales y total general
 *   resumen      cuadro final agrupado (o lista de cuadros): array('titulo','por','titulo_por','columnas' => array(...))
 *                columna: 'CAMPO' (suma) o array('campo','titulo','tipo','calculo' => suma|contar|min|max)
 */
return array(

    'cierre_contabilidad' => array(
        'titulo' => 'Cierre Contabilidad', 'grupo' => 'Rep. Base', 'orden' => 1, 'activo' => true, 'tienda' => false,
        'sql' => 'cierre_contabilidad.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'P',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda'),
            array('campo' => 'FECHA',  'titulo' => 'Fecha', 'tipo' => 'fecha'),
        ),
        'columnas' => array(
            array('campo' => 'MEDIO_PAGO', 'titulo' => 'Medio de pago', 'tipo' => 'texto',  'ancho' => 40),
            array('campo' => 'DOCUMENTOS', 'titulo' => 'N° Docs',       'tipo' => 'entero', 'ancho' => 12, 'total' => true),
            array('campo' => 'NETO',       'titulo' => 'Neto',          'tipo' => 'moneda', 'ancho' => 18, 'total' => true),
            array('campo' => 'IVA',        'titulo' => 'IVA',           'tipo' => 'moneda', 'ancho' => 16, 'total' => true),
            array('campo' => 'MONTO',      'titulo' => 'Total',         'tipo' => 'moneda', 'ancho' => 18, 'total' => true),
        ),
        'resumen' => array('titulo' => 'Resumen por medio de pago', 'por' => 'MEDIO_PAGO',
            'columnas' => array('DOCUMENTOS', 'NETO', 'IVA', 'MONTO')),
    ),

    'cierre_contabilidad_tipo_doc' => array(
        'titulo' => 'Cierre Contabilidad con Tipo Doc.', 'grupo' => 'Rep. Base', 'orden' => 2, 'activo' => true, 'tienda' => false,
        'sql' => 'cierre_contabilidad_tipo_doc.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'P',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda'),
            array('campo' => 'FECHA',  'titulo' => 'Fecha', 'tipo' => 'fecha'),
        ),
        'columnas' => array(
            array('campo' => 'TIPO_DOC',   'titulo' => 'Tipo documento', 'tipo' => 'texto',  'ancho' => 24),
            array('campo' => 'MEDIO_PAGO', 'titulo' => 'Medio de pago',  'tipo' => 'texto',  'ancho' => 26),
            array('campo' => 'DOCUMENTOS', 'titulo' => 'N° Docs',        'tipo' => 'entero', 'ancho' => 10, 'total' => true),
            array('campo' => 'NETO',       'titulo' => 'Neto',           'tipo' => 'moneda', 'ancho' => 15, 'total' => true),
            array('campo' => 'IVA',        'titulo' => 'IVA',            'tipo' => 'moneda', 'ancho' => 13, 'total' => true),
            array('campo' => 'MONTO',      'titulo' => 'Total',          'tipo' => 'moneda', 'ancho' => 15, 'total' => true),
        ),
        'resumen' => array(
            array('titulo' => 'Resumen por tipo de documento', 'por' => 'TIPO_DOC', 'columnas' => array('DOCUMENTOS', 'NETO', 'IVA', 'MONTO')),
            array('titulo' => 'Resumen por medio de pago', 'por' => 'MEDIO_PAGO', 'columnas' => array('DOCUMENTOS', 'NETO', 'IVA', 'MONTO')),
        ),
    ),

    'cierre_caja' => array(
        'titulo' => 'Cierre Caja', 'grupo' => 'Rep. Base', 'orden' => 3, 'activo' => true, 'tienda' => true,
        'sql' => 'cierre_caja.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda'),
            array('campo' => 'FECHA',  'titulo' => 'Fecha', 'tipo' => 'fecha'),
        ),
        'columnas' => array(
            array('campo' => 'FECHA_HORA',  'titulo' => 'Hora',          'tipo' => 'hora',   'ancho' => 7),
            array('campo' => 'TIPO_DOC',    'titulo' => 'Documento',     'tipo' => 'texto',  'ancho' => 14),
            array('campo' => 'FOLIO',       'titulo' => 'Folio',         'tipo' => 'texto',  'ancho' => 9),
            array('campo' => 'CLIENTE',     'titulo' => 'Cliente',       'tipo' => 'texto',  'ancho' => 17),
            array('campo' => 'RUT_CLIENTE', 'titulo' => 'RUT',           'tipo' => 'texto',  'ancho' => 10),
            array('campo' => 'MEDIO_PAGO',  'titulo' => 'Medio de pago', 'tipo' => 'texto',  'ancho' => 15),
            array('campo' => 'DET_TARJETA', 'titulo' => 'Detalle tarjeta','tipo' => 'texto', 'ancho' => 24),
            array('campo' => 'NETO',        'titulo' => 'Neto',          'tipo' => 'moneda', 'ancho' => 10, 'total' => true),
            array('campo' => 'IVA',         'titulo' => 'IVA',           'tipo' => 'moneda', 'ancho' => 9,  'total' => true),
            array('campo' => 'MONTO',       'titulo' => 'Venta total',   'tipo' => 'moneda', 'ancho' => 11, 'total' => true),
        ),
        'resumen' => array('titulo' => 'Resumen', 'por' => 'MEDIO_PAGO', 'texto_total' => 'Total',
            'columnas' => array(
                array('campo' => 'DOC_SID', 'titulo' => 'Cantidad de documentos', 'calculo' => 'contar', 'ancho' => 18),
                array('campo' => 'MONTO', 'ancho' => 18),
            )),
    ),

    'libro_ventas' => array(
        'titulo' => 'Libro Ventas', 'grupo' => 'Rep. Base', 'orden' => 4, 'activo' => true, 'tienda' => true,
        'sql' => 'libro_ventas.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA', 'TIPO_DOC'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA',   'titulo' => 'Tienda'),
            array('campo' => 'TIPO_DOC', 'titulo' => 'Tipo documento'),
        ),
        'columnas' => array(
            array('campo' => 'FOLIO',       'titulo' => 'N° documento',      'tipo' => 'texto',     'ancho' => 11),
            array('campo' => 'FECHA_HORA',  'titulo' => 'Fecha documento',   'tipo' => 'fechahora', 'ancho' => 14),
            array('campo' => 'RUT_CLIENTE', 'titulo' => 'RUT cliente',       'tipo' => 'texto',     'ancho' => 11),
            array('campo' => 'CLIENTE',     'titulo' => 'Nombre o razon social', 'tipo' => 'texto', 'ancho' => 28),
            array('campo' => 'NETO',        'titulo' => 'Neto',              'tipo' => 'moneda',    'ancho' => 12, 'total' => true),
            array('campo' => 'IVA',         'titulo' => 'IVA',               'tipo' => 'moneda',    'ancho' => 11, 'total' => true),
            array('campo' => 'TOTAL',       'titulo' => 'Total',             'tipo' => 'moneda',    'ancho' => 12, 'total' => true),
        ),
        'resumen' => array('titulo' => 'Cuadro de resumen', 'por' => 'TIPO_DOC', 'titulo_por' => 'Tipo documento',
            'columnas' => array(
                array('campo' => 'FOLIO',   'titulo' => 'Folio desde', 'calculo' => 'min', 'tipo' => 'texto', 'ancho' => 14),
                array('campo' => 'FOLIO',   'titulo' => 'Folio hasta', 'calculo' => 'max', 'tipo' => 'texto', 'ancho' => 14),
                array('campo' => 'DOC_SID', 'titulo' => 'Cant. docto', 'calculo' => 'contar', 'ancho' => 12),
                'NETO', 'IVA', 'TOTAL',
            )),
    ),

    'ventas_producto' => array(
        'titulo' => 'Ventas X Producto', 'grupo' => 'Rep. Base', 'orden' => 6, 'activo' => true, 'tienda' => true,
        'sql' => 'ventas_producto.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA', 'WKS', 'RUT_EXCLUIDO'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda'),
        ),
        'columnas' => array(
            array('campo' => 'ALU',          'titulo' => 'ALU',           'tipo' => 'texto',  'ancho' => 15),
            array('campo' => 'DESCRIPCION',  'titulo' => 'Descripcion',   'tipo' => 'texto',  'ancho' => 40),
            array('campo' => 'COLOR',        'titulo' => 'Color',         'tipo' => 'texto',  'ancho' => 9),
            array('campo' => 'TALLA',        'titulo' => 'Talla',         'tipo' => 'texto',  'ancho' => 8),
            array('campo' => 'UNIDADES',     'titulo' => 'Cantidad',      'tipo' => 'entero', 'ancho' => 9,  'total' => true),
            array('campo' => 'MONTO',        'titulo' => 'Monto',         'tipo' => 'moneda', 'ancho' => 13, 'total' => true),
        ),
    ),

    'ventas_medio_pago' => array(
        'titulo' => 'Ventas X Medio De Pago', 'grupo' => 'Rep. Base', 'orden' => 7, 'activo' => true, 'tienda' => true,
        'sql' => 'ventas_medio_pago.sql',
        'filtros' => array('SBS', 'TIENDAS', 'PERIODO1', 'PERIODO2'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda'),
        ),
        'columnas' => array(
            array('campo' => 'MEDIO_PAGO',  'titulo' => 'Medio de pago',     'tipo' => 'texto',      'ancho' => 26),
            array('campo' => 'MONTO_P1',    'titulo' => 'Total periodo 1',   'tipo' => 'moneda',     'ancho' => 16, 'total' => true),
            array('campo' => 'PART_P1',     'titulo' => '% periodo 1',       'tipo' => 'porcentaje', 'ancho' => 11),
            array('campo' => 'MONTO_P2',    'titulo' => 'Total periodo 2',   'tipo' => 'moneda',     'ancho' => 16, 'total' => true),
            array('campo' => 'PART_P2',     'titulo' => '% periodo 2',       'tipo' => 'porcentaje', 'ancho' => 11),
            array('campo' => 'COMPARACION', 'titulo' => 'Comparacion P1 vs P2 %', 'tipo' => 'porcentaje', 'ancho' => 16),
        ),
        'resumen' => array('titulo' => 'Resumen por medio de pago', 'por' => 'MEDIO_PAGO',
            'columnas' => array('MONTO_P1', 'MONTO_P2')),
    ),

    'ventas_vendedor_dia' => array(
        'titulo' => 'Ventas Vendedor X Dia', 'grupo' => 'Rep. Base', 'orden' => 16, 'activo' => true, 'tienda' => true,
        'sql' => 'ventas_vendedor_dia.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda'),
            array('campo' => 'FECHA',  'titulo' => 'Fecha', 'tipo' => 'fecha'),
        ),
        'columnas' => array(
            array('campo' => 'VENDEDOR',        'titulo' => 'Vendedor',     'tipo' => 'texto',   'ancho' => 12),
            array('campo' => 'NOMBRE_VENDEDOR', 'titulo' => 'Nombre',       'tipo' => 'texto',   'ancho' => 22),
            array('campo' => 'BOLETAS',         'titulo' => 'Boletas',      'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'FACTURAS',        'titulo' => 'Facturas',     'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'NOTAS_CREDITO',   'titulo' => 'N. Credito',   'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'UNIDADES',        'titulo' => 'Unidades',     'tipo' => 'entero',  'ancho' => 8,  'total' => true),
            array('campo' => 'UNIDAD_PROMEDIO', 'titulo' => 'UPT',          'tipo' => 'decimal', 'ancho' => 6),
            array('campo' => 'MONTO_PROMEDIO',  'titulo' => 'Ticket prom.', 'tipo' => 'moneda',  'ancho' => 10),
            array('campo' => 'NETO',            'titulo' => 'Neto',         'tipo' => 'moneda',  'ancho' => 11, 'total' => true),
            array('campo' => 'IVA',             'titulo' => 'IVA',          'tipo' => 'moneda',  'ancho' => 10, 'total' => true),
            array('campo' => 'TOTAL',           'titulo' => 'Total',        'tipo' => 'moneda',  'ancho' => 11, 'total' => true),
        ),
    ),

    'ventas_vendedor' => array(
        'titulo' => 'Ventas X Vendedor', 'grupo' => 'Rep. Base', 'orden' => 18, 'activo' => true, 'tienda' => true,
        'sql' => 'ventas_vendedor.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda'),
        ),
        'columnas' => array(
            array('campo' => 'VENDEDOR',        'titulo' => 'Vendedor',     'tipo' => 'texto',      'ancho' => 12),
            array('campo' => 'NOMBRE_VENDEDOR', 'titulo' => 'Nombre',       'tipo' => 'texto',      'ancho' => 22),
            array('campo' => 'BOLETAS',         'titulo' => 'Boletas',      'tipo' => 'entero',     'ancho' => 7,  'total' => true),
            array('campo' => 'FACTURAS',        'titulo' => 'Facturas',     'tipo' => 'entero',     'ancho' => 7,  'total' => true),
            array('campo' => 'NOTAS_CREDITO',   'titulo' => 'N. Credito',   'tipo' => 'entero',     'ancho' => 7,  'total' => true),
            array('campo' => 'UNIDADES',        'titulo' => 'Unidades',     'tipo' => 'entero',     'ancho' => 8,  'total' => true),
            array('campo' => 'UNIDAD_PROMEDIO', 'titulo' => 'UPT',          'tipo' => 'decimal',    'ancho' => 6),
            array('campo' => 'MONTO_PROMEDIO',  'titulo' => 'Ticket prom.', 'tipo' => 'moneda',     'ancho' => 10),
            array('campo' => 'NETO',            'titulo' => 'Neto',         'tipo' => 'moneda',     'ancho' => 11, 'total' => true),
            array('campo' => 'IVA',             'titulo' => 'IVA',          'tipo' => 'moneda',     'ancho' => 10, 'total' => true),
            array('campo' => 'TOTAL',           'titulo' => 'Total',        'tipo' => 'moneda',     'ancho' => 11, 'total' => true),
            array('campo' => 'PARTICIPACION',   'titulo' => '% Part.',      'tipo' => 'porcentaje', 'ancho' => 7),
        ),
    ),

    'arqueo_caja' => array(
        'titulo' => 'Arqueo Caja', 'grupo' => 'Rep. Base', 'orden' => 19, 'activo' => true, 'tienda' => true,
        'sql' => 'arqueo_caja.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA', 'WKS', 'TIPO_DOC'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda'),
            array('campo' => 'CAJA',   'titulo' => 'Caja'),
        ),
        'columnas' => array(
            array('campo' => 'FECHA_HORA',   'titulo' => 'Fecha',         'tipo' => 'fechahora', 'ancho' => 13),
            array('campo' => 'TIPO_DOC',     'titulo' => 'Tipo doc.',     'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'FOLIO',        'titulo' => 'Folio',         'tipo' => 'texto',     'ancho' => 9),
            array('campo' => 'VENDEDOR',     'titulo' => 'Vendedor',      'tipo' => 'texto',     'ancho' => 18),
            array('campo' => 'MEDIO_PAGO',   'titulo' => 'Medio de pago', 'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'DETALLE_PAGO', 'titulo' => 'Detalle pago',  'tipo' => 'texto',     'ancho' => 22),
            array('campo' => 'MONTO',        'titulo' => 'Monto',         'tipo' => 'moneda',    'ancho' => 11, 'total' => true),
        ),
        'resumen' => array(
            array('titulo' => 'Documentos', 'por' => 'TIPO_DOC', 'titulo_por' => 'Tipo documento',
                'columnas' => array('MONTO', array('campo' => 'DOC_SID', 'titulo' => 'Cantidad', 'calculo' => 'contar', 'ancho' => 12))),
            array('titulo' => 'Pagos', 'por' => 'MEDIO_PAGO',
                'columnas' => array('MONTO', array('campo' => 'DOC_SID', 'titulo' => 'Cantidad', 'calculo' => 'contar', 'ancho' => 12))),
        ),
    ),

    'ventas_vendedor_dia_acumulado' => array(
        'titulo' => 'Ventas Vendedor X Dia Acumulado', 'grupo' => 'Rep. Base', 'orden' => 21, 'activo' => true, 'tienda' => false,
        'sql' => 'ventas_vendedor_dia_acumulado.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA',   'titulo' => 'Tienda'),
            array('campo' => 'VENDEDOR', 'titulo' => 'Vendedor', 'campos' => array('VENDEDOR', 'NOMBRE_VENDEDOR')),
        ),
        'columnas' => array(
            array('campo' => 'FECHA',         'titulo' => 'Fecha',          'tipo' => 'fecha',  'ancho' => 11),
            array('campo' => 'BOLETAS',       'titulo' => 'Boletas',        'tipo' => 'entero', 'ancho' => 8,  'total' => true),
            array('campo' => 'FACTURAS',      'titulo' => 'Facturas',       'tipo' => 'entero', 'ancho' => 8,  'total' => true),
            array('campo' => 'NOTAS_CREDITO', 'titulo' => 'N. Credito',     'tipo' => 'entero', 'ancho' => 8,  'total' => true),
            array('campo' => 'UNIDADES',      'titulo' => 'Unidades dia',   'tipo' => 'entero', 'ancho' => 10, 'total' => true),
            array('campo' => 'TOTAL',         'titulo' => 'Venta dia',      'tipo' => 'moneda', 'ancho' => 14, 'total' => true),
            array('campo' => 'UNIDADES_ACUM', 'titulo' => 'Unidades acum.', 'tipo' => 'entero', 'ancho' => 11),
            array('campo' => 'TOTAL_ACUM',    'titulo' => 'Venta acum.',    'tipo' => 'moneda', 'ancho' => 14),
        ),
    ),

    'ventas_vendedor_dia_acumulado_resumen' => array(
        'titulo' => 'Ventas Vendedor X Dia Acumulado Resumen', 'grupo' => 'Rep. Base', 'orden' => 22, 'activo' => true, 'tienda' => true,
        'sql' => 'ventas_vendedor_dia_acumulado_resumen.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda'),
        ),
        'columnas' => array(
            array('campo' => 'VENDEDOR',        'titulo' => 'Colaborador',  'tipo' => 'texto',   'ancho' => 12),
            array('campo' => 'NOMBRE_VENDEDOR', 'titulo' => 'Nombre',       'tipo' => 'texto',   'ancho' => 22),
            array('campo' => 'FACTURAS',        'titulo' => 'Facturas',     'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'BOLETAS',         'titulo' => 'Boletas',      'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'NOTAS_CREDITO',   'titulo' => 'N. Credito',   'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'MONTO_PROMEDIO',  'titulo' => 'Ticket prom.', 'tipo' => 'moneda',  'ancho' => 10),
            array('campo' => 'UNIDAD_PROMEDIO', 'titulo' => 'UPT',          'tipo' => 'decimal', 'ancho' => 6),
            array('campo' => 'UNIDADES',        'titulo' => 'Unidades',     'tipo' => 'entero',  'ancho' => 8,  'total' => true),
            array('campo' => 'NETO',            'titulo' => 'Neto',         'tipo' => 'moneda',  'ancho' => 11, 'total' => true),
            array('campo' => 'IVA',             'titulo' => 'IVA',          'tipo' => 'moneda',  'ancho' => 10, 'total' => true),
            array('campo' => 'TOTAL',           'titulo' => 'Total',        'tipo' => 'moneda',  'ancho' => 11, 'total' => true),
        ),
    ),

    'notas_credito' => array(
        'titulo' => 'Notas De Credito', 'grupo' => 'Rep. Base', 'orden' => 23, 'activo' => true, 'tienda' => true,
        'sql' => 'notas_credito.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda emision'),
        ),
        'columnas' => array(
            array('campo' => 'FECHA_HORA',        'titulo' => 'Fecha',        'tipo' => 'fechahora', 'ancho' => 13),
            array('campo' => 'NUMERO_DOC',        'titulo' => 'N° NC',        'tipo' => 'texto',     'ancho' => 9),
            array('campo' => 'RUT_CLIENTE',       'titulo' => 'RUT cliente',  'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'CLIENTE',           'titulo' => 'Cliente',      'tipo' => 'texto',     'ancho' => 17),
            array('campo' => 'TIENDA_ORIGEN',     'titulo' => 'Tienda origen','tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'TIPO_DOC_ORIGEN',   'titulo' => 'Doc. origen',  'tipo' => 'texto',     'ancho' => 13),
            array('campo' => 'NUMERO_DOC_ORIGEN', 'titulo' => 'N° origen',    'tipo' => 'texto',     'ancho' => 9),
            array('campo' => 'NETO',              'titulo' => 'Neto',         'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
            array('campo' => 'IVA',               'titulo' => 'IVA',          'tipo' => 'moneda',    'ancho' => 9,  'total' => true),
            array('campo' => 'TOTAL',             'titulo' => 'Total',        'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
            array('campo' => 'NOTAS',             'titulo' => 'Notas',        'tipo' => 'texto',     'ancho' => 16),
        ),
    ),

    'click_collect' => array(
        'titulo' => 'Click & Collect', 'grupo' => 'Rep. Base', 'orden' => 24, 'activo' => true, 'tienda' => false,
        'sql' => 'click_collect.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA_RETIRO', 'titulo' => 'Tienda retiro'),
        ),
        'columnas' => array(
            array('campo' => 'FECHA_HORA',  'titulo' => 'Fecha',       'tipo' => 'fechahora', 'ancho' => 13),
            array('campo' => 'TIPO_DOC',    'titulo' => 'Tipo doc.',   'tipo' => 'texto',     'ancho' => 15),
            array('campo' => 'NUMERO_DOC',  'titulo' => 'N° doc.',     'tipo' => 'texto',     'ancho' => 9),
            array('campo' => 'RUT_CLIENTE', 'titulo' => 'RUT cliente', 'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'CLIENTE',     'titulo' => 'Cliente',     'tipo' => 'texto',     'ancho' => 19),
            array('campo' => 'TIPO_VENTA',  'titulo' => 'Tipo venta',  'tipo' => 'texto',     'ancho' => 16),
            array('campo' => 'NETO',        'titulo' => 'Neto',        'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
            array('campo' => 'IVA',         'titulo' => 'IVA',         'tipo' => 'moneda',    'ancho' => 9,  'total' => true),
            array('campo' => 'TOTAL',       'titulo' => 'Total',       'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
        ),
    ),

    'sabana' => array(
        'titulo' => 'Sabana', 'grupo' => 'Rep. Base', 'orden' => 25, 'activo' => true, 'tienda' => false,
        'sql' => 'sabana.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'excel', 'orientacion' => 'L',
        'columnas' => array(
            array('campo' => 'TIENDA',         'titulo' => 'Tienda',         'tipo' => 'texto',     'ancho' => 16),
            array('campo' => 'TIPO_DOC',       'titulo' => 'Tipo doc.',      'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'NUMERO_DOC',     'titulo' => 'N° doc.',        'tipo' => 'texto',     'ancho' => 9),
            array('campo' => 'FECHA_HORA',     'titulo' => 'Fecha',          'tipo' => 'fechahora', 'ancho' => 13),
            array('campo' => 'RUT_CLIENTE',    'titulo' => 'RUT cliente',    'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'CLIENTE',        'titulo' => 'Cliente',        'tipo' => 'texto',     'ancho' => 16),
            array('campo' => 'LOGIN_VENDEDOR', 'titulo' => 'Login vendedor', 'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'VENDEDOR',       'titulo' => 'Vendedor',       'tipo' => 'texto',     'ancho' => 16),
            array('campo' => 'RUT_EMPLEADO',   'titulo' => 'RUT vendedor',   'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'UNIDADES',       'titulo' => 'Unidades',       'tipo' => 'entero',    'ancho' => 7,  'total' => true),
            array('campo' => 'NETO',           'titulo' => 'Neto',           'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
            array('campo' => 'IVA',            'titulo' => 'IVA',            'tipo' => 'moneda',    'ancho' => 9,  'total' => true),
            array('campo' => 'TOTAL',          'titulo' => 'Total',          'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
            array('campo' => 'NOTAS_PEDIDO',   'titulo' => 'Notas pedido',   'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'NOTAS',          'titulo' => 'Notas',          'tipo' => 'texto',     'ancho' => 14),
        ),
    ),

    'clientes_ereceipt' => array(
        'titulo' => 'Clientes E-Receipt', 'grupo' => 'Rep. Base', 'orden' => 26, 'activo' => true, 'tienda' => true,
        'sql' => 'clientes_ereceipt.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda'),
        ),
        'columnas' => array(
            array('campo' => 'FECHA_CREACION',   'titulo' => 'Fecha creacion',   'tipo' => 'fechahora', 'ancho' => 14),
            array('campo' => 'RUT_CLIENTE',      'titulo' => 'RUT cliente',      'tipo' => 'texto',     'ancho' => 11),
            array('campo' => 'NOMBRE',           'titulo' => 'Nombre',           'tipo' => 'texto',     'ancho' => 18),
            array('campo' => 'APELLIDO',         'titulo' => 'Apellido',         'tipo' => 'texto',     'ancho' => 18),
            array('campo' => 'EMAIL',            'titulo' => 'E-mail',           'tipo' => 'texto',     'ancho' => 28),
            array('campo' => 'FECHA_NACIMIENTO', 'titulo' => 'Fecha nacimiento', 'tipo' => 'fecha',     'ancho' => 11),
        ),
    ),

    'self_checkout' => array(
        'titulo' => 'Self Checkout', 'grupo' => 'Rep. Base', 'orden' => 27, 'activo' => true, 'tienda' => true,
        'sql' => 'self_checkout.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'excel', 'orientacion' => 'L',
        'agrupar' => array(
            array('campo' => 'TIENDA', 'titulo' => 'Tienda'),
        ),
        'columnas' => array(
            array('campo' => 'TIPO_DOC',     'titulo' => 'Tipo doc.',    'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'NUMERO_DOC',   'titulo' => 'N° doc.',      'tipo' => 'texto',     'ancho' => 9),
            array('campo' => 'FECHA_HORA',   'titulo' => 'Fecha',        'tipo' => 'fechahora', 'ancho' => 13),
            array('campo' => 'RUT_CLIENTE',  'titulo' => 'RUT cliente',  'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'CLIENTE',      'titulo' => 'Cliente',      'tipo' => 'texto',     'ancho' => 16),
            array('campo' => 'VENDEDOR',     'titulo' => 'Vendedor',     'tipo' => 'texto',     'ancho' => 16),
            array('campo' => 'RUT_EMPLEADO', 'titulo' => 'RUT vendedor', 'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'UNIDADES',     'titulo' => 'Unidades',     'tipo' => 'entero',    'ancho' => 7,  'total' => true),
            array('campo' => 'NETO',         'titulo' => 'Neto',         'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
            array('campo' => 'IVA',          'titulo' => 'IVA',          'tipo' => 'moneda',    'ancho' => 9,  'total' => true),
            array('campo' => 'TOTAL',        'titulo' => 'Total',        'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
        ),
    ),

    'descuento_funcionario' => array(
        'titulo' => 'Descuento Funcionario', 'grupo' => 'Rep. Base', 'orden' => 28, 'activo' => true, 'tienda' => false,
        'sql' => 'descuento_funcionario.sql',
        'filtros' => array('RUT'),
        'requiere' => array('TABLA_DCTO_FUNCIONARIO'),
        'formato' => 'excel', 'orientacion' => 'P',
        'columnas' => array(
            array('campo' => 'RUT',             'titulo' => 'RUT',             'tipo' => 'texto',  'ancho' => 14),
            array('campo' => 'EMPLEADO',        'titulo' => 'Empleado',        'tipo' => 'texto',  'ancho' => 34),
            array('campo' => 'CUPO_TOTAL',      'titulo' => 'Cupo total',      'tipo' => 'moneda', 'ancho' => 14),
            array('campo' => 'CUPO_UTILIZADO',  'titulo' => 'Cupo utilizado',  'tipo' => 'moneda', 'ancho' => 14),
            array('campo' => 'CUPO_DISPONIBLE', 'titulo' => 'Cupo disponible', 'tipo' => 'moneda', 'ancho' => 14),
        ),
    ),
);
