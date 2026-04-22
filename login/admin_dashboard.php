<?php

require_once 'db_connect.php';

// Verify admin access
if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'super_admin') {
    header("Location: ../login/access_denied.php");
    exit();
}

// Get statistics
$stats = [];
try {
    // Total Patients
    $stmt = $conn->query("SELECT COUNT(*) FROM patients");
    $stats['total_patients'] = $stmt->fetchColumn();

    // Total Doctors
    $stmt = $conn->query("SELECT COUNT(*) FROM doctors");
    $stats['total_doctors'] = $stmt->fetchColumn();

    // Upcoming Appointments
    $stmt = $conn->query("SELECT COUNT(*) FROM appointments WHERE status IN ('pending', 'approved')");
    $stats['upcoming_appointments'] = $stmt->fetchColumn();

    // Total Branches
    $stmt = $conn->query("SELECT COUNT(*) FROM branches");
    $stats['total_branches'] = $stmt->fetchColumn();

    // Recent Patients (last 5)
    $stmt = $conn->query("SELECT * FROM patients ORDER BY registration_date DESC LIMIT 5");
    $recent_patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Recent Appointments (next 5)
    $stmt = $conn->query("SELECT a.*, p.full_name AS patient_name, d.full_name AS doctor_name 
                         FROM appointments a
                         JOIN patients p ON a.patient_id = p.patient_id
                         JOIN doctors d ON a.doctor_id = d.doctor_id
                         WHERE a.status IN ('pending', 'approved')
                         ORDER BY a.appointment_date, a.appointment_time ASC
                         LIMIT 5");
    $recent_appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/styles.css" rel="stylesheet">
    <style>
        .dashboard-nav {
            background: #2c3e50;
            min-height: 100vh;
            padding: 20px;
        }

        .dashboard-nav a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            transition: 0.3s;
        }

        .dashboard-nav a:hover {
            background: #34495e;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar Navigation -->
            <div class="col-md-3 col-lg-2 dashboard-nav">
                <h3 class="text-white mb-4">YANET Admin</h3>
                <nav>
                    <a href="admin/dashboard.php" class="active">Dashboard</a>
                    <a href="admin/doctor-management.php">Manage Doctors</a>
                    <a href="admin/patient-management.php">Manage Patients</a>
                    <a href="admin/appointments.php">Appointments</a>
                    <a href="notifications.php">Notifications</a>
                    <a href="branches.php">Branch Management</a>
                    <?php if ($_SESSION['role'] === 'super_admin'): ?>
                        <a href="admin/user-management.php">User Management</a>
                    <?php endif; ?>
                    <a href="../logout.php" class="mt-4 text-warning">Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 p-4">
                <h2 class="mb-4">Admin Dashboard</h2>

                <!-- Display Messages -->


                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stat-card bg-primary text-white">
                            <h5>Total Patients</h5>
                            <h2><?= number_format($stats['total_patients']) ?></h2>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card bg-success text-white">
                            <h5>Total Doctors</h5>
                            <h2><?= number_format($stats['total_doctors']) ?></h2>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card bg-info text-white">
                            <h5>Upcoming Appointments</h5>
                            <h2><?= number_format($stats['upcoming_appointments']) ?></h2>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card bg-warning text-dark">
                            <h5>Branches</h5>
                            <h2><?= number_format($stats['total_branches']) ?></h2>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity Section -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Recent Patients</h5>
                            </div>
                            <div class="card-body">
                                <ul class="list-group">
                                    <?php foreach ($recent_patients as $patient): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <?= htmlspecialchars($patient['full_name']) ?>
                                            <span class="badge bg-secondary">
                                                <?= date('M d, Y', strtotime($patient['registration_date'])) ?>
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Upcoming Appointments</h5>
                            </div>
                            <div class="card-body">
                                <div class="list-group">
                                    <?php foreach ($recent_appointments as $appt): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?= htmlspecialchars($appt['patient_name']) ?></h6>
                                                <small><?= date('M d', strtotime($appt['appointment_date'])) ?></small>
                                            </div>
                                            <p class="mb-1">With Dr. <?= htmlspecialchars($appt['doctor_name']) ?></p>
                                            <small class="text-muted"><?= $appt['specialty'] ?> - <?= $appt['status'] ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>