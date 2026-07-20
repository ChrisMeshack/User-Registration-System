<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
require_once 'db.php';
$current_page = 'audit.php';

$limit = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM audit_logs");
$total_rows = mysqli_fetch_assoc($count_res)['total'];
$total_pages = ceil($total_rows / $limit);

$query = "SELECT a.*, u.name as admin_name 
          FROM audit_logs a 
          LEFT JOIN users u ON a.user_id = u.id 
          ORDER BY a.timestamp DESC 
          LIMIT $limit OFFSET $offset";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Audit Logs - URMS</title>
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
                    <li class="nav-item"><a class="nav-link active" href="audit.php">Audit Logs</a></li>
                    <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5 flex-grow-1">
        <h2 class="page-title">System Audit Logs</h2>
        
        <div class="card mt-4">
            <?php if (mysqli_num_rows($result) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Log ID</th>
                            <th>Timestamp</th>
                            <th>Admin Name</th>
                            <th>Action</th>
                            <th>Target Table</th>
                            <th>Target ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo date('M d, Y H:i:s', strtotime($row['timestamp'])); ?></td>
                            <td><?php echo htmlspecialchars($row['admin_name'] ?? 'Unknown'); ?> (ID: <?php echo $row['user_id']; ?>)</td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['action']); ?></span></td>
                            <td><?php echo htmlspecialchars($row['target_table']); ?></td>
                            <td><?php echo $row['target_id'] ? $row['target_id'] : '-'; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($total_pages > 1): ?>
                <div class="card-footer bg-dark border-top border-secondary d-flex justify-content-center">
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <?php for($i=1; $i<=$total_pages; $i++): ?>
                                <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                    <a class="page-link bg-dark border-secondary text-white" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <p class="lead text-muted mb-0">No audit logs found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
