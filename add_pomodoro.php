<?php
session_start();
require_once 'config/database.php';
header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$data = json_decode(file_get_contents("php://input"), true);
$user_id = $_SESSION['user_id'];
$task_id = $data['task_id'] ?? null;
$duration = $data['duration'] ?? 25;

$sql = "INSERT INTO pomodoro_sessions (user_id, task_id, duration, status, completed_at) 
        VALUES (:user_id, :task_id, :duration, 'completed', NOW())";
$stmt = $conn->prepare($sql);
$result = $stmt->execute([
    ':user_id' => $user_id,
    ':task_id' => $task_id,
    ':duration' => $duration
]);

if($result) {
    // Update streak via trigger atau manual
    $updateSql = "UPDATE user_streaks 
                  SET total_pomodoro_sessions = total_pomodoro_sessions + 1,
                      last_activity_date = CURDATE(),
                      current_streak = CASE 
                          WHEN DATEDIFF(CURDATE(), last_activity_date) = 1 THEN current_streak + 1
                          WHEN DATEDIFF(CURDATE(), last_activity_date) = 0 THEN current_streak
                          ELSE 1
                      END
                  WHERE user_id = :user_id";
    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->execute([':user_id' => $user_id]);
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
?>