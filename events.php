<?php
session_start();
require_once 'db.php';
$current_page = 'events.php';

$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

// Handle Admin Adding Events
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_event' && $is_admin) {
    $title = mysqli_real_escape_string($conn, trim($_POST['title']));
    $description = mysqli_real_escape_string($conn, trim($_POST['description']));
    $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
    
    if (!empty($title) && !empty($description) && !empty($event_date)) {
        mysqli_query($conn, "INSERT INTO events (title, description, event_date, created_by) VALUES ('$title', '$description', '$event_date', $user_id)");
    }
    header('Location: events.php');
    exit;
}

// Handle RSVP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'rsvp' && $user_id) {
    $event_id = (int)$_POST['event_id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Remove existing RSVP
    mysqli_query($conn, "DELETE FROM event_rsvps WHERE event_id=$event_id AND user_id=$user_id");
    // Add new RSVP
    mysqli_query($conn, "INSERT INTO event_rsvps (event_id, user_id, status) VALUES ($event_id, $user_id, '$status')");
    header('Location: events.php');
    exit;
}

$events = mysqli_query($conn, "SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Community Events - URMS</title>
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
                    <li class="nav-item"><a class="nav-link active" href="events.php">Events</a></li>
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
        <h2 class="page-title mb-4">Upcoming Events</h2>
        
        <?php if ($is_admin): ?>
            <div class="card p-4 mb-4 border-primary">
                <h5 class="mb-3">Create New Event</h5>
                <form method="POST">
                    <input type="hidden" name="action" value="add_event">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <input type="text" name="title" class="form-control bg-dark text-white border-secondary" placeholder="Event Title" required>
                        </div>
                        <div class="col-md-3">
                            <input type="datetime-local" name="event_date" class="form-control bg-dark text-white border-secondary" required>
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="description" class="form-control bg-dark text-white border-secondary" placeholder="Short description" required>
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-primary w-100">Add</button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <?php if (mysqli_num_rows($events) > 0): ?>
                <?php while ($evt = mysqli_fetch_assoc($events)): 
                    $event_id = $evt['id'];
                    $rsvp_status = '';
                    $rsvp_count = 0;
                    if ($user_id) {
                        $check_rsvp = mysqli_query($conn, "SELECT status FROM event_rsvps WHERE event_id=$event_id AND user_id=$user_id");
                        if ($row = mysqli_fetch_assoc($check_rsvp)) {
                            $rsvp_status = $row['status'];
                        }
                    }
                    $count_res = mysqli_query($conn, "SELECT COUNT(*) as c FROM event_rsvps WHERE event_id=$event_id AND status='RSVP'");
                    $rsvp_count = mysqli_fetch_assoc($count_res)['c'];
                ?>
                    <div class="col-md-4">
                        <div class="card h-100 border-secondary">
                            <div class="card-body">
                                <h5 class="card-title text-info"><?php echo htmlspecialchars($evt['title']); ?></h5>
                                <h6 class="card-subtitle mb-3 text-muted"><?php echo date('D, M d, Y - h:i A', strtotime($evt['event_date'])); ?></h6>
                                <p class="card-text small"><?php echo htmlspecialchars($evt['description']); ?></p>
                                <p class="small text-muted"><span class="badge bg-secondary"><?php echo $rsvp_count; ?> Attending</span></p>
                            </div>
                            <?php if ($user_id): ?>
                            <div class="card-footer bg-transparent border-top border-secondary text-center">
                                <form method="POST" class="d-flex gap-2 justify-content-center">
                                    <input type="hidden" name="action" value="rsvp">
                                    <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
                                    <button type="submit" name="status" value="RSVP" class="btn btn-sm <?php echo $rsvp_status==='RSVP'?'btn-success':'btn-outline-success'; ?>">RSVP</button>
                                    <button type="submit" name="status" value="Interested" class="btn btn-sm <?php echo $rsvp_status==='Interested'?'btn-warning':'btn-outline-warning'; ?>">Interested</button>
                                </form>
                            </div>
                            <?php else: ?>
                                <div class="card-footer text-center"><small><a href="login.php">Log in</a> to RSVP</small></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <p class="text-muted">No upcoming events right now. Check back later!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
