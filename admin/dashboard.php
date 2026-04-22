<?php
session_start();
require '../db_connect.php';

// Restrict access to admin and super_admin
$allowed_roles = ['admin', 'super_admin'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    file_put_contents('../debug.log', "[" . date('Y-m-d H:i:s') . "] Redirecting to login.php due to invalid role: " . ($_SESSION['role'] ?? 'none') . "\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

// Get admin's branch_id
$admin_id = $_SESSION['user_id'];
try {
    $stmt = $conn->prepare("SELECT branch_id FROM users WHERE user_id = :user_id AND role IN ('admin', 'super_admin')");
    $stmt->execute(['user_id' => $admin_id]);
    $admin = $stmt->fetch();
    if (!$admin) {
        throw new Exception("User not found or invalid role.");
    }
    $branch_id = $admin['branch_id'];
    if ($_SESSION['role'] === 'super_admin') {
        $branch_id = filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT) ?: $branch_id;
        if (!$branch_id) {
            throw new Exception("Branch ID required for super_admin.");
        }
    }
} catch (Exception $e) {
    file_put_contents('../debug.log', "[" . date('Y-m-d H:i:s') . "] Error fetching branch: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Error: " . htmlspecialchars($e->getMessage()));
}

// Fetch stats
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as patient_count FROM patients WHERE branch_id = :branch_id");
    $stmt->execute(['branch_id' => $branch_id]);
    $patient_count = $stmt->fetch()['patient_count'];

    $stmt = $conn->prepare("SELECT COUNT(*) as appointment_count FROM appointments WHERE branch_id = :branch_id");
    $stmt->execute(['branch_id' => $branch_id]);
    $appointment_count = $stmt->fetch()['appointment_count'];

    $stmt = $conn->prepare("SELECT COUNT(*) as doctor_count FROM doctors WHERE branch_id = :branch_id AND is_active = 1");
    $stmt->execute(['branch_id' => $branch_id]);
    $doctor_count = $stmt->fetch()['doctor_count'];
} catch (PDOException $e) {
    file_put_contents('../debug.log', "[" . date('Y-m-d H:i:s') . "] Error fetching stats: " . $e->getMessage() . "\n", FILE_APPEND);
    $patient_count = $appointment_count = $doctor_count = 0;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - YANET Hospital</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f8f8f8;
        }

        header {
            background: #3788df;
            color: white;
            padding: 20px;
            text-align: center;
        }

        nav ul {
            list-style: none;
            padding: 0;
        }

        nav ul li {
            display: inline;
            margin: 0 15px;
        }

        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        nav ul li a:hover {
            text-decoration: underline;
        }

        .container {
            margin-top: 20px;
        }

        .card {
            margin-bottom: 20px;
        }

        footer {
            background: #234972;
            color: white;
            text-align: center;
            padding: 10px;
            width: 100%;
            position: relative;
            bottom: 0;
        }
    </style>
</head>

<body>
    <header>
        <h1>Admin Dashboard</h1>
        <nav>
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="doctor-management.php">Doctor Management</a></li>
                <li><a href="receptionist-management.php">Receptionist Management</a></li>
                <li><a href="patient-management.php">Patient Management</a></li>
                <li><a href="appointments.php">Appointments</a></li>
                <li><a href="../notifications.php">Notifications</a></li>
                <li><a href="../consultations.php">Consultations</a></li>
                <li><a href="../index.php">Home</a></li>
                <li><a href="../settings.php">Settings</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>
    <div class="container">
        <h2>Welcome, Admin <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>!</h2>
        <p>Manage branch operations for Branch ID: <?php echo htmlspecialchars($branch_id); ?>.</p>
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Patients</h5>
                        <p class="card-text display-6"><?php echo htmlspecialchars($patient_count); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Appointments</h5>
                        <p class="card-text display-6"><?php echo htmlspecialchars($appointment_count); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Active Doctors</h5>
                        <p class="card-text display-6"><?php echo htmlspecialchars($doctor_count); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <footer>
        <p>© 2025 YANET Hospital. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>