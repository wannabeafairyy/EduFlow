<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

if(!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$user_id = $_SESSION['user_id'];
$title = $_POST['title'];
$description = $_POST['description'] ?? '';
$priority = $_POST['priority'];
$due_date = $_POST['due_date'];
$due_time = $_POST['due_time'];

$sql = "INSERT INTO tasks (user_id, title, description, priority, due_date, due_time) 
        VALUES (:user_id, :title, :description, :priority, :due_date, :due_time)";

$stmt = $conn->prepare($sql);
$result = $stmt->execute([
    ':user_id' => $user_id,
    ':title' => $title,
    ':description' => $description,
    ':priority' => $priority,
    ':due_date' => $due_date,
    ':due_time' => $due_time
]);

if($result) {
    $task_id = $conn->lastInsertId();
    
    // Create reminder 1 hour before due
    $reminder_time = date('Y-m-d H:i:s', strtotime("$due_date $due_time - 1 hour"));
    $reminderSql = "INSERT INTO reminders (user_id, task_id, reminder_time) 
                    VALUES (:user_id, :task_id, :reminder_time)";
    $reminderStmt = $conn->prepare($reminderSql);
    $reminderStmt->execute([
        ':user_id' => $user_id,
        ':task_id' => $task_id,
        ':reminder_time' => $reminder_time
    ]);
    
    echo json_encode(['success' => true, 'task_id' => $task_id]);
} else {
    echo json_encode(['success' => false]);
}
?>