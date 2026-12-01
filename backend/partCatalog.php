<?php

require_once __DIR__ . '/legacyApi.php';

function catalog_parts_by_number(PDO $pdo, array $numbers): array {
    $numbers = array_values(array_unique(array_map('intval', $numbers)));
    return (new LegacyApi())->getPartsByNumber($numbers);
}

function catalog_all_parts(PDO $pdo): array {
    $parts = [];
    foreach ((new LegacyApi())->getAllParts() as $part) {
        $parts[$part['number']] = $part;
    }
    ksort($parts, SORT_NUMERIC);
    return $parts;
}