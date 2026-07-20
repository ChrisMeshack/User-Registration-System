<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
require_once 'db.php';
$current_page = 'import.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = "File upload error.";
    } else {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        if (strtolower($ext) !== 'csv') {
            $error = "Only CSV files are allowed.";
        } else {
            $handle = fopen($file['tmp_name'], "r");
            $header = fgetcsv($handle); // skip header
            
            $imported = 0;
            $skipped = 0;
            
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                // Expected CSV format: Name, Email, Password (plain text), Gender, County
                if (count($data) >= 5) {
                    $name = mysqli_real_escape_string($conn, trim($data[0]));
                    $email = mysqli_real_escape_string($conn, trim($data[1]));
                    $password = password_hash(trim($data[2]), PASSWORD_BCRYPT);
                    $gender = mysqli_real_escape_string($conn, trim($data[3]));
                    $county = mysqli_real_escape_string($conn, trim($data[4]));
                    
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $skipped++;
                        continue;
                    }
                    
                    // Check if exists
                    $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
                    if (mysqli_num_rows($check) > 0) {
                        $skipped++;
                        continue;
                    }
                    
                    $sql = "INSERT INTO users (name, email, password, gender, home_county) VALUES ('$name', '$email', '$password', '$gender', '$county')";
                    if (mysqli_query($conn, $sql)) {
                        $imported++;
                    } else {
                        $skipped++;
                    }
                }
            }
            fclose($handle);
            $success = "Successfully imported $imported users. Skipped $skipped rows (duplicates or errors).";
            
            $admin_id = (int)$_SESSION['user_id'];
            mysqli_query($conn, "INSERT INTO audit_logs (user_id, action, target_table) VALUES ($admin_id, 'IMPORT CSV', 'users')");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Import Users - URMS</title>
    <link href="bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">URMS</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Register User</a></li>
                    <li class="nav-item"><a class="nav-link" href="users.php">Manage Users</a></li>
                    <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-5 flex-grow-1">
        <div class="col-md-6 offset-md-3">
            <div class="card p-4">
                <h3 class="mb-4">Import Users from CSV</h3>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <p>Upload a CSV file to bulk import users. Ensure the file has the following column order (no header row needed, or first row is ignored):</p>
                <ul>
                    <li>Name</li>
                    <li>Email</li>
                    <li>Password (Plain text)</li>
                    <li>Gender</li>
                    <li>County</li>
                </ul>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Select CSV File</label>
                        <input class="form-control bg-dark text-white border-secondary" type="file" name="csv_file" accept=".csv" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Upload & Import</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
