<?php
/**
 * Valida y normaliza los filtros enviados por el navegador.
 * Nada de lo que llega se concatena al SQL: todo termina como bind variable.
 */
class ReportesFiltros
{
    /**
     * @param array $defs      config/filtros.php
     * @param array $ids       filtros que usa el reporte (o los que se necesitan para un combo)
     * @param array $entrada   valores recibidos: ID => valor | array | array('desde'=>..,'hasta'=>..)
     * @param array $cfg       config general
     * @param bool  $exigirRequeridos
     * @return array array($valores, $presentes)
     */
    public static function normalizar(array $defs, array $ids, array $entrada, array $cfg, $exigirRequeridos = true)
    {
        $valores = array();
        $presentes = array();

        foreach ($ids as $id) {
            if (!isset($defs[$id])) {
                throw new Exception('Filtro no definido: ' . $id);
            }
            $def = $defs[$id];
            $titulo = $def['titulo'];
            $requerido = $exigirRequeridos && !empty($def['requerido']);
            $raw = isset($entrada[$id]) ? $entrada[$id] : null;

            switch ($def['tipo']) {
                case 'select':
                    $v = is_scalar($raw) ? trim((string)$raw) : '';
                    if ($v === '') {
                        if ($requerido) {
                            throw new ReportesError('Debe seleccionar ' . $titulo . '.');
                        }
                        $valores[$id] = null;
                        break;
                    }
                    $valores[$id] = self::validarValor($v, $def, $titulo);
                    $presentes[$id] = true;
                    break;

                case 'multiselect':
                    $lista = array();
                    if (is_array($raw)) {
                        foreach ($raw as $item) {
                            $item = is_scalar($item) ? trim((string)$item) : '';
                            if ($item !== '') {
                                $lista[] = self::validarValor($item, $def, $titulo);
                            }
                        }
                    }
                    $lista = array_values(array_unique($lista));
                    if (count($lista) > 300) {
                        throw new ReportesError('Demasiados valores seleccionados en ' . $titulo . '.');
                    }
                    if (!$lista && $requerido) {
                        throw new ReportesError('Debe seleccionar al menos un valor en ' . $titulo . '.');
                    }
                    $valores[$id] = $lista;
                    if ($lista) {
                        $presentes[$id] = true;
                    }
                    break;

                case 'rango_fecha':
                    $desde = (is_array($raw) && isset($raw['desde'])) ? trim((string)$raw['desde']) : '';
                    $hasta = (is_array($raw) && isset($raw['hasta'])) ? trim((string)$raw['hasta']) : '';
                    if ($desde === '' && $hasta === '') {
                        if ($requerido) {
                            throw new ReportesError('Debe ingresar ' . $titulo . ' (desde y hasta).');
                        }
                        $valores[$id . '_DESDE'] = null;
                        $valores[$id . '_HASTA'] = null;
                        break;
                    }
                    $d1 = self::fecha($desde, $titulo . ' desde');
                    $d2 = self::fecha($hasta, $titulo . ' hasta');
                    if ($d1 > $d2) {
                        throw new ReportesError($titulo . ': la fecha desde no puede ser mayor que la fecha hasta.');
                    }
                    $dias = (int)$d1->diff($d2)->format('%a') + 1;
                    $max = isset($cfg['max_dias_rango']) ? (int)$cfg['max_dias_rango'] : 366;
                    if ($max > 0 && $dias > $max) {
                        throw new ReportesError($titulo . ': el rango maximo permitido es de ' . $max . ' dias.');
                    }
                    $valores[$id . '_DESDE'] = $d1->format('Y-m-d');
                    $valores[$id . '_HASTA'] = $d2->format('Y-m-d');
                    $presentes[$id] = true;
                    break;

                case 'texto':
                    $v = ReportesUtil::limpiarTexto($raw, 50);
                    if ($v === '') {
                        if ($requerido) {
                            throw new ReportesError('Debe ingresar ' . $titulo . '.');
                        }
                        $valores[$id] = null;
                        break;
                    }
                    $valores[$id] = $v;
                    $presentes[$id] = true;
                    break;

                default:
                    throw new Exception('Tipo de filtro no soportado: ' . $def['tipo']);
            }
        }
        return array($valores, $presentes);
    }

    private static function validarValor($v, array $def, $titulo)
    {
        $valida = isset($def['valida']) ? $def['valida'] : 'texto';
        if ($valida === 'numero') {
            if (!preg_match('/^-?\d{1,20}$/', $v)) {
                throw new ReportesError('Valor no valido en ' . $titulo . '.');
            }
            return $v;
        }
        // Si el filtro tiene opciones fijas, el valor debe ser una de ellas.
        if (isset($def['opciones'])) {
            foreach ($def['opciones'] as $op) {
                if ((string)$op['ID'] === $v) {
                    return $v;
                }
            }
            throw new ReportesError('Valor no valido en ' . $titulo . '.');
        }
        return ReportesUtil::limpiarTexto($v, 100);
    }

    private static function fecha($texto, $titulo)
    {
        $d = DateTime::createFromFormat('!Y-m-d', $texto);
        $errores = DateTime::getLastErrors();
        if (!$d || ($errores && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))
            || $d->format('Y-m-d') !== $texto) {
            throw new ReportesError('Fecha no valida en ' . $titulo . ' (formato AAAA-MM-DD).');
        }
        return $d;
    }
}
