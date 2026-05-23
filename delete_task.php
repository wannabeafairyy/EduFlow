<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

if(!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$task_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

$sql = "DELETE FROM tasks WHERE id = :task_id AND user_id = :user_id";
$stmt = $conn->prepare($sql);
$result = $stmt->execute([':task_id' => $task_id, ':user_id' => $user_id]);

echo json_encode(['success' => $result]);
?>