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
 *   letra_pdf    tamano de letra de la tabla en el PDF (por defecto 7), para reportes con muchas columnas
 *   excel_plano  true -> el Excel lleva solo la tabla (encabezado en la fila 1, sin titulo, filtros, totales ni resumen)
 *   requiere     flags de 'tablas_opcionales' que deben existir para listar el reporte
 *   agrupar      quiebres (con subtotal) -> array('campo' => 'X', 'titulo' => 'Y', 'tipo' => 'fecha')
 *                'campos' => array('A','B') arma la etiqueta "A - B"; 'titulos' => array('X','Y') encabezados en Excel
 *   columnas     array('campo','titulo','tipo','ancho','total')
 *                tipo: texto | numero | entero | moneda | decimal | porcentaje | fecha | fechahora | hora
 *                      (numero: codigos como el N° de tienda; en Excel van como numero sin separador de miles.
 *                       Los folios van siempre como texto, igual que en los Excel de VyV, para que BUSCARV
 *                       funcione contra las planillas de los usuarios)
 *                ancho: peso relativo del ancho de la columna (PDF y Excel)
 *                total: true -> suma en subtotales y total general
 *   resumen      cuadro final agrupado (o lista de cuadros): array('titulo','por','titulo_por','columnas' => array(...))
 *                columna: 'CAMPO' (suma) o array('campo','titulo','tipo','calculo' => suma|contar|min|max)
 *                ordenar_por + limite: ranking de mayor a menor y solo los N primeros (ej: 20 mas vendidos)
 */
return array(

    'cierre_contabilidad' => array(
        'titulo' => 'Cierre Contabilidad', 'grupo' => 'Rep. Base', 'orden' => 1, 'activo' => true, 'tienda' => false,
        'sql' => 'cierre_contabilidad.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'L',
        // Mismas columnas y orden que vyv_rptCierreContabilidad.rpt (una linea por documento y medio de pago)
        'columnas' => array(
            array('campo' => 'FECHA',        'titulo' => 'Fecha',        'tipo' => 'fecha',  'ancho' => 9),
            array('campo' => 'FOLIO',        'titulo' => 'N° Boleta',    'tipo' => 'texto',  'ancho' => 9),
            array('campo' => 'CLIENTE',      'titulo' => 'Cliente',      'tipo' => 'texto',  'ancho' => 18),
            array('campo' => 'MEDIO_PAGO',   'titulo' => 'M. Pago',      'tipo' => 'texto',  'ancho' => 14),
            array('campo' => 'MONTO_PAGADO', 'titulo' => 'Monto Pagado', 'tipo' => 'moneda', 'ancho' => 10, 'total' => true),
            array('campo' => 'TIENDA',       'titulo' => 'Tienda',       'tipo' => 'texto',  'ancho' => 14),
            array('campo' => 'NETO',         'titulo' => 'Monto Neto',   'tipo' => 'moneda', 'ancho' => 10, 'total' => true),
            array('campo' => 'IVA',          'titulo' => 'IVA',          'tipo' => 'moneda', 'ancho' => 9,  'total' => true),
            array('campo' => 'MONTO',        'titulo' => 'Bruto',        'tipo' => 'moneda', 'ancho' => 10, 'total' => true),
            array('campo' => 'PEDIDO',       'titulo' => 'N° Pedido',    'tipo' => 'texto',  'ancho' => 10),
        ),
        'resumen' => array('titulo' => 'Resumen por medio de pago', 'por' => 'MEDIO_PAGO',
            'columnas' => array(
                array('campo' => 'DOC_SID', 'titulo' => 'N° Docs', 'calculo' => 'contar', 'ancho' => 12),
                'NETO', 'IVA', 'MONTO')),
    ),

    'cierre_contabilidad_tipo_doc' => array(
        'titulo' => 'Cierre Contabilidad con Tipo Doc.', 'grupo' => 'Rep. Base', 'orden' => 2, 'activo' => true, 'tienda' => false,
        'sql' => 'cierre_contabilidad.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'L',
        // Mismas columnas y orden que vyv_rptCierreConTipoDoc.rpt (agrega "Tpo" = tipo de documento)
        'columnas' => array(
            array('campo' => 'FECHA',        'titulo' => 'Fecha',        'tipo' => 'fecha',  'ancho' => 9),
            array('campo' => 'TIPO_DOC',     'titulo' => 'Tpo',          'tipo' => 'texto',  'ancho' => 13),
            array('campo' => 'FOLIO',        'titulo' => 'N° Boleta',    'tipo' => 'texto',  'ancho' => 9),
            array('campo' => 'CLIENTE',      'titulo' => 'Cliente',      'tipo' => 'texto',  'ancho' => 16),
            array('campo' => 'MEDIO_PAGO',   'titulo' => 'M. Pago',      'tipo' => 'texto',  'ancho' => 13),
            array('campo' => 'MONTO_PAGADO', 'titulo' => 'Monto Pagado', 'tipo' => 'moneda', 'ancho' => 10, 'total' => true),
            array('campo' => 'TIENDA',       'titulo' => 'Tienda',       'tipo' => 'texto',  'ancho' => 13),
            array('campo' => 'NETO',         'titulo' => 'Monto Neto',   'tipo' => 'moneda', 'ancho' => 10, 'total' => true),
            array('campo' => 'IVA',          'titulo' => 'IVA',          'tipo' => 'moneda', 'ancho' => 9,  'total' => true),
            array('campo' => 'MONTO',        'titulo' => 'Bruto',        'tipo' => 'moneda', 'ancho' => 10, 'total' => true),
            array('campo' => 'PEDIDO',       'titulo' => 'N° Pedido',    'tipo' => 'texto',  'ancho' => 9),
        ),
        'resumen' => array(
            array('titulo' => 'Resumen por tipo de documento', 'por' => 'TIPO_DOC', 'columnas' => array(
                array('campo' => 'DOC_SID', 'titulo' => 'N° Docs', 'calculo' => 'contar', 'ancho' => 12), 'NETO', 'IVA', 'MONTO')),
            array('titulo' => 'Resumen por medio de pago', 'por' => 'MEDIO_PAGO', 'columnas' => array(
                array('campo' => 'DOC_SID', 'titulo' => 'N° Docs', 'calculo' => 'contar', 'ancho' => 12), 'NETO', 'IVA', 'MONTO')),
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
            array('campo' => 'FOLIO',       'titulo' => 'Folio',         'tipo' => 'texto',   'ancho' => 9),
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
            array('campo' => 'FOLIO',       'titulo' => 'N° documento',      'tipo' => 'texto',      'ancho' => 11),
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
        // Como el cuadro final del .rpt de VyV: los 20 productos (ALU) mas vendidos entre todas las tiendas
        'resumen' => array('titulo' => 'Los 20 productos mas vendidos', 'por' => 'ALU', 'titulo_por' => 'Codigo',
            'ordenar_por' => 'UNIDADES', 'limite' => 20,
            'columnas' => array('UNIDADES', 'MONTO')),
    ),

    'ventas_medio_pago' => array(
        'titulo' => 'Ventas X Medio De Pago', 'grupo' => 'Rep. Base', 'orden' => 7, 'activo' => true, 'tienda' => true,
        'sql' => 'ventas_medio_pago.sql',
        'filtros' => array('SBS', 'TIENDAS', 'PERIODO1', 'PERIODO2'),
        'formato' => 'pdf', 'orientacion' => 'L', 'letra_pdf' => 5.3,
        // Como vyv_rptVentasPagos.rpt: una linea por tienda (Nro, Tienda), por periodo el Total y el monto y % de
        // cada medio de pago, y al final la comparacion P1 vs P2 de cada medio (%)
        'columnas' => array(
            array('campo' => 'NRO',           'titulo' => 'Nro',             'tipo' => 'numero', 'ancho' => 5),
            array('campo' => 'TIENDA',        'titulo' => 'Tienda',          'tipo' => 'texto',  'ancho' => 27),
            array('campo' => 'TOTAL_P1',    'titulo' => 'Total P1',      'tipo' => 'moneda', 'ancho' => 12, 'total' => true),
            array('campo' => 'EFECTIVO_P1', 'titulo' => 'Efect. P1',   'tipo' => 'moneda', 'ancho' => 11, 'total' => true),
            array('campo' => 'PART_EF_P1',  'titulo' => '%Ef P1',      'tipo' => 'porcentaje', 'ancho' => 10),
            array('campo' => 'CREDITO_P1',  'titulo' => 'Cred. P1',    'tipo' => 'moneda', 'ancho' => 12, 'total' => true),
            array('campo' => 'PART_CR_P1',  'titulo' => '%Cr P1',      'tipo' => 'porcentaje', 'ancho' => 10),
            array('campo' => 'DEBITO_P1',   'titulo' => 'Deb. P1',     'tipo' => 'moneda', 'ancho' => 12, 'total' => true),
            array('campo' => 'PART_DE_P1',  'titulo' => '%Db P1',      'tipo' => 'porcentaje', 'ancho' => 10),
            array('campo' => 'GIFTCARD_P1', 'titulo' => 'Gift. P1',   'tipo' => 'moneda', 'ancho' => 10, 'total' => true),
            array('campo' => 'PART_GC_P1',  'titulo' => '%Gc P1',      'tipo' => 'porcentaje', 'ancho' => 10),
            array('campo' => 'TOTAL_P2',    'titulo' => 'Total P2',      'tipo' => 'moneda', 'ancho' => 12, 'total' => true),
            array('campo' => 'EFECTIVO_P2', 'titulo' => 'Efect. P2',   'tipo' => 'moneda', 'ancho' => 11, 'total' => true),
            array('campo' => 'PART_EF_P2',  'titulo' => '%Ef P2',      'tipo' => 'porcentaje', 'ancho' => 10),
            array('campo' => 'CREDITO_P2',  'titulo' => 'Cred. P2',    'tipo' => 'moneda', 'ancho' => 12, 'total' => true),
            array('campo' => 'PART_CR_P2',  'titulo' => '%Cr P2',      'tipo' => 'porcentaje', 'ancho' => 10),
            array('campo' => 'DEBITO_P2',   'titulo' => 'Deb. P2',     'tipo' => 'moneda', 'ancho' => 12, 'total' => true),
            array('campo' => 'PART_DE_P2',  'titulo' => '%Db P2',      'tipo' => 'porcentaje', 'ancho' => 10),
            array('campo' => 'GIFTCARD_P2', 'titulo' => 'Gift. P2',   'tipo' => 'moneda', 'ancho' => 10, 'total' => true),
            array('campo' => 'PART_GC_P2',  'titulo' => '%Gc P2',      'tipo' => 'porcentaje', 'ancho' => 10),
            array('campo' => 'COMP_EF',       'titulo' => 'Comp Ef', 'tipo' => 'porcentaje', 'ancho' => 11),
            array('campo' => 'COMP_CR',       'titulo' => 'Comp Cr', 'tipo' => 'porcentaje', 'ancho' => 11),
            array('campo' => 'COMP_DE',       'titulo' => 'Comp Db', 'tipo' => 'porcentaje', 'ancho' => 11),
            array('campo' => 'COMP_GC',       'titulo' => 'Comp Gc', 'tipo' => 'porcentaje', 'ancho' => 11),
        ),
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
        // Mismo orden que vyv_rptVentasXVendedorDia.rpt: Colaborador, Factura, Boleta, Notas Cred.,
        // Ticket promedio (monto y unidad), Unidades, Neto, Iva, Total
        'columnas' => array(
            array('campo' => 'VENDEDOR',        'titulo' => 'Colaborador',  'tipo' => 'texto',   'ancho' => 12),
            array('campo' => 'NOMBRE_VENDEDOR', 'titulo' => 'Nombre',       'tipo' => 'texto',   'ancho' => 20),
            array('campo' => 'FACTURAS',        'titulo' => 'Factura',      'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'BOLETAS',         'titulo' => 'Boleta',       'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'NOTAS_CREDITO',   'titulo' => 'Notas Cred.',  'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'MONTO_PROMEDIO',  'titulo' => 'Ticket prom. monto',  'tipo' => 'moneda',  'ancho' => 11),
            array('campo' => 'UNIDAD_PROMEDIO', 'titulo' => 'Ticket prom. unidad', 'tipo' => 'decimal', 'ancho' => 11),
            array('campo' => 'UNIDADES',        'titulo' => 'Unidades',     'tipo' => 'entero',  'ancho' => 8,  'total' => true),
            array('campo' => 'NETO',            'titulo' => 'Neto',         'tipo' => 'moneda',  'ancho' => 11, 'total' => true),
            array('campo' => 'IVA',             'titulo' => 'Iva',          'tipo' => 'moneda',  'ancho' => 10, 'total' => true),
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
            array('campo' => 'FOLIO',        'titulo' => 'Folio',         'tipo' => 'texto',      'ancho' => 9),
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
            array('campo' => 'VENDEDOR', 'titulo' => 'Colaborador', 'campos' => array('VENDEDOR', 'NOMBRE_VENDEDOR'),
                  'titulos' => array('Colaborador', 'Nombre')),
        ),
        // Mismas columnas y orden que vyv_rptVentasXVendedorDiaAcumulado.rpt (colaborador en el quiebre)
        'columnas' => array(
            array('campo' => 'FECHA',           'titulo' => 'Fecha',        'tipo' => 'fecha',   'ancho' => 10),
            array('campo' => 'FACTURAS',        'titulo' => 'Factura',      'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'BOLETAS',         'titulo' => 'Boleta',       'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'NOTAS_CREDITO',   'titulo' => 'Notas Cred.',  'tipo' => 'entero',  'ancho' => 7,  'total' => true),
            array('campo' => 'MONTO_PROMEDIO',  'titulo' => 'Ticket prom. monto',  'tipo' => 'moneda',  'ancho' => 11),
            array('campo' => 'UNIDAD_PROMEDIO', 'titulo' => 'Ticket prom. unidad', 'tipo' => 'decimal', 'ancho' => 11),
            array('campo' => 'UNIDADES',        'titulo' => 'Unidades',     'tipo' => 'entero',  'ancho' => 8,  'total' => true),
            array('campo' => 'NETO',            'titulo' => 'Neto',         'tipo' => 'moneda',  'ancho' => 11, 'total' => true),
            array('campo' => 'IVA',             'titulo' => 'Iva',          'tipo' => 'moneda',  'ancho' => 10, 'total' => true),
            array('campo' => 'TOTAL',           'titulo' => 'Total',        'tipo' => 'moneda',  'ancho' => 11, 'total' => true),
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
        // Mismos quiebres y columnas que vyv_rptNotasCreditoV2.rpt
        'agrupar' => array(
            array('campo' => 'TIENDA',        'titulo' => 'Tienda'),
            array('campo' => 'TIENDA_ORIGEN', 'titulo' => 'Tienda Origen NC'),
        ),
        'columnas' => array(
            array('campo' => 'TIPO_DOC',          'titulo' => 'Tipo Documento', 'tipo' => 'texto',     'ancho' => 13),
            array('campo' => 'NUMERO_DOC',        'titulo' => 'Folio',          'tipo' => 'texto',     'ancho' => 8),
            array('campo' => 'FECHA_HORA',        'titulo' => 'Fecha',          'tipo' => 'fechahora', 'ancho' => 12),
            array('campo' => 'TIPO_DOC_ORIGEN',   'titulo' => 'Tipo Doc. Ori.', 'tipo' => 'texto',     'ancho' => 13),
            array('campo' => 'NUMERO_DOC_ORIGEN', 'titulo' => 'Folio Ori.',     'tipo' => 'texto',     'ancho' => 8),
            array('campo' => 'ID_ECOMM',          'titulo' => 'Id. Ecomm.',     'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'RUT_CLIENTE',       'titulo' => 'RUT',            'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'CLIENTE',           'titulo' => 'Nombre o Razón Social', 'tipo' => 'texto', 'ancho' => 17),
            array('campo' => 'NETO',              'titulo' => 'Neto',           'tipo' => 'moneda',    'ancho' => 9,  'total' => true),
            array('campo' => 'IVA',               'titulo' => 'IVA',            'tipo' => 'moneda',    'ancho' => 8,  'total' => true),
            array('campo' => 'TOTAL',             'titulo' => 'Total',          'tipo' => 'moneda',    'ancho' => 9,  'total' => true),
        ),
        'resumen' => array('titulo' => 'Total por tienda', 'por' => 'TIENDA', 'titulo_por' => 'Tienda',
            'texto_total' => 'TOTAL GENERAL',
            'columnas' => array(
                array('campo' => 'DOC_SID', 'titulo' => 'Cantidad Documentos', 'calculo' => 'contar', 'ancho' => 14),
                'NETO', 'IVA', 'TOTAL')),
    ),

    'click_collect' => array(
        'titulo' => 'Click & Collect', 'grupo' => 'Rep. Base', 'orden' => 24, 'activo' => true, 'tienda' => false,
        'sql' => 'click_collect.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'pdf', 'orientacion' => 'L',
        // Mismo quiebre y columnas que vyv_rptClickCollect.rpt
        'agrupar' => array(
            array('campo' => 'TIENDA_RETIRO', 'titulo' => 'Tienda'),
        ),
        'columnas' => array(
            array('campo' => 'FECHA_HORA',  'titulo' => 'Fecha',          'tipo' => 'fechahora', 'ancho' => 13),
            array('campo' => 'NUMERO_DOC',  'titulo' => 'Folio',          'tipo' => 'texto',     'ancho' => 9),
            array('campo' => 'CLIENTE',     'titulo' => 'Nombre Cliente', 'tipo' => 'texto',     'ancho' => 20),
            array('campo' => 'RUT_CLIENTE', 'titulo' => 'RUT Cliente',    'tipo' => 'texto',     'ancho' => 11),
            array('campo' => 'PEDIDO',      'titulo' => 'Pedido',         'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'NETO',        'titulo' => 'Neto',           'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
            array('campo' => 'IVA',         'titulo' => 'IVA',            'tipo' => 'moneda',    'ancho' => 9,  'total' => true),
            array('campo' => 'TOTAL',       'titulo' => 'Total',          'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
        ),
        'resumen' => array('titulo' => 'Total por tienda', 'por' => 'TIENDA_RETIRO', 'titulo_por' => 'Tienda',
            'texto_total' => 'TOTAL GENERAL',
            'columnas' => array(
                array('campo' => 'DOC_SID', 'titulo' => 'Cantidad Pedidos', 'calculo' => 'contar', 'ancho' => 14),
                'NETO', 'IVA', 'TOTAL')),
    ),

    'sabana' => array(
        'titulo' => 'Sabana', 'grupo' => 'Rep. Base', 'orden' => 25, 'activo' => true, 'tienda' => false,
        'sql' => 'sabana.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'excel', 'orientacion' => 'L',
        // Excel como el de VyV: solo la tabla (encabezado en la fila 1, sin titulo, filtros ni totales),
        // para usarla directo con BUSCARV / tablas dinamicas.
        'excel_plano' => true,
        // Mismas columnas y orden que vyv_rptSabana.rpt
        'columnas' => array(
            array('campo' => 'NUM_TIENDA',       'titulo' => 'Num. Tienda',      'tipo' => 'numero',    'ancho' => 6),
            array('campo' => 'NOMBRE_TIENDA',    'titulo' => 'Nombre Tienda',    'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'TIPO_DOC',         'titulo' => 'Tipo Documento',   'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'FOLIO',            'titulo' => 'Folio',            'tipo' => 'texto',     'ancho' => 9),
            array('campo' => 'FECHA_HORA',       'titulo' => 'Fecha',            'tipo' => 'fechahora', 'ancho' => 13),
            array('campo' => 'RUT_CLIENTE',      'titulo' => 'RUT Cliente',      'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'NOMBRE_CLIENTE',   'titulo' => 'Nombre Cliente',   'tipo' => 'texto',     'ancho' => 12),
            array('campo' => 'APELLIDO_CLIENTE', 'titulo' => 'Apellido Cliente', 'tipo' => 'texto',     'ancho' => 12),
            array('campo' => 'USERNAME',         'titulo' => 'UserName',         'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'EMPLEADO',         'titulo' => 'Empleado',         'tipo' => 'texto',     'ancho' => 16),
            array('campo' => 'RUT_EMPLEADO',     'titulo' => 'RUT Empleado',     'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'UNIDADES',         'titulo' => 'Unidades',         'tipo' => 'entero',    'ancho' => 7,  'total' => true),
            array('campo' => 'IVA',              'titulo' => 'IVA',              'tipo' => 'moneda',    'ancho' => 9,  'total' => true),
            array('campo' => 'NETO',             'titulo' => 'NETO',             'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
            array('campo' => 'TOTAL',            'titulo' => 'TOTAL',            'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
        ),
    ),

    'ventas_giftcard' => array(
        'titulo' => 'Ventas Giftcard', 'grupo' => 'Rep. Base', 'orden' => 29, 'activo' => true, 'tienda' => false,
        'sql' => 'ventas_giftcard.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'excel', 'orientacion' => 'L',
        // Como la Sabana, solo documentos 00 GIFTCARD y 01 GIFTCARD RETRACTO (en negativo), sin Folio, Unidades,
        // IVA ni NETO (no aplican a estas ventas)
        'excel_plano' => true,
        'columnas' => array(
            array('campo' => 'NUM_TIENDA',        'titulo' => 'Num. Tienda',       'tipo' => 'numero',    'ancho' => 6),
            array('campo' => 'NOMBRE_TIENDA',     'titulo' => 'Nombre Tienda',     'tipo' => 'texto',     'ancho' => 16),
            array('campo' => 'TIPO_DOC',          'titulo' => 'Tipo Documento',    'tipo' => 'texto',     'ancho' => 12),
            array('campo' => 'FECHA_HORA',        'titulo' => 'Fecha',             'tipo' => 'fechahora', 'ancho' => 13),
            array('campo' => 'RUT_CLIENTE',       'titulo' => 'RUT Cliente',       'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'NOMBRE_CLIENTE',    'titulo' => 'Nombre Cliente',    'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'APELLIDO_CLIENTE',  'titulo' => 'Apellido Cliente',  'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'USERNAME',          'titulo' => 'UserName',          'tipo' => 'texto',     'ancho' => 11),
            array('campo' => 'EMPLEADO',          'titulo' => 'Empleado',          'tipo' => 'texto',     'ancho' => 18),
            array('campo' => 'RUT_EMPLEADO',      'titulo' => 'RUT Empleado',      'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'TOTAL',             'titulo' => 'TOTAL',             'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
        ),
    ),

    'clientes_ereceipt' => array(
        'titulo' => 'Clientes E-Receipt', 'grupo' => 'Rep. Base', 'orden' => 26, 'activo' => true, 'tienda' => true,
        'sql' => 'clientes_ereceipt.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'excel', 'orientacion' => 'L',
        // Listado como vyv_rptRepClienteEreceiptV2.rpt: misma tabla y en Excel solo la tabla
        'excel_plano' => true,
        'columnas' => array(
            array('campo' => 'NUM_TIENDA',       'titulo' => 'TIENDA',          'tipo' => 'numero',    'ancho' => 6),
            array('campo' => 'NOMBRE_TIENDA',    'titulo' => 'NOMBRE TIENDA',   'tipo' => 'texto',     'ancho' => 16),
            array('campo' => 'FECHA_CREACION',   'titulo' => 'FECHA',           'tipo' => 'fechahora', 'ancho' => 13),
            array('campo' => 'RUT_CLIENTE',      'titulo' => 'RUT',             'tipo' => 'texto',     'ancho' => 11),
            array('campo' => 'CLIENTE',          'titulo' => 'CLIENTE',         'tipo' => 'texto',     'ancho' => 22),
            array('campo' => 'EMAIL',            'titulo' => 'EMAIL',           'tipo' => 'texto',     'ancho' => 28),
            array('campo' => 'FECHA_NACIMIENTO', 'titulo' => 'FEC. NACIMIENTO', 'tipo' => 'fecha',     'ancho' => 11),
        ),
    ),

    'self_checkout' => array(
        'titulo' => 'Self Checkout', 'grupo' => 'Rep. Base', 'orden' => 27, 'activo' => true, 'tienda' => true,
        'sql' => 'self_checkout.sql',
        'filtros' => array('SBS', 'TIENDAS', 'FECHA'),
        'formato' => 'excel', 'orientacion' => 'L',
        // Mismas columnas y orden que vyv_rptSelfCheckout.rpt (igual a la Sabana) y en Excel solo la tabla
        'excel_plano' => true,
        'columnas' => array(
            array('campo' => 'NUM_TIENDA',       'titulo' => 'Num. Tienda',      'tipo' => 'numero',    'ancho' => 6),
            array('campo' => 'NOMBRE_TIENDA',    'titulo' => 'Nombre Tienda',    'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'TIPO_DOC',         'titulo' => 'Tipo Documento',   'tipo' => 'texto',     'ancho' => 14),
            array('campo' => 'FOLIO',            'titulo' => 'Folio',            'tipo' => 'texto',     'ancho' => 9),
            array('campo' => 'FECHA_HORA',       'titulo' => 'Fecha',            'tipo' => 'fechahora', 'ancho' => 13),
            array('campo' => 'RUT_CLIENTE',      'titulo' => 'RUT Cliente',      'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'NOMBRE_CLIENTE',   'titulo' => 'Nombre Cliente',   'tipo' => 'texto',     'ancho' => 12),
            array('campo' => 'APELLIDO_CLIENTE', 'titulo' => 'Apellido Cliente', 'tipo' => 'texto',     'ancho' => 12),
            array('campo' => 'USERNAME',         'titulo' => 'UserName',         'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'EMPLEADO',         'titulo' => 'Empleado',         'tipo' => 'texto',     'ancho' => 16),
            array('campo' => 'RUT_EMPLEADO',     'titulo' => 'RUT Empleado',     'tipo' => 'texto',     'ancho' => 10),
            array('campo' => 'UNIDADES',         'titulo' => 'Unidades',         'tipo' => 'entero',    'ancho' => 7,  'total' => true),
            array('campo' => 'IVA',              'titulo' => 'IVA',              'tipo' => 'moneda',    'ancho' => 9,  'total' => true),
            array('campo' => 'NETO',             'titulo' => 'NETO',             'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
            array('campo' => 'TOTAL',            'titulo' => 'TOTAL',            'tipo' => 'moneda',    'ancho' => 10, 'total' => true),
        ),
    ),

    'descuento_funcionario' => array(
        'titulo' => 'Descuento Funcionario', 'grupo' => 'Rep. Base', 'orden' => 28, 'activo' => true, 'tienda' => false,
        'sql' => 'descuento_funcionario.sql',
        'filtros' => array('RUT'),
        'requiere' => array('TABLA_DCTO_FUNCIONARIO'),
        'formato' => 'excel', 'orientacion' => 'P',
        // Mismas columnas que vyv_rptDescuentoFuncionario.rpt y en Excel solo la tabla
        'excel_plano' => true,
        'columnas' => array(
            array('campo' => 'RUT',             'titulo' => 'RUT',             'tipo' => 'texto',  'ancho' => 14),
            array('campo' => 'EMPLEADO',        'titulo' => 'EMPLEADO',        'tipo' => 'texto',  'ancho' => 34),
            array('campo' => 'CUPO_TOTAL',      'titulo' => 'CUPO_TOTAL',      'tipo' => 'moneda', 'ancho' => 14),
            array('campo' => 'CUPO_UTILIZADO',  'titulo' => 'CUPO_UTILIZADO',  'tipo' => 'moneda', 'ancho' => 14),
            array('campo' => 'CUPO_DISPONIBLE', 'titulo' => 'CUPO_DISPONIBLE', 'tipo' => 'moneda', 'ancho' => 14),
        ),
    ),
);
