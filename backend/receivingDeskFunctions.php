<?php

function get_inventory(PDO $pdo): array {
	$stmt = $pdo->query('SELECT parts.number, parts.description, parts.price, parts.weight, INVENTORY.InvQty
		FROM parts LEFT JOIN INVENTORY ON parts.number = INVENTORY.Num ORDER BY parts.number');
	return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_inventory_part(PDO $pdo, $part) {
	$stmt = $pdo->prepare('SELECT parts.description, INVENTORY.InvQty FROM parts
		JOIN INVENTORY ON parts.number = INVENTORY.Num WHERE parts.number = ?');
	$stmt->execute([$part]);
	return $stmt->fetch(PDO::FETCH_ASSOC);
}

function add_inventory(PDO $pdo, $part, $qty): array {
	$part = filter_var($part, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	$qty = filter_var($qty, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999]]);
	if ($part === false || $qty === false) {
		return ['Select a valid part and enter a quantity between 1 and 9999.'];
	}

	$stmt = $pdo->prepare('SELECT number FROM parts WHERE number = ?');
	$stmt->execute([$part]);
	if (!$stmt->fetchColumn()) {
		return ['Part not found.'];
	}

	$stmt = $pdo->prepare('INSERT INTO INVENTORY (Num, InvQty) VALUES (?, ?)
		ON DUPLICATE KEY UPDATE InvQty = InvQty + VALUES(InvQty)');
	$stmt->execute([$part, $qty]);
	return [];
}

function create_inventory_part(PDO $pdo, array $input): array {
	$description = is_string($input['description'] ?? null) ? trim($input['description']) : '';
	$price = $input['price'] ?? '';
	$weight = $input['weight'] ?? '';
	$qty = filter_var($input['initial_qty'] ?? null, FILTER_VALIDATE_INT,
		['options' => ['min_range' => 0, 'max_range' => 9999]]);
	$picture = is_string($input['picture_url'] ?? null) ? trim($input['picture_url']) : '';
	$errors = [];

	if ($description === '' || strlen($description) > 50) {
		$errors[] = 'Description is required and must be at most 50 characters.';
	}
	if (!is_string($price) || !preg_match('/^\d{1,6}(\.\d{1,2})?$/', $price)) {
		$errors[] = 'Enter a valid price between 0 and 999999.99.';
	}
	if (!is_string($weight) || !preg_match('/^\d{1,2}(\.\d{1,2})?$/', $weight)) {
		$errors[] = 'Enter a valid weight between 0 and 99.99.';
	}
	if ($qty === false || $qty === null) {
		$errors[] = 'Initial quantity must be between 0 and 9999.';
	}
	if ($picture !== '' && (strlen($picture) > 50 || !filter_var($picture, FILTER_VALIDATE_URL)
		|| !in_array(strtolower(parse_url($picture, PHP_URL_SCHEME)), ['http', 'https'], true))) {
		$errors[] = 'Picture URL must be an HTTP or HTTPS URL of at most 50 characters.';
	}
	if ($errors) {
		return ['errors' => $errors];
	}

	$pdo->beginTransaction();
	try {
		if ($picture === '') {
			$stmt = $pdo->prepare('INSERT INTO parts (description, price, weight) VALUES (?, ?, ?)');
			$stmt->execute([$description, $price, $weight]);
		} else {
			$stmt = $pdo->prepare('INSERT INTO parts (description, price, weight, pictureURL) VALUES (?, ?, ?, ?)');
			$stmt->execute([$description, $price, $weight, $picture]);
		}
		$part = $pdo->lastInsertId();
		$stmt = $pdo->prepare('INSERT INTO INVENTORY (Num, InvQty) VALUES (?, ?)');
		$stmt->execute([$part, $qty]);
		$pdo->commit();
		return ['errors' => [], 'part' => $part];
	} catch (Throwable $e) {
		if ($pdo->inTransaction()) {
			$pdo->rollBack();
		}
		throw $e;
	}
}