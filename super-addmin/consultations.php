<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found in " . __DIR__);
}
require '../db_connect.php';
file_put_contents('debug.log', "File: " . __FILE__ . " - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

define('APP_NAME', 'YANET Hospital');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    file_put_contents('debug.log', "Redirecting to login.php due to invalid role\n", FILE_APPEND);
    header("Location: login.php");
    exit;
}

// Assuming a consultations table for video/audio consultations
// Handle form submission for managing consultations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Implement add/edit logic for consultations
}

// Fetch consultations (example)
try {
    $stmt = $conn->prepare("SELECT consultation_id, patient_id, doctor_id, consultation_date, type, status FROM consultations");
    $stmt->execute();
    $consultations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('debug.log', "Error fetching consultations: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Error fetching consultations: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultations - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .nav-container {
            background: #2a4869;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: bold;
        }

        .nav-links a {
            color: white;
            margin: 0 15px;
            text-decoration: none;
        }

        .table {
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <header>
        <nav class="nav-container">
            <img src="images/yanet2.jpg" height="100px" width="100px" alt="YANET Hospital Logo">
            <h1><?php echo APP_NAME; ?> - Consultations</h1>
            <div class="nav-links">
                <a href="super_admin_dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <div class="container mt-4">
        <h2>Manage Consultations</h2>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Patient ID</th>
                    <th>Doctor ID</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($consultations as $consultation): ?>
                    <tr>
                        <td><?php echo $consultation['consultation_id']; ?></td>
                        <td><?php echo $consultation['patient_id']; ?></td>
                        <td><?php echo $consultation['doctor_id']; ?></td>
                        <td><?php echo $consultation['consultation_date']; ?></td>
                        <td><?php echo $consultation['type']; ?></td>
                        <td><?php echo $consultation['status']; ?></td>
                        <td>
                            <button class="btn btn-sm btn-primary">Edit</button>
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>

</html>