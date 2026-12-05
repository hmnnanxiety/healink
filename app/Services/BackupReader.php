<?php
namespace App\Services;

use DomainException;

/** Reads the single-line extended INSERT format emitted by the facility backups. */
final class BackupReader
{
    public function scan(string $path, array $tables, callable $consume, bool $verify): array
    {
        $stream = gzopen($path, 'rb');
        if (!$stream) throw new DomainException('Berkas tidak dapat dibuka.');
        $schemas = [];
        $current = null;
        $bytes = 0;
        $crc = hash_init('crc32b');
        try {
            while (($line = gzgets($stream, 16777217)) !== false) {
                $bytes += strlen($line);
                if (strlen($line) >= 16777216 || $bytes > 8589934592) throw new DomainException('Ukuran dump melampaui batas.');
                if ($verify) hash_update($crc, $line);
                if (preg_match('/^CREATE TABLE `([^`]+)`/', $line, $m)) {
                    $current = in_array($m[1], $tables, true) ? $m[1] : null;
                    if ($current !== null) {
                        if (isset($schemas[$current])) throw new DomainException('Definisi tabel ganda.');
                        $schemas[$current] = [];
                    }
                } elseif ($current !== null && preg_match('/^\s*`([^`]+)`/', $line, $m)) {
                    if (in_array($m[1], $schemas[$current], true)) throw new DomainException('Nama kolom ganda.');
                    $schemas[$current][] = $m[1];
                } elseif (str_starts_with($line, ')')) {
                    $current = null;
                } elseif (preg_match('/^INSERT\s+(?:IGNORE\s+)?INTO\s+`?([a-z0-9_]+)/i', $line, $m) && in_array($m[1], $tables, true)) {
                    $table = $m[1];
                    $prefix = "INSERT INTO `$table` VALUES ";
                    if (!isset($schemas[$table]) || !str_starts_with($line, $prefix)) throw new DomainException("Format INSERT $table belum didukung.");
                    $offset = strlen($prefix);
                    $line = rtrim($line);
                    do {
                        if (!preg_match("~\\G\\(((?:[^'()]++|'(?:[^'\\\\]++|\\\\.|'')*+')*+)\\)([,;])~", $line, $tuple, 0, $offset)) throw new DomainException("Data $table tidak lengkap.");
                        $consume($table, $schemas[$table], $tuple[1]);
                        $offset += strlen($tuple[0]);
                    } while ($tuple[2] === ',');
                    if ($offset !== strlen($line)) throw new DomainException("Akhir INSERT $table tidak valid.");
                }
            }
        } finally { gzclose($stream); }
        if ($verify) {
            $raw = fopen($path, 'rb');
            $magic = fread($raw, 2);
            fseek($raw, -8, SEEK_END);
            $footer = fread($raw, 8);
            fclose($raw);
            if ($magic !== "\x1f\x8b" || $footer !== pack('V2', hexdec(hash_final($crc)), $bytes)) throw new DomainException('Integritas gzip gagal.');
        }
        return $schemas;
    }

    public function fields(array $columns, string $tuple): array
    {
        preg_match_all("~\\G(?:'((?:[^'\\\\]++|\\\\.|'')*+)'|([^,]+))(?:,|$)~", $tuple, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        if (count($matches) !== count($columns) || str_ends_with($tuple, ',') || implode('', array_column($matches, 0)) !== $tuple) {
            throw new DomainException('Jumlah atau format kolom tidak cocok.');
        }
        $values = [];
        foreach ($matches as $i => $m) {
            $values[$columns[$i]] = $m[1] !== null ? str_replace("''", "'", stripslashes($m[1])) : ($m[2] === 'NULL' ? null : $m[2]);
        }
        return $values;
    }
}
