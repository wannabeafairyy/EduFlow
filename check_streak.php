<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    die("Login dulu");
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Cek data streak
$sql = "SELECT * FROM user_streaks WHERE user_id = :user_id";
$stmt = $conn->prepare($sql);
$stmt->execute([':user_id' => $user_id]);
$streak = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<h2>Data Streak User ID: $user_id</h2>";
echo "<pre>";
print_r($streak);
echo "</pre>";

// Cek tugas selesai hari ini
$taskSql = "SELECT COUNT(*) as done_today FROM tasks WHERE user_id = :user_id AND status = 'completed' AND DATE(completed_at) = CURDATE()";
$taskStmt = $conn->prepare($taskSql);
$taskStmt->execute([':user_id' => $user_id]);
$taskData = $taskStmt->fetch();

echo "<h3>Tugas selesai hari ini: " . $taskData['done_today'] . "</h3>";

// Tombol reset streak
echo "<hr>";
echo "<form method='POST'>";
echo "<button type='submit' name='reset' style='background:#ff4757;color:white;padding:10px 20px;border:none;border-radius:10px;cursor:pointer;'>Reset Streak ke 0</button>";
echo "</form>";

if(isset($_POST['reset'])) {
    $resetSql = "UPDATE user_streaks SET current_streak = 0, last_activity_date = NULL WHERE user_id = :user_id";
    $resetStmt = $conn->prepare($resetSql);
    $resetStmt->execute([':user_id' => $user_id]);
    echo "<p style='color:green;'>✅ Streak sudah direset!</p>";
    header("Refresh:0");
}
?>