<?php
/**
 * Valida que la llamada venga de un usuario con sesion activa en Prism.
 * El front envia la cabecera Auth-Session (la misma que usa el webclient: sessionStorage PRISMAUTH)
 * y aqui se consulta GET /v1/rest/session en el mismo servidor Prism.
 */
class ReportesSesion
{
    public static function validar(array $cfg)
    {
        if (empty($cfg['validar_sesion_prism'])) {
            return array();
        }

        $token = self::cabecera('Auth-Session');
        if ($token === '' || !preg_match('/^[A-Za-z0-9\-_.=+\/]{8,200}$/', $token)) {
            throw new ReportesError('Sesion de Prism no informada. Vuelva a ingresar a Prism.', 401);
        }
        if (!function_exists('curl_init')) {
            throw new ReportesError('La extension cURL de PHP no esta habilitada (necesaria para validar la sesion de Prism).', 500);
        }

        $base = trim(isset($cfg['url_prism']) ? $cfg['url_prism'] : '');
        if ($base === '') {
            $https = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
                  || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
            $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
            if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) {
                throw new ReportesError('Host no valido.', 400);
            }
            $base = ($https ? 'https://' : 'http://') . $host;
        }

        $ch = curl_init(rtrim($base, '/') . '/v1/rest/session');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Auth-Session: ' . $token, 'Accept: application/json'));
        if (empty($cfg['verificar_ssl_prism'])) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        }
        $respuesta = curl_exec($ch);
        $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($respuesta === false) {
            throw new ReportesError('No se pudo validar la sesion con Prism: ' . $error, 502);
        }
        if ($codigo == 401 || $codigo == 403) {
            throw new ReportesError('La sesion de Prism expiro o no es valida. Vuelva a ingresar a Prism.', 401);
        }
        if ($codigo < 200 || $codigo >= 300) {
            throw new ReportesError('Prism respondio ' . $codigo . ' al validar la sesion.', 502);
        }
        return self::datos($respuesta);
    }

    /**
     * Datos de la sesion que entrega Prism (los mismos que el webclient guarda en sessionStorage 'session'):
     * storesid, subsidiarysid, employeename, etc. Prism responde un arreglo y usa el primer elemento.
     */
    private static function datos($json)
    {
        $d = json_decode($json, true);
        if (is_array($d) && isset($d['data']) && is_array($d['data'])) {
            $d = $d['data'];
        }
        if (is_array($d) && isset($d[0]) && is_array($d[0])) {
            $d = $d[0];
        }
        if (!is_array($d)) {
            return array();
        }
        $r = array();
        foreach (array('storesid', 'subsidiarysid', 'employeename', 'username') as $k) {
            foreach ($d as $clave => $valor) {
                if (strcasecmp($clave, $k) === 0 && is_scalar($valor)) {
                    $r[$k] = (string)$valor;
                }
            }
        }
        return $r;
    }

    public static function cabecera($nombre)
    {
        $clave = 'HTTP_' . strtoupper(str_replace('-', '_', $nombre));
        if (isset($_SERVER[$clave])) {
            return trim($_SERVER[$clave]);
        }
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                if (strcasecmp($k, $nombre) === 0) {
                    return trim($v);
                }
            }
        }
        return '';
    }
}
