<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$task_id = $_POST['task_id'];
$user_id = $_SESSION['user_id'];
$title = $_POST['title'];
$description = $_POST['description'];
$priority = $_POST['priority'];
$due_date = $_POST['due_date'];
$due_time = $_POST['due_time'];
$status = $_POST['status'];

// Debug log
error_log("Updating task ID: $task_id, Status: $status");

$sql = "UPDATE tasks SET 
        title = :title,
        description = :description,
        priority = :priority,
        due_date = :due_date,
        due_time = :due_time,
        status = :status
        WHERE id = :task_id AND user_id = :user_id";

$stmt = $conn->prepare($sql);
$result = $stmt->execute([
    ':title' => $title,
    ':description' => $description,
    ':priority' => $priority,
    ':due_date' => $due_date,
    ':due_time' => $due_time,
    ':status' => $status,
    ':task_id' => $task_id,
    ':user_id' => $user_id
]);

echo json_encode(['success' => $result]);
?>