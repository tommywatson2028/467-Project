<?php

require_once __DIR__ . '/sendEmail.php';
require_once __DIR__ . '/shippingConfirmation.php';

// Marks an order as Shipped and emails the customer.
// Returns 'shipped' if the status changed and the email went out,
// 'email_failed' if the status changed but the email didn't send,
// 'unchanged' if the order was already shipped or doesn't exist.
function markOrderShipped(PDO $pdo, $trackingID)
{
    $update = $pdo->prepare("UPDATE ORDERS SET Status = 'Shipped' WHERE TrackingID = ? AND Status <> 'Shipped'");
    $update->execute([$trackingID]);

    if ($update->rowCount() === 0) {
        return 'unchanged';   // prevents duplicate emails on a double click
    }

    $stmt = $pdo->prepare("SELECT Name, Contact FROM ORDERS WHERE TrackingID = ?");
    $stmt->execute([$trackingID]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    $sent = sendEmail(
        $order['Contact'],
        "Your order has shipped - $trackingID",
        createShippingConfirmation($order['Name'], $trackingID)
    );

    return $sent ? 'shipped' : 'email_failed';
}

?>