<?php
/**
 * Arma la estructura del reporte (quiebres, subtotales, total general y resumen) a partir de
 * las filas de la consulta y la definicion de config/reportes.php. La usan los tres formatos
 * de salida (pantalla, PDF y Excel) para que todos muestren lo mismo.
 *
 * Lineas generadas:
 *   array('tipo' => 'grupo',    'nivel' => n, 'texto' => 'Tienda: 1 - Centro')
 *   array('tipo' => 'fila',     'valores' => array(campo => valor crudo))
 *   array('tipo' => 'subtotal', 'nivel' => n, 'texto' => 'Total Tienda 1 - Centro', 'valores' => array(...))
 *   array('tipo' => 'total',    'texto' => 'Total general', 'valores' => array(...))
 */
class ReportesLayout
{
    public static function armar(array $rep, array $filas)
    {
        $columnas = $rep['columnas'];
        $grupos = isset($rep['agrupar']) ? $rep['agrupar'] : array();
        $camposTotal = array();
        foreach ($columnas as $c) {
            if (!empty($c['total'])) {
                $camposTotal[] = $c['campo'];
            }
        }

        $lineas = array();
        $actual = array();                 // nivel => clave del grupo abierto
        $etiquetas = array();              // nivel => texto del grupo abierto
        $acum = array();                   // nivel => totales
        $general = self::ceros($camposTotal);
        $nGrupos = count($grupos);

        foreach ($filas as $f) {
            // Detecta el primer nivel que cambia
            $cambio = -1;
            for ($n = 0; $n < $nGrupos; $n++) {
                $clave = self::claveGrupo($grupos[$n], $f);
                if (!array_key_exists($n, $actual) || $actual[$n] !== $clave) {
                    $cambio = $n;
                    break;
                }
            }
            if ($cambio >= 0) {
                // Cierra subtotales desde el nivel mas profundo hasta el que cambio
                for ($n = $nGrupos - 1; $n >= $cambio; $n--) {
                    if (array_key_exists($n, $actual)) {
                        if ($camposTotal) {
                            $lineas[] = array('tipo' => 'subtotal', 'nivel' => $n,
                                'texto' => 'Total ' . $etiquetas[$n], 'valores' => $acum[$n]);
                        }
                        unset($actual[$n]);
                    }
                }
                // Abre los nuevos grupos
                for ($n = $cambio; $n < $nGrupos; $n++) {
                    $actual[$n] = self::claveGrupo($grupos[$n], $f);
                    $etiquetas[$n] = self::etiquetaGrupo($grupos[$n], $f);
                    $acum[$n] = self::ceros($camposTotal);
                    $lineas[] = array('tipo' => 'grupo', 'nivel' => $n,
                        'texto' => $grupos[$n]['titulo'] . ': ' . $etiquetas[$n]);
                }
            }

            $lineas[] = array('tipo' => 'fila', 'valores' => $f);

            foreach ($camposTotal as $campo) {
                $v = isset($f[$campo]) && is_numeric($f[$campo]) ? (float)$f[$campo] : 0;
                $general[$campo] += $v;
                for ($n = 0; $n < $nGrupos; $n++) {
                    $acum[$n][$campo] += $v;
                }
            }
        }

        for ($n = $nGrupos - 1; $n >= 0; $n--) {
            if (array_key_exists($n, $actual) && $camposTotal) {
                $lineas[] = array('tipo' => 'subtotal', 'nivel' => $n,
                    'texto' => 'Total ' . $etiquetas[$n], 'valores' => $acum[$n]);
            }
        }
        if ($camposTotal && $filas) {
            $lineas[] = array('tipo' => 'total', 'texto' => 'Total general', 'valores' => $general);
        }

        return array(
            'columnas' => $columnas,
            'grupos'   => $grupos,
            'lineas'   => $lineas,
            'resumenes' => self::resumenes($rep, $filas),
            'filas'    => count($filas),
        );
    }

    /**
     * Cuadros finales agrupados por un campo (ej: por medio de pago). 'resumen' puede ser un cuadro o
     * una lista de cuadros. Cada cuadro:
     *   titulo, por (campo de agrupacion), titulo_por (opcional), texto_total (opcional, por defecto "Total")
     *   columnas: 'CAMPO' (suma, toma titulo/tipo de la columna del reporte) o
     *             array('campo','titulo','tipo','calculo' => suma | contar | min | max)
     *             contar = cantidad de valores distintos del campo (ej: documentos distintos).
     *   ordenar_por (opcional): columna del cuadro por la que se ordena de mayor a menor (si no, orden natural)
     *   limite (opcional): deja solo los N primeros (ej: los 20 productos mas vendidos); el total es el de esos N.
     */
    private static function resumenes(array $rep, array $filas)
    {
        if (empty($rep['resumen']) || !$filas) {
            return array();
        }
        $defs = isset($rep['resumen']['por']) ? array($rep['resumen']) : $rep['resumen'];
        $r = array();
        foreach ($defs as $def) {
            $r[] = self::resumen($rep, $def, $filas);
        }
        return $r;
    }

    private static function resumen(array $rep, array $def, array $filas)
    {
        $por = $def['por'];
        $columnas = array();
        $colPor = array('campo' => $por, 'titulo' => isset($def['titulo_por']) ? $def['titulo_por'] : $por,
            'tipo' => 'texto', 'ancho' => 30);
        foreach ($rep['columnas'] as $c) {
            if ($c['campo'] === $por) {
                $colPor = $c;
                if (isset($def['titulo_por'])) {
                    $colPor['titulo'] = $def['titulo_por'];
                }
            }
        }
        $columnas[] = $colPor;
        $calc = array();   // clave de salida => calculo
        $origen = array(); // clave de salida => campo de la fila
        foreach ($def['columnas'] as $dc) {
            $dc = is_array($dc) ? $dc : array('campo' => $dc);
            $campo = $dc['campo'];
            $tipoCalc = isset($dc['calculo']) ? $dc['calculo'] : 'suma';
            // el mismo campo puede ir dos veces (ej: folio desde = min, folio hasta = max)
            $clave = isset($calc[$campo]) ? $campo . '__' . $tipoCalc : $campo;
            $col = array('campo' => $campo, 'titulo' => $campo, 'tipo' => 'moneda', 'ancho' => 20);
            foreach ($rep['columnas'] as $c) {
                if ($c['campo'] === $campo) {
                    $col = $c;
                }
            }
            $col['campo'] = $clave;
            $calc[$clave] = $tipoCalc;
            $origen[$clave] = $campo;
            if ($tipoCalc === 'contar') {
                $col['tipo'] = 'entero';
            }
            foreach (array('titulo', 'tipo', 'ancho') as $p) {
                if (isset($dc[$p])) {
                    $col[$p] = $dc[$p];
                }
            }
            $col['total'] = true;
            $columnas[] = $col;
        }

        $datos = array();     // valor de 'por' => clave => acumulado
        $total = array();
        foreach ($filas as $f) {
            $k = isset($f[$por]) ? (string)$f[$por] : '';
            if (!isset($datos[$k])) {
                $datos[$k] = array();
            }
            foreach ($calc as $clave => $tipo) {
                $v = isset($f[$origen[$clave]]) ? $f[$origen[$clave]] : null;
                self::acumular($datos[$k], $clave, $tipo, $v);
                self::acumular($total, $clave, $tipo, $v);
            }
        }
        // Orden natural: "2 - Tienda" antes que "10 - Tienda" (antes se ordenaba como texto)
        ksort($datos, SORT_NATURAL);

        // Ranking: de mayor a menor por una columna del cuadro (a igual valor, orden natural del campo)
        if (!empty($def['ordenar_por']) && isset($calc[$def['ordenar_por']])) {
            $ord = $def['ordenar_por'];
            $valor = array();
            foreach ($datos as $k => $acc) {
                $vr = self::valoresResumen($acc, $calc);
                $valor[(string)$k] = (float)$vr[$ord];
            }
            uksort($datos, function ($a, $b) use ($valor) {
                $va = $valor[(string)$a];
                $vb = $valor[(string)$b];
                return $va == $vb ? strnatcmp((string)$a, (string)$b) : ($va > $vb ? -1 : 1);
            });
        }
        // Solo los N primeros; el total del cuadro es el de esas N lineas (como el resumen de VyV)
        if (!empty($def['limite']) && count($datos) > (int)$def['limite']) {
            $datos = array_slice($datos, 0, (int)$def['limite'], true);
            $total = array();
            foreach ($filas as $f) {
                $k = isset($f[$por]) ? (string)$f[$por] : '';
                if (!isset($datos[$k])) {
                    continue;
                }
                foreach ($calc as $clave => $tipo) {
                    self::acumular($total, $clave, $tipo, isset($f[$origen[$clave]]) ? $f[$origen[$clave]] : null);
                }
            }
        }

        $lineas = array();
        foreach ($datos as $k => $acc) {
            $vals = self::valoresResumen($acc, $calc);
            $vals[$por] = (string)$k;
            $lineas[] = array('tipo' => 'fila', 'valores' => $vals);
        }
        $lineas[] = array('tipo' => 'total', 'texto' => isset($def['texto_total']) ? $def['texto_total'] : 'Total',
            'valores' => self::valoresResumen($total, $calc));

        return array('titulo' => $def['titulo'], 'columnas' => $columnas, 'lineas' => $lineas);
    }

    private static function acumular(array &$acc, $campo, $tipo, $v)
    {
        if ($tipo === 'contar') {
            if ($v !== null && $v !== '') {
                $acc[$campo][(string)$v] = true;
            } elseif (!isset($acc[$campo])) {
                $acc[$campo] = array();
            }
            return;
        }
        if ($tipo === 'min' || $tipo === 'max') {
            if ($v === null || $v === '') {
                return;
            }
            if (!isset($acc[$campo])) {
                $acc[$campo] = $v;
            } else {
                $menor = self::comparar($v, $acc[$campo]) < 0;
                if (($tipo === 'min' && $menor) || ($tipo === 'max' && !$menor)) {
                    $acc[$campo] = $v;
                }
            }
            return;
        }
        if (!isset($acc[$campo])) {
            $acc[$campo] = 0;
        }
        $acc[$campo] += is_numeric($v) ? (float)$v : 0;
    }

    /** Compara numericamente si ambos son numeros (folios), si no como texto. */
    private static function comparar($a, $b)
    {
        if (is_numeric($a) && is_numeric($b)) {
            return ((float)$a < (float)$b) ? -1 : (((float)$a > (float)$b) ? 1 : 0);
        }
        return strcmp((string)$a, (string)$b);
    }

    private static function valoresResumen(array $acc, array $calc)
    {
        $vals = array();
        foreach ($calc as $campo => $tipo) {
            if ($tipo === 'contar') {
                $vals[$campo] = isset($acc[$campo]) ? count($acc[$campo]) : 0;
            } elseif ($tipo === 'min' || $tipo === 'max') {
                $vals[$campo] = isset($acc[$campo]) ? $acc[$campo] : '';
            } else {
                $vals[$campo] = isset($acc[$campo]) ? $acc[$campo] : 0;
            }
        }
        return $vals;
    }

    private static function claveGrupo(array $g, array $f)
    {
        $campos = isset($g['campos']) ? $g['campos'] : array($g['campo']);
        $k = array();
        foreach ($campos as $c) {
            $k[] = isset($f[$c]) ? (string)$f[$c] : '';
        }
        return implode("\x1F", $k);
    }

    private static function etiquetaGrupo(array $g, array $f)
    {
        $campos = isset($g['campos']) ? $g['campos'] : array($g['campo']);
        $tipo = isset($g['tipo']) ? $g['tipo'] : 'texto';
        $k = array();
        foreach ($campos as $c) {
            $v = isset($f[$c]) ? $f[$c] : '';
            if ($v !== '' && $v !== null) {
                $k[] = ReportesFormato::texto($v, $tipo);
            }
        }
        return $k ? implode(' - ', $k) : '(sin dato)';
    }

    private static function ceros(array $campos)
    {
        $r = array();
        foreach ($campos as $c) {
            $r[$c] = 0;
        }
        return $r;
    }
}

/** Formato de valores para pantalla y PDF (estilo Chile: 1.234.567; fecha segun config 'formato_fecha'). */
class ReportesFormato
{
    /** Patron de fecha de config.php (dd, mm, yyyy, yy y separadores / - . o espacio). */
    private static $patron = 'dd/mm/yyyy';

    /** Fija el formato de fecha. Si el patron no es valido se mantiene dd/mm/yyyy. */
    public static function configurar($patron)
    {
        $p = strtolower(trim((string)$patron));
        if (preg_match('/^(dd|mm|yyyy|yy|[\/\-. ])+$/', $p) && strpos($p, 'dd') !== false
            && strpos($p, 'mm') !== false && strpos($p, 'yy') !== false) {
            self::$patron = $p;
        }
    }

    /** Patron para PHP: d/m/Y */
    public static function patronPhp()
    {
        return strtr(self::$patron, array('yyyy' => 'Y', 'yy' => 'y', 'dd' => 'd', 'mm' => 'm'));
    }

    /** Patron para el front (Angular / uib-datepicker-popup): dd/MM/yyyy */
    public static function patronAngular()
    {
        return str_replace('mm', 'MM', self::$patron);
    }

    /** Patron para Excel (numFmt): dd/mm/yyyy */
    public static function patronExcel()
    {
        return self::$patron;
    }

    /** Fecha y hora actual en el formato configurado. */
    public static function ahora()
    {
        return date(self::patronPhp() . ' H:i');
    }

    public static function texto($valor, $tipo)
    {
        if ($valor === null || $valor === '') {
            return '';
        }
        switch ($tipo) {
            case 'entero':
            case 'moneda':
                return is_numeric($valor) ? number_format(round((float)$valor), 0, ',', '.') : (string)$valor;
            case 'decimal':
                return is_numeric($valor) ? number_format((float)$valor, 2, ',', '.') : (string)$valor;
            case 'porcentaje':
                return is_numeric($valor) ? number_format((float)$valor, 2, ',', '.') . ' %' : (string)$valor;
            case 'fecha':
                return self::fecha($valor, self::patronPhp());
            case 'fechahora':
                return self::fecha($valor, self::patronPhp() . ' H:i');
            case 'hora':
                return self::fecha($valor, 'H:i:s');
            default:
                return (string)$valor;
        }
    }

    /** true si la columna se alinea a la derecha */
    public static function esNumero($tipo)
    {
        return in_array($tipo, array('entero', 'moneda', 'decimal', 'porcentaje'), true);
    }

    /** Las fechas llegan de Oracle como 'YYYY-MM-DD HH24:MI:SS' (NLS fijado en ReportesDb). */
    public static function fecha($valor, $formato)
    {
        $v = trim((string)$valor);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?/', $v, $m)) {
            $h = isset($m[4]) ? $m[4] : '00';
            $i = isset($m[5]) ? $m[5] : '00';
            $s = isset($m[6]) ? $m[6] : '00';
            return strtr($formato, array('d' => $m[3], 'm' => $m[2], 'Y' => $m[1], 'y' => substr($m[1], 2),
                'H' => $h, 'i' => $i, 's' => $s));
        }
        return $v;
    }
}
