<?php
session_start();

if (!isset($_SESSION['EmpID'])) {
    header('Location: ../web-login/loginPage.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['step3'])) {
    http_response_code(405);
    exit();
}

include '../shared/setConnectionParams.php';

try {
    $pdo = new PDO($dsn, $username, $password);
    $parts = $pdo->query("SELECT parts.number, parts.description, INVENTORY.InvQty, parts.price
        FROM parts JOIN INVENTORY ON parts.number = INVENTORY.Num");
} catch (PDOException $e) {
    http_response_code(500);
    exit('Unable to export inventory.');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="inventory.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Part Number', 'Description', 'Available Quantity', 'Unit Price'], ',', '"', '');
while ($row = $parts->fetch(PDO::FETCH_NUM)) {
    fputcsv($output, $row, ',', '"', '');
}
fclose($output);
exit();