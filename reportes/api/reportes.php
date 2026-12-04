<?php
/**
 * API del modulo de Reportes de Prism (reemplazo de REPORTESAPI/REPORTESservice.php de VyV).
 *
 *   GET  reportes.php?accion=catalogo   -> lista de reportes y definicion de sus filtros
 *   POST reportes.php?accion=opciones   -> opciones de un combo     {filtro, valores}
 *   POST reportes.php?accion=ejecutar   -> ejecuta un reporte        {reporte, formato, filtros, etiquetas, usuario}
 *                                          formato: pantalla (JSON) | pdf | excel (descarga)
 *
 * Todas las llamadas requieren la cabecera Auth-Session de una sesion de Prism valida.
 * Solo se leen datos: no se crean ni modifican objetos en la BBDD de la tienda.
 */
$raiz = dirname(__DIR__);
require_once $raiz . '/lib/Base.php';
require_once $raiz . '/lib/Db.php';
require_once $raiz . '/lib/Plantilla.php';
require_once $raiz . '/lib/Filtros.php';
require_once $raiz . '/lib/Sesion.php';
require_once $raiz . '/lib/Layout.php';
require_once $raiz . '/lib/ExportPdf.php';
require_once $raiz . '/lib/ExportXlsx.php';
require_once $raiz . '/lib/Log.php';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

$cfg = require $raiz . '/config/config.php';
$defsFiltros = require $raiz . '/config/filtros.php';
$reportes = require $raiz . '/config/reportes.php';

if (!empty($cfg['zona_horaria'])) {
    date_default_timezone_set($cfg['zona_horaria']);
}
ReportesFormato::configurar(isset($cfg['formato_fecha']) ? $cfg['formato_fecha'] : 'dd/mm/yyyy');
ini_set('display_errors', '0');

$accion = isset($_GET['accion']) ? (string)$_GET['accion'] : '';
$inicio = microtime(true);
// Contexto para el log de errores (reporte, archivo sql, usuario, filtros). Lo completan las acciones.
$GLOBALS['contextoLog'] = '';

try {
    $sesionPrism = ReportesSesion::validar($cfg);
    $reportes = reportesVisibles($reportes, $cfg);

    switch ($accion) {
        case 'catalogo':
            responderJson(accionCatalogo($cfg, $defsFiltros, $reportes, $sesionPrism));
            break;

        case 'opciones':
            exigirPost();
            responderJson(accionOpciones($cfg, $defsFiltros, leerJson(), $sesionPrism));
            break;

        case 'ejecutar':
            exigirPost();
            @set_time_limit((int)$cfg['tiempo_maximo_seg']);
            @ini_set('memory_limit', $cfg['memoria_php']);
            accionEjecutar($cfg, $defsFiltros, $reportes, leerJson(), $inicio, $sesionPrism);
            break;

        default:
            throw new ReportesError('Accion no valida.', 404);
    }
} catch (ReportesError $e) {
    ReportesLog::escribir('AVISO ' . $accion . ': ' . $e->getMessage() . contextoLog());
    responderJson(array('ok' => false, 'mensaje' => $e->getMessage()), $e->httpCode);
} catch (ReportesErrorDb $e) {
    ReportesLog::escribir('ERROR ' . $accion . ': ' . $e->getMessage() . contextoLog() . ' | ' . $e->detalle);
    responderJson(array('ok' => false, 'mensaje' => 'Error al generar el reporte: ' . substr($e->getMessage(), 0, 400)), 500);
} catch (Exception $e) {
    ReportesLog::escribir('ERROR ' . $accion . ': ' . $e->getMessage() . contextoLog()
        . ' | en ' . basename($e->getFile()) . ':' . $e->getLine());
    responderJson(array('ok' => false, 'mensaje' => 'Error al generar el reporte: ' . substr($e->getMessage(), 0, 400)), 500);
}

function contextoLog()
{
    return $GLOBALS['contextoLog'] === '' ? '' : ' | ' . $GLOBALS['contextoLog'];
}

/* ======================================================================= acciones */

function accionCatalogo(array $cfg, array $defsFiltros, array $reportes, array $sesionPrism)
{
    $db = null;
    $tablas = array();
    // Solo se consulta la BBDD si algun reporte depende de tablas opcionales.
    foreach ($reportes as $r) {
        if (!empty($r['requiere'])) {
            $db = new ReportesDb($cfg['db']);
            $tablas = tablasDisponibles($db, $cfg);
            break;
        }
    }
    $fija = null;
    if (esTienda($cfg)) {
        $fija = tiendaFija($cfg, $sesionPrism, $db ? $db : new ReportesDb($cfg['db']));
    }

    $lista = array();
    $filtrosUsados = array();
    foreach ($reportes as $id => $r) {
        if (empty($r['activo'])) {
            continue;
        }
        if (!empty($r['requiere'])) {
            $falta = false;
            foreach ($r['requiere'] as $flag) {
                if (!isset($tablas[$flag])) {
                    $falta = true;
                }
            }
            if ($falta) {
                continue;
            }
        }
        $lista[] = array(
            'id' => $id,
            'titulo' => $r['titulo'],
            'grupo' => isset($r['grupo']) ? $r['grupo'] : 'Reportes',
            'orden' => isset($r['orden']) ? $r['orden'] : 99,
            'formato' => isset($r['formato']) ? $r['formato'] : 'pdf',
            'filtros' => $r['filtros'],
        );
        foreach ($r['filtros'] as $f) {
            $filtrosUsados[$f] = true;
        }
    }
    usort($lista, function ($a, $b) { return $a['orden'] - $b['orden']; });

    $filtros = array();
    foreach (array_keys($filtrosUsados) as $f) {
        $d = $defsFiltros[$f];
        $filtros[$f] = array(
            'id' => $f,
            'titulo' => $d['titulo'],
            'tipo' => $d['tipo'],
            'requerido' => !empty($d['requerido']),
            'depende' => isset($d['depende']) ? $d['depende'] : array(),
            // En HQ las tiendas parten sin marcar; la subsidiaria si toma la de la sesion.
            'defecto_sesion' => (isset($d['defecto_sesion']) && $d['tipo'] === 'select') ? $d['defecto_sesion'] : null,
            'placeholder' => isset($d['placeholder']) ? $d['placeholder'] : '',
            'ayuda' => isset($d['ayuda']) ? $d['ayuda'] : '',
            'opciones' => isset($d['opciones']) ? $d['opciones'] : null,
        );
    }

    return array('ok' => true, 'empresa' => $cfg['empresa'], 'reportes' => $lista, 'filtros' => $filtros,
        'max_dias_rango' => $cfg['max_dias_rango'],
        'formato_fecha' => ReportesFormato::patronAngular(),
        'instalacion' => esTienda($cfg) ? 'TIENDA' : 'HQ',
        // Modo TIENDA: valores fijos de Subsidiaria y Tienda (el front los muestra sin permitir cambiarlos).
        'fijos' => $fija ? array(
            'SBS'     => array('ID' => $fija['SBS'], 'TEXTO' => $fija['TEXTO_SBS']),
            'TIENDAS' => array('ID' => $fija['TIENDA'], 'TEXTO' => $fija['TEXTO_TIENDA']),
        ) : null);
}

function accionOpciones(array $cfg, array $defsFiltros, array $entrada, array $sesionPrism)
{
    $id = isset($entrada['filtro']) ? (string)$entrada['filtro'] : '';
    if (!isset($defsFiltros[$id]) || !in_array($defsFiltros[$id]['tipo'], array('select', 'multiselect'), true)) {
        throw new ReportesError('Filtro no valido.', 400);
    }
    $def = $defsFiltros[$id];
    if (isset($def['opciones'])) {
        return array('ok' => true, 'opciones' => $def['opciones']);
    }

    $depende = isset($def['depende']) ? $def['depende'] : array();
    $GLOBALS['contextoLog'] = 'filtro=' . $id;
    $valoresIn = (isset($entrada['valores']) && is_array($entrada['valores'])) ? $entrada['valores'] : array();

    $db = new ReportesDb($cfg['db']);
    if (esTienda($cfg)) {
        $fija = tiendaFija($cfg, $sesionPrism, $db);
        if ($id === 'SBS') {
            return array('ok' => true, 'opciones' => array(array('ID' => $fija['SBS'], 'TEXTO' => $fija['TEXTO_SBS'])));
        }
        if ($id === 'TIENDAS') {
            return array('ok' => true, 'opciones' => array(array('ID' => $fija['TIENDA'], 'TEXTO' => $fija['TEXTO_TIENDA'])));
        }
        $valoresIn = aplicarTiendaFija($valoresIn, $fija);
    }
    if (in_array('TIENDAS', $depende, true)) {
        // Combos que dependen de Tiendas (ej: Cajas): sin tiendas elegidas = todas las activas.
        try {
            $valoresIn = aplicarTiendasActivas($db, $valoresIn, $todas);
        } catch (ReportesError $e) {
            return array('ok' => true, 'opciones' => array());
        }
    }
    list($valores, $presentes) = ReportesFiltros::normalizar($defsFiltros, $depende, $valoresIn, $cfg, false);
    foreach ($depende as $d) {
        if (empty($presentes[$d])) {
            return array('ok' => true, 'opciones' => array()); // falta elegir el filtro padre
        }
    }

    list($sql, $binds) = ReportesPlantilla::renderizar($def['sql'], $valores, $presentes);
    $filas = $db->consultar($sql, $binds, 3000);
    $opciones = array();
    foreach ($filas as $f) {
        $op = array('ID' => (string)$f['ID'], 'TEXTO' => (string)$f['TEXTO']);
        if (isset($f['SID'])) {
            $op['SID'] = (string)$f['SID'];
        }
        $opciones[] = $op;
    }
    return array('ok' => true, 'opciones' => $opciones);
}

function accionEjecutar(array $cfg, array $defsFiltros, array $reportes, array $entrada, $inicio, array $sesionPrism)
{
    $id = isset($entrada['reporte']) ? (string)$entrada['reporte'] : '';
    if (!isset($reportes[$id]) || empty($reportes[$id]['activo'])) {
        throw new ReportesError('Reporte no valido.', 404);
    }
    $rep = $reportes[$id];
    $formato = isset($entrada['formato']) ? (string)$entrada['formato'] : 'pantalla';
    if (!in_array($formato, array('pantalla', 'pdf', 'excel'), true)) {
        throw new ReportesError('Formato no valido.', 400);
    }
    $filtrosIn = (isset($entrada['filtros']) && is_array($entrada['filtros'])) ? $entrada['filtros'] : array();
    $etiquetas = (isset($entrada['etiquetas']) && is_array($entrada['etiquetas'])) ? $entrada['etiquetas'] : array();
    $usuario = ReportesUtil::limpiarTexto(isset($entrada['usuario']) ? $entrada['usuario'] : '', 80);
    $GLOBALS['contextoLog'] = 'reporte=' . $id . ' sql=' . basename($rep['sql']) . ' formato=' . $formato . ' usuario=' . $usuario;

    $db = new ReportesDb($cfg['db']);
    if (esTienda($cfg)) {
        // En tienda la Subsidiaria y la Tienda las fija el servidor, no el navegador.
        $fija = tiendaFija($cfg, $sesionPrism, $db);
        $filtrosIn = aplicarTiendaFija($filtrosIn, $fija);
        $etiquetas['SBS'] = $fija['TEXTO_SBS'];
        $etiquetas['TIENDAS'] = $fija['TEXTO_TIENDA'];
    }
    if (in_array('TIENDAS', $rep['filtros'], true)) {
        // Las queries solo reciben tiendas activas; sin tiendas elegidas (HQ) = todas las activas.
        $filtrosIn = aplicarTiendasActivas($db, $filtrosIn, $todas);
        if ($todas) {
            $etiquetas['TIENDAS'] = 'Todas las activas (' . count($filtrosIn['TIENDAS']) . ')';
        }
    }
    list($valores, $presentes) = ReportesFiltros::normalizar($defsFiltros, $rep['filtros'], $filtrosIn, $cfg, true);
    $GLOBALS['contextoLog'] .= ' filtros=' . json_encode($valores);

    $tablas = tablasDisponibles($db, $cfg);
    if (!empty($rep['requiere'])) {
        foreach ($rep['requiere'] as $flag) {
            if (!isset($tablas[$flag])) {
                throw new ReportesError('Este reporte necesita la tabla ' . $cfg['tablas_opcionales'][$flag]
                    . ', que no existe en la base de datos de esta tienda.', 422);
            }
        }
    }
    foreach ($tablas as $flag => $t) {
        $presentes[$flag] = true;
    }
    foreach ($cfg['constantes'] as $k => $v) {
        $valores[$k] = $v;
        $presentes[$k] = true;
    }

    $archivoSql = $GLOBALS['raiz'] . '/sql/' . basename($rep['sql']);
    if (!is_file($archivoSql)) {
        throw new Exception('No existe el archivo de consulta ' . basename($rep['sql']));
    }
    list($sql, $binds) = ReportesPlantilla::renderizar(file_get_contents($archivoSql), $valores, $presentes, $tablas);
    $filas = $db->consultar($sql, $binds, (int)$cfg['max_filas']);
    $db = null; // libera la conexion antes de armar el archivo

    $doc = ReportesLayout::armar($rep, $filas);
    $meta = array(
        'empresa'  => $cfg['empresa'],
        'titulo'   => $rep['titulo'],
        'generado' => ReportesFormato::ahora(),
        'usuario'  => $usuario,
        'filtros'  => describirFiltros($defsFiltros, $rep['filtros'], $valores, $etiquetas),
    );

    $segundos = round(microtime(true) - $inicio, 2);
    ReportesLog::escribir('OK ' . $id . ' formato=' . $formato . ' filas=' . count($filas) . ' seg=' . $segundos
        . ' usuario=' . $usuario . ' tablas_opcionales=' . ($tablas ? implode(',', array_keys($tablas)) : 'ninguna')
        . ' filtros=' . json_encode($valores));
    ReportesLog::limpiar(isset($cfg['dias_log']) ? $cfg['dias_log'] : 30);

    if ($formato === 'pdf') {
        $pdf = new ReportesPdf();
        enviarArchivo($pdf->generar($rep, $doc, $meta), 'application/pdf', ReportesUtil::nombreArchivo($rep['titulo'], 'pdf'));
    } elseif ($formato === 'excel') {
        $xlsx = new ReportesXlsx();
        enviarArchivo($xlsx->generar($rep, $doc, $meta, $filas),
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', ReportesUtil::nombreArchivo($rep['titulo'], 'xlsx'));
    } else {
        responderJson(armarPantalla($rep, $doc, $meta, (int)$cfg['max_filas_pantalla'], $segundos));
    }
}

/* ======================================================================= apoyo */

/** true si la instalacion es de tienda (cualquier valor distinto de 'HQ' se trata como tienda: lo mas restrictivo). */
function esTienda(array $cfg)
{
    return strtoupper(trim(isset($cfg['instalacion']) ? (string)$cfg['instalacion'] : '')) !== 'HQ';
}

/** Reportes activos que corresponden a la instalacion: en TIENDA solo los marcados 'tienda' => true. */
function reportesVisibles(array $reportes, array $cfg)
{
    $tienda = esTienda($cfg);
    $r = array();
    foreach ($reportes as $id => $rep) {
        if (!empty($rep['activo']) && (!$tienda || !empty($rep['tienda']))) {
            $r[$id] = $rep;
        }
    }
    return $r;
}

/**
 * Tienda de esta instalacion: la de config 'tienda_no' si esta informada; si no, la de la sesion de Prism (storesid).
 * @return array SBS, TIENDA, TEXTO_SBS, TEXTO_TIENDA
 */
function tiendaFija(array $cfg, array $sesionPrism, ReportesDb $db)
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $sql = "SELECT TO_CHAR(s.sbs_no) AS SBS, TO_CHAR(t.store_no) AS TIENDA,
                   s.sbs_no || ' - ' || s.sbs_name AS TEXTO_SBS,
                   t.store_no || ' - ' || t.store_name AS TEXTO_TIENDA
              FROM rps.store t
              JOIN rps.subsidiary s ON s.sid = t.sbs_sid ";
    if (isset($cfg['tienda_no']) && $cfg['tienda_no'] !== null && $cfg['tienda_no'] !== '') {
        if (!ctype_digit((string)$cfg['tienda_no'])) {
            throw new Exception('config.php: tienda_no debe ser numerico.');
        }
        $binds = array('TIENDA_NO' => (string)$cfg['tienda_no'],
            'SBS_SID' => isset($sesionPrism['subsidiarysid']) ? $sesionPrism['subsidiarysid'] : '');
        $filas = $db->consultar($sql . "WHERE t.store_no = :TIENDA_NO
             ORDER BY CASE WHEN TO_CHAR(s.sid) = :SBS_SID THEN 0 ELSE 1 END, s.sbs_no", $binds, 50);
    } else {
        $sid = isset($sesionPrism['storesid']) ? $sesionPrism['storesid'] : '';
        if (!preg_match('/^\d{1,30}$/', $sid)) {
            throw new ReportesError('No se pudo determinar la tienda de la sesion de Prism. '
                . 'Configure tienda_no en reportes/config/config.php.', 422);
        }
        $filas = $db->consultar($sql . "WHERE t.sid = :STORE_SID", array('STORE_SID' => $sid), 5);
    }
    if (!$filas) {
        throw new ReportesError('La tienda de esta instalacion no existe en RPS.STORE.', 422);
    }
    $cache = $filas[0];
    return $cache;
}

/**
 * Deja en TIENDAS solo tiendas activas (RPS.STORE.ACTIVE = 1) de la subsidiaria elegida.
 * Sin tiendas elegidas => todas las activas ($todas = true). Asi todas las queries que usan :TIENDAS
 * trabajan solo con tiendas activas sin tener que repetir la condicion en cada .sql.
 */
function aplicarTiendasActivas(ReportesDb $db, array $valores, &$todas)
{
    $todas = false;
    $sbs = (isset($valores['SBS']) && is_scalar($valores['SBS'])) ? trim((string)$valores['SBS']) : '';
    if (!ctype_digit($sbs)) {
        return $valores; // falta la subsidiaria: lo informa ReportesFiltros::normalizar
    }
    $filas = $db->consultar("SELECT TO_CHAR(t.store_no) AS ID
                               FROM rps.store t
                               JOIN rps.subsidiary s ON s.sid = t.sbs_sid
                              WHERE s.sbs_no = :SBS
                                AND t.active = 1
                              ORDER BY t.store_no", array('SBS' => $sbs), 2000);
    $activas = array();
    foreach ($filas as $f) {
        $activas[] = (string)$f['ID'];
    }

    $pedidas = array();
    if (isset($valores['TIENDAS']) && is_array($valores['TIENDAS'])) {
        foreach ($valores['TIENDAS'] as $t) {
            if (is_scalar($t) && trim((string)$t) !== '') {
                $pedidas[] = trim((string)$t);
            }
        }
    }
    if (!$pedidas) {
        $todas = true;
        $valores['TIENDAS'] = $activas;
    } else {
        $valores['TIENDAS'] = array_values(array_intersect($pedidas, $activas));
    }
    if (!$valores['TIENDAS']) {
        throw new ReportesError($todas ? 'La subsidiaria no tiene tiendas activas.'
            : 'Las tiendas seleccionadas no estan activas.', 422);
    }
    return $valores;
}

/** Reemplaza los valores de Subsidiaria y Tiendas que mande el navegador por los de la tienda fija. */
function aplicarTiendaFija(array $valores, array $fija)
{
    $valores['SBS'] = $fija['SBS'];
    $valores['TIENDAS'] = array($fija['TIENDA']);
    return $valores;
}

/** flag => nombre de tabla, solo para las tablas opcionales que existen en la BBDD. */
function tablasDisponibles(ReportesDb $db, array $cfg)
{
    $r = array();
    if (!empty($cfg['tablas_opcionales'])) {
        foreach ($cfg['tablas_opcionales'] as $flag => $tabla) {
            if ($tabla && $db->existeObjeto($tabla)) {
                $r[$flag] = $tabla;
            }
        }
    }
    return $r;
}

function describirFiltros(array $defs, array $ids, array $valores, array $etiquetas)
{
    $lineas = array();
    foreach ($ids as $id) {
        $d = $defs[$id];
        $txt = '';
        if (isset($etiquetas[$id]) && is_scalar($etiquetas[$id]) && trim($etiquetas[$id]) !== '') {
            $txt = ReportesUtil::limpiarTexto($etiquetas[$id], 300);
        } elseif ($d['tipo'] === 'rango_fecha') {
            if (!empty($valores[$id . '_DESDE'])) {
                $txt = ReportesFormato::fecha($valores[$id . '_DESDE'], ReportesFormato::patronPhp()) . ' al '
                     . ReportesFormato::fecha($valores[$id . '_HASTA'], ReportesFormato::patronPhp());
            }
        } elseif (isset($valores[$id])) {
            $txt = is_array($valores[$id]) ? implode(', ', $valores[$id]) : (string)$valores[$id];
        }
        // 'vacio' en config/filtros.php: texto cuando el filtro no se informa (por defecto "Todos").
        $lineas[] = $d['titulo'] . ': ' . ($txt === '' ? (isset($d['vacio']) ? $d['vacio'] : 'Todos') : $txt);
    }
    return $lineas;
}

/** Version para el visor en pantalla: textos ya formateados y filas limitadas. */
function armarPantalla(array $rep, array $doc, array $meta, $maxFilas, $segundos)
{
    $cols = array();
    foreach ($doc['columnas'] as $c) {
        $cols[] = array('campo' => $c['campo'], 'titulo' => $c['titulo'], 'numero' => ReportesFormato::esNumero($c['tipo']));
    }
    $lineas = array();
    $nFilas = 0;
    $truncado = false;
    foreach ($doc['lineas'] as $l) {
        if ($l['tipo'] === 'fila') {
            if ($nFilas >= $maxFilas) {
                $truncado = true;
                continue;
            }
            $nFilas++;
        } elseif ($truncado && $l['tipo'] !== 'total') {
            continue;
        }
        $lineas[] = lineaPantalla($l, $doc['columnas']);
    }
    $resumenes = array();
    foreach ($doc['resumenes'] as $res) {
        $rc = array();
        foreach ($res['columnas'] as $c) {
            $rc[] = array('campo' => $c['campo'], 'titulo' => $c['titulo'], 'numero' => ReportesFormato::esNumero($c['tipo']));
        }
        $rl = array();
        foreach ($res['lineas'] as $l) {
            $rl[] = lineaPantalla($l, $res['columnas']);
        }
        $resumenes[] = array('titulo' => $res['titulo'], 'columnas' => $rc, 'lineas' => $rl);
    }
    return array('ok' => true, 'titulo' => $meta['titulo'], 'generado' => $meta['generado'], 'filtros' => $meta['filtros'],
        'columnas' => $cols, 'lineas' => $lineas, 'resumenes' => $resumenes, 'filas' => $doc['filas'],
        'truncado' => $truncado, 'max_filas_pantalla' => $maxFilas, 'segundos' => $segundos);
}

function lineaPantalla(array $l, array $columnas)
{
    $out = array('tipo' => $l['tipo']);
    if (isset($l['nivel'])) {
        $out['nivel'] = $l['nivel'];
    }
    if (isset($l['texto'])) {
        $out['texto'] = $l['texto'];
    }
    if ($l['tipo'] !== 'grupo') {
        $celdas = array();
        foreach ($columnas as $c) {
            $v = isset($l['valores'][$c['campo']]) ? $l['valores'][$c['campo']] : '';
            $celdas[] = ($l['tipo'] === 'fila' || array_key_exists($c['campo'], $l['valores']))
                ? ReportesFormato::texto($v, $c['tipo']) : '';
        }
        $out['celdas'] = $celdas;
    }
    return $out;
}

function leerJson()
{
    $txt = file_get_contents('php://input');
    if (strlen($txt) > 200000) {
        throw new ReportesError('Peticion demasiado grande.', 413);
    }
    $datos = json_decode($txt, true);
    if (!is_array($datos)) {
        throw new ReportesError('Peticion no valida (se esperaba JSON).', 400);
    }
    return $datos;
}

function exigirPost()
{
    if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new ReportesError('Metodo no permitido.', 405);
    }
}

function responderJson($datos, $codigo = 200)
{
    if (!headers_sent()) {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
    }
    $json = json_encode($datos, JSON_UNESCAPED_UNICODE | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0));
    echo $json === false ? '{"ok":false,"mensaje":"Error al serializar la respuesta"}' : $json;
}

function enviarArchivo($contenido, $tipo, $nombre)
{
    header('Content-Type: ' . $tipo);
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    header('Content-Length: ' . strlen($contenido));
    echo $contenido;
}
