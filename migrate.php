<?php
require_once 'db.php';

@mysqli_query($conn, "ALTER TABLE users CHANGE username name VARCHAR(100) NOT NULL");
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN email VARCHAR(255) NULL AFTER name");
@mysqli_query($conn, "ALTER TABLE users ADD UNIQUE (email)");
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN role ENUM('admin', 'user') DEFAULT 'user' AFTER home_county");

$admin_email = "chrismeshackwork@gmail.com";
$check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$admin_email'");
$admin_pass = password_hash("Mesh@ck1", PASSWORD_BCRYPT);

if ($check && mysqli_num_rows($check) == 0) {
    $sql = "INSERT INTO users (name, email, password, gender, home_county, role) 
            VALUES ('Chris Meshack', '$admin_email', '$admin_pass', 'Male', 'Trans nzoia', 'admin')";
    if(!mysqli_query($conn, $sql)) echo mysqli_error($conn);
} else {
    $sql = "UPDATE users SET role='admin', password='$admin_pass', name='Chris Meshack' WHERE email='$admin_email'";
    if(!mysqli_query($conn, $sql)) echo mysqli_error($conn);
}
echo "Migration complete.\n";
?>
