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

    //check if id exists
    if (!isset($_GET['id'])) {
        die("No product selected.");
    }

    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        http_response_code(404);
        exit('Product not found.');
    }

    try {
        $parts = (new LegacyApi())->getPartsByNumber([$id]);
        $product = $parts[$id] ?? null;
        if ($product) {
            $stmt = $pdo->prepare('SELECT InvQty FROM INVENTORY WHERE Num = ?');
            $stmt->execute([$id]);
            $product['InvQty'] = (int)($stmt->fetchColumn() ?: 0);
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
        http_response_code(503);
        exit('Unable to load product. Please try again.');
    }

    //check if product exists
    if (!$product) {
        http_response_code(404);
        die("Product not found.");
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

    <body class="product-page">

        <img class="side-ad ad-left" src="https://students.cs.niu.edu/~z1977897/tires.png">
        <img class="side-ad ad-right" src="https://students.cs.niu.edu/~z1977897/tires.png">
        <img src="../shared/images/NEMT_LOGO.png" class="top-left-btn">

        <h1><?= htmlspecialchars($product['description']) ?><hr></h1>

        <img src="<?= htmlspecialchars($product['pictureURL']) ?>" class="product-image">

        <p>Price: $<?= $product['price'] ?></p>
        <p>Stock: <?= $product['InvQty'] ?></p>
        <p>Weight: <?= htmlspecialchars($product['weight']) ?></p>

        <form method="POST" action="nemtstore.php">
            <input type="hidden" name="part_num" value="<?= $product['number'] ?>">
        
            <p>Quantity:
                <input type="number" name="qty" value="1" min="1" max="<?= $product['InvQty'] ?>" required>
                <br>
                <br>
                <button class="button button1" type="submit" name="addtocart">Add to Cart</button>
            </p>
        </form>

        <a href="nemtcart.php" class="top-right-btn1">
            My cart
        </a>

        <a href="nemtstore.php" class="top-right-btn2">
            Home
        </a>

        
    </body>
</html>