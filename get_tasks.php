<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

if(!isLoggedIn()) {
    echo json_encode([]);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$priority = $_GET['priority'] ?? 'all';
$tasks = getTasks($_SESSION['user_id'], $priority);
echo json_encode($tasks);
?>