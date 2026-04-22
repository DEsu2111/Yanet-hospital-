<?php

require 'db_connect.php'; // Database connection

// Restrict access to super_admin, admin, and doctor roles
$allowed_roles = ['super_admin', 'admin', 'doctor'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    header("Location: login.php");
    exit;
}

// Define application name
define('APP_NAME', 'YANET Hospital');

// Log session details for debugging
file_put_contents('debug.log', "File: " . __FILE__ . " - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Fetch hospital statistics
try {
    $stmt = $conn->prepare("SELECT COUNT(*) AS doctor_count FROM doctors");
    $stmt->execute();
    $doctor_count = $stmt->fetch(PDO::FETCH_ASSOC)['doctor_count'];

    $stmt = $conn->prepare("SELECT COUNT(*) AS user_count FROM users");
    $stmt->execute();
    $user_count = $stmt->fetch(PDO::FETCH_ASSOC)['user_count'];

    $stmt = $conn->prepare("SELECT COUNT(*) AS appointment_count FROM appointments WHERE status = 'pending'");
    $stmt->execute();
    $appointment_count = $stmt->fetch(PDO::FETCH_ASSOC)['appointment_count'];

    $stmt = $conn->prepare("SELECT COUNT(*) AS branch_count FROM branches");
    $stmt->execute();
    $branch_count = $stmt->fetch(PDO::FETCH_ASSOC)['branch_count'];
} catch (PDOException $e) {
    file_put_contents('debug.log', "Error fetching statistics: " . $e->getMessage() . "\n", FILE_APPEND);
    $doctor_count = $user_count = $appointment_count = $branch_count = 'N/A';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Base Styles with Smooth Transitions */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        body {
            font-family: 'Segoe UI', 'Roboto', sans-serif;
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }

        /* Sidebar with Glass Morphism Effect */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 280px;
            background: rgba(42, 72, 105, 0.9);
            backdrop-filter: blur(10px);
            color: white;
            padding-top: 20px;
            z-index: 1000;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
            transform: translateX(0);
            transition: transform 0.3s ease, width 0.3s ease;
            overflow-y: auto;
        }

        .sidebar .logo {
            text-align: center;
            padding: 20px 15px;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar .logo img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.5s ease;
        }

        .sidebar .logo img:hover {
            transform: rotate(15deg);
        }

        .sidebar .logo h4 {
            margin-top: 10px;
            font-weight: 500;
            font-size: 1.3rem;
            background: linear-gradient(to right, #fff, #e0f2fe);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .sidebar ul {
            list-style: none;
            padding: 0 15px;
        }

        .sidebar ul li {
            margin-bottom: 5px;
            position: relative;
        }

        .sidebar ul li a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 12px 15px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .sidebar ul li a i {
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            font-size: 1.1rem;
        }

        .sidebar ul li a:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .sidebar ul li a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: #3788df;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar ul li a:hover::before {
            opacity: 1;
        }

        /* Main Content Area */
        .content {
            margin-left: 280px;
            padding: 30px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Welcome Section with Animation */
        .welcome-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease;
            border-left: 4px solid #3788df;
        }

        .welcome-section h2 {
            color: #2a4869;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .welcome-section p {
            color: #6c757d;
        }

        /* Stats Cards with Hover Effects */
        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, #3788df, #2a4869);
            transition: height 0.3s ease;
        }

        .stat-card:hover::before {
            height: 100%;
            opacity: 0.1;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-card h4 {
            color: #3788df;
            margin-bottom: 15px;
            font-weight: 600;
            position: relative;
            z-index: 2;
        }

        .stat-card p {
            font-size: 2rem;
            font-weight: 700;
            color: #2a4869;
            margin: 0;
            position: relative;
            z-index: 2;
        }

        /* Management Cards with Interactive Elements */
        .management-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .management-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            text-align: center;
            transition: all 0.3s ease;
            border-top: 3px solid transparent;
        }

        .management-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .management-card h3 {
            color: #2a4869;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .management-card p {
            color: #6c757d;
            margin-bottom: 20px;
        }

        .management-card .btn {
            padding: 8px 20px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .management-card .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            z-index: -1;
            transform: scaleX(0);
            transform-origin: right;
            transition: transform 0.4s ease;
        }

        .management-card .btn:hover::before {
            transform: scaleX(1);
            transform-origin: left;
        }

        /* Color Variations for Management Cards */
        .management-card:nth-child(1) {
            border-top-color: #007bff;
        }

        .management-card:nth-child(1) .btn {
            background: #007bff;
            color: white;
        }

        .management-card:nth-child(2) {
            border-top-color: #17a2b8;
        }

        .management-card:nth-child(2) .btn {
            background: #17a2b8;
            color: white;
        }

        .management-card:nth-child(3) {
            border-top-color: #ffc107;
        }

        .management-card:nth-child(3) .btn {
            background: #ffc107;
            color: #212529;
        }

        .management-card:nth-child(4) {
            border-top-color: #28a745;
        }

        .management-card:nth-child(4) .btn {
            background: #28a745;
            color: white;
        }

        .management-card:nth-child(5) {
            border-top-color: #6c757d;
        }

        .management-card:nth-child(5) .btn {
            background: #6c757d;
            color: white;
        }

        .management-card:nth-child(6) {
            border-top-color: #343a40;
        }

        .management-card:nth-child(6) .btn {
            background: #343a40;
            color: white;
        }

        /* Footer Styling */
        footer {
            background: linear-gradient(135deg, #2a4869, #1a365d);
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
            position: relative;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path fill="rgba(255,255,255,0.05)" d="M0,0 L100,0 L100,100 L0,100 Z"></path></svg>');
            background-size: cover;
        }

        footer p {
            margin: 5px 0;
            position: relative;
            z-index: 1;
        }

        /* Toggle Button for Mobile */
        .toggle-btn {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1100;
            background: #3788df;
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .toggle-btn:hover {
            background: #2a4869;
            transform: scale(1.1);
        }

        .toggle-btn i {
            font-size: 1.2rem;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-280px);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .content {
                margin-left: 0;
            }

            .toggle-btn {
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .stat-card,
            .management-card {
                min-width: 100%;
            }
        }

        @media (max-width: 768px) {
            .content {
                padding: 20px;
            }

            .welcome-section,
            .stat-card,
            .management-card {
                padding: 20px;
            }
        }

        /* Accessibility Focus Styles */
        :focus {
            outline: 3px solid rgba(55, 136, 223, 0.5);
            outline-offset: 2px;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.05);
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(42, 72, 105, 0.5);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(42, 72, 105, 0.7);
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <button class="toggle-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
    <div class="sidebar" id="sidebar">
        <div class="logo">
            <img src="images/logo.jpg" height="80px" width="80px" alt="YANET Hospital Logo">
            <h4><?php echo htmlspecialchars(APP_NAME); ?></h4>
        </div>
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="super-addmin/doctor-management.php"><i class="fas fa-user-md"></i> Doctor Management</a></li>
            <li><a href="super-addmin/user-management.php"><i class="fas fa-users"></i> User Management</a></li>
            <li><a href="super-addmin/appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
            <li><a href="super-addmin/notifications.php"><i class="fas fa-bell"></i> Notifications</a></li>
            <li><a href="super-addmin/consultations.php"><i class="fas fa-stethoscope"></i> Consultations</a></li>
            <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
            <li><a href="super-addmin/settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="content">
        <div class="container">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <h2>Welcome, <?php echo htmlspecialchars($_SESSION['role']); ?>!</h2>
                <p>Manage all aspects of <?php echo htmlspecialchars(APP_NAME); ?>.</p>
            </div>

            <!-- Statistics Section -->
            <div class="stats-section">
                <div class="stat-card">
                    <h4>Doctors</h4>
                    <p class="fs-3"><?php echo htmlspecialchars($doctor_count); ?></p>
                </div>
                <div class="stat-card">
                    <h4>Users</h4>
                    <p class="fs-3"><?php echo htmlspecialchars($user_count); ?></p>
                </div>
                <div class="stat-card">
                    <h4>Pending Appointments</h4>
                    <p class="fs-3"><?php echo htmlspecialchars($appointment_count); ?></p>
                </div>
                <!-- <div class="stat-card">
                    <h4>Branches</h4>
                    <p class="fs-3"><?php echo htmlspecialchars($branch_count); ?></p>
                </div> -->
            </div>

            <!-- Management Section -->
            <div class="management-section">
                <div class="management-card">
                    <h3>Doctor Management</h3>
                    <p>Add, update, or remove doctor profiles.</p>
                    <a href="super-addmin/doctor-management.php" class="btn btn-primary">Manage Doctors</a>
                </div>
                <div class="management-card">
                    <h3>User Management</h3>
                    <p>View or edit user accounts across all roles.</p>
                    <a href="super-addmin/user-management.php" class="btn btn-info">Manage Users</a>
                </div>
                <div class="management-card">
                    <h3>Appointments Management</h3>
                    <p>Monitor and manage patient appointments.</p>
                    <a href="super-addmin/appointments.php" class="btn btn-warning">View Appointments</a>
                </div>
                <div class="management-card">
                    <h3>Notifications</h3>
                    <p>Send and manage system notifications.</p>
                    <a href="super-addmin/notifications.php" class="btn btn-success">Send Notifications</a>
                </div>
                <div class="management-card">
                    <h3>Home-to-Home Services</h3>
                    <p>Manage consultations and home visits.</p>
                    <a href="super-addmin/consultations.php" class="btn btn-secondary">Manage Consultations</a>
                </div>
                <div class="management-card">
                    <h3>System Settings</h3>
                    <p>Configure system-wide settings.</p>
                    <a href="super-addmin/settings.php" class="btn btn-dark">Manage Settings</a>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <p>© 2025 <?php echo htmlspecialchars(APP_NAME); ?>. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
    </script>
</body>

</html>