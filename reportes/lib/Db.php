<?php
/**
 * Acceso de SOLO LECTURA a la BBDD Oracle local de la tienda.
 *
 * Seguridad:
 *  - Solo acepta sentencias SELECT / WITH (sin ';').
 *  - Abre la transaccion con SET TRANSACTION READ ONLY: Oracle rechaza cualquier
 *    INSERT/UPDATE/DELETE/DDL aunque la query lo intentara.
 *  - Todos los valores de filtros viajan como bind variables (sin concatenar SQL).
 *  - Al terminar hace ROLLBACK y cierra la conexion.
 */
class ReportesDb
{
    private $conn = null;

    public function __construct(array $cfg)
    {
        if (!function_exists('oci_connect')) {
            throw new ReportesError('La extension OCI8 de PHP no esta habilitada en este servidor.', 500);
        }
        $this->conn = @oci_connect($cfg['usuario'], $cfg['clave'], $cfg['tns'], $cfg['charset']);
        if (!$this->conn) {
            $e = oci_error();
            throw new ReportesError('No se pudo conectar a la base de datos local: ' . ($e ? $e['message'] : 'sin detalle'), 500);
        }
        @oci_set_module_name($this->conn, 'TEKAPPY_REPORTES');
        @oci_set_client_info($this->conn, 'Reportes Prism (solo lectura)');
        if (!empty($cfg['timeout_consulta_seg']) && function_exists('oci_set_call_timeout')) {
            @oci_set_call_timeout($this->conn, (int)$cfg['timeout_consulta_seg'] * 1000);
        }

        $this->ejecutarControl("ALTER SESSION SET NLS_DATE_FORMAT = 'YYYY-MM-DD HH24:MI:SS'"
            . " NLS_TIMESTAMP_FORMAT = 'YYYY-MM-DD HH24:MI:SS' NLS_TIMESTAMP_TZ_FORMAT = 'YYYY-MM-DD HH24:MI:SS'"
            . " NLS_NUMERIC_CHARACTERS = '.,'");
        $this->ejecutarControl('SET TRANSACTION READ ONLY');
    }

    public function __destruct()
    {
        if ($this->conn) {
            @oci_rollback($this->conn);
            @oci_close($this->conn);
            $this->conn = null;
        }
    }

    /**
     * Ejecuta una consulta y devuelve las filas (arreglo asociativo con nombres en MAYUSCULA).
     * Lanza ReportesError si supera $maxFilas.
     */
    /**
     * Texto para el log: codigo Oracle, posicion donde fallo, el SQL alrededor de esa posicion y los binds.
     * Oracle informa la posicion en 'offset' (0 = sin posicion).
     */
    private static function detalleError($e, $sql, array $binds)
    {
        $msg = $e ? trim($e['message']) : 'sin detalle';
        $offset = ($e && isset($e['offset'])) ? (int)$e['offset'] : 0;
        $txt = 'Oracle: ' . $msg;
        if ($offset > 0) {
            $antes = substr($sql, max(0, $offset - 150), min($offset, 150));
            $despues = substr($sql, $offset, 150);
            $txt .= ' | posicion ' . $offset . ' (linea ' . (substr_count(substr($sql, 0, $offset), "\n") + 1) . ')'
                . ' | SQL: ...' . preg_replace('/\s+/', ' ', $antes) . ' <<AQUI>> ' . preg_replace('/\s+/', ' ', $despues) . '...';
        } else {
            $txt .= ' | SQL (inicio): ' . substr(preg_replace('/\s+/', ' ', $sql), 0, 300) . '...';
        }
        $b = array();
        foreach ($binds as $k => $v) {
            $b[] = ':' . $k . '=' . (is_null($v) ? 'NULL' : "'" . substr((string)$v, 0, 40) . "'");
        }
        return $txt . ' | binds: ' . implode(' ', $b);
    }

    public function consultar($sql, array $binds = array(), $maxFilas = 0)
    {
        self::validarSoloLectura($sql);

        $stmt = @oci_parse($this->conn, $sql);
        if (!$stmt) {
            $e = oci_error($this->conn);
            throw new ReportesErrorDb('Error al preparar la consulta: ' . ($e ? $e['message'] : ''),
                self::detalleError($e, $sql, $binds));
        }
        oci_set_prefetch($stmt, 500);

        $valores = $binds; // copia local: oci_bind_by_name enlaza por referencia
        foreach ($valores as $nombre => $valor) {
            if (!oci_bind_by_name($stmt, ':' . $nombre, $valores[$nombre], -1)) {
                $e = oci_error($stmt);
                throw new Exception('Error al enlazar :' . $nombre . ' ' . ($e ? $e['message'] : ''));
            }
        }

        if (!@oci_execute($stmt, OCI_NO_AUTO_COMMIT)) {
            $e = oci_error($stmt);
            oci_free_statement($stmt);
            throw new ReportesErrorDb('Error al ejecutar la consulta: ' . ($e ? $e['message'] : ''),
                self::detalleError($e, $sql, $binds));
        }

        $filas = array();
        while (($fila = oci_fetch_array($stmt, OCI_ASSOC + OCI_RETURN_NULLS + OCI_RETURN_LOBS)) !== false) {
            $filas[] = $fila;
            if ($maxFilas > 0 && count($filas) > $maxFilas) {
                oci_free_statement($stmt);
                throw new ReportesError('El reporte supera el maximo de ' . number_format($maxFilas, 0, ',', '.')
                    . ' filas. Acote los filtros (por ejemplo, un rango de fechas menor).', 413);
            }
        }
        oci_free_statement($stmt);
        return $filas;
    }

    /**
     * Indica si existe (y es accesible para el usuario conectado) una tabla/vista/sinonimo.
     * $nombre: 'ESQUEMA.TABLA' o 'TABLA'.
     */
    public function existeObjeto($nombre)
    {
        $nombre = strtoupper(trim($nombre));
        // El nombre viene de config.php; igual se valida porque se arma dentro del SQL.
        if (!preg_match('/^[A-Z][A-Z0-9_$#]*(\.[A-Z][A-Z0-9_$#]*)?$/', $nombre)) {
            return false;
        }
        $partes = explode('.', $nombre);
        if (count($partes) == 2) {
            $sql = "SELECT COUNT(*) AS N FROM all_objects WHERE owner = :OWNER AND object_name = :OBJ"
                 . " AND object_type IN ('TABLE', 'VIEW', 'SYNONYM')";
            $filas = $this->consultar($sql, array('OWNER' => $partes[0], 'OBJ' => $partes[1]));
        } else {
            $sql = "SELECT COUNT(*) AS N FROM all_objects WHERE owner = USER AND object_name = :OBJ"
                 . " AND object_type IN ('TABLE', 'VIEW', 'SYNONYM')";
            $filas = $this->consultar($sql, array('OBJ' => $partes[0]));
        }
        if (isset($filas[0]['N']) && (int)$filas[0]['N'] > 0) {
            return true;
        }
        // all_objects puede no mostrarla (permisos via rol, sinonimo publico): se prueba leerla sin traer filas.
        try {
            $this->consultar('SELECT 1 AS N FROM ' . $nombre . ' WHERE ROWNUM = 0', array());
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Rechaza todo lo que no sea una consulta. */
    public static function validarSoloLectura($sql)
    {
        $limpio = preg_replace('#/\*.*?\*/#s', ' ', $sql);
        $limpio = preg_replace('/--[^\n]*/', ' ', $limpio);
        $limpio = trim($limpio);
        if (!preg_match('/^(SELECT|WITH)\b/i', $limpio)) {
            throw new Exception('Solo se permiten consultas SELECT en el modulo de reportes.');
        }
        if (strpos($limpio, ';') !== false) {
            throw new Exception("La consulta no puede contener ';' (una sola sentencia SELECT).");
        }
        if (preg_match('/\bFOR\s+UPDATE\b/i', $limpio)) {
            throw new Exception('La consulta no puede usar FOR UPDATE.');
        }
    }

    private function ejecutarControl($sql)
    {
        $stmt = oci_parse($this->conn, $sql);
        if (!$stmt || !@oci_execute($stmt, OCI_NO_AUTO_COMMIT)) {
            $e = $stmt ? oci_error($stmt) : oci_error($this->conn);
            throw new ReportesError('No se pudo preparar la sesion de BBDD: ' . ($e ? $e['message'] : ''), 500);
        }
        oci_free_statement($stmt);
    }
}
