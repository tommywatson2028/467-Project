<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
    try 
    {
        $username = "z1977897";
        $password = "2004Mar29";
        $dsn = "mysql:host=courses;dbname=z1977897";
        $pdo = new PDO($dsn, $username, $password);
    }
    catch(PDOException $e)
    {
        echo "Connection to database failed: " . $e->getMessage();
    }

    session_start();
    $trackingID = session_id();

    $sortOptions = [
    ''            => 'number ASC',
    'price_asc'   => 'price ASC',
    'price_desc'  => 'price DESC'
    ];

    $sort = $_GET['sort'] ?? $_POST['sort'] ?? '';
    $orderBy = $sortOptions[$sort] ?? $sortOptions[''];

    $stmt = $pdo->prepare("SELECT * FROM parts ORDER BY $orderBy");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if(isset($_POST['qty']))
    {
        $qty = $_POST['qty'];
    }
    else
    {
        $qty = 1;
    }

    if(isset($_POST['addtocart']))
    {
        $partNum=$_POST['part_num'];

        // Get current inventory quantity for this item
        $invStmt = $pdo->prepare(
            "SELECT parts.*, INVENTORY.InvQty
            FROM parts
            LEFT JOIN INVENTORY ON INVENTORY.Num = parts.number
            WHERE parts.number = ?"
        );
        $invStmt->execute([$partNum]);
        $invRow = $invStmt->fetch();
        
        // Store inventory quantity for comparison
        $stockQty = (int)$invRow['InvQty'];

        // Check if item is already in the user's cart
        $statement = $pdo->prepare("SELECT CartQty FROM CART WHERE TrackingID = ? AND Num = ?");
        $statement->execute([$trackingID, $partNum]);
        $row = $statement->fetch();

        if($row)
        {
            // Calculate new quantity if one more item is added
            $currentQty = (int)$row['CartQty'];
            $newQty = $currentQty + $qty;

            // Prevent adding more items than what is available in stock
            if ($newQty > $stockQty)
            {
                echo "<p> Unable to add more than what is in stock. There are currently $stockQty available. </p>";
            }
            else
            {
            // Update cart with checked quantity
                $stmt = $pdo->prepare("UPDATE CART SET CartQty = ? WHERE TrackingID = ? AND Num = ?");
                $stmt->execute([$newQty, $trackingID, $partNum]);
            }
        }
        else
        {
            // Prevent adding item if it is out of stock
            if ($stockQty < 1)
            {
                echo "This item is out of stock.";
            }
            else
            {
                // Insert new item into cart with quantity of 1
                $stmt = $pdo->prepare("INSERT INTO CART (TrackingID, Num, CartQty) VALUES (?, ?, ?)");
                $stmt->execute([$trackingID, $partNum, $qty]);
            }
        }
    }
?>

<html>
    <head>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="style.css">
    </head>

    <body style="background-color:#000000">
        <img class="side-ad ad-left" src="https://students.cs.niu.edu/~z1977897/tires.png">
        <img class="side-ad ad-right" src="https://students.cs.niu.edu/~z1977897/tires.png">
    
        <h1>Catalog<hr></h1>

        <img src="../shared/images/NEMT_LOGO.png" class="top-left-btn">

        <a href="nemtcart.php" class="top-right-btn2">
            My Cart
        </a>

        <form method="get">
            <label for="sort">Sort by price:</label>
            <select name="sort" id="sort">
                <option value="" <?= $sort === '' ? 'selected' : '' ?>>Default</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            </select>
            <button class="button1" type="submit">Sort</button>
        </form>

        <table>
            <tr>
                <?php
                    $count = 0;

                    foreach ($products as $product)
                    {
                        //this makes the table 3 wide
                        if ($count % 3 == 0 && $count != 0)
                        {
                            echo "</tr><tr>";
                        }

                        echo "
                        <td width='33.33%'>
                            <br>
                            <a href='nemtproduct.php?id={$product['number']}'>
                                <img src='{$product['pictureURL']}' width='300' height='auto'/>
                            </a>

                            <form method='post'>
                                <button class='button button1' type='submit' name='addtocart'>ADD TO CART</button>
                                <input type='hidden' name='part_num' value='{$product['number']}'>
                                <input type='hidden' name='sort' value='{$sort}'>
                            </form>

                            <p>{$product['description']}</p>
                            <p>\${$product['price']}</p>
                            <br>
                        </td>
                        ";

                        $count++;
                    }
                ?>
            </tr>
        </table>
    </body>
</html>