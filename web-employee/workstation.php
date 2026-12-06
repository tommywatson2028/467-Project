<?php
    session_start();

    if (!isset($_SESSION['EmpID'])) {
        header('Location: ../web-login/loginPage.php');
        exit();
    }

    include '../shared/setConnectionParams.php';
    require_once __DIR__ . '/../email-system/shippingEmailHandler.php';
    require_once __DIR__ . '/../backend/partCatalog.php';

    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    try {
        $pdo = new PDO($dsn, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }
    catch (PDOException $e) {
        echo 'Connection to database failed: ' . $e->getMessage();
    }

    $shippingMessage = '';
    $shippingColor = 'red';
    $emailError = '';
    if(isset($_POST['step4']))
    {
        $shipID = filter_input(INPUT_POST, 'order', FILTER_DEFAULT);

        if(!$shipID)
        {
            $shippingMessage = 'Invalid TrackingID';
        }
        else
        {
            try {
                $statusStmt = $pdo->prepare("UPDATE ORDERS SET Status = 'Shipped'
                WHERE TrackingID = ? AND Status = 'Processed'");
                $statusStmt->execute([$shipID]);
                $shipped = $statusStmt->rowCount() === 1;
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $shipped = false;
                $shippingMessage = 'Unable to ship order. Please try again.';
            }

            if ($shipped) {
                $shippingMessage = 'Order Shipped!';
                $shippingColor = 'green';
                try {
                    $emailResult = sendShippingConfirmationEmail($pdo, $shipID);
                } catch (Throwable $e) {
                    error_log('Shipping confirmation email failed: ' . $e->getMessage());
                    $emailResult = 'email_failed';
                }
                if ($emailResult !== 'shipped') {
                    $emailError = 'Failed to send confirmation email.';
                }
            } elseif ($shippingMessage === '') {
                $shippingMessage = 'Order not found or already shipped.';
            }
        }
    }

    function getOrders(PDO $pdo, string $sort, string $status, string $minPrice, string $maxPrice): array
    {
        $sortOptions = [
            ''           => 'TrackingID ASC',
            'price_asc'  => 'TotalPrice ASC, TrackingID ASC',
            'price_desc' => 'TotalPrice DESC, TrackingID ASC',
            'name_asc'   => 'Name ASC, TrackingID ASC',
            'name_desc'  => 'Name DESC, TrackingID ASC',
        ];
        $orderBy = $sortOptions[$sort] ?? $sortOptions[''];

        $where  = [];
        $params = [];

        if (in_array($status, ['Shipped', 'Processed'], true)) {
            $where[]  = 'Status = ?';
            $params[] = $status;
        }
        if (is_numeric($minPrice)) {
            $where[]  = 'TotalPrice >= ?';
            $params[] = $minPrice;
        }
        if (is_numeric($maxPrice)) {
            $where[]  = 'TotalPrice <= ?';
            $params[] = $maxPrice;
        }

        $sql = 'SELECT TrackingID, Status, TotalPrice, TotalWeight, Name FROM ORDERS';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY $orderBy";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $sort     = (string)($_GET['sort'] ?? '');
    $status   = (string)($_GET['status'] ?? '');
    $minPrice = trim((string)($_GET['min_price'] ?? ''));
    $maxPrice = trim((string)($_GET['max_price'] ?? ''));

    $answer2 = getOrders($pdo, $sort, $status, $minPrice, $maxPrice);

    $OrderList = $pdo->query("SELECT TrackingID FROM ORDERS WHERE Status = 'Processed'")->fetchAll(PDO::FETCH_ASSOC);
    $packingError = '';
    $items = [];
    if(isset($_POST['step3']))
    {
        $trackingID = filter_input(INPUT_POST, 'order', FILTER_DEFAULT);

        if(!$trackingID)
        {
            $packingError = 'Invalid TrackingID';
        }
        else
        {
            $checkStmt = $pdo->prepare("SELECT ORDERS.TrackingID, ORDERS.Name, ORDERS.Street, ORDERS.City, ORDERS.TotalPrice, ORDERS.CCNumber, REQUESTS.Num, REQUESTS.OrderQty, REQUESTS.PartDescription FROM ORDERS
            JOIN REQUESTS ON ORDERS.TrackingID = REQUESTS.TrackingID
            WHERE ORDERS.TrackingID = ?");
            $checkStmt->execute([$trackingID]);
            $items = $checkStmt->fetchAll(PDO::FETCH_ASSOC);

            if(!$items)
            {
                $packingError = 'Invalid Request';
            }
            else
            {
                try {
                    $missingItems = array_filter($items, function ($item) {
                        return $item['PartDescription'] === null;
                    });
                    $parts = catalog_parts_by_number($pdo, array_column($missingItems, 'Num'));
                    foreach ($items as &$item) {
                        $item['description'] = $item['PartDescription'] ?? $parts[$item['Num']]['description'] ?? 'Part unavailable';
                    }
                    unset($item);
                    $first = $items[0];
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    $packingError = 'Unable to load part details. Please try again.';
                    $items = [];
                }
            }
        }
    }
?>

<!-- Auto Part Shop Employee Page for Workstations
Allow Workstation employees to print packing lists, retrieve the items from the warehouse,
Package them up, and an invoice and shipping label, record the order status (processed, shipped, delivered)
Then send the customer an email that the order has shipped
-->

<html>
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Employee Page Workstation</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>       
        <link href="https://fonts.googlapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="../shared/css/styles.css">
    </head>
    <body class='adm-page'>
        <nav class="nav-bar" aria-label="Main navigation">
            <a href='../web-login/employeeDashboard.php' class="nav-link">↩ Back</a>
            <a href='workstation.php' class="nav-link active">Workstation</a>
            <form class="nav-logout" action="../backend/login-svc/logout.php" method="POST">
            <button type="submit">Log Out</button>
            </form>
        </nav>
        <div class="page-header">
            <img class="logo" src='../shared/images/NEMT_LOGO.png' alt="NEMT Auto parts">
            <h1 class="title">Orders</h1>
        </div>

        <div class="adm-card">
        <h2 class="table-title">Orders</h2>
        <form class="card-fields" method="get">
        <label>Sort by
            <select class="input-field2" name="sort">
                <?php foreach ([
                    ''           => 'Tracking ID',
                    'price_asc'  => 'Price: Low to High',
                    'price_desc' => 'Price: High to Low',
                    'name_asc'   => 'Name: A to Z',
                    'name_desc'  => 'Name: Z to A',
                ] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Status
            <select class="input-field2" name="status">
                <option value="">All</option>
                <option value="Shipped" <?= $status === 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                <option value="Processed" <?= $status === 'Processed' ? 'selected' : '' ?>>Processed</option>
            </select>
        </label>

        <label>Min price
            <input class="input-field2" type="number" step="0.01" min="0" name="min_price" value="<?= htmlspecialchars($minPrice) ?>">
        </label>

        <label>Max price
            <input class="input-field2" type="number" step="0.01" min="0" name="max_price" value="<?= htmlspecialchars($maxPrice) ?>">
        </label>

        <input class="submit-btn" type="submit" value="Apply">
        <input class="submit-btn" type="button" value="Reset" onclick="window.location.href='workstation.php'">    
        </form>

    <table class="data-table">
        <tr>
            <th>TrackingID</th>
            <th>Status</th>
            <th>TotalPrice</th>
            <th>TotalWeight</th>
            <th>Name</th>
        </tr>
        <?php foreach ($answer2 as $row): ?>
            <tr>
                <?php foreach ($row as $value): ?>
                    <td><?= htmlspecialchars((string)$value) ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($answer2)): ?>
            <tr><td colspan="5">No orders found.</td></tr>
        <?php endif; ?>
    </table>
        </div>

        <?php if ($shippingMessage): ?>
            <div class="adm-card"><p style='color:<?= $shippingColor ?>'><?= htmlspecialchars($shippingMessage) ?></p></div>
        <?php endif; ?>
        <?php if ($emailError): ?>
            <p style='color:red'><?= htmlspecialchars($emailError) ?></p>
        <?php endif; ?>
 
<!--Step 3 Create a Packing List and a shipping button to ship the items listed -->
    <div class="adm-card">
    <h2 class="table-title">Print Packing List</h2>
    <form class='card-fields' method='POST'>
    <label>Order:
        <select class='input-field2' name='order' id='order'>
        <?php foreach ($OrderList as $row): ?>
            <option value='<?= htmlspecialchars($row['TrackingID']) ?>'><?= htmlspecialchars($row['TrackingID']) ?></option>
        <?php endforeach; ?>
        </select>
    </label>
    <input class='submit-btn' type='submit' name='step3' value='Print'>
    </form>
    </div>
    <?php if ($packingError): ?>
        <p style='color:red'><?= htmlspecialchars($packingError) ?></p>
    <?php endif; ?>

    <?php if ($items): ?>
        <div class="adm-card">
        <h2 class="table-title">Packing List</h2>
        <h3 class="form-desc">Order #: <?= htmlspecialchars($first['TrackingID']) ?><br/>
        Name: <?= htmlspecialchars($first['Name']) ?><br/>
        Street: <?= htmlspecialchars($first['Street']) ?><br/>
        City: <?= htmlspecialchars($first['City']) ?><br/>
        Total: $<?= htmlspecialchars($first['TotalPrice']) ?><br/>
        CC #: <?= htmlspecialchars($first['CCNumber']) ?></h3>
       
        <table class="data-table">
            <tr><th>Part #</th><th>Description</th><th>Qty</th></tr>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['Num']) ?></td>
                    <td><?= htmlspecialchars($item['description']) ?></td>
                    <td><?= htmlspecialchars($item['OrderQty']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <form method='POST'>
            <input class='submit-btn' type='hidden' name='order' value='<?= (string)$trackingID ?>'>
            <input class='submit-btn' type='submit' name='step4' value='Ship Order'>
        </form>
        </div>
    <?php endif; ?>
    </body>
</html>
