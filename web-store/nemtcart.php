<?php
    $username = "z1977897";//Will be changed later
    $passwd = "2004Mar29";//Will be changed later

    try
    {
        $dsn = "mysql:host=courses;dbname={$username}";
        $pdo = new PDO($dsn, $username, $passwd);
    }
    catch(PDOException $e)
    {
        echo "Connection failed " . $e->getmessage();
        exit();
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
            $id = $_POST['update_id'];
            $qty = intval($_POST['new_qty']);

            $curqua = $pdo->prepare(
                "SELECT parts.*, INVENTORY.InvQty
                FROM parts
                LEFT JOIN INVENTORY ON INVENTORY.Num = parts.number
                WHERE parts.number = ?"
            );
            $curqua->execute([$id]);
            $row = $curqua->fetch(PDO::FETCH_ASSOC);

            $stock = (int)$row['InvQty'];

            if ($qty > 0 and $qty <= $stock)
            {
                $stmt = $pdo->prepare("
                UPDATE CART
                SET CartQty = ?
                WHERE TrackingID = ? AND Num = ?
                ");
                $stmt->execute([$qty, $trackingID, $_POST['update_id']]);
            }
            elseif($qty == 0)
            {
                //Remove item if quantity = 0
                $stmt = $pdo->prepare("
                DELETE FROM CART
                WHERE TrackingID = ? AND Num = ?
                ");
                $stmt->execute([$trackingID, $_POST['update_id']]);
            }
            else
            {
                $stmt = $pdo->prepare("
                UPDATE CART
                SET CartQty = ?
                WHERE TrackingID = ? AND Num = ?
                ");
                $stmt->execute([$stock, $trackingID, $_POST['update_id']]);
                $_SESSION['message'] = "The amount you have selected is more than the quantity we have in stock. The amount in stock has been applied to your cart.";
            }
        }

        //Redirect to prevent resubmission
        header("Location: nemtcart.php");
        exit;
    }
?>

<html>
    <head>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="style.css">
    </head>

    <body style="background-color:black">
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
                echo "<p style='color:white; text-align:center;'>";
                echo $_SESSION['message'];
                echo "</p>";

                unset($_SESSION['message']);
            }
        ?>

        <table>    
            <tr>
            <th>Part</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Remove</th>
            <th></th>
            </tr>

            <?php
                $statement = $pdo->prepare("
                    SELECT s.number, s.description, s.price, c.CartQty
                    FROM CART c
                    JOIN parts s
                    ON c.Num = s.number
                    WHERE c.TrackingID = ?
                ");

                $statement->execute([$trackingID]);

                if ($statement->rowCount() === 0) {
                    echo "<tr><td colspan='4'>Shopping cart is empty</td></tr>";
                }

                while ($row = $statement->fetch())
                {
                    echo "<tr>
                    <td>{$row['description']}</td>
                    <td>\${$row['price']}</td>

                    <td> <form method='POST' style='margin:0; display:flex; justify-content:center; gap:5px;'>
                    <input type='hidden' name='update_id' value='{$row['number']}'>
                    <input type='number' name='new_qty' value='{$row['CartQty']}' min='0' style='width:60px; text-align:center;'>
                    <button type='submit' class='button2'>Update</button>
                    </form> </td>

                    <td> <form method='POST' style='margin:0;'>
                    <input type='hidden' name='remove_id' value='{$row['number']}'>
                    <button type='submit' class='button1'>X</button>
                    </form> </td>
                    </tr>";
                }
            ?>
        </table>

        <div style="text-align: center; margin-top: 30px;">
            <a href="nemtcheckout.php" class="button2">
            Continue to checkout
            </a>
        </div>
    </body>
</html>