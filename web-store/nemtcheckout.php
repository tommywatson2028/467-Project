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

    ini_set('display_errors', 1);
    error_reporting(E_ALL);

    $TotalPrice = 0.00;

    $sqlPrepared = $pdo->prepare("
        SELECT parts.number, parts.price, CART.CartQty, parts.weight
        FROM CART 
        JOIN parts 
        ON CART.Num = parts.number
        WHERE CART.TrackingID = ? 
    "); // TrackingID = SessionID

    $sqlPrepared->execute([$trackingID]);
    $cartItems = $sqlPrepared->fetchAll(PDO::FETCH_ASSOC);

    $sqlBrackets = $pdo->prepare("
        SELECT * FROM BRACKETS 
    ");

    $sqlBrackets->execute();
    $brackets = $sqlBrackets->fetchAll(PDO::FETCH_ASSOC);
    $ShipHand = 0.00;
    $WeightTotal = 0.00;

    $PriceArray = [];
?>

<?php
    $DefaultStatus = "Processed";
    foreach($cartItems as $item)
    {
        $Price = (float)$item['price'];
        $Qty = (int)$item['CartQty'];
        $Weight = (float)$item['weight'];

        $WeightTotal += $Weight * $Qty;
                        
        $lineTotal = $Price * $Qty;

        $PriceArray[] = number_format($lineTotal, 2, '.', ''); // Adds current Price into the array to be used and formatted later
        $TotalPrice += $lineTotal;
    }

    foreach($brackets as $bracket)
    {
        if ($WeightTotal >= $bracket['MinWeight'] && 
            $WeightTotal < $bracket['MaxWeight'])
        {
            $ShipHand = $bracket['Charge'];
            break;
        }
    }
    if($TotalPrice >= 250)
    {
        $ShipHand = 0;
    }
    $TotalPrice += $ShipHand;

    $FormatTotal = number_format($TotalPrice, 2, '.', '');
    $errorMessage = "";

    if ($_SERVER["REQUEST_METHOD"] === "POST")
    {
        $CreditCard = $_POST["Credit_Card"] ?? "";
        $CreditCardExp = $_POST["Credit_Card_Exp"] ?? "";
        $UserName   = $_POST["User_Name"] ?? "";
        $EmailAdd   = $_POST["Email_Add"] ?? "";
        $ShipAdd    = $_POST["Ship_Add"] ?? "";
        $BillAdd    = $_POST["Bill_Add"] ?? "";

        if (!preg_match('/^\d{16}$/', $CreditCard))
        {
            $errorMessage = "Credit Card must be exactly 16 digits.";
        }
        elseif (!empty($ShipAdd) &&
                !empty($BillAdd) &&
                !empty($EmailAdd) &&
                !empty($UserName) &&
                strlen($ShipAdd) <= 50 &&
                strlen($EmailAdd) <= 50 &&
                strlen($UserName) <= 50 &&
                strlen($BillAdd) <= 50)
        {
            // Insert the order
            $sqlInsert = $pdo->prepare("
                INSERT INTO ORDERS (TrackingID, Status, TotalPrice, TotalWeight, Name, CCNumber, City, Street, Contact, OrderDate)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            date_default_timezone_set('America/Chicago');
            $now = new DateTime();
            $formatedNow = $now->format('Y-m-d');

            $sqlInsert->execute([
                $trackingID,
                $DefaultStatus,
                $TotalPrice,
                $WeightTotal,
                $UserName,
                $CreditCard,
                $BillAdd,
                $ShipAdd, 
                $EmailAdd,
                $formatedNow
            ]);
            
            foreach($cartItems as $item)
            {
                $sqlRequests = $pdo->prepare("
                    INSERT INTO REQUESTS (TrackingID, Num, OrderQty)
                    VALUES (?, ?, ?)
                ");

                $Qty = (int)$item['CartQty'];
                $partNumber = (int)$item['number'];

                $sqlRequests->execute([
                    $trackingID,
                    $partNumber,
                    $Qty
                ]);
            }

            //remove from inventory
            $subtractStmt = $pdo->prepare("
                SELECT INVENTORY.Num, CART.CartQty, INVENTORY.InvQty
                FROM CART 
                JOIN INVENTORY 
                ON CART.Num = INVENTORY.Num
                WHERE CART.TrackingID = ?
            "); 

            $subtractStmt->execute([$trackingID]);
            $removeItems = $subtractStmt->fetchAll(PDO::FETCH_ASSOC);

            foreach($removeItems as $rItem)
            {
                $newQty = $rItem['InvQty'] - $rItem['CartQty'];
                $ID = $rItem['Num'];
                
                $remove = $pdo->prepare("UPDATE INVENTORY SET InvQty = ? WHERE Num = ?");
                $remove->execute([$newQty, $ID]);
            }

            $deleteCart = $pdo->prepare("
                DELETE FROM CART WHERE TrackingID = ?
            ");

            $deleteCart->execute([$trackingID]);

            session_regenerate_id(true);
            //echo $trackingID;

            // Redirect ONLY after successful insert
            header("Location: nemtstore.php?success=1");
            exit;
        }
        else {
            $errorMessage = "Please complete all fields. Each field must be 50 characters or less.";
        }
    }
?>

<!DOCTYPE HTML>
<html>
    <head>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">

        <meta charset="UTF-8">
        <style>
            h1 {text-align: center; font-family:'Nunito', sans-serif; color:#FFFFFF;}
            .track-form {
                width: 90%;
                max-width: 400px;
                margin: 0 auto;
                text-align: center;
            }

            .track-form input {
                width: 100%;
                padding: 12px;
                font-size: 1rem;
                border: 2px solid black;
                border-radius: 8px;
                margin-bottom: 10px;
                box-sizing: border-box;
            }

            .track-form button {
                margin-top: 10px;
                padding: 10px 16px;
                background-color: black;
                color: white;
                border: none;
                border-radius: 8px;
                cursor: pointer;
            }

            .track-form button:hover {
                background-color: black;
            }

                .top-right-btn {
                position: fixed;
                top: 15px;
                right: 15px;

                background-color: #94000c;
                color: white;

                padding: 10px 16px;
                border-radius: 10px;

                text-decoration: none;
                font-weight: bold;

                z-index: 999; /* stays above everything */
                box-shadow: 0px 4px 10px rgba(0,0,0,0.2);
                transition: 0.3s ease;

            
                width: 100px;
                max-width: 200px;
                text-align: center;
            }

            .top-right-btn:hover {
                background-color: #94000c;
                transform: scale(1.05);
            }

            /* ------------------------------
            Top Button 2 
            ------------------------------*/
            .top-right-btn2 {
                position: fixed;
                top: 20px;
                right: 15px;

                background-color: #94000c;
                color: white;

                padding: 10px 16px;
                border-radius: 10px;

                text-decoration: none;
                font-weight: bold;

                z-index: 999; /* stays above everything */
                box-shadow: 0px 4px 10px rgba(0,0,0,0.2);
                transition: 0.3s ease;

                width: 100px;
                max-width: 200px;
                text-align: center;
            }

            .top-right-btn2:hover {
                background-color: #94000c;
                transform: scale(1.05);
            }

            .page-wrapper {
                width: 50%;
                max-width: 1000px;
                margin: 30px auto;
                padding: 1%;
                background: #94000c;
                border-radius: 20px;
                box-shadow: 0px 4px 15px rgba(0,0,0,0.1);
                position: relative;
                z-index: 2; /* keeps content above side images */
            }

            body {
                background-color: black;
                margin: 0;
                font-family: 'Nunito', sans-serif;
            }
            .checkout-top {
                background-color: black;
                margin: 10px auto;
                font-size: 60px;
                font-weight: bold;
                padding: 2%;
                border-radius: 10px;
            }    
            .checkout {
                margin: 5px auto;
                padding: 1%;
                border-radius: 10px;
            }
            .checkout-prices {
                text-align: center;
                font-size: 30px;
                color: white;
            }
            .checkout-total {
                text-align: center;
                font-size: 30px;
                font-weight: bold;
                color: white;
                background-color: #94000c;
            }
            .checkout-total h2 {
                margin-top: 1%;
                margin-bottom: 0;
                padding-top: 0;
            }

            .top-left-btn
            {
                position: fixed;
                top: 0px;
                left: 8px;

                border-radius: 10px;

                text-decoration: none;
                font-weight: bold;

                z-index: 999; /* stays above everything */
                box-shadow: 0px 4px 10px rgba(0,0,0,0.2);
                transition: 0.3s ease;

                width: 100px;
                max-width: 200px;
                text-align: center;
                font-family:'Nunito', sans-serif; 
            }

            .top-left-btn:hover 
            {
                transform: scale(1.0);
            }

            .side-ad {
                position: fixed;
                top: 12%;              /* pushes them down a bit */
                width: 24vh;           /* narrow like ads */
                height: 75vh;          /* NOT full page height */
                object-fit: cover;
                z-index: 0;
                opacity: 0.85;
                border-radius: 10px;
            }
            .ad-left {
                pointer-events: none;
                left: 10px;   /* space from edge */
            }

            .ad-right {
                pointer-events: none;
                right: 10px;  /* space from edge */
            }
            .button 
            {
                border: none;
                color: white;
                padding: 16px 32px;
                text-align: center;
                text-decoration: none;
                display: inline-block;
                font-size: 16px;
                margin: 4px 2px;
                transition-duration: 0.3s;
                cursor: pointer;
            }

            .button1 
            {
                background-color: white; 
                color: black; 
                border: 2px solid #94000c;
                padding: 5px 10px;
                border-radius: 10px;
            }

            .button1:hover 
            {
                background-color: #c90d00;
                color: white;
                border-radius: 10px;
            }
        </style>
    </head>

    <body>
        <h1>Checkout<hr></h1>
        <a href="nemtstore.php" class="top-right-btn2">
            Home
        </a>
    
        <img class="side-ad ad-left" src="https://students.cs.niu.edu/~z1977897/tires.png">
        <img class="side-ad ad-right" src="https://students.cs.niu.edu/~z1977897/tires.png">
        <img src="../shared/images/NEMT_LOGO.png" class="top-left-btn">

        <div class="page-wrapper">
            <div class="checkout checkout-prices">
                <div class="checkout-top">
                    Checkout Total
                </div>

                <br>

                <?php
                    foreach ($PriceArray as $value)
                    {
                        echo "$" .  $value . "<br>";
                    }
                ?>
            </div>

            <div class="checkout checkout-total">
                Shipping: 
                $<?php echo $ShipHand?>
                <h2>Total: 
                $<?php echo $FormatTotal?></h2>
            </div>
        </div>

        <?php if ($TotalPrice > 0): ?>

        <?php if (!empty($errorMessage)): ?>
        <p style="color:red; font-size:20px; text-align:center;">
            <?= $errorMessage ?>
        </p>

        <?php endif; ?>
        <form method="POST" class="track-form">
            <input type="text" placeholder="Name" name="User_Name" required>
            <input type="text" placeholder="Email" name="Email_Add" required>
            <input type="text" placeholder="Credit Card Number" name="Credit_Card" required>
            <input type="text" placeholder="Credit Card Expiration" name="Credit_Card_Exp" required>
            <input type="text" placeholder="Street" name="Ship_Add" required>
            <input type="text" placeholder="City" name="Bill_Add" required>
            <button class='button button1' type="submit">Place Order</button>
        </form>

        <h3><br></h3>

        <?php else: ?>
        <p style="color:red; font-size:24px; text-align:center;">
            Your cart is empty — add items before checking out.
        </p>

        <?php endif; ?>
    </body>
</html>