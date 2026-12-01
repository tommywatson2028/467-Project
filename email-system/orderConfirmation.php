<?php

function createOrderConfirmation($customerName, $TrackingID, $orderTotal)
{
    $name  = htmlspecialchars($customerName);
    $id    = htmlspecialchars($TrackingID);
    $total = number_format((float)$orderTotal, 2);
    return "
        <h2>Thank you for your order!</h2>
        <p>Hello $name,</p>
        <p>Your order has been successfully placed.</p>
        <p><strong>Order Number:</strong> $id</p>
        <p><strong>Order Total:</strong> \$$total</p>
        <p>We will notify you when your order ships.</p>";
}

?>