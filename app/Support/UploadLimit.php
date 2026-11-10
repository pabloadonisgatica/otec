<?php

namespace App\Support;

/**
 * Tamaño máximo real de un archivo subido: el menor entre el límite de la
 * aplicación y lo que permite PHP (upload_max_filesize / post_max_size).
 * Así el formulario avisa antes de enviar, en vez de fallar en el servidor.
 */
class UploadLimit
{
    public static function megabytes(int $appLimitMb): int
    {
        $php = min(
            self::toBytes(ini_get('upload_max_filesize')),
            self::toBytes(ini_get('post_max_size'))
        );

        $php = $php > 0 ? (int) floor($php / 1048576) : $appLimitMb;

        return max(1, min($appLimitMb, $php));
    }

    private static function toBytes(string|false $value): int
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '0' || $value === '-1') {
            return PHP_INT_MAX;
        }

        $number = (float) $value;

        return (int) match (strtolower(substr($value, -1))) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
