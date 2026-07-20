<?php
session_start();
require_once 'db.php';
$current_page = 'services.php';

$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

// Handle Admin Adding Services
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_service' && $is_admin) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $contact = mysqli_real_escape_string($conn, trim($_POST['contact']));
    
    if (!empty($name) && !empty($description)) {
        mysqli_query($conn, "INSERT INTO services (name, description, contact_info) VALUES ('$name', '$description', '$contact')");
    }
    header('Location: services.php');
    exit;
}

$services = mysqli_query($conn, "SELECT * FROM services ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Community Services - URMS</title>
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
                    <li class="nav-item"><a class="nav-link" href="events.php">Events</a></li>
                    <li class="nav-item"><a class="nav-link active" href="services.php">Services</a></li>
                    <?php if ($is_admin): ?>
                        <li class="nav-item"><a class="nav-link" href="users.php">Manage Users</a></li>
                    <?php elseif ($user_id): ?>
                        <li class="nav-item"><a class="nav-link" href="edit.php?id=<?php echo $user_id; ?>">My Profile</a></li>
                    <?php endif; ?>
                    <?php if ($user_id): ?>
                        <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-5 flex-grow-1">
        <h2 class="page-title mb-4">Community Services Directory</h2>
        
        <?php if ($is_admin): ?>
            <div class="card p-4 mb-4 border-info">
                <h5 class="mb-3">Add New Service</h5>
                <form method="POST">
                    <input type="hidden" name="action" value="add_service">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <input type="text" name="name" class="form-control bg-dark text-white border-secondary" placeholder="Service Name" required>
                        </div>
                        <div class="col-md-5">
                            <input type="text" name="description" class="form-control bg-dark text-white border-secondary" placeholder="Description" required>
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="contact" class="form-control bg-dark text-white border-secondary" placeholder="Contact Info (Optional)">
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-info w-100 text-dark fw-bold">Add</button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <?php if (mysqli_num_rows($services) > 0): ?>
                <?php while ($srv = mysqli_fetch_assoc($services)): ?>
                    <div class="col-md-6">
                        <div class="card h-100 border-secondary">
                            <div class="card-body">
                                <h5 class="card-title text-warning"><?php echo htmlspecialchars($srv['name']); ?></h5>
                                <p class="card-text text-light mt-3"><?php echo nl2br(htmlspecialchars($srv['description'])); ?></p>
                                <?php if (!empty($srv['contact_info'])): ?>
                                    <hr class="border-secondary">
                                    <p class="small text-muted mb-0"><i class="fw-bold">Contact:</i> <?php echo htmlspecialchars($srv['contact_info']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <p class="text-muted">No community services listed at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
