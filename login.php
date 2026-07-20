<?php
session_start();
require_once 'db.php';

// Auto-setup schema and admin user
@mysqli_query($conn, "ALTER TABLE users CHANGE username name VARCHAR(100) NOT NULL");
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN email VARCHAR(255) NULL AFTER name");
@mysqli_query($conn, "ALTER TABLE users ADD UNIQUE (email)");
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN role ENUM('admin', 'user') DEFAULT 'user' AFTER home_county");
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN gdpr_consent BOOLEAN DEFAULT 0");
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN deletion_requested BOOLEAN DEFAULT 0");

// Add indexes for scalability
@mysqli_query($conn, "ALTER TABLE users ADD INDEX (home_county)");
@mysqli_query($conn, "ALTER TABLE users ADD INDEX (gender)");
@mysqli_query($conn, "ALTER TABLE users ADD INDEX (created_at)");

// Create new tables
$tables = [
    "CREATE TABLE IF NOT EXISTS audit_logs (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, action VARCHAR(255) NOT NULL, target_table VARCHAR(50) NOT NULL, target_id INT, timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS announcements (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL, content TEXT NOT NULL, created_by INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS events (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL, description TEXT NOT NULL, event_date DATETIME NOT NULL, created_by INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS event_rsvps (id INT AUTO_INCREMENT PRIMARY KEY, event_id INT NOT NULL, user_id INT NOT NULL, status ENUM('RSVP', 'Interested') NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS services (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, category VARCHAR(100) NOT NULL, contact_info VARCHAR(255) NOT NULL, description TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS feedback (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, subject VARCHAR(255) NOT NULL, message TEXT NOT NULL, status ENUM('Pending', 'Reviewed', 'Resolved') DEFAULT 'Pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS user_badges (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, badge_name VARCHAR(100) NOT NULL, awarded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)"
];
foreach($tables as $t) {
    mysqli_query($conn, $t);
}

$admin_email = "chrismeshackwork@gmail.com";
$check_admin = mysqli_query($conn, "SELECT id FROM users WHERE email='$admin_email'");
if ($check_admin && mysqli_num_rows($check_admin) == 0) {
    $admin_pass = password_hash("Mesh@ck1", PASSWORD_BCRYPT);
    mysqli_query($conn, "INSERT INTO users (name, email, password, gender, home_county, role) VALUES ('Chris Meshack', '$admin_email', '$admin_pass', 'Male', 'Trans nzoia', 'admin')");
} else {
    // Ensure password is correct if user already exists but password might be wrong
    $admin_pass = password_hash("Mesh@ck1", PASSWORD_BCRYPT);
    mysqli_query($conn, "UPDATE users SET role='admin', password='$admin_pass', name='Chris Meshack' WHERE email='$admin_email'");
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        $safe_email = mysqli_real_escape_string($conn, $email);
        $res = mysqli_query($conn, "SELECT * FROM users WHERE email = '$safe_email'");
        
        if ($res && mysqli_num_rows($res) === 1) {
            $user = mysqli_fetch_assoc($res);
            if (password_verify($password, $user['password'])) {
                $_SESSION['admin_logged_in'] = ($user['role'] === 'admin'); // For legacy code support
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['name']; // Keep this just in case
                
                if ($user['role'] === 'admin') {
                    header('Location: users.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            } else {
                $error = "Invalid credentials.";
            }
        } else {
            $error = "Invalid credentials or access denied.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - URMS</title>
    <link href="bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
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
                    <?php if (isset($_SESSION['role'])): ?>
                        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <li class="nav-item"><a class="nav-link" href="register.php">Register User</a></li>
                            <li class="nav-item"><a class="nav-link" href="users.php">Manage Users</a></li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link" href="edit.php?id=<?php echo $_SESSION['user_id']; ?>">My Profile</a></li>
                        <?php endif; ?>
                        <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link active" href="login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-5 flex-grow-1 d-flex justify-content-center align-items-center" style="min-height: 80vh;">
        <div class="col-md-5">
            <div class="card p-5">
                <h2 class="page-title text-center mb-4">Login</h2>
                <?php if (isset($_GET['msg']) && $_GET['msg'] === 'registered'): ?>
                    <div class="alert alert-success">Registration successful! Please login.</div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="form-floating mb-4">
                        <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required>
                        <label for="email">Email Address</label>
                    </div>
                    <div class="form-floating mb-4">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                        <label for="password">Password</label>
                    </div>
                    <div class="d-grid mt-2">
                        <button type="submit" class="btn btn-primary btn-lg">Secure Login</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
