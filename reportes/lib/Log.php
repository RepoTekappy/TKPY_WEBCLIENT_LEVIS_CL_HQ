<?php
/** Log en archivo (reportes/logs, carpeta no publicada). Reemplaza la tabla RP_LOG_REPORTES. */
class ReportesLog
{
    public static function escribir($texto)
    {
        $dir = ReportesUtil::raiz() . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($dir) || !is_writable($dir)) {
            return;
        }
        $linea = date('Y-m-d H:i:s') . ' [' . (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '-') . '] '
            . str_replace(array("\r", "\n"), ' ', $texto) . PHP_EOL;
        @file_put_contents($dir . DIRECTORY_SEPARATOR . 'reportes_' . date('Ymd') . '.log', $linea, FILE_APPEND | LOCK_EX);
    }

    /** Borra logs con mas de $dias dias. */
    public static function limpiar($dias)
    {
        $dir = ReportesUtil::raiz() . DIRECTORY_SEPARATOR . 'logs';
        $limite = time() - max(1, (int)$dias) * 86400;
        foreach ((array)glob($dir . DIRECTORY_SEPARATOR . 'reportes_*.log') as $archivo) {
            if (is_file($archivo) && filemtime($archivo) < $limite) {
                @unlink($archivo);
            }
        }
    }
}
