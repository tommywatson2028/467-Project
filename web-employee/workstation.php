<?php
    session_start();

    if (!isset($_SESSION['EmpID'])) {
        header('Location: ../web-login/loginPage.php');
        exit();
    }

    include '../shared/setConnectionParams.php';

    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    try {
        $pdo = new PDO($dsn, $username, $password);
    }
    catch (PDOException $e) {
        echo 'Connection to database failed: ' . $e->getMessage();
    }

    $step1 = "SELECT parts.number, parts.description, parts.price, parts.weight, INVENTORY.InvQty FROM parts
    JOIN INVENTORY ON parts.number = INVENTORY.Num;";
    $result1 = $pdo->query($step1);
    $answer1 = $result1->fetchAll(PDO::FETCH_ASSOC);

    $step2 = "SELECT TrackingID, Status, Total, Name, CCNumber, City, Street, Contact FROM ORDERS;";
    $result2 = $pdo->query($step2);
    $answer2 = $result2->fetchAll(PDO::FETCH_ASSOC);

    $shippingMessage = '';
    $shippingColor = 'red';
    if(isset($_POST['step4']))
    {
        $shipID = filter_input(INPUT_POST, 'order', FILTER_VALIDATE_INT);

        if(!$shipID)
        {
            $shippingMessage = 'Invalid TrackingID';
        }
        else
        {
            $pdo->beginTransaction();

            $statusStmt = $pdo->prepare("UPDATE ORDERS SET Status = 'Shipped'
            WHERE TrackingID = ? AND Status = 'Processed'");
            $statusStmt->execute([$shipID]);

            if($statusStmt->rowCount() !== 1)
            {
                $pdo->rollBack();
                $shippingMessage = 'Order was already shipped.';
            }
            else
            {
                $checkStmt2 = $pdo->prepare("SELECT COUNT(*) FROM INVENTORY
                JOIN REQUESTS ON INVENTORY.Num = REQUESTS.Num
                WHERE REQUESTS.TrackingID = ?
                AND REQUESTS.OrderQty > INVENTORY.InvQty");
                $checkStmt2->execute([$shipID]);

                if ($checkStmt2->fetchColumn() > 0)
                {
                    $pdo->rollBack();
                    $shippingMessage = "Can't ship order, insufficient inventory";
                }
                else
                {
                    $updateSql = $pdo->prepare("UPDATE INVENTORY JOIN REQUESTS ON INVENTORY.Num = REQUESTS.Num
                    SET INVENTORY.InvQty = INVENTORY.InvQty - REQUESTS.OrderQty
                    WHERE REQUESTS.TrackingID = ?");
                    $updateSql->execute([$shipID]);

                    $pdo->commit();
                    $shippingMessage = 'Order Shipped!';
                    $shippingColor = 'green';
                }
            }
        }
    }

    $OrderList = $pdo->query("SELECT TrackingID FROM ORDERS WHERE Status = 'Processed'")->fetchAll(PDO::FETCH_ASSOC);
    $packingError = '';
    $items = [];
    if(isset($_POST['step3']))
    {
        $trackingID = filter_input(INPUT_POST, 'order', FILTER_VALIDATE_INT);

        if(!$trackingID)
        {
            $packingError = 'Invalid TrackingID';
        }
        else
        {
            $checkStmt = $pdo->prepare("SELECT ORDERS.TrackingID, ORDERS.Name, ORDERS.Street, ORDERS.City, REQUESTS.Num, REQUESTS.OrderQty, PARTS.Description FROM ORDERS
            JOIN REQUESTS ON ORDERS.TrackingID = REQUESTS.TrackingID
            JOIN PARTS ON REQUESTS.Num = PARTS.Num
            WHERE ORDERS.TrackingID = ?");
            $checkStmt->execute([$trackingID]);
            $items = $checkStmt->fetchAll(PDO::FETCH_ASSOC);

            if(!$items)
            {
                $packingError = 'Invalid Request';
            }
            else
            {
                $first = $items[0];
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
            <form class="nav-logout" action="../backend/logout.php" method="POST">
            <button type="submit">Log Out</button>
            </form>
        </nav>
        <div class="page-header">
            <img class="logo" src='../shared/images/NEMT_LOGO.png' alt="NEMT Auto Parts">
            <h1 class="title">Orders</h1>
        </div>

        <div class="adm-card">
        <h2 class="table-title">Parts</h2>
        <table class="data-table">
            <tr>
                <?php if (!empty($answer1)): ?>
                    <?php foreach ($answer1[0] as $key => $value): ?>
                        <th><?= htmlspecialchars($key) ?></th>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tr>
            <?php foreach ($answer1 as $row): ?>
                <tr>
                    <?php foreach ($row as $value): ?>
                        <td><?= htmlspecialchars($value) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </table>
        </div>

        <div class="adm-card">
        <h2 class="table-title">Orders</h2>
        <table class="data-table">
            <tr>
                <?php if (!empty($answer2)): ?>
                    <?php foreach ($answer2[0] as $key => $value): ?>
                        <th><?= htmlspecialchars($key) ?></th>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tr>
            <?php foreach ($answer2 as $row): ?>
                <tr>
                    <?php foreach ($row as $value): ?>
                        <td><?= htmlspecialchars($value) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </table>
        </div>

        <?php if ($shippingMessage): ?>
            <div class="adm-card"><p style='color:<?= $shippingColor ?>'><?= htmlspecialchars($shippingMessage) ?></p></div>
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
        City: <?= htmlspecialchars($first['City']) ?></h3>

        <table class="data-table">
            <tr><th>Part #</th><th>Description</th><th>Qty</th></tr>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['Num']) ?></td>
                    <td><?= htmlspecialchars($item['Description']) ?></td>
                    <td><?= htmlspecialchars($item['OrderQty']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <form method='POST'>
            <input class='submit-btn' type='hidden' name='order' value='<?= (int)$trackingID ?>'>
            <input class='submit-btn' type='submit' name='step4' value='Ship Order'>
        </form>
        </div>
    <?php endif; ?>
    </body>
</html>
