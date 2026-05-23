<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if(!isLoggedIn()) {
    echo json_encode([]);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$date = $_GET['date'];
$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM tasks WHERE user_id = :user_id AND due_date = :date ORDER BY due_time";
$stmt = $conn->prepare($sql);
$stmt->execute([':user_id' => $user_id, ':date' => $date]);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($tasks);
?>