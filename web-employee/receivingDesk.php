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

    $updatedQTY = false;
    if(isset($_GET['updated'], $_GET['part']))
    {
        $resultStmt = $pdo->prepare("SELECT parts.description, INVENTORY.InvQty FROM parts
        JOIN INVENTORY ON parts.number = INVENTORY.Num
        WHERE parts.number = ?");
        $resultStmt->execute([$_GET['part']]);
        $updatedQTY = $resultStmt->fetch(PDO::FETCH_ASSOC);
    }

    $step1 = "SELECT parts.number, parts.description, parts.price, parts.weight, INVENTORY.InvQty FROM parts
    JOIN INVENTORY ON parts.number = INVENTORY.Num;";
    $result1 = $pdo->query($step1);
    $answer1 = $result1->fetchAll(PDO::FETCH_ASSOC);

    $errors = [];
    $invalidRequest = false;
    if (isset($_POST['step2']))
    {
        $part = $_POST['part'] ?? null;
        $check = true;
        $qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);

        if($qty === false || $qty === null)
        {
            $errors[] = 'Invalid Qty Input';
            $check = false;
        }

        if(!$part)
        {
            $errors[] = 'No Product Selected';
            $check = false;
        }

        if($check)
        {
            $checkStmt = $pdo->prepare("SELECT InvQty FROM INVENTORY WHERE Num = ?");
            $checkStmt->execute([$part]);
            $answer2 = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if(!$answer2)
            {
                $insertSql = $pdo->prepare("INSERT INTO INVENTORY (Num, InvQty) VALUES (?,?)");
                $insertSql->execute([$part, $qty]);
                header("Location: " . $_SERVER['PHP_SELF'] . "?updated=1&part=" . urlencode($part));
                exit();
            }
            else
            {
                if($qty <= 0)
                {
                    $errors[] = 'Invalid Qty amount';
                }
                else if($qty > 9999)
                {
                    $errors[] = 'Invalid Qty amount exceeds max InvQty';
                }
                else
                {
                    $updateSql = $pdo->prepare("UPDATE INVENTORY SET InvQty = InvQty + ? WHERE Num = ?");
                    $updateSql->execute([$qty, $part]);
                    header("Location: " . $_SERVER['PHP_SELF'] . "?updated=1&part=" . urlencode($part));
                    exit();
                }
            }
        }
    }

    $PartList = $pdo->query("SELECT number, description FROM parts");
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
            <h1 class="title">All Products</h1>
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
                        <th>Inventory Status</th
                <?php endif; ?>
            </tr>
            <?php foreach ($answer1 as $row): ?>
                <tr>
                    <?php foreach ($row as $value): ?>
                        <td><?= htmlspecialchars($value) ?></td>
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
        </div>
        
        <div class="adm-card">
        <h2 class="table-title">Add Product to Inventory</h2>
        <form class='card-fields' method='POST'>
            <label>Part:
                <select class="input-field2" name='part' id='part'>
                <?php while ($row = $PartList->fetch()): ?>
                    <option value='<?= htmlspecialchars($row['number']) ?>'><?= htmlspecialchars($row['description']) ?></option>
                <?php endwhile; ?>
                </select>
            </label>
            <label>Qty:<input class="input-field2" type='number' name='qty'></label>
            
            <input class='submit-btn' type='submit' name='step2' value='Add to InvQty'>
        </form>
        <?php foreach ($errors as $error): ?>
            <p style='color:red'><?= htmlspecialchars($error) ?></p>
        <?php endforeach; ?>
        <?php if ($invalidRequest): ?>
            Invalid Request
        <?php endif; ?>
        </div>

        <div class="adm-card">
        <h2 class="table-title">Export Inventory</h2>
        <form class='card-fields' action='../backend/receivingDeskFunctions.php' method='POST'>
            <input class='submit-btn' type='submit' name='step3' value='Export CSV'>
        </form>
        </div>

    </body>
</html> 
