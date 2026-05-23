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

$user_id = $_SESSION['user_id'];

$sql = "SELECT r.*, t.title 
        FROM reminders r
        JOIN tasks t ON r.task_id = t.id
        WHERE r.user_id = :user_id 
        AND r.reminder_time <= NOW() 
        AND r.status = 'pending'
        AND t.status != 'completed'";

$stmt = $conn->prepare($sql);
$stmt->execute([':user_id' => $user_id]);
$reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach($reminders as $reminder) {
    $updateSql = "UPDATE reminders SET status = 'sent', sent_at = NOW() WHERE id = :id";
    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->execute([':id' => $reminder['id']]);
}

echo json_encode($reminders);
?>