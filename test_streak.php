<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    die("Login dulu");
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM user_streaks WHERE user_id = :user_id";
$stmt = $conn->prepare($sql);
$stmt->execute([':user_id' => $user_id]);
$streak = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<pre>";
echo "=== STREAK USER ===\n";
echo "Current Streak: " . ($streak['current_streak'] ?? 0) . " hari\n";
echo "Longest Streak: " . ($streak['longest_streak'] ?? 0) . " hari\n";
echo "Total Completed Tasks: " . ($streak['total_completed_tasks'] ?? 0) . "\n";
echo "Total Pomodoro Sessions: " . ($streak['total_pomodoro_sessions'] ?? 0) . "\n";
echo "Last Activity: " . ($streak['last_activity_date'] ?? 'Belum ada') . "\n";
echo "</pre>";
?>