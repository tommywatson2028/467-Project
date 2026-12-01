<?php

require_once __DIR__ . '/sendEmail.php';
require_once __DIR__ . '/shippingConfirmation.php';

function sendShippingConfirmationEmail(PDO $pdo, string $trackingID)
{
    $stmt = $pdo->prepare("SELECT Name, Contact FROM ORDERS WHERE TrackingID = ?");
    $stmt->execute([$trackingID]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        error_log("Shipping confirmation: no order found for TrackingID $trackingID");
        return 'email_failed';
    }

    $sent = sendEmail(
        $order['Contact'],
        "Your order has shipped - $trackingID",
        createShippingConfirmation($order['Name'], $trackingID)
    );

    return $sent ? 'shipped' : 'email_failed';
}

?>