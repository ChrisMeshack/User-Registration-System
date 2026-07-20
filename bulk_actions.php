<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}

$action = $_POST['bulk_action'] ?? '';
$user_ids = $_POST['user_ids'] ?? [];

if (empty($action) || empty($user_ids) || !is_array($user_ids)) {
    header('Location: users.php');
    exit;
}

// Sanitize IDs
$safe_ids = array_map('intval', $user_ids);
$ids_string = implode(',', $safe_ids);
$admin_id = (int)$_SESSION['user_id'];

if ($action === 'delete') {
    // Audit logs for deletion
    foreach ($safe_ids as $id) {
        mysqli_query($conn, "INSERT INTO audit_logs (user_id, action, target_table, target_id) VALUES ($admin_id, 'BULK DELETE', 'users', $id)");
    }
    
    // First, remove profile pictures if they exist
    $res = mysqli_query($conn, "SELECT profile_picture FROM users WHERE id IN ($ids_string)");
    while ($row = mysqli_fetch_assoc($res)) {
        if (!empty($row['profile_picture']) && file_exists($row['profile_picture'])) {
            unlink($row['profile_picture']);
        }
    }
    
    // Now delete from db
    mysqli_query($conn, "DELETE FROM users WHERE id IN ($ids_string)");
    header('Location: users.php?msg=deleted');
    exit;
    
} elseif ($action === 'export_csv') {
    // Generate CSV for selected users
    $res = mysqli_query($conn, "SELECT id, name, email, gender, home_county, role, created_at FROM users WHERE id IN ($ids_string) ORDER BY id DESC");
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="users_export_' . date('Ymd_His') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Name', 'Email', 'Gender', 'County', 'Role', 'Registration Date']);
    
    while ($row = mysqli_fetch_assoc($res)) {
        fputcsv($output, $row);
    }
    fclose($output);
    
    // Log the export
    mysqli_query($conn, "INSERT INTO audit_logs (user_id, action, target_table) VALUES ($admin_id, 'BULK EXPORT CSV', 'users')");
    exit;
}

header('Location: users.php');
exit;
?>
