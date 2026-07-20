<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
require_once 'db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: users.php?error=invalid_id');
    exit;
}

$id = (int) $_GET['id'];

if ($id <= 0) {
    header('Location: users.php?error=invalid_id');
    exit;
}

$res = mysqli_query($conn, "SELECT profile_picture FROM users WHERE id = $id");
if (mysqli_num_rows($res) > 0) {
    $row = mysqli_fetch_assoc($res);
    $pic = $row['profile_picture'] ?? '';

    mysqli_query($conn, "DELETE FROM users WHERE id = $id");

    if (!empty($pic) && file_exists($pic)) {
        unlink($pic);
    }
}

header('Location: users.php?msg=deleted');
exit;
?>
