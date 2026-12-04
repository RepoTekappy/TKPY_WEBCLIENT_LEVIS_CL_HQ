<?php
/**
 * Procesa las plantillas .sql (ver reportes/sql/_LEEME.txt):
 *   {{NOMBRE: texto}} / {{!NOMBRE: texto}}  bloques condicionales
 *   #NOMBRE#                                nombre de tabla opcional
 *   :NOMBRE                                 binds (las listas se expanden a :NOMBRE_0, :NOMBRE_1 ...)
 */
class ReportesPlantilla
{
    /**
     * @param string $sql        texto de la plantilla
     * @param array  $valores    nombre_bind => escalar | array (listas) | null
     * @param array  $presentes  nombre => true para los filtros/flags que tienen valor
     * @param array  $tablas     flag => nombre real de tabla (solo los flags cuya tabla existe)
     * @return array  array($sqlFinal, $binds)
     */
    public static function renderizar($sql, array $valores, array $presentes, array $tablas = array())
    {
        // 1) Bloques condicionales
        $sql = preg_replace_callback('/\{\{(!?)([A-Z0-9_]+):(.*?)\}\}/s', function ($m) use ($presentes) {
            $tiene = !empty($presentes[$m[2]]);
            $incluir = ($m[1] === '!') ? !$tiene : $tiene;
            return $incluir ? $m[3] : '';
        }, $sql);

        // 2) Tablas opcionales
        foreach ($tablas as $flag => $tabla) {
            if (!preg_match('/^[A-Za-z0-9_$#]+(\.[A-Za-z0-9_$#]+)?$/', $tabla)) {
                throw new Exception('Nombre de tabla opcional no valido: ' . $tabla);
            }
            $sql = str_replace('#' . $flag . '#', $tabla, $sql);
        }
        if (preg_match('/#(TABLA_[A-Z0-9_]+)#/', $sql, $m)) {
            throw new ReportesError('El reporte necesita la tabla ' . $m[1] . ', que no existe en esta tienda.', 422);
        }

        // 3) Binds (de mayor a menor largo de nombre para no pisar prefijos)
        $nombres = array_keys($valores);
        usort($nombres, function ($a, $b) { return strlen($b) - strlen($a); });

        $binds = array();
        foreach ($nombres as $nombre) {
            $patron = '/:' . preg_quote($nombre, '/') . '(?![A-Za-z0-9_])/';
            if (!preg_match($patron, $sql)) {
                continue;
            }
            $valor = $valores[$nombre];
            if (is_array($valor)) {
                if (count($valor) == 0) {
                    $valor = array(null); // IN (NULL) -> sin resultados, nunca error de sintaxis
                }
                $lista = array();
                $i = 0;
                foreach ($valor as $v) {
                    $bn = $nombre . '_' . $i++;
                    $lista[] = ':' . $bn;
                    $binds[$bn] = ($v === null) ? null : (string)$v;
                }
                $sql = preg_replace($patron, implode(', ', $lista), $sql);
            } else {
                $binds[$nombre] = ($valor === null) ? null : (string)$valor;
            }
        }
        return array($sql, $binds);
    }
}
