<?php
/**
 * Configuracion general del modulo de Reportes (reemplazo de Reportes VyV).
 *
 * Este archivo esta protegido por reportes/config/.htaccess (no se publica por web).
 * Los valores de conexion son los mismos que usaba el antiguo sistema de reportes VyV
 * (REPORTESAPI/credenciales.php). Ajustar por tienda si fuera necesario.
 */
return array(

    /* ---------------- Tipo de instalacion ----------------
     * 'TIENDA' : solo se listan los reportes marcados 'tienda' => true en config/reportes.php
     *            y los filtros Subsidiaria / Tiendas quedan fijos en la tienda de la sesion de Prism.
     * 'HQ'     : se listan todos los reportes y se pueden elegir varias tiendas
     *            (ninguna marcada por defecto).
     * Es el UNICO valor que cambia entre la instalacion de tienda y la de HQ.
     */
    'instalacion' => 'HQ',

    // Solo modo TIENDA y solo si no se puede leer la tienda desde la sesion de Prism:
    // numero de tienda fijo (ej: 86). null = se toma de la sesion (recomendado).
    'tienda_no' => null,

    /* ---------------- Conexion Oracle local de la tienda ---------------- */
    'db' => array(
        'usuario'  => 'reportuser',
        'clave'    => 'report',
        'tns'      => 'localhost/rproods',
        'charset'  => 'AL32UTF8',
        // Segundos maximos que puede tardar una consulta (requiere OCI8 >= 2.1 / PHP >= 7.2).
        'timeout_consulta_seg' => 300,
    ),

    /* ---------------- Seguridad ---------------- */
    // Valida que quien llama tenga una sesion activa de Prism (cabecera Auth-Session),
    // consultando GET /v1/rest/session del mismo servidor Prism.
    'validar_sesion_prism' => true,
    // URL base de Prism. Vacio = se arma con el mismo host/puerto/protocolo de la peticion.
    'url_prism' => '',
    // Si la tienda usa certificado autofirmado en https, dejar en false.
    'verificar_ssl_prism' => false,

    /* ---------------- Limites (proteccion de la BBDD de la tienda) ---------------- */
    'max_dias_rango'     => 366,     // rango maximo permitido en filtros de fecha
    'max_filas'          => 200000,  // filas maximas que se leen por reporte
    'max_filas_pantalla' => 1000,    // filas que se envian al visor en pantalla
    'memoria_php'        => '1024M',
    'tiempo_maximo_seg'  => 600,

    /* ---------------- Tablas opcionales (esquema REPORTUSER) ----------------
     * Algunos reportes usaban tablas propias del antiguo sistema. Si la tabla no existe
     * en la BBDD de la tienda, el reporte se ejecuta igual sin esa parte.
     * clave = nombre del flag usado en los .sql como {{FLAG: ...}} / {{!FLAG: ...}}
     */
    'tablas_opcionales' => array(
        'TABLA_EMPLOYEE_SABANA' => 'REPORTUSER.EMPLOYEE_SABANA',
        'TABLA_DCTO_FUNCIONARIO'=> 'REPORTUSER.TKPY_DCTO_FUNCIONARIO',
    ),

    /* ---------------- Constantes usadas por las queries ---------------- */
    'constantes' => array(
        // Tiendas que emiten los documentos Click & Collect (antes fijo en SP_REPORTE_CC).
        'TIENDAS_CC'      => array(16, 46),
        // Employee generico usado por el reporte Sabana (antes fijo en SP_REPORTE_SABANA).
        'EMPLEADO_GENERICO_SID' => '601982242000192260',
        // Factor de IVA usado por los reportes de vendedores (antes fijo 1.19).
        'FACTOR_IVA'      => 1.19,
        // Productos (ALU) que no cuentan como unidades en los reportes de vendedores (unidades, UPT):
        // bolsas. Antes tabla REPORTUSER.TKPY_RP_PROD_EXCLUSION (ACTIVO = 'S'), que solo existe en HQ.
        // Para agregar o quitar uno, editar esta lista (texto entre comillas). Lista vacia = no se excluye nada.
        'PRODUCTOS_EXCLUIDOS' => array(
            '7808273748743',   // bolsa S
            '7804680829795',   // bolsa M
            '7800000412562',   // bolsa L
        ),
    ),

    /* ---------------- Presentacion ---------------- */
    'empresa'   => "Levi's Chile",
    'zona_horaria' => 'America/Santiago',
    // Formato de fecha en filtros, pantalla, PDF y Excel. Use dd, mm, yyyy (o yy) y separadores / - .
    // Ej: 'dd/mm/yyyy' (por defecto), 'dd-mm-yyyy', 'yyyy-mm-dd'. Un valor no valido usa dd/mm/yyyy.
    'formato_fecha' => 'dd/mm/yyyy',
    'dias_log'  => 30,   // dias que se conservan los logs en reportes/logs
);
