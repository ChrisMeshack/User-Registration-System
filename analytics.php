<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}
require_once 'db.php';
$current_page = 'analytics.php';

// County Data
$county_res = mysqli_query($conn, "SELECT home_county, COUNT(*) as count FROM users GROUP BY home_county ORDER BY count DESC");
$counties = [];
$county_counts = [];
while ($row = mysqli_fetch_assoc($county_res)) {
    $counties[] = $row['home_county'];
    $county_counts[] = $row['count'];
}

// Gender Data
$gender_res = mysqli_query($conn, "SELECT gender, COUNT(*) as count FROM users GROUP BY gender");
$genders = [];
$gender_counts = [];
while ($row = mysqli_fetch_assoc($gender_res)) {
    $genders[] = $row['gender'];
    $gender_counts[] = $row['count'];
}

// Registration Trends (last 7 days)
$trends_res = mysqli_query($conn, "SELECT DATE(created_at) as reg_date, COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(created_at) ORDER BY reg_date ASC");
$dates = [];
$date_counts = [];
while ($row = mysqli_fetch_assoc($trends_res)) {
    $dates[] = date('M d', strtotime($row['reg_date']));
    $date_counts[] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Analytics & Reports - URMS</title>
    <link href="bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <li class="nav-item"><a class="nav-link" href="users.php">Manage Users</a></li>
                    <li class="nav-item"><a class="nav-link active" href="analytics.php">Analytics</a></li>
                    <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5 flex-grow-1">
        <h2 class="page-title mb-4">Reports & Analytics</h2>
        
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card p-4 h-100">
                    <h5 class="mb-3">Users by County</h5>
                    <canvas id="countyChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card p-4 h-100">
                    <h5 class="mb-3">Gender Distribution</h5>
                    <canvas id="genderChart"></canvas>
                </div>
            </div>
            <div class="col-md-12">
                <div class="card p-4">
                    <h5 class="mb-3">Registration Trends (Last 7 Days)</h5>
                    <canvas id="trendChart" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        // County Chart
        new Chart(document.getElementById('countyChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($counties); ?>,
                datasets: [{
                    label: 'Users',
                    data: <?php echo json_encode($county_counts); ?>,
                    backgroundColor: 'rgba(139, 92, 246, 0.7)',
                    borderColor: 'rgba(139, 92, 246, 1)',
                    borderWidth: 1
                }]
            },
            options: { responsive: true }
        });

        // Gender Chart
        new Chart(document.getElementById('genderChart'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($genders); ?>,
                datasets: [{
                    data: <?php echo json_encode($gender_counts); ?>,
                    backgroundColor: [
                        'rgba(6, 182, 212, 0.7)',
                        'rgba(244, 114, 182, 0.7)',
                        'rgba(252, 211, 77, 0.7)'
                    ]
                }]
            },
            options: { responsive: true }
        });

        // Trend Chart
        new Chart(document.getElementById('trendChart'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dates); ?>,
                datasets: [{
                    label: 'New Registrations',
                    data: <?php echo json_encode($date_counts); ?>,
                    borderColor: 'rgba(34, 197, 94, 1)',
                    backgroundColor: 'rgba(34, 197, 94, 0.2)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: { responsive: true }
        });
    </script>
</body>
</html>
