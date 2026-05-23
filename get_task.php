<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

if(!isset($_GET['id'])) {
    echo json_encode(['error' => 'No task ID']);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$task_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM tasks WHERE id = :task_id AND user_id = :user_id";
$stmt = $conn->prepare($sql);
$stmt->execute([':task_id' => $task_id, ':user_id' => $user_id]);
$task = $stmt->fetch(PDO::FETCH_ASSOC);

if($task) {
    echo json_encode($task);
} else {
    echo json_encode(['error' => 'Task not found']);
}
?>