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
    $emailFailed = $_SESSION['order_confirmation_email_failed'] ?? false;
    unset($_SESSION['order_confirmation_email_failed']);

    $sort = $_GET['sort'] ?? $_POST['sort'] ?? '';
    if (!in_array($sort, ['', 'price_asc', 'price_desc'], true)) {
        $sort = '';
    }

    $minPrice = trim((string)($_GET['min_price'] ?? $_POST['min_price'] ?? ''));
    $maxPrice = trim((string)($_GET['max_price'] ?? $_POST['max_price'] ?? ''));

    // Ignore invalid price values.
    if ($minPrice !== '' && !is_numeric($minPrice)) {
        $minPrice = '';
    }
    if ($maxPrice !== '' && !is_numeric($maxPrice)) {
        $maxPrice = '';
    }

    $hideOutOfStock =
        ($_GET['hide_out_of_stock'] ?? $_POST['hide_out_of_stock'] ?? '') === '1';

    try {
        $catalog = [];
        foreach ((new LegacyApi())->getAllParts() as $part) {
            $catalog[$part['number']] = $part;
        }
        $inventory = [];
        foreach ($pdo->query('SELECT Num, InvQty FROM INVENTORY')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $inventory[$row['Num']] = (int)$row['InvQty'];
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
        http_response_code(503);
        exit('Unable to load catalog. Please try again.');
    }

    $products = array_values(array_filter($catalog, function ($part) use ($minPrice, $maxPrice, $hideOutOfStock, $inventory) {
        return ($minPrice === '' || (float)$part['price'] >= (float)$minPrice)
            && ($maxPrice === '' || (float)$part['price'] <= (float)$maxPrice)
            && (!$hideOutOfStock || ($inventory[$part['number']] ?? 0) > 0);
    }));
    usort($products, function ($left, $right) use ($sort) {
        $priceOrder = (float)$left['price'] <=> (float)$right['price'];
        if ($sort === 'price_desc') {
            $priceOrder = -$priceOrder;
        }
        return ($sort !== '' ? $priceOrder : 0) ?: ((int)$left['number'] <=> (int)$right['number']);
    });

    if(isset($_POST['addtocart']))
    {
        $partNum = filter_var($_POST['part_num'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $qty = filter_var($_POST['qty'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $stockQty = $inventory[$partNum] ?? 0;

        if ($partNum === false || $qty === false || !isset($catalog[$partNum]))
        {
            echo '<p>Invalid product or quantity.</p>';
        }
        else
        {
            $statement = $pdo->prepare("SELECT CartQty FROM CART WHERE TrackingID = ? AND Num = ?");
            $statement->execute([$trackingID, $partNum]);
            $row = $statement->fetch();

            $newQty = ($row ? (int)$row['CartQty'] : 0) + $qty;

            if ($newQty > $stockQty)
            {
                echo "<p> Unable to add more than what is in stock. There are currently $stockQty available. </p>";
            }
            elseif ($row)
            {
                $stmt = $pdo->prepare("UPDATE CART SET CartQty = ? WHERE TrackingID = ? AND Num = ?");
                $stmt->execute([$newQty, $trackingID, $partNum]);
            }
            else
            {
                $stmt = $pdo->prepare("INSERT INTO CART (TrackingID, Num, CartQty) VALUES (?, ?, ?)");
                $stmt->execute([$trackingID, $partNum, $qty]);
            }
        }
    }

    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(CartQty), 0) FROM CART WHERE TrackingID = ?'
    );
    $stmt->execute([$trackingID]);
    $cartItemCount = (int)$stmt->fetchColumn();
?>

<html>
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="style.css">
    </head>

    <body class="catalog-page">
        <img class="side-ad ad-left" src="https://students.cs.niu.edu/~z1977897/tires.png">
        <img class="side-ad ad-right" src="https://students.cs.niu.edu/~z1977897/tires.png">
    
        <h1>Catalog<hr></h1>

        <?php if ($emailFailed): ?>
            <p>Your order was placed, but its confirmation email could not be sent.</p>
        <?php endif; ?>

        <img src="../shared/images/NEMT_LOGO.png" class="top-left-btn">

        
        <a href="nemtcart.php" class="top-right-btn2">
            My Cart ( <?= $cartItemCount ?> )
        </a>

        <form method="get" class="catalog-filters">
            <label for="sort">Sort by price:</label>
            <select name="sort" id="sort">
                <option value="" <?= $sort === '' ? 'selected' : '' ?>>Default</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            </select>

            <label for="min_price">Minimum price:</label>
            <input type="number" name="min_price" id="min_price" min="0" step="0.01"
                value="<?= htmlspecialchars($minPrice, ENT_QUOTES, 'UTF-8') ?>">

            <label for="max_price">Maximum price:</label>
            <input type="number" name="max_price" id="max_price" min="0" step="0.01"
                value="<?= htmlspecialchars($maxPrice, ENT_QUOTES, 'UTF-8') ?>">
            
            <label>Hide out-of-stock items</label>
                <input type="checkbox" name="hide_out_of_stock" value="1"
                    <?= $hideOutOfStock ? 'checked' : '' ?>>
                

            <button class="button1" type="submit">Apply filters</button>
            <a href="nemtstore.php" class="button1">Clear filters</a>
        </form>

        <table class="catalog-table">
            <tr>
                <?php
                    $count = 0;

                    foreach ($products as $product)
                    {
                        //this makes the table 3 wide
                        if ($count % 5 == 0 && $count != 0)
                        {
                            echo "</tr><tr>";
                        }

                        $productNumber = (int)$product['number'];
                        $description = htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8');
                        $pictureURL = htmlspecialchars($product['pictureURL'] ?? '', ENT_QUOTES, 'UTF-8');
                        $price = htmlspecialchars((string)$product['price'], ENT_QUOTES, 'UTF-8');
                        echo "
                        <td width='20%'>
                            <br>
                            <a href='nemtproduct.php?id={$productNumber}'>
                                <img src='{$pictureURL}' width='180' height='auto'/>
                            </a>

                            <p>{$description}</p>
                            <p>\${$price}</p>
                            <form method='post'>
                                <button class='button button1' type='submit' name='addtocart'>ADD TO CART</button>
                                <input type='hidden' name='part_num' value='{$productNumber}'>
                                <input type='hidden' name='sort' value='{$sort}'>
                            </form>
                            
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