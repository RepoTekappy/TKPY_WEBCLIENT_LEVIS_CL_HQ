<?php
/**
 * Generador de PDF sin dependencias externas (reemplaza la salida PDF de Crystal Reports).
 * Usa las fuentes estandar Helvetica / Helvetica-Bold (WinAnsiEncoding), por lo que no requiere
 * instalar librerias ni fuentes en las tiendas.
 */
class ReportesPdf
{
    private $ancho;
    private $alto;
    private $margen = 28;
    private $paginas = array();
    private $contenido = '';
    private $y = 0;              // posicion vertical medida desde arriba
    private $anchos = array();   // ancho de cada columna (pt)
    private $tam = 7;            // tamano de letra de la tabla
    private $meta = array();
    private $columnas = array();

    private static $w = array(
        32 => 278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015,
        667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722,
        667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333,
        556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333,
        500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    );

    /**
     * @param array $rep  definicion del reporte
     * @param array $doc  resultado de ReportesLayout::armar
     * @param array $meta empresa, titulo, generado, usuario, filtros (lista de textos)
     */
    public function generar(array $rep, array $doc, array $meta)
    {
        $horizontal = (isset($rep['orientacion']) && strtoupper($rep['orientacion']) === 'L');
        $this->ancho = $horizontal ? 841.89 : 595.28;
        $this->alto = $horizontal ? 595.28 : 841.89;
        $this->meta = $meta;
        // letra de la tabla mas chica en reportes con muchas columnas (ej: Ventas x Medio de Pago)
        if (!empty($rep['letra_pdf'])) {
            $this->tam = (float)$rep['letra_pdf'];
        }
        $this->columnas = $doc['columnas'];
        $this->anchos = $this->calcularAnchos($this->columnas, $this->ancho - 2 * $this->margen);

        $this->nuevaPagina(true);

        if ($doc['filas'] == 0) {
            $this->texto($this->margen, $this->y + 6, 'No se encontraron datos para los filtros seleccionados.', false, 9);
        }

        foreach ($doc['lineas'] as $l) {
            $this->dibujarLinea($l, $this->columnas, $this->anchos);
        }

        foreach ($doc['resumenes'] as $res) {
            $anchoRes = min($this->ancho - 2 * $this->margen, 120 + 75 * (count($res['columnas']) - 1));
            $anchosRes = $this->calcularAnchos($res['columnas'], $anchoRes);
            $this->espacio(14 + 12 + 11 * 3);
            $this->y += 10;
            $this->texto($this->margen, $this->y, $res['titulo'], true, 9);
            $this->y += 13;
            $this->cabeceraTabla($res['columnas'], $anchosRes);
            foreach ($res['lineas'] as $l) {
                $this->dibujarLinea($l, $res['columnas'], $anchosRes, false);
            }
        }

        $this->paginas[] = $this->contenido;
        return $this->armarArchivo();
    }

    /* ---------------------------------------------------------------- dibujo */

    private function nuevaPagina($conCabeceraTabla)
    {
        if ($this->contenido !== '') {
            $this->paginas[] = $this->contenido;
        }
        $this->contenido = '';
        $m = $this->margen;
        $this->y = $m;

        // Encabezado
        $this->texto($m, $this->y, $this->meta['empresa'], false, 8);
        $der = 'Generado: ' . $this->meta['generado'];
        $this->texto($this->ancho - $m - $this->anchoTexto($der, false, 8), $this->y, $der, false, 8);
        $this->y += 12;
        $this->texto($m, $this->y, $this->meta['titulo'], true, 13);
        if (!empty($this->meta['usuario'])) {
            $u = 'Usuario: ' . $this->meta['usuario'];
            $this->texto($this->ancho - $m - $this->anchoTexto($u, false, 8), $this->y + 3, $u, false, 8);
        }
        $this->y += 17;
        foreach ($this->meta['filtros'] as $f) {
            $this->texto($m, $this->y, $this->ajustar($f, $this->ancho - 2 * $m, false, 7.5), false, 7.5);
            $this->y += 10;
        }
        $this->y += 2;
        $this->linea($m, $this->y, $this->ancho - $m, $this->y, 0.8);
        $this->y += 5;

        if ($conCabeceraTabla) {
            $this->cabeceraTabla($this->columnas, $this->anchos);
        }
    }

    private function cabeceraTabla(array $columnas, array $anchos)
    {
        $alto = 13;
        $this->rect($this->margen, $this->y, array_sum($anchos), $alto, 0.82);
        $x = $this->margen;
        foreach ($columnas as $i => $c) {
            $this->celda($x, $this->y + 3, $anchos[$i], $c['titulo'], true, ReportesFormato::esNumero($c['tipo']));
            $x += $anchos[$i];
        }
        $this->y += $alto + 1;
    }

    private function dibujarLinea(array $l, array $columnas, array $anchos, $repetirCabecera = true)
    {
        $alto = ($l['tipo'] === 'fila') ? 10.5 : 12.5;
        if ($this->y + $alto > $this->alto - $this->margen - 14) {
            $this->nuevaPagina(false);
            $this->cabeceraTabla($columnas, $anchos);
        }
        $total = array_sum($anchos);
        $x0 = $this->margen;

        if ($l['tipo'] === 'grupo') {
            $sangria = $l['nivel'] * 8;
            $gris = $l['nivel'] == 0 ? 0.90 : 0.95;
            $this->rect($x0 + $sangria, $this->y, $total - $sangria, $alto, $gris);
            $this->texto($x0 + $sangria + 3, $this->y + 3, $this->ajustar($l['texto'], $total - $sangria - 6, true, $this->tam + 0.5), true, $this->tam + 0.5);
            $this->y += $alto;
            return;
        }

        $negrita = ($l['tipo'] !== 'fila');
        if ($l['tipo'] === 'total') {
            $this->rect($x0, $this->y, $total, $alto, 0.85);
        } elseif ($l['tipo'] === 'subtotal') {
            $this->linea($x0, $this->y, $x0 + $total, $this->y, 0.4);
        }

        $x = $x0;
        $etiquetaPuesta = false;
        foreach ($columnas as $i => $c) {
            $campo = $c['campo'];
            $num = ReportesFormato::esNumero($c['tipo']);
            $txt = '';
            if ($l['tipo'] === 'fila') {
                $txt = ReportesFormato::texto(isset($l['valores'][$campo]) ? $l['valores'][$campo] : '', $c['tipo']);
            } elseif (array_key_exists($campo, $l['valores'])) {
                $txt = ReportesFormato::texto($l['valores'][$campo], $c['tipo']);
            }
            if ($l['tipo'] !== 'fila' && !$etiquetaPuesta && !$num) {
                // La etiqueta del subtotal ocupa las columnas de texto iniciales
                $anchoEtiqueta = 0;
                for ($j = $i; $j < count($columnas) && !ReportesFormato::esNumero($columnas[$j]['tipo'])
                     && !array_key_exists($columnas[$j]['campo'], $l['valores']); $j++) {
                    $anchoEtiqueta += $anchos[$j];
                }
                if ($anchoEtiqueta > 0) {
                    $this->celda($x, $this->y + 2.5, $anchoEtiqueta, $l['texto'], true, false);
                    $etiquetaPuesta = true;
                }
            }
            if ($txt !== '') {
                $this->celda($x, $this->y + ($l['tipo'] === 'fila' ? 2 : 2.5), $anchos[$i], $txt, $negrita, $num);
            }
            $x += $anchos[$i];
        }
        if ($l['tipo'] !== 'fila' && !$etiquetaPuesta) {
            $this->celda($x0, $this->y + 2.5, $anchos[0], $l['texto'], true, false);
        }
        $this->y += $alto;
    }

    private function espacio($alto)
    {
        if ($this->y + $alto > $this->alto - $this->margen - 14) {
            $this->nuevaPagina(false);
        }
    }

    private function celda($x, $yTop, $ancho, $texto, $negrita, $derecha)
    {
        $pad = 2;
        $t = $this->ajustar($texto, $ancho - 2 * $pad, $negrita, $this->tam);
        $tx = $derecha ? $x + $ancho - $pad - $this->anchoTexto($t, $negrita, $this->tam) : $x + $pad;
        $this->texto($tx, $yTop, $t, $negrita, $this->tam);
    }

    private function calcularAnchos(array $columnas, $disponible)
    {
        $suma = 0;
        foreach ($columnas as $c) {
            $suma += isset($c['ancho']) ? $c['ancho'] : 10;
        }
        $r = array();
        foreach ($columnas as $i => $c) {
            $r[$i] = $disponible * (isset($c['ancho']) ? $c['ancho'] : 10) / max($suma, 1);
        }
        return $r;
    }

    /* ------------------------------------------------------------- primitivas */

    private function texto($x, $yTop, $texto, $negrita, $tam)
    {
        $s = $this->escapar(ReportesUtil::aWin1252($texto));
        $yPdf = $this->alto - $yTop - $tam;
        $this->contenido .= sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $negrita ? 'F2' : 'F1', $tam, $x, $yPdf, $s);
    }

    private function rect($x, $yTop, $w, $h, $gris)
    {
        $this->contenido .= sprintf("%.2F g %.2F %.2F %.2F %.2F re f 0 g\n", $gris, $x, $this->alto - $yTop - $h, $w, $h);
    }

    private function linea($x1, $yTop1, $x2, $yTop2, $grosor)
    {
        $this->contenido .= sprintf("%.2F w %.2F %.2F m %.2F %.2F l S\n", $grosor, $x1, $this->alto - $yTop1, $x2, $this->alto - $yTop2);
    }

    private function anchoTexto($texto, $negrita, $tam)
    {
        $s = ReportesUtil::aWin1252($texto);
        $total = 0;
        $n = strlen($s);
        for ($i = 0; $i < $n; $i++) {
            $o = ord($s[$i]);
            $total += isset(self::$w[$o]) ? self::$w[$o] : 556;
        }
        return $total * $tam / 1000 * ($negrita ? 1.08 : 1.0);
    }

    /** Recorta el texto con "..." para que quepa en el ancho dado. */
    private function ajustar($texto, $ancho, $negrita, $tam)
    {
        $texto = (string)$texto;
        if ($this->anchoTexto($texto, $negrita, $tam) <= $ancho) {
            return $texto;
        }
        $largo = function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
        while ($largo > 0) {
            $largo--;
            $corto = (function_exists('mb_substr') ? mb_substr($texto, 0, $largo, 'UTF-8') : substr($texto, 0, $largo)) . '...';
            if ($this->anchoTexto($corto, $negrita, $tam) <= $ancho) {
                return $corto;
            }
        }
        return '';
    }

    private function escapar($s)
    {
        return str_replace(array('\\', '(', ')', "\r", "\n"), array('\\\\', '\\(', '\\)', ' ', ' '), $s);
    }

    /* --------------------------------------------------------- archivo final */

    private function armarArchivo()
    {
        $total = count($this->paginas);
        $m = $this->margen;
        foreach ($this->paginas as $i => $c) {
            $pie = 'Pagina ' . ($i + 1) . ' de ' . $total;
            $yPie = $this->alto - $m + 4;
            $c .= sprintf("0.5 w %.2F %.2F m %.2F %.2F l S\n", $m, $this->alto - $yPie + 4, $this->ancho - $m, $this->alto - $yPie + 4);
            $c .= sprintf("BT /F1 7 Tf %.2F %.2F Td (%s) Tj ET\n", $m, $this->alto - $yPie - 7, $this->escapar('Reportes Prism - ' . ReportesUtil::aWin1252($this->meta['titulo'])));
            $c .= sprintf("BT /F1 7 Tf %.2F %.2F Td (%s) Tj ET\n", $this->ancho - $m - $this->anchoTexto($pie, false, 7), $this->alto - $yPie - 7, $pie);
            $this->paginas[$i] = $c;
        }

        $objetos = array();
        $objetos[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = array();
        for ($i = 0; $i < $total; $i++) {
            $kids[] = (5 + 2 * $i) . ' 0 R';
        }
        $objetos[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';
        $objetos[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objetos[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $comprimir = function_exists('gzcompress');
        foreach ($this->paginas as $i => $c) {
            $nPag = 5 + 2 * $i;
            $nCont = $nPag + 1;
            $objetos[$nPag] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', $this->ancho, $this->alto, $nCont);
            $datos = $comprimir ? gzcompress($c, 6) : $c;
            $objetos[$nCont] = '<< /Length ' . strlen($datos) . ($comprimir ? ' /Filter /FlateDecode' : '') . " >>\nstream\n" . $datos . "\nendstream";
        }
        $nInfo = 5 + 2 * $total;
        $objetos[$nInfo] = '<< /Producer (Tekappy Reportes Prism) /Title (' . $this->escapar(ReportesUtil::aWin1252($this->meta['titulo']))
            . ') /CreationDate (D:' . date('YmdHis') . ') >>';

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = array();
        ksort($objetos);
        foreach ($objetos as $n => $o) {
            $offsets[$n] = strlen($pdf);
            $pdf .= $n . " 0 obj\n" . $o . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objetos));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($n = 1; $n <= $max; $n++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$n]);
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R /Info " . $nInfo . " 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }
}
