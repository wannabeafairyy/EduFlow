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
$task_id = $data['id'];
$user_id = $_SESSION['user_id'];

$sql = "UPDATE tasks SET status = 'completed', completed_at = NOW() 
        WHERE id = :task_id AND user_id = :user_id";
$stmt = $conn->prepare($sql);
$result = $stmt->execute([':task_id' => $task_id, ':user_id' => $user_id]);

if($result) {
    // ========== UPDATE STREAK ==========
    // Cek apakah user sudah punya streak record
    $checkSql = "SELECT id, last_activity_date FROM user_streaks WHERE user_id = :user_id";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->execute([':user_id' => $user_id]);
    $streakData = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if($streakData) {
        $lastDate = $streakData['last_activity_date'];
        $today = date('Y-m-d');
        
        if($lastDate == $today) {
            // Sudah update hari ini, streak tetap
            $updateSql = "UPDATE user_streaks 
                          SET total_completed_tasks = total_completed_tasks + 1
                          WHERE user_id = :user_id";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->execute([':user_id' => $user_id]);
        } elseif($lastDate == date('Y-m-d', strtotime('-1 day'))) {
            // Aktivitas kemarin → streak +1
            $updateSql = "UPDATE user_streaks 
                          SET total_completed_tasks = total_completed_tasks + 1,
                              current_streak = current_streak + 1,
                              last_activity_date = CURDATE()
                          WHERE user_id = :user_id";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->execute([':user_id' => $user_id]);
        } else {
            // Aktivitas setelah jeda → reset streak ke 1
            $updateSql = "UPDATE user_streaks 
                          SET total_completed_tasks = total_completed_tasks + 1,
                              current_streak = 1,
                              last_activity_date = CURDATE()
                          WHERE user_id = :user_id";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->execute([':user_id' => $user_id]);
        }
    } else {
        // Belum punya record streak
        $insertSql = "INSERT INTO user_streaks (user_id, current_streak, last_activity_date, total_completed_tasks) 
                      VALUES (:user_id, 1, CURDATE(), 1)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->execute([':user_id' => $user_id]);
    }
    // ========== END UPDATE STREAK ==========
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
?>