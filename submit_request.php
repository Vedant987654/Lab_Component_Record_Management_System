<?php
session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: student_login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$component_id = (int)$_POST['component_id'];

/* GET USER (FIXED) */
$stmt = $conn->prepare("SELECT username, roll_no, email FROM users WHERE id=?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* GET COMPONENT */
$stmt = $conn->prepare("SELECT component_name FROM components WHERE id=?");
$stmt->bind_param("i", $component_id);
$stmt->execute();
$comp = $stmt->get_result()->fetch_assoc();

if (!$user || !$comp) {
    die("Invalid request");
}

/* DEFAULT VALUES */
$roll  = $user['roll_no'] ?? '';
$email = $user['email'] ?? '';

$due_date = date('Y-m-d', strtotime('+7 days'));

/* INSERT REQUEST (FIXED) */
$stmt = $conn->prepare("
INSERT INTO requests 
(student_id, student_name, roll_no, email, component_id, component_name, due_date, status)
VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
");

$stmt->bind_param(
    "isssiss",
    $userId,
    $user['username'],
    $roll,
    $email,
    $component_id,
    $comp['component_name'],
    $due_date
);

$stmt->execute();

header("Location: dashboard_student.php");
exit();
?>