<?php

function createShippingConfirmation($customerName, $TrackingID)
{
    $name = htmlspecialchars($customerName);
    $id   = htmlspecialchars($TrackingID);

    $message = "
        <h2>Your order has shipped!</h2>
        <p>Hello $name,</p>
        <p>Your order has been shipped.</p>
        <p><strong>Order Number:</strong> $id</p>
        <p>Thank you for shopping with us!</p>
    ";

    return $message;
}

?>