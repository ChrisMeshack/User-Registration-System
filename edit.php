<?php
session_start();
if (!isset($_SESSION['role'])) {
    header('Location: login.php');
    exit;
}
require_once 'db.php';
$current_page = 'users.php'; // Keep users link active

if (!isset($_GET['id']) || !is_numeric($_GET['id']) || $_GET['id'] <= 0) {
    header('Location: users.php?error=invalid_id');
    exit;
}

$id = (int) $_GET['id'];

if ($_SESSION['role'] !== 'admin' && $_SESSION['user_id'] != $id) {
    header('Location: index.php');
    exit;
}

$res = mysqli_query($conn, "SELECT * FROM users WHERE id = $id");

if ($res && mysqli_num_rows($res) === 0) {
    header('Location: users.php?error=not_found');
    exit;
}

$user = mysqli_fetch_assoc($res);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $gender = $_POST['gender'] ?? '';
    $county = $_POST['home_county'];
    $new_password = $_POST['new_password'];
    
    if (empty($name) || empty($email) || empty($gender) || empty($county)) {
        $error = "Name, email, gender, and county are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (!empty($new_password) && (strlen($new_password) < 8 || !preg_match('/[A-Z]/', $new_password) || !preg_match('/[\W_]/', $new_password))) {
        $error = "Password must be at least 8 characters long, contain at least one uppercase letter and one special character.";
    } else {
        $sn = mysqli_real_escape_string($conn, $name);
        $se = mysqli_real_escape_string($conn, $email);
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$se' AND id != $id");
        
        if ($check && mysqli_num_rows($check) > 0) {
            $error = 'Email already taken by another user.';
        } else {
            $hashed = !empty($new_password) 
                ? password_hash($new_password, PASSWORD_BCRYPT) 
                : $user['password'];
                
            $pic = $user['profile_picture'];
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == UPLOAD_ERR_OK) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['profile_picture']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    $new_filename = uniqid() . '.' . $ext;
                    $upload_path = 'uploads/' . $new_filename;
                    if (!is_dir('uploads')) mkdir('uploads', 0777, true);
                    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                        if (!empty($pic) && file_exists($pic)) {
                            unlink($pic);
                        }
                        $pic = $upload_path;
                    }
                } else {
                    $error = "Invalid image format.";
                }
            }

            if (empty($error)) {
                $sh = mysqli_real_escape_string($conn, $hashed);
                $sg = mysqli_real_escape_string($conn, $gender);
                $sc = mysqli_real_escape_string($conn, $county);
                $sp = mysqli_real_escape_string($conn, $pic);
                
                $sql = "UPDATE users SET name='$sn', email='$se', password='$sh', profile_picture='$sp', gender='$sg', home_county='$sc' WHERE id=$id";
                
                if (mysqli_query($conn, $sql)) {
                    if ($_SESSION['role'] === 'admin') {
                        header('Location: users.php?msg=updated');
                    } else {
                        header('Location: edit.php?id=' . $id . '&msg=updated');
                    }
                    exit;
                } else {
                    $error = "Error updating record: " . mysqli_error($conn);
                }
            }
        }
    }
}

$counties = [
    "Mombasa", "Kwale", "Kilifi", "Tana River", "Lamu", "Taita/Taveta", "Garissa", "Wajir", "Mandera", "Marsabit", "Isiolo", "Meru", "Tharaka-Nithi", "Embu", "Kitui", "Machakos", "Makueni", "Nyandarua", "Nyeri", "Kirinyaga", "Murang'a", "Kiambu", "Turkana", "West Pokot", "Samburu", "Trans Nzoia", "Uasin Gishu", "Elgeyo/Marakwet", "Nandi", "Baringo", "Laikipia", "Nakuru", "Narok", "Kajiado", "Kericho", "Bomet", "Kakamega", "Vihiga", "Bungoma", "Busia", "Siaya", "Kisumu", "Homa Bay", "Migori", "Kisii", "Nyamira", "Nairobi"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - URMS</title>
    <link href="bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <style>
        .split-layout {
            display: flex;
            min-height: 80vh;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            margin-bottom: 2rem;
            animation: slideUpFade 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .form-side {
            flex: 1;
            padding: 3rem;
            background: var(--card-bg);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
        }
        .art-side {
            flex: 1;
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.4), rgba(139, 92, 246, 0.4)), url('https://images.unsplash.com/photo-1557682250-33bd709cbe85?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80') center/cover;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .art-side::after {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
        }
        .art-content {
            position: relative;
            z-index: 2;
            text-align: center;
            padding: 2rem;
        }
        @media(max-width: 992px) {
            .split-layout { flex-direction: column; }
            .art-side { display: none; }
        }
        .form-floating > label { color: rgba(255,255,255,0.6); }
        .form-floating > .form-control:focus ~ label { color: var(--accent); }
    </style>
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
                            <li class="nav-item"><a class="nav-link active" href="edit.php?id=<?php echo $_SESSION['user_id']; ?>">My Profile</a></li>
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

    <div class="container mt-4 flex-grow-1">
        <div class="split-layout">
            <div class="form-side">
                <h2 class="page-title mb-4"><?php echo ($_SESSION['role'] === 'admin') ? 'Edit User' : 'My Profile'; ?></h2>
                <?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
                    <div class="alert alert-success">Profile updated successfully.</div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form id="editForm" method="POST" enctype="multipart/form-data">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required minlength="3" placeholder="Full Name">
                        <label for="name">Full Name</label>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required placeholder="Email Address">
                        <label for="email">Email Address</label>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-floating">
                                <input type="password" class="form-control" id="new_password" name="new_password" pattern="^(?=.*[A-Z])(?=.*[\W_]).{8,}$" title="Must contain at least one uppercase and one special character" placeholder="New Password">
                                <label for="new_password">New Password (Optional)</label>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-floating">
                                <input type="password" class="form-control" id="confirm_new_password" placeholder="Confirm Password">
                                <label for="confirm_new_password">Confirm Password</label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4 mt-2">
                        <label for="profile_picture" class="form-label text-muted small ms-1">Profile Picture (Upload new to replace)</label>
                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept=".jpg,.jpeg,.png,.gif">
                        <?php if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                            <div class="mt-3 d-flex align-items-center gap-3">
                                <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" class="thumbnail" alt="Current Profile Picture" style="width: 60px; height: 60px;">
                                <span class="text-muted small">Current Picture</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label class="form-label d-block text-muted small ms-1">Select Gender</label>
                        <div class="d-flex gap-4 p-3 rounded" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.1);">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="genderMale" value="Male" <?php echo ($user['gender'] ?? '') === 'Male' ? 'checked' : ''; ?> required>
                                <label class="form-check-label" for="genderMale">Male</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="genderFemale" value="Female" <?php echo ($user['gender'] ?? '') === 'Female' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="genderFemale">Female</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="genderOther" value="Other" <?php echo ($user['gender'] ?? '') === 'Other' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="genderOther">Other</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-floating mb-5">
                        <select class="form-select" id="home_county" name="home_county" required>
                            <option value="">Select a county</option>
                            <?php foreach ($counties as $c): ?>
                                <option value="<?php echo htmlspecialchars($c); ?>" <?php echo ($user['home_county'] ?? '') === $c ? 'selected' : ''; ?>><?php echo htmlspecialchars($c); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="home_county">Home County</label>
                    </div>

                    <div class="d-grid gap-3 d-md-flex justify-content-md-end mt-4">
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <a href="users.php" class="btn btn-outline-light rounded-pill px-4 py-2" style="background: rgba(255,255,255,0.05); border-color: rgba(255,255,255,0.2);">Cancel</a>
                        <?php else: ?>
                            <a href="index.php" class="btn btn-outline-light rounded-pill px-4 py-2" style="background: rgba(255,255,255,0.05); border-color: rgba(255,255,255,0.2);">Cancel</a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary rounded-pill px-5 py-2" style="font-size: 1.1rem; box-shadow: 0 10px 20px rgba(139, 92, 246, 0.4);">
                            Update Record
                        </button>
                    </div>
                </form>
                
                <?php if ($_SESSION['role'] !== 'admin'): ?>
                <form method="POST" action="request_deletion.php" class="mt-4 border-top pt-4 border-secondary text-center">
                    <p class="text-muted small">If you no longer wish to use our services, you can request data deletion under GDPR guidelines.</p>
                    <button type="submit" class="btn btn-outline-danger rounded-pill" onclick="return confirm('Are you sure you want to request data deletion? This action cannot be easily undone.');">Request Data Deletion</button>
                </form>
                <?php endif; ?>
            </div>
            <div class="art-side">
                <div class="art-content">
                    <h1 style="font-weight: 800; font-size: 3rem; background: linear-gradient(135deg, #fff, var(--accent)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Update</h1>
                    <p class="lead text-light mt-3" style="font-weight: 300;">Manage community members effortlessly.</p>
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
    <script>
        document.getElementById('editForm').addEventListener('submit', function(e) {
            const password = document.getElementById('new_password').value;
            const confirm = document.getElementById('confirm_new_password').value;
            if (password !== '' && password !== confirm) {
                alert('Passwords do not match.');
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
