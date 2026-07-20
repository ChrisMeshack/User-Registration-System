<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
require_once 'db.php';
$current_page = 'users.php';

// Pagination variables
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter variables
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$county = isset($_GET['county']) ? mysqli_real_escape_string($conn, $_GET['county']) : '';
$gender = isset($_GET['gender']) ? mysqli_real_escape_string($conn, $_GET['gender']) : '';
$date_from = isset($_GET['date_from']) ? mysqli_real_escape_string($conn, $_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? mysqli_real_escape_string($conn, $_GET['date_to']) : '';

// Build Query
$where_clauses = ["1=1"];
if (!empty($search)) {
    $where_clauses[] = "(name LIKE '%$search%' OR email LIKE '%$search%')";
}
if (!empty($county)) {
    $where_clauses[] = "home_county = '$county'";
}
if (!empty($gender)) {
    $where_clauses[] = "gender = '$gender'";
}
if (!empty($date_from)) {
    $where_clauses[] = "DATE(created_at) >= '$date_from'";
}
if (!empty($date_to)) {
    $where_clauses[] = "DATE(created_at) <= '$date_to'";
}
$where_sql = implode(' AND ', $where_clauses);

// Count total for pagination
$count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE $where_sql");
$total_rows = mysqli_fetch_assoc($count_res)['total'];
$total_pages = ceil($total_rows / $limit);

// Fetch data
$result = mysqli_query($conn, "SELECT * FROM users WHERE $where_sql ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users List - URMS</title>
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
                    <?php if (isset($_SESSION['role'])): ?>
                        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <li class="nav-item"><a class="nav-link" href="register.php">Register User</a></li>
                            <li class="nav-item"><a class="nav-link active" href="users.php">Manage Users</a></li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link" href="edit.php?id=<?php echo $_SESSION['user_id']; ?>">My Profile</a></li>
                        <?php endif; ?>
                        <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5 flex-grow-1">
        <h2 class="page-title d-flex justify-content-between align-items-center">
            Registered Users
            <div>
                <a href="export.php?format=csv&<?php echo $_SERVER['QUERY_STRING']; ?>" class="btn btn-outline-light btn-sm">Export CSV</a>
                <a href="export.php?format=pdf&<?php echo $_SERVER['QUERY_STRING']; ?>" class="btn btn-outline-light btn-sm">Export PDF</a>
            </div>
        </h2>
        
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">User(s) deleted successfully.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">User updated successfully.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- Filters Form -->
        <div class="card mb-4 p-3">
            <form method="GET" action="users.php" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label>Search</label>
                    <input type="text" name="search" class="form-control bg-dark text-white border-secondary" placeholder="Name or Email" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <label>County</label>
                    <select name="county" class="form-select bg-dark text-white border-secondary">
                        <option value="">All</option>
                        <option value="Nairobi" <?php if($county=='Nairobi') echo 'selected'; ?>>Nairobi</option>
                        <option value="Trans nzoia" <?php if($county=='Trans nzoia') echo 'selected'; ?>>Trans nzoia</option>
                        <!-- Add other counties as needed -->
                    </select>
                </div>
                <div class="col-md-2">
                    <label>Gender</label>
                    <select name="gender" class="form-select bg-dark text-white border-secondary">
                        <option value="">All</option>
                        <option value="Male" <?php if($gender=='Male') echo 'selected'; ?>>Male</option>
                        <option value="Female" <?php if($gender=='Female') echo 'selected'; ?>>Female</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label>From Date</label>
                    <input type="date" name="date_from" class="form-control bg-dark text-white border-secondary" value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                <div class="col-md-2">
                    <label>To Date</label>
                    <input type="date" name="date_to" class="form-control bg-dark text-white border-secondary" value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
            </form>
        </div>

        <form method="POST" action="bulk_actions.php" id="bulkForm">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center bg-dark border-bottom border-secondary">
                    <div class="d-flex gap-2">
                        <select name="bulk_action" class="form-select form-select-sm bg-dark text-white border-secondary" style="width: auto;">
                            <option value="">Bulk Actions</option>
                            <option value="delete">Delete Selected</option>
                            <option value="export_csv">Export Selected (CSV)</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-warning" onclick="return confirm('Are you sure you want to perform this action?');">Apply</button>
                    </div>
                </div>
                <?php if (mysqli_num_rows($result) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="selectAll" class="form-check-input bg-dark border-secondary"></th>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>County</th>
                                <th>Role</th>
                                <th>Reg. Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><input type="checkbox" name="user_ids[]" value="<?php echo $row['id']; ?>" class="form-check-input bg-dark border-secondary user-checkbox"></td>
                                <td><?php echo $row['id']; ?></td>
                                <td class="fw-bold"><?php echo htmlspecialchars($row['name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['email'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['home_county']); ?></td>
                                <td><span class="badge <?php echo $row['role'] === 'admin' ? 'bg-danger' : 'bg-primary'; ?>"><?php echo $row['role']; ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($row['created_at'] ?? 'now')); ?></td>
                                <td>
                                    <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm me-1">Edit</a>
                                    <a href="delete.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure?')" class="btn btn-danger btn-sm">Delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="card-footer bg-dark border-top border-secondary d-flex justify-content-center">
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <?php for($i=1; $i<=$total_pages; $i++): ?>
                                    <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                        <a class="page-link bg-dark border-secondary text-white" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&county=<?php echo urlencode($county); ?>&gender=<?php echo urlencode($gender); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <p class="lead text-muted mb-0">No users found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('selectAll').addEventListener('change', function() {
            let checkboxes = document.querySelectorAll('.user-checkbox');
            checkboxes.forEach(cb => cb.checked = this.checked);
        });
    </script>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date("Y"); ?> Community Organisation. All rights reserved.</p>
        </div>
    </footer>

    <script src="bootstrap.bundle.min.js"></script>
    <script src="jquery.min.js"></script>
</body>
</html>
