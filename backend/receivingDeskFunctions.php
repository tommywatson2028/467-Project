<?php

require_once __DIR__ . '/partCatalog.php';

function get_inventory(PDO $pdo): array {
	$parts = catalog_all_parts($pdo);
	$stmt = $pdo->query('SELECT Num, InvQty FROM INVENTORY');
	$inventory = [];
	foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
		$inventory[$row['Num']] = $row['InvQty'];
	}
	$result = [];
	foreach ($parts as $part) {
		$result[] = [
			'number' => $part['number'],
			'description' => $part['description'],
			'price' => $part['price'],
			'weight' => $part['weight'],
			'InvQty' => $inventory[$part['number']] ?? null,
		];
	}
	return $result;
}

function get_inventory_part(PDO $pdo, $part) {
	$part = filter_var($part, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	if ($part === false) {
		return false;
	}
	$parts = catalog_parts_by_number($pdo, [$part]);
	if (!isset($parts[$part])) {
		return false;
	}
	$stmt = $pdo->prepare('SELECT InvQty FROM INVENTORY WHERE Num = ?');
	$stmt->execute([$part]);
	$row = $stmt->fetch(PDO::FETCH_ASSOC);
	return $row ? ['description' => $parts[$part]['description'], 'InvQty' => $row['InvQty']] : false;
}

function add_inventory(PDO $pdo, $part, $qty): array {
	$part = filter_var($part, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	$qty = filter_var($qty, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999]]);
	if ($part === false || $qty === false) {
		return ['Select a valid part and enter a quantity between 1 and 9999.'];
	}

	$parts = catalog_parts_by_number($pdo, [$part]);
	if (!isset($parts[$part])) {
		return ['Part not found in the legacy catalog.'];
	}

	$stmt = $pdo->prepare('INSERT INTO INVENTORY (Num, InvQty) VALUES (?, ?)
		ON DUPLICATE KEY UPDATE InvQty = InvQty + VALUES(InvQty)');
	$stmt->execute([$part, $qty]);
	return [];
}