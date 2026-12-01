<?php
    include '../shared/setConnectionParams.php';
    require_once __DIR__ . '/../email-system/orderEmailHandler.php';
    require_once __DIR__ . '/../backend/legacyApi.php';

    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ALL);

    try {
        $pdo = new PDO($dsn, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }
    catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(503);
        exit('Unable to load checkout. Please try again.');
    }

    session_start();
    $trackingID = session_id();

    $TotalPrice = 0.00;

    try {
        $sqlPrepared = $pdo->prepare('SELECT Num, CartQty FROM CART WHERE TrackingID = ?');
        $sqlPrepared->execute([$trackingID]);
        $cartRows = $sqlPrepared->fetchAll(PDO::FETCH_ASSOC);
        $parts = (new LegacyApi())->getPartsByNumber(array_column($cartRows, 'Num'));
        $cartItems = [];
        $unavailableItems = false;
        foreach ($cartRows as $row) {
            $part = $parts[$row['Num']] ?? null;
            if (!$part || (int)$row['CartQty'] <= 0) {
                $unavailableItems = true;
                continue;
            }
            $part['CartQty'] = $row['CartQty'];
            $cartItems[] = $part;
        }
        if ($unavailableItems) {
            $cartItems = [];
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
        http_response_code(503);
        exit('Unable to load checkout. Please try again.');
    }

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

    foreach($cartItems ? $brackets : [] as $bracket)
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
    $errorMessage = $unavailableItems ? 'Your cart contains an unavailable item. Please update your cart.' : '';

    if ($_SERVER["REQUEST_METHOD"] === "POST")
    {
        $CreditCard = $_POST["Credit_Card"] ?? "";
        $CreditCardExp = $_POST["Credit_Card_Exp"] ?? "";
        $UserName   = $_POST["User_Name"] ?? "";
        $EmailAdd   = $_POST["Email_Add"] ?? "";
        $ShipAdd    = $_POST["Ship_Add"] ?? "";
        $BillAdd    = $_POST["Bill_Add"] ?? "";

        if (!$cartRows || $unavailableItems)
        {
            $errorMessage = 'Your cart is empty or contains an unavailable item. Please update your cart.';
        }
        elseif (!is_string($CreditCard) || !in_array($CreditCard, ['4111111111111111', '4000000000000002'], true))
        {
            $errorMessage = 'Use a documented fictional test card.';
        }
        elseif (!is_string($CreditCardExp) || !preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D', $CreditCardExp))
        {
            $errorMessage = 'Enter the card expiration date as YYYY-MM.';
        }
        elseif (!is_string($EmailAdd) || !filter_var($EmailAdd, FILTER_VALIDATE_EMAIL))
        {
            $errorMessage = 'Enter a valid email address.';
        }
        elseif (is_string($ShipAdd) && is_string($BillAdd) && is_string($EmailAdd) && is_string($UserName) &&
                !empty($ShipAdd) &&
                !empty($BillAdd) &&
                !empty($EmailAdd) &&
                !empty($UserName) &&
                strlen($ShipAdd) <= 50 &&
                strlen($EmailAdd) <= 50 &&
                strlen($UserName) <= 50 &&
                strlen($BillAdd) <= 50)
        {
            try {
                $authorization = (new LegacyApi())->authorizeCreditCard($FormatTotal, $CreditCard, $CreditCardExp);
                if (($authorization['authorized'] ?? null) === false) {
                    $errorMessage = 'Payment authorization was declined.';
                } elseif (($authorization['authorized'] ?? null) !== true
                    || !is_string($authorization['authorization_number'] ?? null)
                    || $authorization['authorization_number'] === '') {
                    throw new RuntimeException('Unexpected authorization response.');
                }
            } catch (Throwable $e) {
                error_log('Payment authorization request failed.');
                $errorMessage = 'Payment authorization is unavailable. Please try again.';
            }

            if ($errorMessage === '') {
            try {
                $pdo->beginTransaction();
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
                    substr($CreditCard, -4),
                    $BillAdd,
                    $ShipAdd,
                    $EmailAdd,
                    $formatedNow
                ]);

                foreach($cartItems as $item)
                {
                    $sqlRequests = $pdo->prepare("
                    INSERT INTO REQUESTS (TrackingID, Num, OrderQty, PartDescription, UnitPrice)
                    VALUES (?, ?, ?, ?, ?)
                    ");

                    $Qty = (int)$item['CartQty'];
                    $partNumber = (int)$item['number'];

                    $sqlRequests->execute([
                        $trackingID,
                        $partNumber,
                        $Qty,
                        $item['description'],
                        $item['price']
                    ]);
                }

                $reserveStmt = $pdo->prepare('UPDATE INVENTORY SET InvQty = InvQty - ? WHERE Num = ? AND InvQty >= ?');
                foreach ($cartItems as $item)
                {
                    $qty = (int)$item['CartQty'];
                    $reserveStmt->execute([$qty, (int)$item['number'], $qty]);
                    if ($reserveStmt->rowCount() !== 1) {
                        $errorMessage = 'Some items no longer have enough stock. Please update your cart.';
                        throw new RuntimeException('Inventory reservation failed.');
                    }
                }

                $deleteCart = $pdo->prepare("
                    DELETE FROM CART WHERE TrackingID = ?
                ");

                $deleteCart->execute([$trackingID]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($e->getMessage());
                if ($errorMessage === '') {
                    $errorMessage = 'Unable to place your order. Please try again.';
                }
            }

            if ($errorMessage === '') {
                session_regenerate_id(true);
                //echo $trackingID;

                try {
                    $emailSent = sendOrderConfirmationEmail($pdo, $trackingID);
                } catch (Throwable $e) {
                    error_log('Order confirmation email failed: ' . $e->getMessage());
                    $emailSent = false;
                }
                $_SESSION['order_confirmation_email_failed'] = !$emailSent;

                // Redirect ONLY after successful insert
                header("Location: nemtstore.php?success=1");
                exit;
            }
            }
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

        <?php if (!empty($errorMessage)): ?>
        <p style="color:red; font-size:20px; text-align:center;">
            <?= $errorMessage ?>
        </p>
        <?php endif; ?>
        <?php if ($TotalPrice > 0 && !$unavailableItems): ?>
        <form method="POST" class="track-form">
            <input type="text" placeholder="Name" name="User_Name" required>
            <input type="email" placeholder="Email" name="Email_Add" required>
            <input type="text" placeholder="Card number" name="Credit_Card" inputmode="numeric" maxlength="16" required>
            <label for="credit-card-expiration" style="color:white;">Card expiration</label>
            <input type="text" id="credit-card-expiration" name="Credit_Card_Exp" required>
            <input type="text" placeholder="Street" name="Ship_Add" required>
            <input type="text" placeholder="City" name="Bill_Add" required>
            <button class='button button1' type="submit">Place Order</button>
        </form>

        <h3><br></h3>

        <?php elseif (!$unavailableItems): ?>
        <p style="color:red; font-size:24px; text-align:center;">
            Your cart is empty — add items before checking out.
        </p>

        <?php endif; ?>
    </body>
</html>