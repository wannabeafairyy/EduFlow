<?php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function getTaskStatistics($user_id) {
    global $conn;
    
    $sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent,
            SUM(CASE WHEN priority = 'normal' THEN 1 ELSE 0 END) as normal,
            SUM(CASE WHEN priority = 'later' THEN 1 ELSE 0 END) as later
            FROM tasks WHERE user_id = :user_id";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([':user_id' => $user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return [
        'total' => $result['total'] ?? 0,
        'completed' => $result['completed'] ?? 0,
        'pending' => $result['pending'] ?? 0,
        'in_progress' => $result['in_progress'] ?? 0,
        'urgent' => $result['urgent'] ?? 0,
        'normal' => $result['normal'] ?? 0,
        'later' => $result['later'] ?? 0
    ];
}

function getPomodoroStats($user_id) {
    global $conn;
    
    $sql = "SELECT COUNT(*) as total_sessions, COALESCE(SUM(duration), 0) as total_minutes 
            FROM pomodoro_sessions WHERE user_id = :user_id";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':user_id' => $user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getTasks($user_id, $filter = 'all') {
    global $conn;
    
    $sql = "SELECT * FROM tasks WHERE user_id = :user_id";
    
    if($filter == 'urgent') {
        $sql .= " AND priority = 'urgent'";
    } elseif($filter == 'normal') {
        $sql .= " AND priority = 'normal'";
    } elseif($filter == 'later') {
        $sql .= " AND priority = 'later'";
    }
    
    $sql .= " ORDER BY FIELD(priority, 'urgent', 'normal', 'later'), due_date ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([':user_id' => $user_id]);
    return $stmt->fetchAll();
}

function checkReminders($user_id) {
    global $conn;
    
    $sql = "SELECT r.*, t.title, t.due_time 
            FROM reminders r
            JOIN tasks t ON r.task_id = t.id
            WHERE r.user_id = :user_id 
            AND r.reminder_time <= NOW() 
            AND r.status = 'pending'
            AND t.status != 'completed'";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([':user_id' => $user_id]);
    $reminders = $stmt->fetchAll();
    
    foreach($reminders as $reminder) {
        if (!isset($_SESSION['reminders'])) {
            $_SESSION['reminders'] = [];
        }
        $_SESSION['reminders'][] = [
            'title' => $reminder['title'],
            'due_time' => $reminder['due_time']
        ];
        
        $updateSql = "UPDATE reminders SET status = 'sent', sent_at = NOW() WHERE id = :id";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->execute([':id' => $reminder['id']]);
    }
    
    return $reminders;
}
?>
