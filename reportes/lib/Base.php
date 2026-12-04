<?php
/**
 * Utilidades comunes del modulo de reportes.
 * Compatible con PHP >= 7.0 (no usa sintaxis de versiones posteriores).
 */

/** Error controlado: el mensaje se puede mostrar al usuario tal cual. */
class ReportesError extends Exception
{
    public $httpCode;

    public function __construct($mensaje, $httpCode = 400)
    {
        parent::__construct($mensaje);
        $this->httpCode = $httpCode;
    }
}

/**
 * Error de Oracle. getMessage() es el texto corto para el usuario; $detalle va solo al log
 * (posicion del error, fragmento del SQL y valores de los binds).
 */
class ReportesErrorDb extends Exception
{
    public $detalle;

    public function __construct($mensaje, $detalle = '')
    {
        parent::__construct($mensaje);
        $this->detalle = $detalle;
    }
}

class ReportesUtil
{
    /** Ruta absoluta a la carpeta reportes/ */
    public static function raiz()
    {
        return dirname(__DIR__);
    }

    /** Convierte texto UTF-8 a Windows-1252 (para las fuentes estandar del PDF). */
    public static function aWin1252($texto)
    {
        $texto = (string)$texto;
        if ($texto === '') {
            return '';
        }
        if (function_exists('mb_convert_encoding')) {
            $r = @mb_convert_encoding($texto, 'Windows-1252', 'UTF-8');
            if ($r !== false && $r !== null) {
                return $r;
            }
        }
        if (function_exists('iconv')) {
            $r = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $texto);
            if ($r !== false) {
                return $r;
            }
        }
        // Ultimo recurso: deja solo ASCII imprimible.
        return preg_replace('/[^\x20-\x7E]/', '?', $texto);
    }

    /** Elimina caracteres de control y limita el largo de un texto recibido del navegador. */
    public static function limpiarTexto($valor, $largoMax = 100)
    {
        if (!is_scalar($valor)) {
            return '';
        }
        $valor = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)$valor));
        if (function_exists('mb_substr')) {
            return mb_substr($valor, 0, $largoMax, 'UTF-8');
        }
        return substr($valor, 0, $largoMax);
    }

    /** Escapa texto para XML (Excel). Quita caracteres no validos en XML 1.0. */
    public static function xml($texto)
    {
        $texto = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string)$texto);
        return htmlspecialchars((string)$texto, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** Nombre de archivo seguro a partir del titulo del reporte. */
    public static function nombreArchivo($titulo, $extension)
    {
        $base = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', self::aAscii($titulo)));
        return trim($base, '_') . '_' . date('Ymd_His') . '.' . $extension;
    }

    public static function aAscii($texto)
    {
        $mapa = array('á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u',
                      'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N', 'Ü' => 'U',
                      '°' => '', '&' => 'y');
        return strtr((string)$texto, $mapa);
    }
}
