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
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step2'])) {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['receiving_csrf'], $token)) {
            $requestErrors = ['Invalid request. Please try again.'];
        } else {
            try {
                $part = $_POST['part'] ?? null;
                $requestErrors = add_inventory($pdo, $part, $_POST['qty'] ?? null);
                if (!$requestErrors) {
                    header('Location: receivingDesk.php?updated=1&part=' . urlencode((string)$part));
                    exit();
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $requestErrors = ['Unable to update inventory. Please try again.'];
            }
        }
        $errors = $requestErrors;
    }

   $sortLabels = [
        ''          => 'Default',
        'qty_asc'   => 'InvQty: Low to High',
        'qty_desc'  => 'InvQty: High to Low',
        'desc_asc'  => 'Description: A to Z',
        'desc_desc' => 'Description: Z to A',
    ];

    $sort = $_GET['sort'] ?? '';
    if (!is_string($sort) || !isset($sortLabels[$sort])) 
    {
        $sort = '';
    }

    $part = $_GET['part'] ?? null;
    try 
    {
        $updatedQTY = isset($_GET['updated']) && is_string($part) ? get_inventory_part($pdo, $part) : false;
        $answer1 = get_inventory($pdo);
    } 
    catch (Throwable $e) 
    {
        error_log($e->getMessage());
        http_response_code(503);
        exit('Unable to load inventory. Please try again.');
    }

    if ($sort !== '') {
        usort($answer1, function ($a, $b) use ($sort) 
        {
            if ($sort === 'qty_asc' || $sort === 'qty_desc') 
            {
                // Parts with unavailable inventory always go last
                if ($a['InvQty'] === null || $b['InvQty'] === null) 
                {
                    $result = ($a['InvQty'] === null) <=> ($b['InvQty'] === null);
                } 
                else 
                {
                    $result = (int)$a['InvQty'] <=> (int)$b['InvQty'];
                    if ($sort === 'qty_desc') 
                    {
                        $result = -$result;
                    }
                }
            } 
            else 
            {
                $result = strnatcasecmp((string)$a['description'], (string)$b['description']);
                if ($sort === 'desc_desc') 
                {
                    $result = -$result;
                }
            }

            return $result ?: ($a['number'] <=> $b['number']);
        });
    }?>

<!-- NEMT AUTO
Employee Receiving Desk page
Produce a list of all the parts and InvQty's
Allow Employees to add InvQty to parts using the Part #'s
-->
<html>
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            <form class="nav-logout" action="../backend/login-svc/logout.php" method="POST">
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
        <h2 class="table-title">Sort Parts</h2>
            <form class="card-fields" method="GET" action="receivingDesk.php">
                <label>Sort by:
                    <select class="input-field2" name="sort">
                        <?php foreach ($sortLabels as $value => $label): ?>
                            <option value="<?= h($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                    <input class="submit-btn" type="submit" value="Apply">
                    <input class="submit-btn" type="button" value="Reset" onclick="window.location.href='receivingDesk.php'">
            </form>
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
    </body>
</html> 
