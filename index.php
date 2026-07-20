<?php
session_start();
require_once 'db.php';
$current_page = 'index.php';

$announcements = mysqli_query($conn, "SELECT a.*, u.name as author FROM announcements a LEFT JOIN users u ON a.created_by = u.id ORDER BY a.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration and Management System</title>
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
                        <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <li class="nav-item"><a class="nav-link" href="register.php">Register User</a></li>
                            <li class="nav-item"><a class="nav-link" href="users.php">Manage Users</a></li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link" href="edit.php?id=<?php echo $_SESSION['user_id']; ?>">My Profile</a></li>
                        <?php endif; ?>
                        <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5 flex-grow-1">
        <div class="row">
            <div class="col-md-8">
                <div class="jumbotron text-center p-5 rounded" style="background: var(--card-bg);">
                    <h1 class="page-title display-4">Community Portal</h1>
                    <p class="lead mt-4 text-muted">Welcome to the central portal for managing our community members. This system securely stores personal details, facilitating better community engagement and resource allocation.</p>
                    <?php if (!isset($_SESSION['role'])): ?>
                        <hr class="my-4 border-secondary">
                        <p>Ready to join our community?</p>
                        <a class="btn btn-primary btn-lg mt-3 rounded-pill px-5" href="register.php" role="button">Register Now</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card bg-dark border-secondary">
                    <div class="card-header border-secondary d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 text-white">Announcements</h5>
                        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                            <a href="announcements.php" class="btn btn-sm btn-outline-primary">Manage</a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if ($announcements && mysqli_num_rows($announcements) > 0): ?>
                            <?php while ($ann = mysqli_fetch_assoc($announcements)): ?>
                                <div class="mb-3 border-bottom border-secondary pb-3">
                                    <h6 class="text-white mb-1"><?php echo htmlspecialchars($ann['title']); ?></h6>
                                    <p class="small text-muted mb-1"><?php echo nl2br(htmlspecialchars($ann['content'])); ?></p>
                                    <small class="text-info"><?php echo date('M d, Y', strtotime($ann['created_at'])); ?> by <?php echo htmlspecialchars($ann['author']); ?></small>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted small mb-0">No announcements at this time.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date("Y"); ?> Community Organisation. All rights reserved.</p>
        </div>
    </footer>

    <script src="bootstrap.bundle.min.js"></script>
    <script src="jquery.min.js"></script>
</body>
</html>
