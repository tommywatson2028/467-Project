<?php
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

    session_start();
    $trackingID = session_id();

    //check if id exists
    if (!isset($_GET['id'])) {
        die("No product selected.");
    }

    $id = $_GET['id'];

    //get product
    $stmt = $pdo->prepare(
        "SELECT parts.*, INVENTORY.InvQty
        FROM parts
        LEFT JOIN INVENTORY ON INVENTORY.Num = parts.number
        WHERE parts.number = ?"
    );
    $stmt->execute([$id]);
    $product = $stmt->fetch();

    //check if product exists
    if (!$product) {
        die("Product not found.");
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
        <img src="../shared/images/NEMT_LOGO.png" class="top-left-btn">

        <h1><?= htmlspecialchars($product['description']) ?><hr></h1>

        <img src="<?= htmlspecialchars($product['pictureURL']) ?>" style="width: 40%;">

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