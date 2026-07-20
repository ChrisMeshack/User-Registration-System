<?php
session_start();
require_once 'db.php';
$current_page = 'feedback.php';

$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

$error = '';
$success = '';

// Handle User Submitting Feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_feedback') {
    $subject = mysqli_real_escape_string($conn, trim($_POST['subject']));
    $message = mysqli_real_escape_string($conn, trim($_POST['message']));
    
    if (empty($subject) || empty($message)) {
        $error = 'Subject and message are required.';
    } else {
        $uid_val = $user_id ? $user_id : 'NULL';
        if (mysqli_query($conn, "INSERT INTO feedback (user_id, subject, message) VALUES ($uid_val, '$subject', '$message')")) {
            $success = 'Thank you! Your feedback has been submitted.';
        } else {
            $error = 'Database error: ' . mysqli_error($conn);
        }
    }
}

// Handle Admin Deleting/Resolving Feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_feedback' && $is_admin) {
    $id = (int)$_POST['id'];
    mysqli_query($conn, "DELETE FROM feedback WHERE id=$id");
    header('Location: feedback.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Feedback - URMS</title>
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
                    <li class="nav-item"><a class="nav-link" href="services.php">Services</a></li>
                    <li class="nav-item"><a class="nav-link active" href="feedback.php">Feedback</a></li>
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
        
        <?php if ($is_admin): ?>
            <h2 class="page-title mb-4">User Feedback</h2>
            <?php
            $feedbacks = mysqli_query($conn, "SELECT f.*, u.name as user_name, u.email FROM feedback f LEFT JOIN users u ON f.user_id = u.id ORDER BY f.created_at DESC");
            if (mysqli_num_rows($feedbacks) > 0):
            ?>
                <div class="row g-4">
                    <?php while ($fb = mysqli_fetch_assoc($feedbacks)): ?>
                        <div class="col-md-6">
                            <div class="card bg-dark border-secondary h-100">
                                <div class="card-header border-secondary d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0 text-white"><?php echo htmlspecialchars($fb['subject']); ?></h6>
                                    <form method="POST" class="m-0 p-0">
                                        <input type="hidden" name="action" value="delete_feedback">
                                        <input type="hidden" name="id" value="<?php echo $fb['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this feedback?');">Delete</button>
                                    </form>
                                </div>
                                <div class="card-body">
                                    <p class="text-light small"><?php echo nl2br(htmlspecialchars($fb['message'])); ?></p>
                                    <hr class="border-secondary">
                                    <small class="text-muted">
                                        From: <?php echo $fb['user_name'] ? htmlspecialchars($fb['user_name']) . ' (' . htmlspecialchars($fb['email']) . ')' : 'Anonymous'; ?><br>
                                        Date: <?php echo date('M d, Y H:i', strtotime($fb['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="card p-5 text-center">
                    <p class="text-muted mb-0">No feedback submitted yet.</p>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <h2 class="page-title mb-4">Submit Feedback</h2>
                    <div class="card p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                        <?php endif; ?>
                        <form method="POST">
                            <input type="hidden" name="action" value="submit_feedback">
                            <div class="mb-3">
                                <label class="form-label">Subject</label>
                                <input type="text" name="subject" class="form-control bg-dark text-white border-secondary" placeholder="What is this regarding?" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Message</label>
                                <textarea name="message" class="form-control bg-dark text-white border-secondary" rows="6" placeholder="Share your thoughts, suggestions, or report an issue..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary rounded-pill px-5 py-2">Submit Feedback</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
    </div>
</body>
</html>
