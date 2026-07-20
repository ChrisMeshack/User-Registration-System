<?php
session_start();
if (!isset($_SESSION['role'])) {
    header('Location: login.php');
    exit;
}
require_once 'db.php';

$user_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sql = "UPDATE users SET deletion_requested = 1 WHERE id = $user_id";
    if (mysqli_query($conn, $sql)) {
        mysqli_query($conn, "INSERT INTO audit_logs (user_id, action, target_table, target_id) VALUES ($user_id, 'REQUEST DELETION', 'users', $user_id)");
        header('Location: edit.php?id=' . $user_id . '&msg=deletion_requested');
    } else {
        header('Location: edit.php?id=' . $user_id . '&error=deletion_failed');
    }
    exit;
}

header('Location: index.php');
exit;
?>
