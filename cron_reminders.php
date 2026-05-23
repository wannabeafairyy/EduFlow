<?php
// cron_reminders.php - Jalankan file ini secara berkala
// Bisa diakses via browser atau dijadwalkan dengan task scheduler

require_once 'config/database.php';

header('Content-Type: application/json');

$database = new Database();
$conn = $database->getConnection();

// Function to send reminders
function sendReminders($conn) {
    $sql = "UPDATE reminders r
            JOIN tasks t ON r.task_id = t.id
            SET r.status = 'sent',
                r.sent_at = NOW()
            WHERE r.reminder_time <= NOW() 
                AND r.status = 'pending'
                AND t.status != 'completed'";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    return $stmt->rowCount();
}

// Function to cleanup old logs
function cleanupOldLogs($conn) {
    $deleted = [];
    
    // Delete old activity logs (30 days)
    $sql1 = "DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $stmt1 = $conn->prepare($sql1);
    $stmt1->execute();
    $deleted['activity_logs'] = $stmt1->rowCount();
    
    // Delete old task history (90 days)
    $sql2 = "DELETE FROM task_history WHERE changed_at < DATE_SUB(NOW(), INTERVAL 90 DAY)";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->execute();
    $deleted['task_history'] = $stmt2->rowCount();
    
    // Delete old sent reminders (7 days)
    $sql3 = "DELETE FROM reminders WHERE status = 'sent' AND sent_at < DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $stmt3 = $conn->prepare($sql3);
    $stmt3->execute();
    $deleted['reminders'] = $stmt3->rowCount();
    
    return $deleted;
}

// Execute
$reminders_sent = sendReminders($conn);
$cleanup = cleanupOldLogs($conn);

echo json_encode([
    'success' => true,
    'reminders_sent' => $reminders_sent,
    'cleanup' => $cleanup,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>