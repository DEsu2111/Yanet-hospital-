<?php

require 'db_connect.php';

file_put_contents('debug.log', "Reception Dashboard - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'reception') {
    file_put_contents('debug.log', "Access Denied - User ID: " . ($_SESSION['user_id'] ?? 'Not Set') . ", Role: " . ($_SESSION['role'] ?? 'Not Set') . "\n", FILE_APPEND);
    header("Location: login.php");
    exit;
}

// Fetch receptionist's branch
try {
    $stmt = $conn->prepare("SELECT branch_id FROM receptionists WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $receptionist = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$receptionist) {
        file_put_contents('debug.log', "No receptionist found for user_id: " . $_SESSION['user_id'] . "\n", FILE_APPEND);
        header("Location: login.php");
        exit;
    }
    $branch_id = $receptionist['branch_id'];
} catch (PDOException $e) {
    file_put_contents('debug.log', "Receptionist Query Error: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Database error. Please try again later.");
}

// Fetch appointment counts
try {
    $stmt = $conn->prepare("
        SELECT 
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_count,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count
        FROM appointments
        WHERE branch_id = :branch_id
    ");
    $stmt->execute(['branch_id' => $branch_id]);
    $counts = $stmt->fetch(PDO::FETCH_ASSOC);
    $pending_count = $counts['pending_count'] ?? 0;
    $confirmed_count = $counts['confirmed_count'] ?? 0;
    $cancelled_count = $counts['cancelled_count'] ?? 0;
} catch (PDOException $e) {
    file_put_contents('debug.log', "Appointment Counts Error: " . $e->getMessage() . "\n", FILE_APPEND);
    $pending_count = $confirmed_count = $cancelled_count = 0;
}

// Fetch doctor assignments
try {
    $stmt = $conn->prepare("
        SELECT a.appointment_id, a.specialty, a.appointment_date, a.appointment_time, 
               p.full_name AS patient_name, d.full_name AS doctor_name
        FROM appointments a
        LEFT JOIN doctor_assignments da ON a.appointment_id = da.appointment_id
        LEFT JOIN doctors d ON da.doctor_id = d.doctor_id
        JOIN patients p ON a.patient_id = p.patient_id
        WHERE a.branch_id = :branch_id AND a.appointment_date >= CURDATE()
        ORDER BY a.appointment_date, a.appointment_time
        LIMIT 5
    ");
    $stmt->execute(['branch_id' => $branch_id]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('debug.log', "Doctor Assignments Error: " . $e->getMessage() . "\n", FILE_APPEND);
    $assignments = [];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reception Dashboard - YANET Hospital</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* Base Styles with Smooth Scroll */
        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f8fafc;
            margin: 0;
            overflow-x: hidden;
            color: #333;
        }

        /* Animated Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #2a4869 0%, #3788df 100%);
            color: white;
            position: fixed;
            height: 100%;
            padding-top: 20px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 1000;
            box-shadow: 4px 0 15px rgba(0, 0, 0, 0.1);
            transform-origin: left center;
        }

        .sidebar-hidden {
            transform: translateX(-280px) scaleX(0.9);
            opacity: 0.8;
        }

        .sidebar a {
            color: white;
            display: flex;
            align-items: center;
            padding: 15px 25px;
            margin: 5px 15px;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .sidebar a::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: all 0.5s ease;
        }

        .sidebar a:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateX(10px);
            box-shadow: 3px 3px 10px rgba(0, 0, 0, 0.2);
        }

        .sidebar a:hover::before {
            left: 100%;
        }

        .sidebar a i {
            margin-right: 12px;
            font-size: 1.1rem;
            transition: all 0.3s;
        }

        .sidebar a:hover i {
            color: #ffd700;
            transform: scale(1.2);
        }

        /* Main Content Area with Parallax Effect */
        .main-content {
            margin-left: 280px;
            padding: 25px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
            background-image: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiPjxkZWZzPjxwYXR0ZXJuIGlkPSJwYXR0ZXJuIiB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGF0ZSg0NSkiPjxyZWN0IHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgZmlsbD0icmdiYSgyNDAsMjQwLDI0MCwwLjA1KSIvPjwvcGF0dGVybj48L2RlZnM+PHJlY3QgZmlsbD0idXJsKCNwYXR0ZXJuKSIgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIvPjwvc3ZnPg==');
            background-attachment: fixed;
        }

        .main-content.full-width {
            margin-left: 0;
        }

        /* Navigation Bar with Glass Morphism */
        .navbar {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
            padding: 12px 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            position: sticky;
            top: 0;
            z-index: 999;
            transition: all 0.3s;
        }

        .navbar:hover {
            background: rgba(255, 255, 255, 0.95);
        }

        /* Card Components with 3D Effect */
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 6px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(5px);
            overflow: hidden;
            position: relative;
        }

        .card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(55, 136, 223, 0.1) 0%, rgba(42, 72, 105, 0.05) 100%);
            z-index: -1;
        }

        .card:hover {
            transform: translateY(-8px) scale(1.01);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }

        .card-header {
            background: transparent;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            padding: 20px;
            font-weight: 600;
            color: #2a4869;
        }

        /* Table with Hover Effects */
        .table {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s;
            overflow: hidden;
        }

        .table thead {
            background: linear-gradient(90deg, #2a4869, #3788df);
            color: white;
        }

        .table th {
            border: none;
            padding: 15px;
            font-weight: 500;
        }

        .table td {
            padding: 12px 15px;
            vertical-align: middle;
            border-top: 1px solid rgba(0, 0, 0, 0.03);
            transition: all 0.2s;
        }

        .table tr:hover td {
            background: rgba(55, 136, 223, 0.05);
            transform: scale(1.01);
        }

        /* Enhanced Buttons with Ripple Effect */
        .btn {
            position: relative;
            overflow: hidden;
            transition: all 0.3s;
            font-weight: 500;
            letter-spacing: 0.5px;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3788df 0%, #2a4869 100%);
            box-shadow: 0 4px 15px rgba(42, 72, 105, 0.3);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2a4869 0%, #3788df 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(42, 72, 105, 0.4);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.7);
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
        }

        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* Stat Cards with Pulse Animation */
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            transition: all 0.4s;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, #3788df, #2a4869);
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
        }

        .stat-card h3 {
            margin: 0 0 10px;
            color: #2a4869;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .stat-card p {
            font-size: 2rem;
            font-weight: 700;
            color: #3788df;
            margin: 0;
            position: relative;
        }

        .stat-card p::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 50px;
            height: 3px;
            background: #3788df;
            border-radius: 3px;
        }

        .stat-card:hover p {
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }

            100% {
                transform: scale(1);
            }
        }

        /* Footer with Wave Animation */
        footer {
            background: linear-gradient(135deg, #2a4869 0%, #3788df 100%);
            color: white;
            text-align: center;
            padding: 25px 15px;
            margin-top: 40px;
            position: relative;
            overflow: hidden;
        }

        footer::before {
            content: '';
            position: absolute;
            top: -50px;
            left: 0;
            width: 100%;
            height: 50px;
            background: url('data:image/svg+xml;utf8,<svg viewBox="0 0 1200 120" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none"><path d="M0,0V46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5C438.64,32.43,512.34,53.67,583,72.05c69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1113-14.29,1200,52.47V0Z" fill="%23f8fafc" opacity=".25"/><path d="M0,0V15.81C13,36.92,27.64,56.86,47.69,72.05,99.41,111.27,165,111,224.58,91.58c31.15-10.15,60.09-26.07,89.67-39.8,40.92-19,84.73-46,130.83-49.67,36.26-2.85,70.9,9.42,98.6,31.56,31.77,25.39,62.32,62,103.63,73,40.44,10.79,81.35-6.69,119.13-24.28s75.16-39,116.92-43.05c59.73-5.85,113.28,22.88,168.9,38.84,30.2,8.66,59,6.17,87.09-7.5,22.43-10.89,48-26.93,60.65-49.24V0Z" fill="%23f8fafc" opacity=".5"/><path d="M0,0V5.63C149.93,59,314.09,71.32,475.83,42.57c43-7.64,84.23-20.12,127.61-26.46,59-8.63,112.48,12.24,165.56,35.4C827.93,77.22,886,95.24,951.2,90c86.53-7,172.46-45.71,248.8-84.81V0Z" fill="%23f8fafc"/></svg>');
            background-size: cover;
        }

        footer p {
            margin: 5px 0;
            position: relative;
            z-index: 1;
        }

        /* Loading Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card,
        .stat-card,
        .table {
            animation: fadeIn 0.6s cubic-bezier(0.39, 0.575, 0.565, 1) both;
        }

        /* Responsive Design with Smooth Transitions */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-280px);
                opacity: 0.9;
            }

            .sidebar.active {
                transform: translateX(0);
                opacity: 1;
            }

            .main-content {
                margin-left: 0;
            }

            .stat-card {
                margin-bottom: 20px;
                animation-delay: 0.2s;
            }

            .navbar h1 {
                font-size: 1.5rem;
            }
        }

        /* Tooltip Effects */
        [data-tooltip] {
            position: relative;
            cursor: pointer;
        }

        [data-tooltip]::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: #2a4869;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.8rem;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
        }

        [data-tooltip]:hover::after {
            opacity: 1;
            visibility: visible;
            bottom: calc(100% + 5px);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.05);
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(#3788df, #2a4869);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #2a4869;
        }
    </style>
</head>

<body>
    <div class="sidebar" id="sidebar">
        <div class="text-center mb-4">
            <img src="images/logo.jpg" height="80px" width="80px" class="rounded-circle" alt="Health Desu Logo">
            <h4 class="mt-2">Health Desu</h4>
        </div>
        <a href="reception_dashboard.php"><i class="fas fa-home me-2"></i>Home</a>
        <a href="services.php"><i class="fas fa-briefcase-medical me-2"></i>Services</a>
        <a href="reception_appointments.php"><i class="fas fa-calendar-check me-2"></i>Appointments</a>
        <a href="reception_assign_doctor.php"><i class="fas fa-user-md me-2"></i>Assign Doctors</a>
        <a href="notifications.php"><i class="fas fa-bell me-2"></i>Notifications</a>
        <a href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </div>
    <nav class="navbar">
        <button class="btn btn-light" id="toggleSidebar">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="mb-0"> Reception Dashboard - YANET Hospital</h1>
    </nav>
    <div class="main-content" id="mainContent">
        <div class="container">
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <h3>Pending Appointments</h3>
                        <p><?php echo htmlspecialchars($pending_count); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <h3>Confirmed Appointments</h3>
                        <p><?php echo htmlspecialchars($confirmed_count); ?></p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <h3>Cancelled Appointments</h3>
                        <p><?php echo htmlspecialchars($cancelled_count); ?></p>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <h2>Doctor Assignments</h2>
                    <?php if (empty($assignments)): ?>
                        <p class="text-danger">No upcoming assignments in your branch.</p>
                    <?php else: ?>
                        <table class="table table-bordered mt-4">
                            <thead class="table-primary">
                                <tr>
                                    <th>Patient Name</th>
                                    <th>Specialty</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Assigned Doctor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assignments as $assignment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($assignment['patient_name']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['specialty']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['appointment_date']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['appointment_time']); ?></td>
                                        <td><?php echo htmlspecialchars($assignment['doctor_name'] ?: 'Not Assigned'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                    <a href="reception_assign_doctor.php" class="btn btn-primary mt-3">Assign More Doctors</a>
                </div>
            </div>
        </div>
    </div>
    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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