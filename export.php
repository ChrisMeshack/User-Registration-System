<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
require_once 'db.php';

$format = $_GET['format'] ?? 'csv';

// Reconstruct the filter query
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$county = isset($_GET['county']) ? mysqli_real_escape_string($conn, $_GET['county']) : '';
$gender = isset($_GET['gender']) ? mysqli_real_escape_string($conn, $_GET['gender']) : '';
$date_from = isset($_GET['date_from']) ? mysqli_real_escape_string($conn, $_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? mysqli_real_escape_string($conn, $_GET['date_to']) : '';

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

$res = mysqli_query($conn, "SELECT id, name, email, gender, home_county, role, created_at FROM users WHERE $where_sql ORDER BY id DESC");
$admin_id = (int)$_SESSION['user_id'];

if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="users_export_' . date('Ymd_His') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Name', 'Email', 'Gender', 'County', 'Role', 'Registration Date']);
    
    while ($row = mysqli_fetch_assoc($res)) {
        fputcsv($output, $row);
    }
    fclose($output);
    
    mysqli_query($conn, "INSERT INTO audit_logs (user_id, action, target_table) VALUES ($admin_id, 'EXPORT CSV', 'users')");
    exit;
} elseif ($format === 'pdf') {
    require('fpdf.php');
    
    class PDF extends FPDF {
        function Header() {
            $this->SetFont('Arial','B',15);
            $this->Cell(80);
            $this->Cell(30,10,'User Registration Report',0,0,'C');
            $this->Ln(20);
        }
        function Footer() {
            $this->SetY(-15);
            $this->SetFont('Arial','I',8);
            $this->Cell(0,10,'Page '.$this->PageNo().'/{nb}',0,0,'C');
        }
    }
    
    $pdf = new PDF();
    $pdf->AliasNbPages();
    $pdf->AddPage();
    $pdf->SetFont('Arial','B',10);
    
    // Header
    $pdf->Cell(10, 10, 'ID', 1);
    $pdf->Cell(50, 10, 'Name', 1);
    $pdf->Cell(60, 10, 'Email', 1);
    $pdf->Cell(20, 10, 'Gender', 1);
    $pdf->Cell(30, 10, 'County', 1);
    $pdf->Cell(20, 10, 'Role', 1);
    $pdf->Ln();
    
    $pdf->SetFont('Arial','',9);
    while($row = mysqli_fetch_assoc($res)){
        $pdf->Cell(10, 8, $row['id'], 1);
        $pdf->Cell(50, 8, substr($row['name'], 0, 25), 1);
        $pdf->Cell(60, 8, substr($row['email'], 0, 30), 1);
        $pdf->Cell(20, 8, $row['gender'], 1);
        $pdf->Cell(30, 8, $row['home_county'], 1);
        $pdf->Cell(20, 8, $row['role'], 1);
        $pdf->Ln();
    }
    
    mysqli_query($conn, "INSERT INTO audit_logs (user_id, action, target_table) VALUES ($admin_id, 'EXPORT PDF', 'users')");
    $pdf->Output('D', 'users_export_' . date('Ymd_His') . '.pdf');
    exit;
}

header('Location: users.php');
exit;
?>
