<?php

require_once __DIR__ . '/sendEmail.php';
require_once __DIR__ . '/orderConfirmation.php';

// Sends the order confirmation email for an order that is already saved in ORDERS.
// Returns true if the email was sent, false otherwise.
function sendOrderConfirmationEmail(PDO $pdo, string $trackingID)
{
    $stmt = $pdo->prepare("SELECT Name, Contact, TotalPrice FROM ORDERS WHERE TrackingID = ?");
    $stmt->execute([$trackingID]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        error_log("Order confirmation: no order found for TrackingID $trackingID");
        return false;
    }

    return sendEmail(
        $order['Contact'],
        "Order Confirmation - $trackingID",
        createOrderConfirmation($order['Name'], $trackingID, $order['TotalPrice'])
    );
}

?>