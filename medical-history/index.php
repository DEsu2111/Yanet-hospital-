<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
if (!file_exists('../db_connect.php')) {
    die("Error: db_connect.php not found in " . __DIR__);
}
require '../db_connect.php';
file_put_contents('../debug.log', "File: " . __FILE__ . " - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

define('APP_NAME', 'YANET Hospital');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['patient', 'doctor'])) {
    file_put_contents('../debug.log', "Redirecting to login.php due to invalid role\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

// Determine patient_id based on role
$patient_id = null;
try {
    if ($_SESSION['role'] == 'patient') {
        $stmt = $conn->prepare("SELECT patient_id FROM patients WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $_SESSION['user_id']]);
        $patient_id = $stmt->fetchColumn();
        if ($patient_id === false) {
            die("No patient ID associated with this user.");
        }
    } else { // Doctor role
        $patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
        if (!$patient_id) {
            header("Location: ../login/doctor_dashboard.php");
            exit;
        }
        // Verify doctor assignment
        $stmt = $conn->prepare("
            SELECT p.patient_id 
            FROM patients p
            JOIN doctors d ON p.assigned_doctor_id = d.doctor_id
            WHERE p.patient_id = :patient_id AND d.user_id = :doctor_user_id
        ");
        $stmt->execute(['patient_id' => $patient_id, 'doctor_user_id' => $_SESSION['user_id']]);
        if (!$stmt->fetchColumn()) {
            die("You are not assigned to this patient.");
        }
    }
} catch (PDOException $e) {
    die("Error retrieving patient info: " . $e->getMessage());
}

// Fetch patient details
try {
    $stmt = $conn->prepare("
        SELECT p.full_name, p.registration_date, d.full_name AS doctor_name, d.specialty, b.branch_name 
        FROM patients p 
        LEFT JOIN doctors d ON p.assigned_doctor_id = d.doctor_id 
        LEFT JOIN branches b ON p.branch_id = b.branch_id 
        WHERE p.patient_id = :patient_id 
        LIMIT 1
    ");
    $stmt->execute(['patient_id' => $patient_id]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$patient) {
        die("No patient data found for ID: $patient_id.");
    }
} catch (PDOException $e) {
    die("Error fetching patient data: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Medical History - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7fa;
            margin: 0;
            overflow-x: hidden;
        }

        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, #2a4869, #3788df);
            color: white;
            position: fixed;
            height: 100%;
            padding-top: 20px;
            transition: transform 0.3s ease;
            z-index: 1000;
        }

        .sidebar-hidden {
            transform: translateX(-250px);
        }

        .sidebar a {
            color: white;
            display: block;
            padding: 15px 20px;
            text-decoration: none;
            transition: background 0.2s;
        }

        .sidebar a:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #ffd700;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: margin-left 0.3s ease;
        }

        .main-content.full-width {
            margin-left: 0;
        }

        .navbar {
            background: #ffffff;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            padding: 10px 20px;
        }

        .clinical-header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .clinical-header h2 {
            color: #2a4869;
            margin-bottom: 15px;
        }

        .clinical-header button {
            background: #3788df;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .clinical-header button:hover {
            background: #2a4869;
        }

        .clinical-nav {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .nav-item {
            background: #3788df;
            padding: 10px 20px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .nav-item a {
            color: white;
            text-decoration: none;
            font-weight: 500;
        }

        .nav-item:hover {
            background: #2a4869;
        }

        footer {
            background: #234972;
            color: white;
            text-align: center;
            padding: 15px;
            margin-top: 20px;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-250px);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .navbar {
                position: sticky;
                top: 0;
                z-index: 999;
            }
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="text-center mb-4">
            <img src="../images/health_desu.jpg" height="80px" width="80px" class="rounded-circle">
            <h4 class="mt-2"><?php echo APP_NAME; ?></h4>
        </div>
        <a href="../index.php"><i class="fas fa-home me-2"></i>Home</a>
        <a href="../appointments.php"><i class="fas fa-calendar-check me-2"></i>Appointments</a>
        <a href="history.php?patient_id=<?php echo $patient_id; ?>"><i class="fas fa-notes-medical me-2"></i>Medical History</a>
        <a href="../doctor/laboratory.php?patient_id=<?php echo $patient_id; ?>"><i class="fas fa-vial me-2"></i>Lab Results</a>
        <a href="medicines.php?patient_id=<?php echo $patient_id; ?>"><i class="fas fa-pills me-2"></i>Medicines</a>
        <?php if ($_SESSION['role'] === 'doctor'): ?>
            <a href="../login/doctor_dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Back to Dashboard</a>
        <?php endif; ?>
        <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </div>

    <!-- Navbar -->
    <nav class="navbar">
        <button class="btn btn-light" id="toggleSidebar">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="mb-0"><?php echo APP_NAME; ?> - Medical History</h1>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container patient-detail-page">
            <div class="clinical-header">
                <h2><?php echo htmlspecialchars($patient['full_name']); ?></h2>
                <p><strong>Registered on:</strong> <span><?php echo $patient['registration_date']; ?></span></p>
                <p><strong>Doctor:</strong> <span><?php echo htmlspecialchars($patient['doctor_name'] ?? 'N/A'); ?></span> | <span><?php echo htmlspecialchars($patient['specialty'] ?? 'N/A'); ?></span></p>
                <p><strong>Branch:</strong> <span><?php echo htmlspecialchars($patient['branch_name'] ?? 'N/A'); ?></span></p>
                <?php if ($_SESSION['role'] === 'doctor'): ?>
                    <a href="../login/doctor_dashboard.php" class="btn btn-primary">← Back to Dashboard</a>
                <?php else: ?>
                    <button onclick="history.back()" class="btn btn-primary">← Back to List</button>
                <?php endif; ?>
            </div>

            <div class="clinical-nav">
                <div class="nav-item"><a href="../doctor/patient_profile.php?patient_id=<?php echo $patient_id; ?>&as_doctor=1">Patient Profile</a></div>
                <div class="nav-item"><a href="overview.php?patient_id=<?php echo $patient_id; ?>">Overview</a></div>
                <div class="nav-item"><a href="history.php?patient_id=<?php echo $patient_id; ?>">History</a></div>
                <div class="nav-item"><a href="laboratory.php?patient_id=<?php echo $patient_id; ?>">Laboratory</a></div>
                <div class="nav-item"><a href="medicines.php?patient_id=<?php echo $patient_id; ?>">Medicines</a></div>
            </div>
        </div>
    </div>

    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar Toggle
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const toggleSidebarBtn = document.getElementById('toggleSidebar');
        toggleSidebarBtn.addEventListener('click', () => {
            sidebar.classList.toggle('sidebar-hidden');
            mainContent.classList.toggle('full-width');
        });
    </script>
</body>

</html>