<?php
    include '../shared/setConnectionParams.php';
    require_once __DIR__ . '/../backend/legacyApi.php';

    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    try {
        $pdo = new PDO($dsn, $username, $password);
    }
    catch (PDOException $e) {
        echo 'Connection to database failed: ' . $e->getMessage();
    }
         
    session_start();
    $trackingID = session_id();

    if ($_SERVER['REQUEST_METHOD'] === 'POST')
    {
        //REMOVE ITEM
        if (isset($_POST['remove_id']))
        {
            $stmt = $pdo->prepare("
                DELETE FROM CART
                WHERE TrackingID = ? AND Num = ?
            ");
            $stmt->execute([$trackingID, $_POST['remove_id']]);
        }

        //UPDATE QUANTITY
        if (isset($_POST['update_id'], $_POST['new_qty']))
        {
            $id = filter_var($_POST['update_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $qty = filter_var($_POST['new_qty'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

            if ($id === false || $qty === false)
            {
                $_SESSION['message'] = 'Invalid product or quantity.';
            }
            elseif ($qty === 0)
            {
                $stmt = $pdo->prepare("DELETE FROM CART WHERE TrackingID = ? AND Num = ?");
                $stmt->execute([$trackingID, $id]);
            }
            else
            {
                try {
                    $parts = (new LegacyApi())->getPartsByNumber([$id]);
                    if (!isset($parts[$id])) {
                        $_SESSION['message'] = 'This product is no longer available. Please remove it from your cart.';
                    } else {
                        $stmt = $pdo->prepare('SELECT InvQty FROM INVENTORY WHERE Num = ?');
                        $stmt->execute([$id]);
                        $stock = max(0, (int)$stmt->fetchColumn());
                        if ($qty > $stock) {
                            $_SESSION['message'] = 'The requested quantity exceeds the available stock.';
                        } else {
                            $stmt = $pdo->prepare('UPDATE CART SET CartQty = ? WHERE TrackingID = ? AND Num = ?');
                            $stmt->execute([$qty, $trackingID, $id]);
                        }
                    }
                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    $_SESSION['message'] = 'Unable to update the cart. Please try again.';
                }
            }
        }

        //Redirect to prevent resubmission
        header("Location: nemtcart.php");
        exit;
    }

    try {
        $statement = $pdo->prepare('SELECT Num, CartQty FROM CART WHERE TrackingID = ?');
        $statement->execute([$trackingID]);
        $cartItems = $statement->fetchAll(PDO::FETCH_ASSOC);
        $parts = (new LegacyApi())->getPartsByNumber(array_column($cartItems, 'Num'));
    } catch (Throwable $e) {
        error_log($e->getMessage());
        http_response_code(503);
        exit('Unable to load the cart. Please try again.');
    }
?>

<html>
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="style.css">
    </head>

    <body class="cart-page">
        <img class="side-ad ad-left" src="https://students.cs.niu.edu/~z1977897/tires.png">
        <img class="side-ad ad-right" src="https://students.cs.niu.edu/~z1977897/tires.png">

        <h1>My Cart<hr></h1>
        <a href="nemtstore.php" class="top-right-btn2">
            Home
        </a>

        <img src="../shared/images/NEMT_LOGO.png" class="top-left-btn">

        <?php
            if (isset($_SESSION['message']))
            {
                echo "<p class='cart-message'>";
                echo $_SESSION['message'];
                echo "</p>";

                unset($_SESSION['message']);
            }
        ?>

        <div class="cart-table-scroll">
        <table class="cart-table">    
            <tr>
            <th>Part</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Remove</th>
            <th></th>
            </tr>

            <?php
                if (!$cartItems) {
                    echo "<tr><td colspan='4'>Shopping cart is empty</td></tr>";
                }

                foreach ($cartItems as $row)
                {
                    $number = (int)$row['Num'];
                    $description = htmlspecialchars($parts[$number]['description'] ?? 'Product unavailable', ENT_QUOTES, 'UTF-8');
                    $price = isset($parts[$number]) ? '$' . htmlspecialchars((string)$parts[$number]['price'], ENT_QUOTES, 'UTF-8') : 'Not available';
                    $quantity = (int)$row['CartQty'];
                    echo "<tr>
                    <td>{$description}</td>
                    <td>{$price}</td>

                    <td> <form method='POST' class='cart-quantity-form'>
                    <input type='hidden' name='update_id' value='{$number}'>
                    <input type='number' name='new_qty' value='{$quantity}' min='0' class='cart-quantity-input'>
                    <button type='submit' class='button2'>Update</button>
                    </form> </td>

                    <td> <form method='POST' class='cart-remove-form'>
                    <input type='hidden' name='remove_id' value='{$number}'>
                    <button type='submit' class='button1'>X</button>
                    </form> </td>
                    </tr>";
                }
            ?>
        </table>
        </div>

        <div class="cart-checkout">
            <a href="nemtcheckout.php" class="button2">
            Continue to checkout
            </a>
        </div>
    </body>
</html>