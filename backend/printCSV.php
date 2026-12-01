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
require_once __DIR__ . '/receivingDeskFunctions.php';

try {
    $pdo = new PDO($dsn, $username, $password);
    $parts = get_inventory($pdo);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Unable to export inventory.');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="inventory.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Part Number', 'Description', 'Available Quantity', 'Unit Price'], ',', '"', '');
foreach ($parts as $part) {
    if ($part['InvQty'] !== null) {
        fputcsv($output, [$part['number'], $part['description'], $part['InvQty'], $part['price']], ',', '"', '');
    }
}
fclose($output);
exit();