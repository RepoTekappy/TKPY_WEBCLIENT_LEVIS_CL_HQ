<?php
/**
 * Generador de Excel (.xlsx) sin dependencias externas (no requiere la extension zip de PHP).
 *
 * En Excel el reporte se entrega como tabla plana (los campos de agrupacion van como columnas
 * al inicio) para que se pueda filtrar y ordenar; al final va la fila de totales y, si el
 * reporte tiene resumen, una segunda hoja "Resumen".
 */
class ReportesXlsx
{
    // indices de estilo (ver estilos())
    const E_NORMAL = 0, E_CABECERA = 1, E_ENTERO = 2, E_DECIMAL = 3, E_PORC = 4, E_FECHA = 5,
          E_FECHAHORA = 6, E_HORA = 7, E_TITULO = 8, E_TOTAL_TXT = 9, E_TOTAL_NUM = 10, E_TOTAL_DEC = 11;

    public function generar(array $rep, array $doc, array $meta, array $filas)
    {
        // Columnas: campos de agrupacion + columnas del reporte (sin repetir)
        $columnas = array();
        $usados = array();
        if (!empty($doc['grupos'])) {
            foreach ($doc['grupos'] as $g) {
                $campos = isset($g['campos']) ? $g['campos'] : array($g['campo']);
                foreach ($campos as $i => $c) {
                    if (isset($usados[$c])) {
                        continue;
                    }
                    $tipo = isset($g['tipo']) ? $g['tipo'] : 'texto';
                    // 'titulos' da el encabezado de cada campo de un quiebre de varios campos (ej: Colaborador, Nombre)
                    if (isset($g['titulos'][$i])) {
                        $titulo = $g['titulos'][$i];
                    } else {
                        $titulo = count($campos) > 1 ? $g['titulo'] . ' ' . ($i + 1) : $g['titulo'];
                    }
                    foreach ($rep['columnas'] as $rc) {
                        if ($rc['campo'] === $c) {
                            $titulo = $rc['titulo'];
                            $tipo = $rc['tipo'];
                        }
                    }
                    $columnas[] = array('campo' => $c, 'titulo' => $titulo, 'tipo' => $tipo, 'ancho' => 22);
                    $usados[$c] = true;
                }
            }
        }
        foreach ($rep['columnas'] as $c) {
            if (!isset($usados[$c['campo']])) {
                $columnas[] = $c;
                $usados[$c['campo']] = true;
            }
        }

        $plano = !empty($rep['excel_plano']);
        $hojas = array();
        $hojas[] = array('nombre' => 'Reporte', 'xml' => $plano
            ? $this->hojaPlana($rep['columnas'], $filas)
            : $this->hojaPrincipal($columnas, $doc, $meta, $filas, $nFiltro));
        $definidos = $plano ? array() : array($nFiltro);
        if (!$plano && !empty($doc['resumenes'])) {
            $hojas[] = array('nombre' => 'Resumen', 'xml' => $this->hojaResumen($doc['resumenes'], $meta));
        }
        return $this->empaquetar($hojas, $definidos);
    }

    private function hojaPrincipal(array $columnas, array $doc, array $meta, array $filas, &$rangoFiltro)
    {
        $f = array();  // filas xml
        $r = 1;
        $f[] = $this->fila($r++, array($this->celdaTexto('A', $meta['titulo'], self::E_TITULO)));
        $f[] = $this->fila($r++, array($this->celdaTexto('A', $meta['empresa'] . ' - Generado: ' . $meta['generado']
            . (!empty($meta['usuario']) ? ' - Usuario: ' . $meta['usuario'] : ''), self::E_NORMAL)));
        foreach ($meta['filtros'] as $txt) {
            $f[] = $this->fila($r++, array($this->celdaTexto('A', $txt, self::E_NORMAL)));
        }
        $r++;
        $filaCab = $r;
        $celdas = array();
        foreach ($columnas as $i => $c) {
            $celdas[] = $this->celdaTexto($this->col($i), $c['titulo'], self::E_CABECERA);
        }
        $f[] = $this->fila($r++, $celdas);

        $totales = array();
        foreach ($filas as $dato) {
            $celdas = array();
            foreach ($columnas as $i => $c) {
                $v = isset($dato[$c['campo']]) ? $dato[$c['campo']] : null;
                $celdas[] = $this->celdaValor($this->col($i) . $r, $v, $c['tipo']);
                if (!empty($c['total']) && is_numeric($v)) {
                    $totales[$c['campo']] = (isset($totales[$c['campo']]) ? $totales[$c['campo']] : 0) + (float)$v;
                }
            }
            $f[] = '<row r="' . $r . '">' . implode('', $celdas) . '</row>';
            $r++;
        }
        $ultimaDato = max($r - 1, $filaCab);

        if (!$filas) {
            $f[] = $this->fila($r++, array($this->celdaTexto('A', 'No se encontraron datos para los filtros seleccionados.', self::E_NORMAL)));
        } elseif ($totales) {
            $celdas = array($this->celdaTexto('A' . $r, 'Total general', self::E_TOTAL_TXT));
            foreach ($columnas as $i => $c) {
                if (isset($totales[$c['campo']]) && $i > 0) {
                    $estilo = $c['tipo'] === 'decimal' ? self::E_TOTAL_DEC : self::E_TOTAL_NUM;
                    $celdas[] = '<c r="' . $this->col($i) . $r . '" s="' . $estilo . '"><v>' . $this->numero($totales[$c['campo']]) . '</v></c>';
                }
            }
            $f[] = '<row r="' . $r . '">' . implode('', $celdas) . '</row>';
            $r++;
        }

        $ultimaCol = $this->col(count($columnas) - 1);
        $rangoFiltro = '$A$' . $filaCab . ':$' . $ultimaCol . '$' . $ultimaDato;

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $filaCab . '" topLeftCell="A' . ($filaCab + 1)
            . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . $this->anchosColumnas($columnas)
            . '<sheetData>' . implode('', $f) . '</sheetData>';
        if ($filas) {
            $xml .= '<autoFilter ref="A' . $filaCab . ':' . $ultimaCol . $ultimaDato . '"/>';
        }
        $xml .= '</worksheet>';
        return $xml;
    }

    /**
     * Hoja con solo la tabla, como el Excel de VyV: encabezado en la fila 1 y los datos desde la fila 2,
     * sin titulo, filtros aplicados, totales ni columnas de agrupacion. Sirve directo para BUSCARV.
     */
    private function hojaPlana(array $columnas, array $filas)
    {
        $f = array();
        $celdas = array();
        foreach ($columnas as $i => $c) {
            $celdas[] = $this->celdaTexto($this->col($i), $c['titulo'], self::E_CABECERA);
        }
        $f[] = $this->fila(1, $celdas);
        $r = 2;
        foreach ($filas as $dato) {
            $celdas = array();
            foreach ($columnas as $i => $c) {
                $v = isset($dato[$c['campo']]) ? $dato[$c['campo']] : null;
                $celdas[] = $this->celdaValor($this->col($i) . $r, $v, $c['tipo']);
            }
            $f[] = '<row r="' . $r . '">' . implode('', $celdas) . '</row>';
            $r++;
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:' . $this->col(count($columnas) - 1) . max(1, $r - 1) . '"/>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . $this->anchosColumnas($columnas)
            . '<sheetData>' . implode('', $f) . '</sheetData></worksheet>';
    }

    /** Hoja "Resumen" con todos los cuadros resumen del reporte, uno debajo del otro. */
    private function hojaResumen(array $resumenes, array $meta)
    {
        $f = array();
        $r = 1;
        $f[] = $this->fila($r++, array($this->celdaTexto('A', $meta['titulo'] . ' - Resumen', self::E_TITULO)));
        $anchos = array();
        foreach ($resumenes as $res) {
            $r++;
            $f[] = $this->fila($r++, array($this->celdaTexto('A', $res['titulo'], self::E_TOTAL_TXT)));
            $celdas = array();
            foreach ($res['columnas'] as $i => $c) {
                $celdas[] = $this->celdaTexto($this->col($i), $c['titulo'], self::E_CABECERA);
                if (!isset($anchos[$i]) || $anchos[$i]['ancho'] < $c['ancho']) {
                    $anchos[$i] = $c;
                }
            }
            $f[] = $this->fila($r++, $celdas);
            foreach ($res['lineas'] as $l) {
                $celdas = array();
                foreach ($res['columnas'] as $i => $c) {
                    $ref = $this->col($i) . $r;
                    $v = isset($l['valores'][$c['campo']]) ? $l['valores'][$c['campo']] : null;
                    if ($l['tipo'] === 'total') {
                        if ($i == 0) {
                            $celdas[] = $this->celdaTexto($ref, $l['texto'], self::E_TOTAL_TXT, true);
                        } elseif (ReportesFormato::esNumero($c['tipo'])) {
                            $celdas[] = '<c r="' . $ref . '" s="' . self::E_TOTAL_NUM . '"><v>' . $this->numero($v) . '</v></c>';
                        } else {
                            $celdas[] = $this->celdaTexto($ref, (string)$v, self::E_TOTAL_TXT, true);
                        }
                    } else {
                        $celdas[] = $this->celdaValor($ref, $v, $c['tipo']);
                    }
                }
                $f[] = '<row r="' . $r . '">' . implode('', $celdas) . '</row>';
                $r++;
            }
        }
        ksort($anchos);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $this->anchosColumnas(array_values($anchos))
            . '<sheetData>' . implode('', $f) . '</sheetData></worksheet>';
    }

    /* ----------------------------------------------------------------- celdas */

    private function fila($r, array $celdas)
    {
        // las celdas creadas con columna sola ('A') se completan con el numero de fila
        $out = '';
        foreach ($celdas as $c) {
            $out .= preg_replace('/ r="([A-Z]+)"/', ' r="${1}' . $r . '"', $c);
        }
        return '<row r="' . $r . '">' . $out . '</row>';
    }

    private function celdaTexto($ref, $texto, $estilo, $refCompleta = false)
    {
        return '<c r="' . $ref . '" t="inlineStr" s="' . $estilo . '"><is><t xml:space="preserve">'
            . ReportesUtil::xml($texto) . '</t></is></c>';
    }

    private function celdaValor($ref, $v, $tipo)
    {
        if ($v === null || $v === '') {
            return '';
        }
        switch ($tipo) {
            case 'numero':
                // Folios y codigos: numero real (para BUSCARV y para que Excel no avise "numero almacenado como
                // texto"), sin separador de miles. Si tiene ceros a la izquierda o no es entero, queda como texto.
                $s = trim((string)$v);
                if (preg_match('/^-?(0|[1-9]\d{0,14})$/', $s)) {
                    return '<c r="' . $ref . '"><v>' . $s . '</v></c>';
                }
                break;
            case 'entero':
            case 'moneda':
                if (is_numeric($v)) {
                    return '<c r="' . $ref . '" s="' . self::E_ENTERO . '"><v>' . $this->numero($v) . '</v></c>';
                }
                break;
            case 'decimal':
                if (is_numeric($v)) {
                    return '<c r="' . $ref . '" s="' . self::E_DECIMAL . '"><v>' . $this->numero($v) . '</v></c>';
                }
                break;
            case 'porcentaje':
                if (is_numeric($v)) {
                    return '<c r="' . $ref . '" s="' . self::E_PORC . '"><v>' . $this->numero($v) . '</v></c>';
                }
                break;
            case 'fecha':
            case 'fechahora':
            case 'hora':
                $serial = $this->serialFecha($v);
                if ($serial !== null) {
                    $estilo = $tipo === 'fecha' ? self::E_FECHA : ($tipo === 'hora' ? self::E_HORA : self::E_FECHAHORA);
                    return '<c r="' . $ref . '" s="' . $estilo . '"><v>' . $serial . '</v></c>';
                }
                break;
        }
        return $this->celdaTexto($ref, $v, self::E_NORMAL);
    }

    private function numero($v)
    {
        $n = (float)$v;
        return (floor($n) == $n && abs($n) < 1e15) ? sprintf('%.0F', $n) : rtrim(rtrim(sprintf('%.6F', $n), '0'), '.');
    }

    /** 'YYYY-MM-DD HH:MI:SS' -> numero de serie de Excel */
    private function serialFecha($v)
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?/', trim((string)$v), $m)) {
            return null;
        }
        $dias = gregoriantojd_compat((int)$m[2], (int)$m[3], (int)$m[1]) - gregoriantojd_compat(12, 30, 1899);
        $seg = (isset($m[4]) ? (int)$m[4] : 0) * 3600 + (isset($m[5]) ? (int)$m[5] : 0) * 60 + (isset($m[6]) ? (int)$m[6] : 0);
        return rtrim(rtrim(sprintf('%.8F', $dias + $seg / 86400), '0'), '.');
    }

    private function col($i)
    {
        $s = '';
        $i++;
        while ($i > 0) {
            $m = ($i - 1) % 26;
            $s = chr(65 + $m) . $s;
            $i = (int)(($i - $m) / 26);
        }
        return $s;
    }

    private function anchosColumnas(array $columnas)
    {
        $xml = '<cols>';
        foreach ($columnas as $i => $c) {
            $w = isset($c['ancho']) ? max(8, min(60, $c['ancho'] * 1.1 + 4)) : 14;
            if (in_array($c['tipo'], array('fecha', 'fechahora'), true)) {
                $w = max($w, 17);
            }
            $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . round($w, 1) . '" customWidth="1"/>';
        }
        return $xml . '</cols>';
    }

    /* ------------------------------------------------------------- paquete */

    private function empaquetar(array $hojas, array $rangosFiltro)
    {
        $archivos = array();
        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        foreach ($hojas as $i => $h) {
            $ct .= '<Override PartName="/xl/worksheets/sheet' . ($i + 1) . '.xml" '
                . 'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $ct .= '</Types>';
        $archivos['[Content_Types].xml'] = $ct;

        $archivos['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($hojas as $i => $h) {
            $n = $i + 1;
            $wb .= '<sheet name="' . ReportesUtil::xml($h['nombre']) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
            $rels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
            $archivos['xl/worksheets/sheet' . $n . '.xml'] = $h['xml'];
        }
        $wb .= '</sheets>';
        if (!empty($rangosFiltro[0])) {
            $wb .= '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">'
                . "'Reporte'!" . $rangosFiltro[0] . '</definedName></definedNames>';
        }
        $wb .= '</workbook>';
        $n = count($hojas) + 1;
        $rels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
        $archivos['xl/workbook.xml'] = $wb;
        $archivos['xl/_rels/workbook.xml.rels'] = $rels;
        $archivos['xl/styles.xml'] = $this->estilos();

        return self::zip($archivos);
    }

    private function estilos()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="5">'
            . '<numFmt numFmtId="164" formatCode="#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="166" formatCode="' . ReportesUtil::xml(ReportesFormato::patronExcel()) . '"/>'
            . '<numFmt numFmtId="167" formatCode="' . ReportesUtil::xml(ReportesFormato::patronExcel()) . ' hh:mm"/>'
            . '<numFmt numFmtId="168" formatCode="#,##0.00&quot; %&quot;"/>'
            . '</numFmts>'
            . '<fonts count="3">'
            . '<font><sz val="10"/><name val="Calibri"/><family val="2"/></font>'
            . '<font><b/><sz val="10"/><name val="Calibri"/><family val="2"/></font>'
            . '<font><b/><sz val="14"/><name val="Calibri"/><family val="2"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFD9E1F2"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left/><right/><top style="thin"><color auto="1"/></top><bottom/><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="12">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'                                   // 0 normal
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'      // 1 cabecera
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'          // 2 entero
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'          // 3 decimal
            . '<xf numFmtId="168" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'          // 4 porcentaje
            . '<xf numFmtId="166" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'          // 5 fecha
            . '<xf numFmtId="167" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'          // 6 fecha hora
            . '<xf numFmtId="21" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'           // 7 hora
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'                    // 8 titulo
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"/>'    // 9 total texto
            . '<xf numFmtId="164" fontId="1" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>' // 10
            . '<xf numFmtId="165" fontId="1" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>' // 11
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    /** ZIP minimo (deflate si zlib esta disponible, si no "store"). */
    public static function zip(array $archivos)
    {
        $datos = '';
        $central = '';
        $n = 0;
        $t = getdate();
        $dosHora = ($t['hours'] << 11) | ($t['minutes'] << 5) | (int)($t['seconds'] / 2);
        $dosFecha = (($t['year'] - 1980) << 9) | ($t['mon'] << 5) | $t['mday'];
        foreach ($archivos as $nombre => $contenido) {
            $crc = crc32($contenido);
            $largo = strlen($contenido);
            $metodo = 0;
            $comprimido = $contenido;
            if (function_exists('gzdeflate')) {
                $c = gzdeflate($contenido, 6);
                if ($c !== false) {
                    $comprimido = $c;
                    $metodo = 8;
                }
            }
            $largoC = strlen($comprimido);
            $offset = strlen($datos);
            $datos .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, $metodo, $dosHora, $dosFecha, $crc, $largoC, $largo, strlen($nombre), 0)
                . $nombre . $comprimido;
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, $metodo, $dosHora, $dosFecha, $crc, $largoC, $largo,
                    strlen($nombre), 0, 0, 0, 0, 0, $offset) . $nombre;
            $n++;
        }
        return $datos . $central . pack('VvvvvVVv', 0x06054b50, 0, 0, $n, $n, strlen($central), strlen($datos), 0);
    }
}

/** Dia juliano sin depender de la extension calendar. */
function gregoriantojd_compat($mes, $dia, $anio)
{
    $a = (int)((14 - $mes) / 12);
    $y = $anio + 4800 - $a;
    $m = $mes + 12 * $a - 3;
    return $dia + (int)((153 * $m + 2) / 5) + 365 * $y + (int)($y / 4) - (int)($y / 100) + (int)($y / 400) - 32045;
}
