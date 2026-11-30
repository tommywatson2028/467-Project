<?php
    session_start();

    if (!isset($_SESSION['EmpID'])) {
        header('Location: ../web-login/loginPage.php');
        exit();
    }

    include '../shared/setConnectionParams.php';
    include '../shared/helpers.php';
    include '../backend/receivingDeskFunctions.php';

    try {
        $pdo = new PDO($dsn, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }
    catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);
        exit('Connection to database failed.');
    }

    if (empty($_SESSION['receiving_csrf'])) {
        $_SESSION['receiving_csrf'] = bin2hex(random_bytes(32));
    }

    $errors = [];
    $newPartErrors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['step2']) || isset($_POST['create_part']))) {
        $isNewPart = isset($_POST['create_part']);
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['receiving_csrf'], $token)) {
            $requestErrors = ['Invalid request. Please try again.'];
        } else {
            try {
                if ($isNewPart) {
                    $result = create_inventory_part($pdo, $_POST);
                    $requestErrors = $result['errors'];
                    $part = $result['part'] ?? null;
                } else {
                    $part = $_POST['part'] ?? null;
                    $requestErrors = add_inventory($pdo, $part, $_POST['qty'] ?? null);
                }
                if (!$requestErrors) {
                    header('Location: receivingDesk.php?updated=1&part=' . urlencode((string)$part));
                    exit();
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $requestErrors = ['Unable to update inventory. Please try again.'];
            }
        }
        if ($isNewPart) {
            $newPartErrors = $requestErrors;
        } else {
            $errors = $requestErrors;
        }
    }

    $part = $_GET['part'] ?? null;
    $updatedQTY = isset($_GET['updated']) && is_string($part) ? get_inventory_part($pdo, $part) : false;
    $answer1 = get_inventory($pdo);
?>

<!-- NEMT AUTO
Employee Receiving Desk page
Produce a list of all the parts and InvQty's
Allow Employees to add InvQty to parts using the Part #'s
-->
<html>
    <head>
        <title>Employee Page Recieving Desk</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googlapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="../shared/css/styles.css">


    </head>
    <body class='adm-page'>
        <nav class="nav-bar" aria-label="Main navigation">
            <a href='../web-login/employeeDashboard.php' class="nav-link">↩ Back</a>
            <a href='receivingDesk.php' class="nav-link active">Receiving Desk</a>
            <form class="nav-logout" action="../backend/logout.php" method="POST">
            <button type="submit">Log Out</button>
            </form>
        </nav>
        <div class="page-header">
            <img class="logo" src='../shared/images/NEMT_LOGO.png' alt="NEMT Auto parts">
            <h1 class="title">All Parts</h1>
        </div>

        <?php if ($updatedQTY): ?>
            <div class="adm-card">
                <p style='color:green;'>Update complete</p>
                <p><b>Part: <?= htmlspecialchars($updatedQTY['description']) ?> now has QTY of: <?= htmlspecialchars($updatedQTY['InvQty']) ?></b></p>
            </div>
        <?php endif; ?>

        <div class="adm-card">
        <table class="data-table">
            <tr>
                <?php if (!empty($answer1)): ?>
                    <?php foreach ($answer1[0] as $key => $value): ?>
                        <th><?= htmlspecialchars($key) ?></th>
                    <?php endforeach; ?>
                        <th>Inventory Status</th>
                <?php endif; ?>
            </tr>
            <?php foreach ($answer1 as $row): ?>
                <tr>
                    <?php foreach ($row as $value): ?>
                        <td><?= h($value) ?></td>
                    <?php endforeach; ?>
                        <td><?php
                        if ($row['InvQty'] === null) {
                            echo 'Inventory unavailable';
                        } elseif ($row['InvQty'] <= 0) {
                            echo 'Out of Stock';
                        } elseif ($row['InvQty'] <= 5) {
                            echo 'Low Stock';
                        } else {
                            echo 'In Stock';
                        }
                    ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <br/><h2 class="table-title">Export Inventory</h2>
        <form class='card-fields' action='../backend/printCSV.php' method='POST'>
            <input class='submit-btn' type='submit' name='step3' value='Download CSV'>
        </form>
        </div>
        
        <div class="adm-card">
        <h2 class="table-title">Add Product to Inventory</h2>
        <form class='card-fields' method='POST'>
            <input type='hidden' name='csrf_token' value='<?= h($_SESSION['receiving_csrf']) ?>'>
            <label>Part:
                <select class="input-field2" name='part' id='part'>
                <?php foreach ($answer1 as $row): ?>
                    <option value='<?= h($row['number']) ?>'><?= h($row['number']) ?> - <?= h($row['description']) ?></option>
                <?php endforeach; ?>
                </select>
            </label>
            <label>Qty:<input class="input-field2" type='number' name='qty' min='1' max='9999' required></label>
            
            <input class='submit-btn' type='submit' name='step2' value='Add to InvQty'>
        </form>
        <?php foreach ($errors as $error): ?>
            <p style='color:red'><?= htmlspecialchars($error) ?></p>
        <?php endforeach; ?>
        </div>

        <div class="adm-card">
        <h2 class="table-title">Add New Part</h2>
        <form class='card-fields' method='POST'>
            <input type='hidden' name='csrf_token' value='<?= h($_SESSION['receiving_csrf']) ?>'>
            <label>Description:<input class="input-field2" name='description' maxlength='50' required value='<?= h(is_string($_POST['description'] ?? null) ? $_POST['description'] : '') ?>'></label>
            <label>Price:<input class="input-field2" type='number' name='price' min='0' max='999999.99' step='0.01' required value='<?= h(is_string($_POST['price'] ?? null) ? $_POST['price'] : '') ?>'></label>
            <label>Weight (lb):<input class="input-field2" type='number' name='weight' min='0' max='99.99' step='0.01' required value='<?= h(is_string($_POST['weight'] ?? null) ? $_POST['weight'] : '') ?>'></label>
            <label>Initial Qty:<input class="input-field2" type='number' name='initial_qty' min='0' max='9999' required value='<?= h(is_string($_POST['initial_qty'] ?? null) ? $_POST['initial_qty'] : '0') ?>'></label>
            <label>Picture URL (optional):<input class="input-field2" type='url' name='picture_url' maxlength='50' value='<?= h(is_string($_POST['picture_url'] ?? null) ? $_POST['picture_url'] : '') ?>'></label>
            <input class='submit-btn' type='submit' name='create_part' value='Add Part'>
        </form>
        <?php foreach ($newPartErrors as $error): ?>
            <p style='color:red'><?= h($error) ?></p>
        <?php endforeach; ?>
        </div>
    </body>
</html> 
