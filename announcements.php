<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}
require_once 'db.php';
$current_page = 'announcements.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $admin_id = (int)$_SESSION['user_id'];
        
        if (empty($title) || empty($content)) {
            $error = 'Title and content are required.';
        } else {
            $st = mysqli_real_escape_string($conn, $title);
            $sc = mysqli_real_escape_string($conn, $content);
            if (mysqli_query($conn, "INSERT INTO announcements (title, content, created_by) VALUES ('$st', '$sc', $admin_id)")) {
                $success = 'Announcement posted successfully!';
            } else {
                $error = 'Database error: ' . mysqli_error($conn);
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        if (mysqli_query($conn, "DELETE FROM announcements WHERE id=$id")) {
            $success = 'Announcement deleted.';
        }
    }
}

$announcements = mysqli_query($conn, "SELECT a.*, u.name as author FROM announcements a LEFT JOIN users u ON a.created_by = u.id ORDER BY a.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Announcements - URMS</title>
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
        <div class="row">
            <div class="col-md-5">
                <div class="card p-4">
                    <h4 class="mb-4">Post Announcement</h4>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Content</label>
                            <textarea name="content" class="form-control bg-dark text-white border-secondary" rows="5" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Post Update</button>
                    </form>
                </div>
            </div>
            <div class="col-md-7">
                <div class="card p-4">
                    <h4 class="mb-4">Recent Announcements</h4>
                    <?php if (mysqli_num_rows($announcements) > 0): ?>
                        <div class="list-group list-group-flush bg-transparent">
                            <?php while ($ann = mysqli_fetch_assoc($announcements)): ?>
                                <div class="list-group-item bg-dark border-secondary text-white mb-2 rounded">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h5 class="mb-1"><?php echo htmlspecialchars($ann['title']); ?></h5>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $ann['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this announcement?')">Delete</button>
                                        </form>
                                    </div>
                                    <p class="mb-1 text-muted"><?php echo nl2br(htmlspecialchars($ann['content'])); ?></p>
                                    <small class="text-info">By <?php echo htmlspecialchars($ann['author']); ?> on <?php echo date('M d, Y H:i', strtotime($ann['created_at'])); ?></small>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No announcements posted yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
