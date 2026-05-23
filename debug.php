<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Cek semua user
$sql = "SELECT id, username, email, full_name FROM users";
$stmt = $conn->prepare($sql);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'status' => 'ok',
    'total_users' => count($users),
    'users' => $users
], JSON_PRETTY_PRINT);
?>
