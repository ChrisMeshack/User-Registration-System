<?php
session_start();
require_once 'db.php';
require_once 'db.php';
$current_page = 'register.php';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $gender = $_POST['gender'] ?? '';
    $county = $_POST['home_county'];
    $gdpr = isset($_POST['gdpr_consent']) ? 1 : 0;

    if (empty($name) || empty($email) || empty($password) || empty($gender) || empty($county) || !$gdpr) {
        $error = "All required fields must be filled, and you must agree to the privacy policy.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@gmail\.com$/i', $email)) {
        $error = "Please provide a valid @gmail.com address.";
    } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[\W_]/', $password)) {
        $error = "Password must be at least 8 characters long, contain at least one uppercase letter and one special character.";
    } else {
        $safe_name = mysqli_real_escape_string($conn, $name);
        $safe_email = mysqli_real_escape_string($conn, $email);
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$safe_email'");
        
        if ($check && mysqli_num_rows($check) > 0) {
            $error = 'Email already registered.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $pic = '';
            
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == UPLOAD_ERR_OK) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['profile_picture']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    $new_filename = uniqid() . '.' . $ext;
                    $upload_path = 'uploads/' . $new_filename;
                    if (!is_dir('uploads')) mkdir('uploads', 0777, true);
                    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                        $pic = $upload_path;
                    }
                } else {
                    $error = "Invalid image format. Only JPG, PNG, and GIF are allowed.";
                }
            }

            if (empty($error)) {
                $sh = mysqli_real_escape_string($conn, $hashed);
                $sg = mysqli_real_escape_string($conn, $gender);
                $sc = mysqli_real_escape_string($conn, $county);
                $sp = mysqli_real_escape_string($conn, $pic);
                
                $sql = "INSERT INTO users (name, email, password, profile_picture, gender, home_county, role, gdpr_consent) VALUES ('$safe_name', '$safe_email', '$sh', '$sp', '$sg', '$sc', 'user', $gdpr)";
                
                if (mysqli_query($conn, $sql)) {
                    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
                        header('Location: users.php?msg=registered');
                    } else {
                        header('Location: login.php?msg=registered');
                    }
                    exit;
                } else {
                    $error = "Error: " . mysqli_error($conn);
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
    <title>Register User - URMS</title>
    <link href="bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <style>
        .split-layout {
            display: flex;
            min-height: 80vh;
            border: 3px solid var(--border-color);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--brutal-shadow);
            margin-bottom: 2rem;
            background: #ffffff;
            animation: popIn 0.6s ease forwards;
        }
        .form-side {
            flex: 1;
            padding: 3rem;
            background: #ffffff;
        }
        .art-side {
            flex: 1;
            background: var(--primary);
            border-left: 3px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            background-image: radial-gradient(var(--border-color) 2px, transparent 2px);
            background-size: 30px 30px;
        }
        .art-content {
            position: relative;
            z-index: 2;
            text-align: center;
            padding: 2rem;
            background: #ffffff;
            border: 3px solid var(--border-color);
            box-shadow: 8px 8px 0px var(--border-color);
            transform: rotate(2deg);
        }
        @media(max-width: 992px) {
            .split-layout { flex-direction: column; }
            .art-side { display: none; }
        }
        .form-floating > label { color: var(--text-muted); font-weight: 600; text-transform: uppercase; }
        .form-floating > .form-control:focus ~ label { color: var(--text-main); font-weight: 700; }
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
                            <li class="nav-item"><a class="nav-link active" href="register.php">Register User</a></li>
                            <li class="nav-item"><a class="nav-link" href="users.php">Manage Users</a></li>
                        <?php else: ?>
                            <li class="nav-item"><a class="nav-link" href="edit.php?id=<?php echo $_SESSION['user_id']; ?>">My Profile</a></li>
                        <?php endif; ?>
                        <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link active" href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4 flex-grow-1">
        <div class="split-layout">
            <div class="form-side">
                <h2 class="page-title mb-4">Add New User</h2>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form id="registerForm" method="POST" enctype="multipart/form-data">
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="name" name="name" placeholder="Full Name" required minlength="3">
                        <label for="name">Full Name</label>
                    </div>
                    
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="email" name="email" placeholder="Email Address" required>
                        <label for="email">Email Address</label>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-floating">
                                <input type="password" class="form-control" id="password" name="password" required minlength="8" pattern="^(?=.*[A-Z])(?=.*[\W_]).{8,}$" title="Must contain at least one uppercase and one special character" placeholder="Password">
                                <label for="password">Password</label>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-floating">
                                <input type="password" class="form-control" id="confirm_password" required placeholder="Confirm Password">
                                <label for="confirm_password">Confirm Password</label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4 mt-2">
                        <label for="profile_picture" class="form-label text-muted small ms-1">Profile Picture (Optional)</label>
                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept=".jpg,.jpeg,.png,.gif">
                        <div class="form-text">Please upload an image file (JPG, PNG, or GIF).</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label d-block text-muted ms-1">Select Gender</label>
                        <div class="d-flex gap-4 p-3 rounded" style="background: var(--bg-color); border: 3px solid var(--border-color);">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="genderMale" value="Male" required>
                                <label class="form-check-label" for="genderMale">Male</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="genderFemale" value="Female">
                                <label class="form-check-label" for="genderFemale">Female</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="gender" id="genderOther" value="Other">
                                <label class="form-check-label" for="genderOther">Other</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-floating mb-4">
                        <select class="form-select" id="home_county" name="home_county" required>
                            <option value="">Select a county</option>
                            <?php foreach ($counties as $c): ?>
                                <option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="home_county">Home County</label>
                    </div>
                    
                    <div class="mb-4 form-check">
                        <input type="checkbox" class="form-check-input border-secondary" id="gdpr_consent" name="gdpr_consent" required>
                        <label class="form-check-label text-muted small" for="gdpr_consent">
                            I consent to the collection and processing of my personal data according to the Privacy Policy (GDPR Compliance).
                        </label>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary btn-lg py-3">
                            🚀 Create User Account
                        </button>
                    </div>
                </form>
            </div>
            <div class="art-side">
                <div class="art-content">
                    <h1 style="font-weight: 800; font-size: 3.5rem; color: var(--text-main); text-transform: uppercase; margin: 0;">URMS ✨</h1>
                    <p class="lead mt-3" style="font-weight: 600; color: var(--text-muted); font-size: 1.2rem;">Secure, Modern, and Built with love.</p>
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
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            if (password !== confirm) {
                alert('Passwords do not match.');
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
