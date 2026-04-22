<?php
session_start();
require 'db_connect.php';

// Log session data
file_put_contents('debug.log', "Reception Assign Doctor - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'reception') {
    file_put_contents('debug.log', "Access Denied - User ID: " . ($_SESSION['user_id'] ?? 'Not Set') . ", Role: " . ($_SESSION['role'] ?? 'Not Set') . "\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

// Fetch receptionist's branch
try {
    $stmt = $conn->prepare("SELECT branch_id FROM receptionists WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $receptionist = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$receptionist) {
        file_put_contents('debug.log', "No receptionist found for user_id: " . $_SESSION['user_id'] . "\n", FILE_APPEND);
        header("Location: ../login.php");
        exit;
    }
    $branch_id = $receptionist['branch_id'];
} catch (PDOException $e) {
    file_put_contents('debug.log', "Receptionist Query Error: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Database error. Please try again later.");
}

// Assign doctor logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['patient_id'], $_POST['doctor_id'])) {
    try {
        // Verify doctor belongs to the same branch
        $stmt = $conn->prepare("SELECT doctor_id FROM doctors WHERE doctor_id = :doctor_id AND branch_id = :branch_id");
        $stmt->execute(['doctor_id' => $_POST['doctor_id'], 'branch_id' => $branch_id]);
        if (!$stmt->fetch()) {
            $error = "Selected doctor is not in your branch.";
            file_put_contents('debug.log', "Assignment Error: Doctor ID {$_POST['doctor_id']} not in branch $branch_id\n", FILE_APPEND);
        } else {
            $stmt = $conn->prepare("UPDATE patients SET assigned_doctor_id = :doctor_id WHERE patient_id = :patient_id AND branch_id = :branch_id");
            $stmt->execute([
                'doctor_id' => $_POST['doctor_id'] ?: null,
                'patient_id' => $_POST['patient_id'],
                'branch_id' => $branch_id
            ]);
            // Add notification
            $stmt = $conn->prepare("
                INSERT INTO notifications (sender_id, receiver_id, message, type, patient_id)
                SELECT :sender_id, d.user_id, :message, 'assignment', :patient_id
                FROM doctors d WHERE d.doctor_id = :doctor_id AND d.branch_id = :branch_id
            ");
            $stmt->execute([
                'sender_id' => $_SESSION['user_id'],
                'message' => "Patient assigned to you.",
                'patient_id' => $_POST['patient_id'],
                'doctor_id' => $_POST['doctor_id'],
                'branch_id' => $branch_id
            ]);
            $success = "Doctor assigned successfully!";
        }
    } catch (PDOException $e) {
        $error = "Error assigning doctor: " . $e->getMessage();
        file_put_contents('debug.log', "Assignment Error: " . $e->getMessage() . "\n", FILE_APPEND);
    }
}

// Pagination settings
$patients_per_page = 10; // Number of patients per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page); // Ensure page is at least 1
$offset = ($page - 1) * $patients_per_page;

// Fetch total number of patients for pagination
try {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM patients WHERE branch_id = :branch_id");
    $stmt->execute(['branch_id' => $branch_id]);
    $total_patients = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_patients / $patients_per_page);
} catch (PDOException $e) {
    file_put_contents('debug.log', "Patient Count Query Error: " . $e->getMessage() . "\n", FILE_APPEND);
    $total_patients = 0;
    $total_pages = 1;
    $error = "Failed to load patient count. Please try again.";
}

// Fetch patients in the same branch with pagination
try {
    $stmt = $conn->prepare("
        SELECT p.*, d.full_name AS doctor_name 
        FROM patients p 
        LEFT JOIN doctors d ON p.assigned_doctor_id = d.doctor_id
        WHERE p.branch_id = :branch_id
        ORDER BY p.full_name
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':branch_id', $branch_id, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $patients_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('debug.log', "Patient Query Error: " . $e->getMessage() . "\n", FILE_APPEND);
    $patients = [];
    $error = "Failed to load patients. Please try again.";
}

// Fetch doctors in the same branch
try {
    $stmt = $conn->prepare("SELECT doctor_id, full_name FROM doctors WHERE branch_id = :branch_id ORDER BY full_name");
    $stmt->execute(['branch_id' => $branch_id]);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('debug.log', "Doctor Query Error: " . $e->getMessage() . "\n", FILE_APPEND);
    $doctors = [];
    $error = "Failed to load doctors. Please try again.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Doctor to Patients - YANET Hospital</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* Base Styles with Smooth Scroll */
        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', sans-serif;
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
            top: 0;
            left: 0;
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

        .sidebar .text-center {
            padding: 0 20px;
        }

        .sidebar img {
            border: 3px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease;
        }

        .sidebar img:hover {
            transform: scale(1.1);
        }

        .sidebar a {
            color: white;
            display: flex;
            align-items: center;
            padding: 15px 25px;
            margin: 5px 15px;
            text-decoration: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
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
            width: calc(100% - 280px);
        }

        .main-content.full-width {
            margin-left: 0;
            width: 100%;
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
            margin-left: 280px;
            width: calc(100% - 280px);
            transition: all 0.3s;
        }

        .navbar.full-width {
            margin-left: 0;
            width: 100%;
        }

        .navbar:hover {
            background: rgba(255, 255, 255, 0.95);
        }

        .navbar h1 {
            font-size: 24px;
            font-weight: 600;
            color: #2a4869;
            margin: 0;
            flex-grow: 1;
        }

        .navbar .btn-light {
            border: none;
            background: rgba(240, 242, 245, 0.9);
            color: #2a4869;
            font-size: 18px;
            padding: 8px 12px;
            border-radius: 8px;
            transition: background 0.3s ease;
        }

        .navbar .btn-light:hover {
            background: rgba(224, 228, 232, 0.9);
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

        .card-body {
            padding: 25px;
        }

        .card h2 {
            font-size: 22px;
            font-weight: 600;
            color: #2a4869;
            margin-bottom: 20px;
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
            border-radius: 8px;
            padding: 8px 16px;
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

        /* Form Select Styling */
        .form-select {
            border-radius: 8px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            padding: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .form-select:focus {
            border-color: #3788df;
            box-shadow: 0 0 0 3px rgba(55, 136, 223, 0.2);
            outline: none;
        }

        /* Alerts with Animation */
        .alert {
            border-radius: 8px;
            padding: 15px;
            font-size: 14px;
            margin-bottom: 20px;
            animation: fadeIn 0.6s cubic-bezier(0.39, 0.575, 0.565, 1) both;
        }

        .alert-success {
            background: rgba(230, 244, 234, 0.9);
            color: #2e7d32;
            border: 1px solid rgba(200, 230, 201, 0.5);
        }

        .alert-danger {
            background: rgba(255, 235, 238, 0.9);
            color: #d32f2f;
            border: 1px solid rgba(255, 205, 210, 0.5);
        }

        .text-danger {
            font-weight: 500;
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
            margin-left: 280px;
            width: calc(100% - 280px);
            transition: margin-left 0.3s ease, width 0.3s ease;
        }

        footer.full-width {
            margin-left: 0;
            width: 100%;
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

        /* Pagination Styling */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }

        .pagination .btn {
            margin: 0 5px;
            padding: 8px 16px;
            font-size: 14px;
            border-radius: 8px;
        }

        .pagination .btn-primary {
            background: linear-gradient(135deg, #3788df 0%, #2a4869 100%);
        }

        .pagination .btn-primary:hover {
            background: linear-gradient(135deg, #2a4869 0%, #3788df 100%);
        }

        .pagination .btn-primary:disabled {
            background: #d1d5db;
            cursor: not-allowed;
            box-shadow: none;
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
                z-index: 1001;
            }

            .main-content {
                margin-left: 0;
                width: 100%;
            }

            .navbar {
                margin-left: 0;
                width: 100%;
                padding: 10px 20px;
            }

            .navbar h1 {
                font-size: 20px;
            }

            .card-body {
                padding: 20px;
            }

            .table {
                font-size: 13px;
            }

            .table th,
            .table td {
                padding: 10px;
            }

            .btn-primary,
            .form-select {
                font-size: 13px;
                padding: 6px 12px;
            }

            footer {
                margin-left: 0;
                width: 100%;
            }
        }

        @media (max-width: 576px) {
            .table-responsive {
                border: none;
            }

            .table th,
            .table td {
                font-size: 12px;
                padding: 8px;
            }

            .navbar h1 {
                font-size: 18px;
            }

            .pagination .btn {
                padding: 6px 12px;
                font-size: 12px;
            }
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
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="text-center mb-4">
            <img src="images/logo.jpg" height="80px" width="80px" class="rounded-circle" alt="Health Desu Logo">
            <h4 class="mt-2">Health Desu</h4>
        </div>
        <a href="index.php"><i class="fas fa-home me-2"></i>Home</a>
        <a href="reception_appointments.php"><i class="fas fa-calendar-check me-2"></i>Appointments</a>
        <a href="notifications.php"><i class="fas fa-bell me-2"></i>Notifications</a>
        <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </div>

    <!-- Navbar -->
    <nav class="navbar">
        <button class="btn btn-light" id="toggleSidebar">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="mb-0">Assign Doctor to Patients - YANET Hospital</h1>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container">
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php elseif (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <div class="card">
                <div class="card-body">
                    <h2>Assign Doctors to Patients</h2>
                    <?php if (empty($doctors)): ?>
                        <p class="text-danger">No doctors available in your branch.</p>
                    <?php elseif (empty($patients)): ?>
                        <p class="text-danger">No patients available in your branch.</p>
                    <?php else: ?>
                        <table class="table table-bordered mt-4">
                            <thead>
                                <tr>
                                    <th>Patient Name</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Assigned Doctor</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($patients as $patient): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($patient['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['email']); ?></td>
                                        <td><?php echo $patient['doctor_name'] ? htmlspecialchars($patient['doctor_name']) : '<span class="text-danger">Not Assigned</span>'; ?></td>
                                        <td>
                                            <form method="POST" class="d-flex">
                                                <input type="hidden" name="patient_id" value="<?php echo $patient['patient_id']; ?>">
                                                <select name="doctor_id" class="form-select me-2" required>
                                                    <option value="">Select Doctor</option>
                                                    <?php foreach ($doctors as $doctor): ?>
                                                        <option value="<?php echo $doctor['doctor_id']; ?>" <?php echo $patient['assigned_doctor_id'] == $doctor['doctor_id'] ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($doctor['full_name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-primary">Assign</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <!-- Pagination Controls -->
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>" class="btn btn-primary">Previous</a>
                            <?php else: ?>
                                <button class="btn btn-primary" disabled>Previous</button>
                            <?php endif; ?>
                            <span class="mx-3">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>" class="btn btn-primary">Next</a>
                            <?php else: ?>
                                <button class="btn btn-primary" disabled>Next</button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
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
        // Sidebar Toggle
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const navbar = document.querySelector('.navbar');
        const footer = document.querySelector('footer');
        const toggleSidebarBtn = document.getElementById('toggleSidebar');
        toggleSidebarBtn.addEventListener('click', () => {
            sidebar.classList.toggle('sidebar-hidden');
            mainContent.classList.toggle('full-width');
            navbar.classList.toggle('full-width');
            footer.classList.toggle('full-width');
        });

        // Ripple Effect for Buttons
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('click', function(e) {
                const x = e.clientX - e.target.getBoundingClientRect().left;
                const y = e.clientY - e.target.getBoundingClientRect().top;
                const ripple = document.createElement('span');
                ripple.classList.add('btn-ripple');
                ripple.style.left = `${x}px`;
                ripple.style.top = `${y}px`;
                this.appendChild(ripple);
                setTimeout(() => ripple.remove(), 600);
            });
        });
    </script>
</body>

</html>