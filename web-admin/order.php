<?php
session_start();

// Check admin privileges
if (!isset($_SESSION['EmpID']) || $_SESSION['IsAdmin'] !== true) {
    header('Location: ../web-login/employeeDashboard.php');
    exit();
}

include '../shared/helpers.php';
include '../backend/adminFunctions.php'; // backend provides get_order()
include '../shared/setConnectionParams.php';

try {
  $pdo = new PDO($dsn, $username, $password);
}
catch (PDOException $e) {
  error_log($e->getMessage());
  http_response_code(500);
  exit('Connection to database failed.');
}

$id = $_GET['id'] ?? '';
try {
  $order = is_string($id) ? get_order($id, $pdo) : null;
} catch (Throwable $e) {
  error_log($e->getMessage());
  http_response_code(503);
  exit('Unable to load order details. Please try again.');
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin - Order Detail</title>
  <link rel="stylesheet" href='../shared/css/styles.css'>
</head>
<body class="adm-page">
<nav class="nav-bar">
    <a href='index.php' class="nav-link">↩ Back</a>
    <a href='index.php' class="nav-link active">Orders</a>
    <a href='shipping.php' class="nav-link">Shipping Charges</a>
    <form class="nav-logout" action="../backend/login-svc/logout.php" method="POST">
      <button type="submit">Log Out</button>
    </form>
</nav>
  <div class="page-header">
    <img class="logo" src='../shared/images/NEMT_LOGO.png' alt="NEMT Auto Parts">
    <h1 class="title">Order <?= $order ? '#' . h($order['id']) : '' ?></h1>
  </div>
  

  <div class="adm-card">
    <?php if (!$order): ?>
      <p class="error">Order not found.</p>
    <?php else: ?>
    <dl class="detail-grid">
      <dt>Date</dt><dd><?= h($order['date']) ?></dd>
      <dt>Status</dt><dd><?= h($order['status']) ?></dd>
      <dt>Customer</dt><dd><?= h($order['customer_name']) ?></dd>
      <dt>Email</dt><dd><?= h($order['email']) ?></dd>
      <dt>City</dt><dd><?= h($order['city']) ?></dd>
      <dt>Street</dt><dd><?= h($order['street']) ?></dd>
      <dt>Card</dt><dd><?= $order['cc_num'] ? '**** ' . h(substr($order['cc_num'], -4)) : 'Not available' ?></dd>
      <dt>Total weight</dt><dd><?= h($order['weight']) ?> lb</dd>
    </dl>

    <table class="data-table">
      <tr><th>Part #</th><th>Description</th><th class="num">Qty</th><th class="num">Unit Price</th><th class="num">Line Total</th></tr>
      <?php foreach ($order['items'] as $i): ?>
      <tr>
        <td><?= h($i['part_number']) ?></td>
        <td><?= h($i['description']) ?></td>
        <td class="num"><?= h($i['qty']) ?></td>
        <td class="num"><?= $i['price'] === null ? 'Not available' : money($i['price']) ?></td>
        <td class="num"><?= $i['price'] === null ? 'Not available' : money($i['price'] * $i['qty']) ?></td>
      </tr>
      <?php endforeach; ?>
      <tr><td colspan="4" class="num">Order total</td><td class="num"><?= money($order['total']) ?></td></tr>
    </table>
    <?php endif; ?>
  </div>
</body>
</html>
