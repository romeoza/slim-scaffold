<?php
declare(strict_types=1);

namespace App\Lib;

/**
 * General-purpose application helpers.
 */
final class Helper
{
    /**
     * Dump a value and halt execution — development debugging only.
     */
    public static function dnd(mixed $data): void
    {
        echo '<pre>';
        var_dump($data);
        echo '</pre>';
        die();
    }

    /**
     * Generate a UUID v4 string.
     */
    public static function newGuid(bool $trim = true): string
    {
        if (function_exists('openssl_random_pseudo_bytes')) {
            $data    = openssl_random_pseudo_bytes(16);
            $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
            $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
        }
        return md5(uniqid((string)rand(), true));
    }

    /**
     * Parse the .env ini file and define constants for each key.
     *
     * @throws \RuntimeException if the file cannot be loaded.
     */
    public static function configDef(string $iniPath): void
    {
        $ini = parse_ini_file($iniPath);

        if (empty($ini) || !is_array($ini)) {
            throw new \RuntimeException("Failed to load .env from: {$iniPath}");
        }

        foreach ($ini as $key => $value) {
            $const = strtoupper($key);
            if (!defined($const)) {
                define($const, $value);
            }
        }
    }
}
