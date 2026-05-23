<?php
session_start();

require_once 'config/database.php';
require_once 'includes/functions.php';

$database = new Database();
$conn = $database->getConnection();

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Ambil data user termasuk foto profil
$userSql = "SELECT profile_picture, full_name, username FROM users WHERE id = :id";
$userStmt = $conn->prepare($userSql);
$userStmt->execute([':id' => $user_id]);
$userData = $userStmt->fetch(PDO::FETCH_ASSOC);

$stats = getTaskStatistics($user_id);
$tasks = getTasks($user_id);
$pomodoro_stats = getPomodoroStats($user_id);

$progress = $stats['total'] > 0 ? round(($stats['completed'] / $stats['total']) * 100) : 0;

// Ambil data streak user
$streakSql = "SELECT current_streak FROM user_streaks WHERE user_id = :user_id";
$streakStmt = $conn->prepare($streakSql);
$streakStmt->execute([':user_id' => $user_id]);
$streakData = $streakStmt->fetch(PDO::FETCH_ASSOC);
$currentStreak = $streakData['current_streak'] ?? 0;

// Cek foto profil
$profilePic = !empty($userData['profile_picture']) && file_exists('uploads/' . $userData['profile_picture']) ? 'uploads/' . $userData['profile_picture'] : null;

// Cek tugas yang melewati deadline (overdue) dan belum selesai
$checkOverdueSql = "SELECT * FROM tasks WHERE user_id = :user_id AND status != 'completed' AND due_date < CURDATE()";
$checkStmt = $conn->prepare($checkOverdueSql);
$checkStmt->execute([':user_id' => $user_id]);
$overdueTasks = $checkStmt->fetchAll();

// Cek tugas yang deadline hari ini dan belum selesai
$checkTodaySql = "SELECT * FROM tasks WHERE user_id = :user_id AND status != 'completed' AND due_date = CURDATE()";
$todayStmt = $conn->prepare($checkTodaySql);
$todayStmt->execute([':user_id' => $user_id]);
$todayTasks = $todayStmt->fetchAll();

// Simpan notifikasi ke session
if(!isset($_SESSION['deadline_notifications'])) {
    $_SESSION['deadline_notifications'] = [];
}

foreach($overdueTasks as $task) {
    $_SESSION['deadline_notifications'][] = [
        'type' => 'overdue',
        'title' => $task['title'],
        'due_date' => $task['due_date'],
        'message' => '⚠️ Tugas "' . $task['title'] . '" sudah melewati deadline (' . $task['due_date'] . ')!'
    ];
}

foreach($todayTasks as $task) {
    $_SESSION['deadline_notifications'][] = [
        'type' => 'today',
        'title' => $task['title'],
        'due_date' => $task['due_date'],
        'due_time' => $task['due_time'],
        'message' => '⏰ Tugas "' . $task['title'] . '" deadline HARI INI pukul ' . $task['due_time'] . '!'
    ];
}

function getStatusBadge($status) {
    switch($status) {
        case 'pending':
            return '<span style="background:#ffa502;color:white;padding:3px 12px;border-radius:20px;font-size:11px;"><i class="fas fa-clock"></i> Belum</span>';
        case 'in_progress':
            return '<span style="background:#1e90ff;color:white;padding:3px 12px;border-radius:20px;font-size:11px;"><i class="fas fa-spinner fa-pulse"></i> Sedang</span>';
        case 'completed':
            return '<span style="background:#4cd964;color:white;padding:3px 12px;border-radius:20px;font-size:11px;"><i class="fas fa-check"></i> Selesai</span>';
        default:
            return '<span style="background:#999;color:white;padding:3px 12px;border-radius:20px;font-size:11px;">'.$status.'</span>';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>EduFlow - Let's Manage Your Task!</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #EDF67D 0%, #F896D8 50%, #CA7DF9 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { 
            max-width: 1400px; 
            margin: 0 auto; 
        }
        
        /* Header */
        .header {
            background: white;
            border-radius: 24px;
            padding: 15px 25px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            flex-wrap: wrap;
            gap: 15px;
        }
        .logo { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
        }
        .logo-icon { 
            font-size: 36px; 
        }
        .logo-text h1 { 
            font-size: 26px; 
            background: linear-gradient(135deg, #724CF9, #564592); 
            -webkit-background-clip: text; 
            background-clip: text; 
            color: transparent; 
        }
        .logo-text p { 
            font-size: 11px; 
            color: #564592; 
        }
        
        /* Profile */
        .profile-container { 
            position: relative; 
        }
        .profile-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f0f0f0;
            padding: 6px 15px;
            border-radius: 40px;
            cursor: pointer;
            border: none;
        }
        .profile-avatar {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, #724CF9, #564592);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 16px;
            overflow: hidden;
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .profile-name { 
            font-weight: 600; 
            color: #564592; 
            font-size: 14px; 
        }
        .profile-dropdown {
            position: absolute;
            top: 50px;
            right: 0;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            width: 180px;
            overflow: hidden;
            display: none;
            z-index: 100;
        }
        .profile-dropdown.show { 
            display: block; 
        }
        .dropdown-item { 
            padding: 12px 18px; 
            display: flex; 
            align-items: center; 
            gap: 10px; 
            color: #564592; 
            text-decoration: none; 
            font-size: 13px; 
        }
        .dropdown-item:hover { 
            background: #f0f0f0; 
        }
        .dropdown-divider { 
            height: 1px; 
            background: #f0f0f0; 
        }
        
        /* Streak badge di header */
        .streak-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #fff8e7;
            padding: 6px 15px;
            border-radius: 40px;
            border: 1px solid rgba(255, 165, 2, 0.2);
            transition: all 0.3s;
        }

        .streak-badge:hover {
            background: #fff0d4;
            transform: scale(1.02);
        }

        /* Notification Bell */
        .notification-bell {
            position: relative;
            margin-right: 15px;
            cursor: pointer;
        }
        .notification-bell i { 
            font-size: 24px; 
            color: #564592; 
            transition: all 0.3s; 
        }
        .notification-bell i:hover { 
            color: #724CF9; 
            transform: scale(1.1); 
        }
        .notification-badge {
            position: absolute;
            top: -8px;
            right: -10px;
            background: #ff4757;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .notification-dropdown {
            position: absolute;
            top: 45px;
            right: 0;
            width: 320px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            display: none;
            z-index: 200;
            max-height: 400px;
            overflow-y: auto;
        }
        .notification-dropdown.show { 
            display: block; 
        }
        .notification-header { 
            padding: 12px 15px; 
            border-bottom: 1px solid #f0f0f0; 
            font-weight: 600; 
            color: #564592; 
            font-size: 14px;
        }
        .notification-item { 
            padding: 12px 15px; 
            border-bottom: 1px solid #f0f0f0; 
            cursor: pointer; 
            transition: background 0.3s; 
        }
        .notification-item:hover { 
            background: #f9f9f9; 
        }
        .notification-item.overdue { 
            border-left: 3px solid #ff4757; 
        }
        .notification-item.today { 
            border-left: 3px solid #ffa502; 
        }
        .notification-title { 
            font-weight: 600; 
            font-size: 13px; 
            color: #333; 
        }
        .notification-message { 
            font-size: 11px; 
            color: #666; 
            margin-top: 3px; 
        }
        .empty-notification { 
            padding: 30px; 
            text-align: center; 
            color: #999; 
            font-size: 12px; 
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .stat-card:hover { 
            transform: translateY(-5px); 
        }
        .stat-icon { 
            font-size: 36px; 
            margin-bottom: 10px;
        }

        @keyframes flame {
            from { transform: scale(1); opacity: 0.8; }
            to { transform: scale(1.1); opacity: 1; text-shadow: 0 0 5px #ffa502; }
        }

        /* Warna Icon per Card */
        .stat-card:nth-child(1) .stat-icon { color: #724CF9; }  /* Total Tugas - Ungu */
        .stat-card:nth-child(2) .stat-icon { color: #4cd964; }  /* Selesai - Hijau */
        .stat-card:nth-child(3) .stat-icon { color: #ff4757; }  /* Prioritas - Merah */
        .stat-card:nth-child(4) .stat-icon { color: #ffa502; }  /* Pomodoro - Kuning */
        
        /* Warna Angka per Card */
        .stat-card:nth-child(1) .stat-number { 
            background: linear-gradient(135deg, #724CF9, #564592);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .stat-card:nth-child(2) .stat-number { color: #4cd964; }
        .stat-card:nth-child(3) .stat-number { color: #ff4757; }
        .stat-card:nth-child(4) .stat-number { color: #ffa502; }
        
        .stat-number { 
            font-size: 36px; 
            font-weight: 800; 
        }
        .stat-label { 
            font-size: 13px; 
            color: #564592; 
            margin-top: 5px; 
            font-weight: 500;
        }
        
        /* Progress Section */
        .progress-section {
            background: white;
            border-radius: 24px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .progress-header { 
            display: flex; 
            justify-content: space-between; 
            margin-bottom: 12px; 
        }
        .progress-title { 
            font-size: 15px; 
            color: #564592; 
            font-weight: 600; 
        }
        .progress-percentage { 
            font-size: 22px; 
            font-weight: 800; 
            background: linear-gradient(135deg, #724CF9, #564592); 
            -webkit-background-clip: text; 
            background-clip: text; 
            color: transparent; 
        }
        .progress-bar-container { 
            background: #f0f0f0; 
            border-radius: 30px; 
            height: 10px; 
            overflow: hidden; 
        }
        .progress-bar { 
            background: linear-gradient(90deg, #EDF67D, #F896D8, #CA7DF9); 
            height: 100%; 
            border-radius: 30px; 
            transition: width 0.5s ease; 
        }
        
        /* Main Grid */
       .main-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 25px;
            align-items: start;
            margin-bottom: 30px;
        }
        .card {
            background: white;
            border-radius: 24px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f0f0f0;
            flex-wrap: wrap;
            gap: 10px;
        }
        .card-header h3 { 
            font-size: 18px; 
            color: #564592; 
            display: flex; 
            align-items: center; 
            gap: 8px; 
        }
        .form-card h3 {
            font-size: 18px;
            color: #564592; 
            display: flex; 
            align-items: center; 
            gap: 8px; 
        }
        .pomodoro-card h3 {
            font-size: 18px;
            color: #564592;  
            align-items: center; 
            gap: 8px; 
        }
    
        
        /* Calendar */
        .calendar-nav { 
            display: flex; 
            gap: 10px; 
        }
        .calendar-nav button {
            background: linear-gradient(135deg, #724CF9, #564592);
            color: white;
            border: none;
            padding: 6px 15px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 12px;
        }
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 8px;
        }
        .calendar-day {
            text-align: center;
            padding: 12px 8px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 500;
            color: #564592;
        }
        .calendar-day:not(:empty) {
            cursor: pointer;
            transition: all 0.3s;
        }
        .calendar-day:not(:empty):hover {
            background: #EDF67D;
            transform: scale(1.03);
        }
        .calendar-day.has-task { 
            background: linear-gradient(135deg, #F896D8, #CA7DF9); 
            color: white; 
        }
        .calendar-day.overdue { 
            background: #ff4757; 
            color: white; 
        }
        .month-name { 
            font-size: 15px; 
            font-weight: 700; 
            color: #724CF9; 
        }
        
        /* Modal Detail Tugas */
        .task-detail-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            justify-content: center;
            align-items: center;
            z-index: 1001;
        }
        .task-detail-content {
            background: white;
            border-radius: 24px;
            padding: 25px;
            width: 90%;
            max-width: 450px;
            max-height: 80vh;
            overflow-y: auto;
        }
        .task-detail-item {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: background 0.3s;
        }
        .task-detail-item:hover {
            background: #f9f9f9;
        }
        .task-detail-title {
            font-weight: 700;
            font-size: 15px;
            color: #333;
        }
        .task-detail-meta {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }
        .close-detail {
            background: #ff4757;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 20px;
            cursor: pointer;
            margin-top: 15px;
            width: 100%;
            font-size: 14px;
        }
        .task-list {
            height: 450px;
            overflow-y: auto;
        }
        
        /* Filter Buttons */
        .filter-buttons { 
            display: flex; 
            gap: 10px; 
            margin-bottom: 18px; 
            flex-wrap: wrap; 
        }
        .filter-btn {
            background: #f0f0f0;
            border: none;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 13px;
            cursor: pointer;
            color: #564592;
            font-weight: 500;
        }
        .filter-btn.active { 
            background: linear-gradient(135deg, #724CF9, #564592); 
            color: white; 
        }
        
        /* Task List */
        .task-list {
            max-height: 500px;
            overflow-y: auto;
        }
        .task-list::-webkit-scrollbar {
            width: 5px; 
        }
        .task-list::-webkit-scrollbar-track { 
            background: #f0f0f0; 
            border-radius: 10px; 
        }
        .task-list::-webkit-scrollbar-thumb { 
            background: #CA7DF9; 
            border-radius: 10px; 
        }
        
        .task-item {
            background: #f9f9f9;
            border-radius: 16px;
            padding: 15px;
            margin-bottom: 12px;
            border-left: 5px solid;
            transition: all 0.3s;
        }
        .task-item:hover { 
            transform: translateX(5px); 
        }
        .task-item.urgent { 
            border-left-color: #ff4757; 
        }
        .task-item.normal { 
            border-left-color: #EDF67D; 
        }
        .task-item.later { 
            border-left-color: #CA7DF9; 
        }
        .task-item.completed-task { 
            opacity: 0.7; 
            background: #e8e8e8; 
        }
        .task-item.overdue-task { 
            background: #ffeaea; 
            border-left-color: #ff4757; 
        }
        .task-title {
            font-weight: 700;
            font-size: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 8px;
        }
        .task-description { 
            font-size: 13px; 
            color: #666; 
            margin-bottom: 8px; 
        }
        .task-meta { 
            display: flex; 
            gap: 15px; 
            font-size: 12px; 
            color: #999; 
            margin-bottom: 10px; 
            flex-wrap: wrap; 
        }
        .task-actions { 
            display: flex; 
            gap: 8px; 
            flex-wrap: wrap; 
        }
        .task-actions button {
            padding: 5px 15px;
            border: none;
            border-radius: 20px;
            font-size: 12px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        .task-actions button:hover { 
            transform: translateY(-2px); 
        }
        .btn-edit { 
            background: #EDF67D; 
            color: #564592; 
        }
        .btn-complete { 
            background: #4cd964; 
            color: white; 
        }
        .btn-delete { 
            background: #ff4757; 
            color: white; 
        }
        
        /* Form */
        .form-card {
            background: white;
            border-radius: 24px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .form-card h3 {
            font-size: 18px;
            margin-bottom: 18px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        .form-group { margin-bottom: 12px; }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #564592;
            font-weight: 600;
            font-size: 13px;
        }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 10px;
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
        }
        .btn-submit {
            background: linear-gradient(135deg, #724CF9, #564592);
            color: white;
            padding: 12px;
            border: none;
            border-radius: 12px;
            width: 100%;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-submit:hover { 
            transform: translateY(-2px); 
        }
        
        /* Pomodoro Timer */
        .pomodoro-card {
            background: white;
            border-radius: 24px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .pomodoro-card h3 {
            font-size: 18px;
            margin-bottom: 18px;
        }
        .timer-modes { 
            display: flex; 
            gap: 10px; 
            justify-content: center; 
            margin-bottom: 18px; 
            flex-wrap: wrap; 
        }
        .mode-btn {
            background: #f0f0f0;
            border: none;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 13px;
            cursor: pointer;
            font-weight: 500;
        }
        .mode-btn.active { 
            background: linear-gradient(135deg, #724CF9, #564592); 
            color: white; 
        }
        .custom-timer { 
            display: flex; 
            gap: 10px; 
            justify-content: center; 
            margin-bottom: 18px; 
        }
        .custom-timer input { 
            width: 80px; 
            padding: 8px; 
            border: 1px solid #e0e0e0; 
            border-radius: 10px; 
            text-align: center; 
            font-size: 14px;
        }
        .custom-timer button { 
            background: linear-gradient(135deg, #724CF9, #564592); 
            color: white; 
            border: none; 
            padding: 8px 20px; 
            border-radius: 25px; 
            cursor: pointer; 
            font-size: 13px; 
        }
        .timer { 
            font-size: 56px; 
            font-weight: 800; 
            background: linear-gradient(135deg, #724CF9, #564592); 
            -webkit-background-clip: text; 
            background-clip: text; 
            color: transparent; 
            margin: 15px 0; 
            font-family: monospace; 
        }
        .timer-controls { 
            display: flex; 
            gap: 12px; 
            justify-content: center; 
        }
        .timer-controls button { 
            padding: 10px 22px; 
            border: none; 
            border-radius: 30px; 
            cursor: pointer; 
            font-size: 14px; 
            font-weight: 600; 
        }
        .btn-start { 
            background: #4cd964; 
            color: white; 
        }
        .btn-pause { 
            background: #ffa502; 
            color: white; 
        }
        .btn-reset { 
            background: #ff4757; 
            color: white; 
        }
        
        /* Modal Edit */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal-content {
            background: white;
            border-radius: 24px;
            padding: 25px;
            width: 90%;
            max-width: 500px;
        }
        .modal-content h3 {
            font-size: 18px;
            margin-bottom: 20px;
        }
        .empty-state { 
            text-align: center; 
            padding: 40px; 
            color: #999; 
            font-size: 14px; 
        }
        
        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, rgba(114,76,249,0.1), rgba(86,69,146,0.1));
            border-radius: 20px;
            padding: 15px 20px;
            margin-bottom: 25px;
            border: 1px solid rgba(114,76,249,0.2);
        }
        .welcome-banner h2 { 
            font-size: 18px; 
            color: #564592; 
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .welcome-banner p { 
            font-size: 13px; 
            color: #724CF9; 
        }
        
        /* Floating Alert */
        .floating-alert {
            position: fixed;
            top: 80px;
            right: 20px;
            background: white;
            border-radius: 12px;
            padding: 12px 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            z-index: 1000;
            animation: slideInRight 0.3s ease;
            border-left: 4px solid;
            max-width: 350px;
        }
        .floating-alert.overdue { 
            border-left-color: #ff4757; 
        }
        .floating-alert.today { 
            border-left-color: #ffa502; 
        }
        @keyframes slideInRight {
            from { 
                transform: translateX(100%); 
                opacity: 0; 
            }
            to { 
                transform: translateX(0); 
                opacity: 1; 
            }
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .main-grid { 
                grid-template-columns: 1fr; 
            }
            .stats-grid { 
                grid-template-columns: repeat(2, 1fr); 
                gap: 15px;
            }
            .form-grid { 
                grid-template-columns: 1fr; 
            }
            body {
                padding: 15px;
            }
            .calendar-grid { 
                gap: 5px; 
            }
            .calendar-day { 
                padding: 8px 4px; 
                font-size: 12px; 
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            .stat-card {
                padding: 12px;
            }
            .stat-icon {
                font-size: 28px;
            }
            .stat-number {
                font-size: 28px;
            }
            .header {
                flex-direction: column;
                text-align: center;
            }
            .notification-bell {
                margin-right: 0;
            }
            .card-header h3 {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
    <div class="logo">
        <span class="logo-icon">📚</span>
        <div class="logo-text">
            <h1>EduFlow</h1>
            <p>Let's Manage Your Task!</p>
        </div>
    </div>
    <div style="display: flex; align-items: center; gap: 20px;">
        <!-- STREAK SEDERHANA -->
        <div style="display: flex; align-items: center; gap: 8px; background: #fff8e7; padding: 6px 15px; border-radius: 40px; border: 1px solid #ffa50233;">
            <span style="font-size: 18px;">🔥</span>
            <span style="font-weight: bold; color: #ffa502;"><?php echo $currentStreak; ?></span>
            <span style="font-size: 11px; color: #564592;">hari</span>
        </div>
        
        <div class="notification-bell" onclick="toggleNotification()">
            <i class="fas fa-bell"></i>
            <?php 
            $totalNotifications = count($_SESSION['deadline_notifications'] ?? []);
            if($totalNotifications > 0): 
            ?>
            <span class="notification-badge"><?php echo $totalNotifications; ?></span>
            <?php endif; ?>
        </div>
        <div class="profile-container">
            <button class="profile-btn" onclick="toggleDropdown()">
                <div class="profile-avatar">
                    <?php if($profilePic): ?>
                        <img src="<?php echo $profilePic; ?>?v=<?php echo time(); ?>" alt="Profile">
                    <?php else: ?>
                        <?php echo strtoupper(substr($userData['full_name'] ?? $userData['username'], 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <div class="profile-name"><?php echo htmlspecialchars($userData['full_name'] ?? $userData['username']); ?></div>
                <i class="fas fa-chevron-down" style="font-size: 12px; color: #564592;"></i>
            </button>
            <div class="profile-dropdown" id="profileDropdown">
                <a href="profile.php" class="dropdown-item"><i class="fas fa-user-circle"></i> Profil Saya</a>
                <div class="dropdown-divider"></div>
                <a href="logout.php" class="dropdown-item"><i class="fas fa-sign-out-alt"></i> Keluar</a>
            </div>
        </div>
    </div>
</div>

        <?php if(!empty($_SESSION['deadline_notifications'])): ?>
            <?php foreach($_SESSION['deadline_notifications'] as $notif): ?>
                <div class="floating-alert <?php echo $notif['type']; ?>" onclick="this.remove()">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-exclamation-circle" style="color: <?php echo $notif['type'] == 'overdue' ? '#ff4757' : '#ffa502'; ?>; font-size: 18px;"></i>
                        <div>
                            <div style="font-weight: 600; font-size: 13px;"><?php echo $notif['type'] == 'overdue' ? '⚠️ Melewati Deadline' : '⏰ Deadline Hari Ini'; ?></div>
                            <div style="font-size: 12px;"><?php echo $notif['message']; ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php unset($_SESSION['deadline_notifications']); ?>
        <?php endif; ?>

        <div class="welcome-banner">
            <h2><i class="fas fa-hand-peace"></i> Halo, <?php echo htmlspecialchars($userData['full_name'] ?? $userData['username']); ?>!</h2>
            <p>Semangat menyelesaikan tugas hari ini! 💪</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-tasks"></i></div><div class="stat-number"><?php echo $stats['total']; ?></div><div class="stat-label">Total Tugas</div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-check-circle"></i></div><div class="stat-number"><?php echo $stats['completed']; ?></div><div class="stat-label">Selesai</div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div><div class="stat-number"><?php echo $stats['urgent']; ?></div><div class="stat-label">Prioritas</div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fas fa-clock"></i></div><div class="stat-number"><?php echo $pomodoro_stats['total_sessions'] ?? 0; ?></div><div class="stat-label">Sesi Pomodoro</div></div>
        </div>

        <div class="progress-section">
            <div class="progress-header"><span class="progress-title"><i class="fas fa-chart-line"></i> Progress Anda</span><span class="progress-percentage"><?php echo $progress; ?>%</span></div>
            <div class="progress-bar-container"><div class="progress-bar" style="width: <?php echo $progress; ?>%"></div></div>
        </div>

        <div class="main-grid">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-calendar-alt"></i> Kalender</h3>
                    <div class="calendar-nav">
                        <button onclick="changeMonth(-1)"><i class="fas fa-chevron-left"></i></button>
                        <span id="monthYear" class="month-name"></span>
                        <button onclick="changeMonth(1)"><i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
                <div id="calendar"></div>
            </div>

            <div class="card">
                <div class="card-header"><h3><i class="fas fa-list-check"></i> Daftar Tugas</h3></div>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-filter="all" onclick="loadTasks('all')">Semua</button>
                    <button class="filter-btn" data-filter="urgent" onclick="loadTasks('urgent')">Urgent</button>
                    <button class="filter-btn" data-filter="normal" onclick="loadTasks('normal')">Normal</button>
                    <button class="filter-btn" data-filter="later" onclick="loadTasks('later')">Nanti</button>
                </div>
                <div class="task-list" id="tasksList">
                    <?php 
                    $pendingTasks = [];
                    $completedTasks = [];
                    foreach($tasks as $task) {
                        if($task['status'] == 'completed') {
                            $completedTasks[] = $task;
                        } else {
                            $pendingTasks[] = $task;
                        }
                    }
                    $sortedTasks = array_merge($pendingTasks, $completedTasks);
                    
                    foreach($sortedTasks as $task): 
                        $isOverdue = ($task['status'] != 'completed' && $task['due_date'] < date('Y-m-d'));
                    ?>
                        <div class="task-item <?php echo $task['priority']; ?> <?php echo $task['status'] == 'completed' ? 'completed-task' : ''; ?> <?php echo $isOverdue ? 'overdue-task' : ''; ?>">
                            <div class="task-title">
                                <?php echo htmlspecialchars($task['title']); ?>
                                <?php echo getStatusBadge($task['status']); ?>
                                <?php if($isOverdue): ?>
                                    <span style="background:#ff4757;color:white;padding:2px 10px;border-radius:15px;font-size:10px;"><i class="fas fa-exclamation-triangle"></i> Terlambat</span>
                                <?php endif; ?>
                            </div>
                            <div class="task-description"><?php echo htmlspecialchars($task['description']); ?></div>
                            <div class="task-meta">
                                <span><i class="fas fa-calendar-day"></i> <?php echo $task['due_date']; ?> <?php echo $task['due_time']; ?></span>
                                <span><i class="fas fa-tag"></i> <?php echo ucfirst($task['priority']); ?></span>
                            </div>
                            <div class="task-actions">
                                <button class="btn-edit" onclick="editTask(<?php echo $task['id']; ?>)">Edit</button>
                                <?php if($task['status'] != 'completed'): ?>
                                    <button class="btn-complete" onclick="completeTask(<?php echo $task['id']; ?>)">Selesai</button>
                                <?php endif; ?>
                                <button class="btn-delete" onclick="deleteTask(<?php echo $task['id']; ?>)">Hapus</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if(count($tasks) == 0): ?><div class="empty-state">✨ Belum ada tugas. Buat tugas pertama Anda!</div><?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Modal Detail Tugas per Tanggal -->
        <div id="taskDetailModal" class="task-detail-modal">
            <div class="task-detail-content">
                <h3 id="modalDateTitle" style="margin-bottom: 15px; color: #564592;">📋 Tugas untuk Tanggal</h3>
                <div id="taskDetailList"></div>
                <button class="close-detail" onclick="closeTaskDetailModal()">Tutup</button>
            </div>
        </div>

        <div class="form-card">
            <h3><i class="fas fa-plus-circle"></i> Tambah Tugas Baru</h3>
            <form id="taskForm">
                <div class="form-grid">
                    <div class="form-group"><label>Judul Tugas</label><input type="text" name="title" required placeholder="Masukkan judul tugas"></div>
                    <div class="form-group"><label>Prioritas</label><select name="priority"><option value="urgent">🔥 Urgent</option><option value="normal">📋 Normal</option><option value="later">⏰ Nanti</option></select></div>
                    <div class="form-group"><label>Tanggal Deadline</label><input type="date" name="due_date" required id="due_date"></div>
                    <div class="form-group"><label>Waktu Deadline</label><input type="time" name="due_time" required value="17:00"></div>
                    <div class="form-group" style="grid-column:span 2"><label>Deskripsi</label><textarea name="description" rows="3" placeholder="Deskripsi tugas"></textarea></div>
                </div>
                <button type="submit" class="btn-submit"><i class="fas fa-plus"></i> Tambah Tugas</button>
            </form>
        </div>

        <!-- Pomodoro Timer -->
        <div class="pomodoro-card">
            <h3><i class="fas fa-hourglass-half"></i> Pomodoro Timer</h3>
            <div class="timer-modes">
                <button class="mode-btn active" onclick="setMode('pomodoro',25)">🍅 Fokus (25)</button>
                <button class="mode-btn" onclick="setMode('break',5)">☕ Istirahat (5)</button>
            </div>
            <div class="custom-timer">
                <input type="number" id="customMinutes" min="1" max="180" value="25">
                <button onclick="setCustom()">Set Timer</button>
            </div>
            <div class="timer" id="timer">25:00</div>
            <div class="timer-controls">
                <button class="btn-start" onclick="startTimer()"><i class="fas fa-play"></i> Mulai</button>
                <button class="btn-pause" onclick="pauseTimer()"><i class="fas fa-pause"></i> Jeda</button>
                <button class="btn-reset" onclick="resetTimer()"><i class="fas fa-redo-alt"></i> Reset</button>
            </div>
        </div>
    </div>

    <div class="notification-dropdown" id="notificationDropdown">
        <div class="notification-header"><i class="fas fa-bell"></i> Notifikasi</div>
        <?php 
        $notifSql = "SELECT * FROM tasks WHERE user_id = :user_id AND status != 'completed' AND (due_date < CURDATE() OR due_date = CURDATE())";
        $notifStmt = $conn->prepare($notifSql);
        $notifStmt->execute([':user_id' => $user_id]);
        $allNotifs = $notifStmt->fetchAll();
        
        if(count($allNotifs) > 0):
            foreach($allNotifs as $notif):
                $isOverdue = $notif['due_date'] < date('Y-m-d');
        ?>
            <div class="notification-item <?php echo $isOverdue ? 'overdue' : 'today'; ?>">
                <div class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></div>
                <div class="notification-message">
                    <?php if($isOverdue): ?>
                        ⚠️ Melewati deadline pada <?php echo $notif['due_date']; ?>
                    <?php else: ?>
                        ⏰ Deadline hari ini pukul <?php echo $notif['due_time']; ?>
                    <?php endif; ?>
                </div>
                <div class="notification-time"><?php echo $notif['due_date']; ?></div>
            </div>
        <?php 
            endforeach;
        else: 
        ?>
            <div class="empty-notification">
                <i class="fas fa-check-circle" style="font-size: 24px; color: #4cd964; margin-bottom: 10px;"></i>
                <p>Semua tugas aman! Tidak ada deadline terlewat.</p>
            </div>
        <?php endif; ?>
    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <h3><i class="fas fa-edit"></i> Edit Tugas</h3>
            <form id="editForm">
                <input type="hidden" name="task_id" id="edit_id">
                <div class="form-group"><label>Judul</label><input type="text" name="title" id="edit_title" required></div>
                <div class="form-group"><label>Deskripsi</label><textarea name="description" id="edit_description" rows="3"></textarea></div>
                <div class="form-group"><label>Prioritas</label><select name="priority" id="edit_priority"><option value="urgent">Urgent</option><option value="normal">Normal</option><option value="later">Nanti</option></select></div>
                <div class="form-group"><label>Tanggal</label><input type="date" name="due_date" id="edit_due_date" required></div>
                <div class="form-group"><label>Waktu</label><input type="time" name="due_time" id="edit_due_time" required></div>
                <div class="form-group"><label>Status</label><select name="status" id="edit_status"><option value="pending">🟡 Belum Dikerjakan</option><option value="in_progress">🔵 Sedang Dikerjakan</option><option value="completed">🟢 Selesai</option></select></div>
                <button type="submit" class="btn-submit">Update</button>
                <button type="button" class="btn-submit" onclick="closeModal()" style="background:#ff4757;margin-top:10px;">Batal</button>
            </form>
        </div>
    </div>

    <script>
        function toggleDropdown() { document.getElementById('profileDropdown').classList.toggle('show'); }
        function toggleNotification() { document.getElementById('notificationDropdown').classList.toggle('show'); }
        
        window.onclick = function(event) {
            if (!event.target.closest('.profile-container')) document.getElementById('profileDropdown').classList.remove('show');
            if (!event.target.closest('.notification-bell')) document.getElementById('notificationDropdown').classList.remove('show');
            if(event.target == document.getElementById('editModal')) closeModal();
            if(event.target == document.getElementById('taskDetailModal')) closeTaskDetailModal();
        }

        let currentDate = new Date();
        let allTasks = [];
        
        function loadAllTasks() { 
            fetch('get_tasks.php?priority=all').then(res => res.json()).then(data => { 
                allTasks = data; 
                generateCalendar(); 
            }); 
        }
        
        function generateCalendar() {
            const year = currentDate.getFullYear();
            const month = currentDate.getMonth();
            const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            document.getElementById('monthYear').innerHTML = `${monthNames[month]} ${year}`;
            
            const firstDay = new Date(year, month, 1);
            const startDay = firstDay.getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            const today = new Date().toISOString().split('T')[0];
            
            let html = '<div class="calendar-grid">';
            const days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            days.forEach(day => { html += `<div class="calendar-day" style="font-weight: bold;">${day}</div>`; });
            
            for(let i = 0; i < startDay; i++) html += `<div class="calendar-day"></div>`;
            
            for(let d = 1; d <= daysInMonth; d++) {
                const dateStr = `${year}-${String(month+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
                const pendingTasksOnDate = allTasks.filter(t => t.due_date === dateStr && t.status !== 'completed');
                const hasPendingTask = pendingTasksOnDate.length > 0;
                const isOverdue = dateStr < today && hasPendingTask;
                let taskClass = '';
                if(isOverdue) {
                    taskClass = 'overdue';
                } else if(hasPendingTask) {
                    taskClass = 'has-task';
                }
                html += `<div class="calendar-day ${taskClass}" onclick="showTasksByDate('${dateStr}')">${d}</div>`;
            }
            html += '</div>';
            document.getElementById('calendar').innerHTML = html;
        }
        
        function changeMonth(delta) { currentDate.setMonth(currentDate.getMonth() + delta); generateCalendar(); }
        
        function showTasksByDate(date) {
            const tasksOnDate = allTasks.filter(t => t.due_date === date);
            const modal = document.getElementById('taskDetailModal');
            const modalTitle = document.getElementById('modalDateTitle');
            const taskList = document.getElementById('taskDetailList');
            
            modalTitle.innerHTML = `📋 Tugas untuk ${date}`;
            
            if(tasksOnDate.length === 0) {
                taskList.innerHTML = '<div style="text-align: center; padding: 30px; color: #999;">Tidak ada tugas pada tanggal ini</div>';
            } else {
                let html = '';
                tasksOnDate.forEach(task => {
                    let statusText = task.status == 'pending' ? '🟡 Belum' : (task.status == 'in_progress' ? '🔵 Sedang' : '🟢 Selesai');
                    html += `
                        <div class="task-detail-item" onclick="closeTaskDetailModal(); editTask(${task.id})">
                            <div class="task-detail-title">${escapeHtml(task.title)}</div>
                            <div class="task-detail-meta">
                                ⏰ ${task.due_time} | 🏷️ ${task.priority} | ${statusText}
                            </div>
                        </div>
                    `;
                });
                taskList.innerHTML = html;
            }
            modal.style.display = 'flex';
        }
        
        function closeTaskDetailModal() {
            document.getElementById('taskDetailModal').style.display = 'none';
        }
        
        function loadTasks(filter) {
            document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelector(`.filter-btn[data-filter="${filter}"]`).classList.add('active');
            fetch(`get_tasks.php?priority=${filter}`).then(res => res.json()).then(tasks => {
                let html = '';
                if(tasks.length === 0) { html = '<div class="empty-state">✨ Tidak ada tugas</div>'; }
                else {
                    const pending = tasks.filter(t => t.status != 'completed');
                    const completed = tasks.filter(t => t.status == 'completed');
                    const sorted = [...pending, ...completed];
                    
                    sorted.forEach(task => {
                        const isOverdue = (task.status != 'completed' && task.due_date < new Date().toISOString().split('T')[0]);
                        let statusHtml = task.status == 'pending' ? '<span style="background:#ffa502;color:white;padding:3px 12px;border-radius:20px;font-size:11px;">Belum</span>' : (task.status == 'in_progress' ? '<span style="background:#1e90ff;color:white;padding:3px 12px;border-radius:20px;font-size:11px;">Sedang</span>' : '<span style="background:#4cd964;color:white;padding:3px 12px;border-radius:20px;font-size:11px;">Selesai</span>');
                        html += `<div class="task-item ${task.priority} ${task.status == 'completed' ? 'completed-task' : ''} ${isOverdue ? 'overdue-task' : ''}">
                            <div class="task-title">${escapeHtml(task.title)} ${statusHtml}${isOverdue ? '<span style="background:#ff4757;color:white;padding:2px 10px;border-radius:15px;font-size:10px;"><i class="fas fa-exclamation-triangle"></i> Terlambat</span>' : ''}</div>
                            <div class="task-description">${escapeHtml(task.description)}</div>
                            <div class="task-meta"><span>📅 ${task.due_date} ${task.due_time}</span><span>🏷️ ${task.priority}</span></div>
                            <div class="task-actions">
                                <button class="btn-edit" onclick="editTask(${task.id})">Edit</button>
                                ${task.status != 'completed' ? '<button class="btn-complete" onclick="completeTask('+task.id+')">Selesai</button>' : ''}
                                <button class="btn-delete" onclick="deleteTask(${task.id})">Hapus</button>
                            </div>
                        </div>`;
                    });
                }
                document.getElementById('tasksList').innerHTML = html;
            });
        }
        
        function escapeHtml(text) { if(!text) return ''; return text.replace(/[&<>]/g, function(m) { if(m === '&') return '&amp;'; if(m === '<') return '&lt;'; if(m === '>') return '&gt;'; return m; }); }
        
        document.getElementById('taskForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch('add_task.php', { method: 'POST', body: formData }).then(res => res.json()).then(data => { if(data.success) location.reload(); else alert('Gagal tambah tugas'); });
        });
        
        function editTask(id) {
            fetch(`get_task.php?id=${id}`).then(res => res.json()).then(task => {
                if(task && task.id) {
                    document.getElementById('edit_id').value = task.id;
                    document.getElementById('edit_title').value = task.title;
                    document.getElementById('edit_description').value = task.description || '';
                    document.getElementById('edit_priority').value = task.priority;
                    document.getElementById('edit_due_date').value = task.due_date;
                    document.getElementById('edit_due_time').value = task.due_time;
                    document.getElementById('edit_status').value = task.status;
                    document.getElementById('editModal').style.display = 'flex';
                    closeTaskDetailModal();
                } else { alert('Gagal mengambil data tugas'); }
            });
        }
        
        document.getElementById('editForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch('update_task.php', { method: 'POST', body: formData }).then(res => res.json()).then(data => { if(data.success) location.reload(); else alert('Gagal update tugas'); });
        });
        
        function completeTask(id) { if(confirm('Tandai tugas ini sebagai selesai?')) { fetch('complete_task.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({id: id}) }).then(res => res.json()).then(data => { if(data.success) location.reload(); }); } }
        function deleteTask(id) { if(confirm('Yakin hapus tugas ini?')) { fetch(`delete_task.php?id=${id}`, { method: 'DELETE' }).then(res => res.json()).then(data => { if(data.success) location.reload(); }); } }
        function closeModal() { document.getElementById('editModal').style.display = 'none'; }
        
        let timeLeft = 25 * 60, timerInterval = null, isRunning = false, currentMinutes = 25;
        function updateDisplay() { const m = Math.floor(timeLeft / 60), s = timeLeft % 60; document.getElementById('timer').textContent = `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`; }
        function setMode(mode, minutes) { currentMinutes = minutes; pauseTimer(); timeLeft = minutes * 60; updateDisplay(); document.querySelectorAll('.mode-btn').forEach(btn => btn.classList.remove('active')); event.target.classList.add('active'); }
        function setCustom() { let m = parseInt(document.getElementById('customMinutes').value); if(isNaN(m)) m = 25; if(m < 1) m = 1; if(m > 180) m = 180; currentMinutes = m; pauseTimer(); timeLeft = m * 60; updateDisplay(); }
        function startTimer() { if(!isRunning && timeLeft > 0) { isRunning = true; timerInterval = setInterval(() => { if(timeLeft > 0) { timeLeft--; updateDisplay(); } else { pauseTimer(); alert('⏰ Waktu habis!'); } }, 1000); } }
        function pauseTimer() { 
            if(timerInterval) { 
            clearInterval(timerInterval); 
            timerInterval = null; 
        } 
            isRunning = false; 
        }
        function resetTimer() { 
            pauseTimer(); 
            if(currentMode === 'pomodoro') {
                timeLeft = 25 * 60;
            } else {
                timeLeft = 5 * 60;  // Istirahat 5 menit
            }
            updateDisplay(); 
        }
        
        loadAllTasks();
        document.getElementById('due_date').value = new Date().toISOString().split('T')[0];
    </script>
</body>
</html>