<?php

require_once __DIR__ . '/partCatalog.php';

function search_orders($filters, PDO $pdo): array {
    $sql = 'SELECT TrackingID AS id, OrderDate AS date, Name AS customer_name,
                   Status AS status, TotalPrice AS total FROM ORDERS';
    $conditions = [];
    $params = [];
    $filterColumns = [
        'date_from' => 'OrderDate >=',
        'date_to' => 'OrderDate <=',
        'status' => 'Status =',
        'min_price' => 'TotalPrice >=',
        'max_price' => 'TotalPrice <='
    ];

    foreach ($filterColumns as $filter => $condition) {
        if (isset($filters[$filter]) && is_string($filters[$filter]) && $filters[$filter] !== '') {
            $conditions[] = $condition . ' :' . $filter;
            $params[':' . $filter] = $filters[$filter];
        }
    }

    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= ' ORDER BY OrderDate DESC, TrackingID ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_order(string $id, PDO $pdo): ?array {
    $stmt = $pdo->prepare(
        "SELECT
            TrackingID  AS id,
            OrderDate   AS date,
            Status      AS status,
            Name        AS customer_name,
            Contact     AS email,
            CCNumber    AS cc_num,
            TotalPrice  AS total,
            TotalWeight AS weight,
            City        AS city,
            Street      AS street
        FROM ORDERS
        WHERE TrackingID = ?"
    );
    $stmt->execute([$id]);

    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT REQUESTS.Num AS part_number, REQUESTS.OrderQty AS qty,
            COALESCE(REQUESTS.PartDescription, \'Not available\') AS description,
            REQUESTS.UnitPrice AS price
         FROM REQUESTS
         WHERE REQUESTS.TrackingID = ?
         ORDER BY REQUESTS.Num'
    );
    $stmt->execute([$id]);
    $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $order;
}

// Retrieve all shipping brackets
function get_shipping_brackets(PDO $pdo): array {
    $stmt = $pdo->query(
        'SELECT
            BracketID AS bracket_id,
            MinWeight AS min_weight,
            MaxWeight AS max_weight,
            Charge AS charge
        FROM BRACKETS
        ORDER BY MinWeight ASC'
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// Save updated shipping brackets
function save_shipping_brackets(PDO $pdo, $brackets): bool {
    try {
        // Start transaction
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'UPDATE BRACKETS
            SET MinWeight = :min_weight,
                MaxWeight = :max_weight,
                Charge = :charge
            WHERE BracketID = :bracket_id'
        );
        foreach ($brackets as $bracket) {
            $stmt->execute([
                ':min_weight' => $bracket['min_weight'],
                ':max_weight' =>
                    ($bracket['max_weight'] === '' ||
                     $bracket['max_weight'] === null)
                    ? null
                    : $bracket['max_weight'],
                ':charge' => $bracket['charge'],
                ':bracket_id' => $bracket['bracket_id']
            ]);
        }
        // Save all changes
        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        // Undo changes if something fails
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());
        return false;
    }
}
?>
