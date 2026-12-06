<?php
session_start();

// Check admin privileges
if (!isset($_SESSION['EmpID']) || $_SESSION['IsAdmin'] !== true) {
    header('Location: ../web-login/employeeDashboard.php');
    exit();
}

include '../shared/helpers.php';
include '../backend/adminFunctions.php'; // backend provides search_orders()
include '../shared/setConnectionParams.php';

try {
  $pdo = new PDO($dsn, $username, $password);
}
catch (PDOException $e) {
  error_log($e->getMessage());
  http_response_code(500);
  exit('Connection to database failed.');
}

// Expected: array of ['id', 'date', 'customer_name', 'status', 'total']
$orders = search_orders($_GET, $pdo);
$status = $_GET['status'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin - Orders</title>
  <link rel="stylesheet" href='../shared/css/styles.css'>
</head>
<body class="adm-page">
  <nav class="nav-bar" aria-label="Main navigation">
    <a href='../web-login/employeeDashboard.php' class="nav-link">↩ Back</a>
    <a href='index.php' class="nav-link active">Orders</a>
    <a href='shipping.php' class="nav-link">Shipping Charges</a>
    <form class="nav-logout" action="../backend/login-svc/logout.php" method="POST">
      <button type="submit">Log Out</button>
    </form>
  </nav>
  <div class="page-header">
    <img class="logo" src='../shared/images/NEMT_LOGO.png' alt="NEMT Auto Parts">
    <h1 class="title">All Orders</h1>
  </div>
  
    <div class="adm-card">
      <h2 class="table-title">Search Orders</h2>
      <form class="filters" method="get" action="index.php">
        <label>Date from <input class="input-field" type="date" name="date_from" value="<?= h($_GET['date_from'] ?? '') ?>"></label>
        <label>Date to <input class="input-field" type="date" name="date_to" value="<?= h($_GET['date_to'] ?? '') ?>"></label>
        <label>Status
          <select class="input-field" name="status">
            <option value="">All</option>
            <option value="Processed" <?= $status === 'Processed' ? 'selected' : '' ?>>Processed</option>
            <option value="Shipped" <?= $status === 'Shipped' ? 'selected' : '' ?>>Shipped</option>
          </select>
        </label>
        <label>Min price <input class="input-field" type="number" min="0" step="0.5" name="min_price" value="<?= h($_GET['min_price'] ?? '') ?>"></label>
        <label>Max price <input class="input-field" type="number" min="0" step="0.5" name="max_price" value="<?= h($_GET['max_price'] ?? '') ?>"></label>
        <button class="submit-btn" type="submit">Search</button>
        <button class="secondary-btn" type="button" onclick="window.location.href='index.php'">Clear</button>
      </form>
    </div>

    <div class="adm-card">
      <h2 class="table-title">Results</h2>
      <?php if (!$orders): ?>
        <p>No orders found.</p>
      <?php else: ?>
      <table class="data-table">
        <tr><th>Order #</th><th>Date</th><th>Customer</th><th>Status</th><th class="num">Total</th></tr>
        <?php foreach ($orders as $o): ?>
        <tr>
          <td><a class="nav-link" href="order.php?id=<?= urlencode($o['id']) ?>"><?= h($o['id']) ?></a></td>
          <td><?= h($o['date']) ?></td>
          <td><?= h($o['customer_name']) ?></td>
          <td><?= h($o['status']) ?></td>
          <td class="num"><?= money($o['total']) ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
      <?php endif; ?>
    </div>
</body>
</html>
