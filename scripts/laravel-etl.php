<?php

declare(strict_types=1);

[$script, $root, $path, $period, $facility] = $argv;
require $root.'/vendor/autoload.php';

try {
    $result = (new App\Services\MonthlyVisits)->analyze($path, $period, $facility);
    echo json_encode($result, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (DomainException $e) {
    echo json_encode(['error' => $e->getMessage()], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
}
