<?php

$path = $argv[1] ?? '';

if (!is_file($path)) {
    exit("File tidak ditemukan.\n");
}

$stream = gzopen($path, 'rb');

if (!$stream) {
    exit("Backup tidak dapat dibuka.\n");
}

$active = false;

while (($line = gzgets($stream)) !== false) {

    if (preg_match('/^CREATE TABLE `([^`]+)`/', $line, $m)) {

        echo PHP_EOL . 'TABLE: ' . $m[1] . PHP_EOL;
        $active = true;

    } elseif ($active) {

        if (preg_match('/^\s*`([^`]+)`/', $line, $m)) {

            echo '  - ' . $m[1] . PHP_EOL;

        } elseif (str_starts_with(ltrim($line), ')')) {

            $active = false;

        }
    }
}

gzclose($stream);

echo PHP_EOL . "Pemeriksaan metadata selesai.\n";