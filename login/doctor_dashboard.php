<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log session data
file_put_contents('../debug.log', "Doctor Dashboard - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Connect to DB
require __DIR__ . '/../db_connect.php';

// Check if doctor is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    file_put_contents('../debug.log', "Access Denied - User ID: " . ($_SESSION['user_id'] ?? 'Not Set') . ", Role: " . ($_SESSION['role'] ?? 'Not Set') . "\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

// Store original role and user_id for later use when viewing as patient
$_SESSION['original_role'] = $_SESSION['role'];
$_SESSION['original_user_id'] = $_SESSION['user_id'];

$user_id = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);
if (!$user_id) {
    file_put_contents('../debug.log', "Invalid user_id\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

// Fetch doctor's details
try {
    $stmt = $conn->prepare("SELECT doctor_id, full_name FROM doctors WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $user_id]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$doctor) {
        file_put_contents('../debug.log', "No doctor found for user_id: $user_id\n", FILE_APPEND);
        header("Location: ../login.php");
        exit;
    }
    $doctor_id = $doctor['doctor_id'];
    $doctor_name = $doctor['full_name'] ?: 'Doctor';
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Doctor Query Error: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Database error. Please try again later.");
}

// Handle status update via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $patient_id = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT);
    $current_status = filter_input(INPUT_POST, 'current_status', FILTER_SANITIZE_SPECIAL_CHARS);

    if (!$patient_id || !in_array($current_status, ['Pending', 'Viewed', 'Diagnosed'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }

    $new_status = $current_status === 'Pending' ? 'Viewed' : ($current_status === 'Viewed' ? 'Diagnosed' : 'Diagnosed');

    try {
        $stmt = $conn->prepare("
            UPDATE medical_history 
            SET status = :status, updated_by = :user_id, updated_at = NOW()
            WHERE patient_id = :patient_id AND status = :current_status
        ");
        $stmt->execute([
            'status' => $new_status,
            'user_id' => $user_id,
            'patient_id' => $patient_id,
            'current_status' => $current_status
        ]);
        if ($stmt->rowCount() === 0 && $current_status === 'Pending') {
            // Insert new medical_history record if none exists
            $stmt = $conn->prepare("
                INSERT INTO medical_history (patient_id, doctor_id, status, updated_by, created_at)
                VALUES (:patient_id, :doctor_id, :status, :user_id, NOW())
            ");
            $stmt->execute([
                'patient_id' => $patient_id,
                'doctor_id' => $doctor_id,
                'status' => $new_status,
                'user_id' => $user_id
            ]);
        }
        echo json_encode(['success' => true, 'new_status' => $new_status]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Handle filter and search
$allowed_filters = ['all', 'today', 'yesterday', 'this_week', 'this_month'];
$filter = isset($_POST['filter']) ? trim($_POST['filter']) : ($_SESSION['filter'] ?? 'all');
$filter = in_array($filter, $allowed_filters) ? $filter : 'all';
$search_phone = isset($_POST['search_phone']) ? trim(preg_replace('/[^0-9+\s]/', '', $_POST['search_phone'])) : '';
$_SESSION['filter'] = $filter; // Cache filter

$where_clause = "p.assigned_doctor_id = :doctor_id";
$params = ['doctor_id' => $doctor_id];

if ($search_phone) {
    $where_clause .= " AND p.phone LIKE :phone";
    $params['phone'] = "%$search_phone%";
}

$time_clause = "";
if ($filter === 'today') {
    $time_clause = " AND DATE(p.registration_date) = CURDATE()";
} elseif ($filter === 'yesterday') {
    $time_clause = " AND DATE(p.registration_date) = CURDATE() - INTERVAL 1 DAY";
} elseif ($filter === 'this_week') {
    $time_clause = " AND p.registration_date >= CURDATE() - INTERVAL 7 DAY";
} elseif ($filter === 'this_month') {
    $time_clause = " AND p.registration_date >= CURDATE() - INTERVAL 1 MONTH";
}

// Fetch assigned patients
try {
    $stmt = $conn->prepare("
        SELECT p.patient_id, p.full_name, p.gender, p.phone, p.registration_date, p.user_id,
               COALESCE(mh.status, 'Pending') AS diagnosis_status
        FROM patients p
        LEFT JOIN medical_history mh ON p.patient_id = mh.patient_id 
            AND mh.created_at = (SELECT MAX(created_at) FROM medical_history WHERE patient_id = p.patient_id)
        WHERE $where_clause $time_clause
        ORDER BY 
            CASE 
                WHEN COALESCE(mh.status, 'Pending') = 'Pending' THEN 0 
                WHEN DATE(p.registration_date) = CURDATE() THEN 1 
                ELSE 2 
            END,
            p.registration_date DESC
    ");
    $stmt->execute($params);
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Patient Query Error: " . $e->getMessage() . "\n", FILE_APPEND);
    $patients = [];
    $error = "Failed to load patients. Please try again.";
}

// Log query results
file_put_contents('../debug.log', "Doctor ID: $doctor_id, Filter: $filter, Search Phone: $search_phone, Patients: " . print_r($patients, true) . "\n", FILE_APPEND);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - YANET Hospital</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --primary-color: #2a4869;
            --secondary-color: #3788df;
            --accent-color: #ffd700;
            --light-bg: #f0f2f5;
            --white: #ffffff;
            --text-dark: #333333;
            --text-light: #f8f9fa;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
            --border-radius: 12px;
            --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background-color: var(--light-bg);
            color: var(--text-dark);
            margin: 0;
            line-height: 1.6;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: linear-gradient(180deg, var(--primary-color), var(--secondary-color));
            color: var(--text-light);
            padding: 1.5rem 0;
            z-index: 1000;
            transition: var(--transition);
            overflow-y: auto;
        }

        .sidebar-hidden {
            transform: translateX(-100%);
        }

        .sidebar-header {
            text-align: center;
            padding: 0 1rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--accent-color);
            margin-bottom: 1rem;
        }

        .sidebar-nav {
            list-style: none;
            padding: 0;
            margin: 1.5rem 0;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: var(--text-light);
            text-decoration: none;
            transition: var(--transition);
        }

        .sidebar-link:hover,
        .sidebar-link:focus {
            background-color: rgba(255, 255, 255, 0.15);
            color: var(--accent-color);
        }

        .sidebar-icon {
            margin-right: 0.75rem;
            width: 1.25rem;
            text-align: center;
        }

        /* Main Content Area */
        .main-content {
            margin-left: 250px;
            padding: 1.5rem;
            transition: var(--transition);
            min-height: 100vh;
        }

        .main-content.full-width {
            margin-left: 0;
        }

        /* Navbar Styles */
        .navbar {
            background-color: var(--white);
            padding: 1rem 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary-color);
            margin: 0;
        }

        .toggle-btn {
            background: none;
            border: none;
            color: var(--primary-color);
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: var(--transition);
        }

        .toggle-btn:hover {
            background-color: rgba(0, 0, 0, 0.05);
        }

        /* Card Styles */
        .card {
            background-color: var(--white);
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 1.5rem;
            transition: var(--transition);
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .card-header {
            background-color: var(--primary-color);
            color: var(--text-light);
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            background-color: var(--white);
            border-radius: var(--border-radius);
            overflow: hidden;
        }

        .table th {
            background-color: var(--primary-color);
            color: var(--text-light);
            padding: 1rem;
            text-align: left;
            font-weight: 500;
        }

        .table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .table tr:hover {
            background-color: rgba(55, 136, 223, 0.05);
        }

        /* Status Badges */
        .status {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }

        .status-pending {
            color: var(--warning-color);
            background-color: rgba(255, 193, 7, 0.1);
        }

        .status-viewed {
            color: var(--info-color);
            background-color: rgba(23, 162, 184, 0.1);
        }

        .status-diagnosed {
            color: var(--success-color);
            background-color: rgba(40, 167, 69, 0.1);
        }

        .status-pending:hover,
        .status-viewed:hover {
            transform: scale(1.05);
        }

        /* Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            font-weight: 500;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary {
            background-color: var(--secondary-color);
            color: var(--white);
        }

        .btn-primary:hover {
            background-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        /* Form Styles */
        .form-control,
        .form-select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            transition: var(--transition);
            background-color: var(--white);
        }

        .form-control:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(55, 136, 223, 0.2);
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        /* Utility Classes */
        .text-center {
            text-align: center;
        }

        .mb-0 {
            margin-bottom: 0;
        }

        .mb-4 {
            margin-bottom: 1.5rem;
        }

        /* Spinner */
        .spinner {
            display: none;
            vertical-align: middle;
            margin-left: 0.5rem;
        }

        /* Footer */
        .footer {
            background-color: var(--primary-color);
            color: var(--text-light);
            text-align: center;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.sidebar-mobile-visible {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .navbar-brand {
                font-size: 1.25rem;
            }
        }

        @media (max-width: 768px) {
            .card-body {
                padding: 1rem;
            }

            .table th,
            .table td {
                padding: 0.5rem;
            }

            .btn {
                padding: 0.5rem 0.75rem;
            }
        }

        @media (max-width: 576px) {
            .main-content {
                padding: 1rem;
            }

            .sidebar {
                width: 220px;
            }

            .sidebar-link {
                padding: 0.5rem 1rem;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in {
            animation: fadeIn 0.3s ease-out forwards;
        }

        /* Print Styles */
        @media print {

            .sidebar,
            .navbar,
            .no-print {
                display: none;
            }

            .main-content {
                margin-left: 0;
                padding: 0;
            }

            body {
                background-color: var(--white);
            }

            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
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
        <a href="../notifications.php"><i class="fas fa-bell me-2"></i>Notifications</a>
        <a href="doctor_activity.php"><i class="fas fa-tasks me-2"></i>Doctor Activity</a>
        <a href="../consultations.php"><i class="fas fa-stethoscope me-2"></i>Consultations</a>
        <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </div>

    <!-- Navbar -->
    <nav class="navbar">
        <button class="btn btn-light" id="toggleSidebar">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="mb-0">Doctor Dashboard - YANET Hospital</h1>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger animate__animated animate__fadeIn"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <h2>Welcome, Dr. <?php echo htmlspecialchars($doctor_name); ?>!</h2>
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <div class="col-md-4">
                            <label for="filter" class="form-label">Filter By Assignment</label>
                            <select name="filter" id="filter" class="form-select">
                                <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Patients</option>
                                <option value="today" <?php echo $filter === 'today' ? 'selected' : ''; ?>>Today</option>
                                <option value="yesterday" <?php echo $filter === 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                                <option value="this_week" <?php echo $filter === 'this_week' ? 'selected' : ''; ?>>This Week</option>
                                <option value="this_month" <?php echo $filter === 'this_month' ? 'selected' : ''; ?>>This Month</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="search_phone" class="form-label">Search by Phone</label>
                            <input type="text" name="search_phone" id="search_phone" class="form-control" value="<?php echo htmlspecialchars($search_phone); ?>" placeholder="e.g., +251912345678">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">Apply Filter</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <h3>Assigned Patients</h3>
                    <table class="table table-bordered" id="patientsTable">
                        <thead class="table-primary">
                            <tr>
                                <th>Full Name</th>
                                <th>Gender</th>
                                <th>Phone</th>
                                <th>Assigned On</th>
                                <th>Status</th>
                                <th>View</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($patients)): ?>
                                <?php foreach ($patients as $patient): ?>
                                    <tr data-phone="<?php echo htmlspecialchars($patient['phone']); ?>">
                                        <td><?php echo htmlspecialchars($patient['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['gender']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['phone']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['registration_date']); ?></td>
                                        <td>
                                            <span class="status status-<?php echo strtolower($patient['diagnosis_status']); ?>"
                                                data-patient-id="<?php echo $patient['patient_id']; ?>"
                                                data-current-status="<?php echo $patient['diagnosis_status']; ?>">
                                                <?php echo htmlspecialchars($patient['diagnosis_status']); ?>
                                            </span>
                                            <span class="spinner spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                        </td>
                                        <td>
                                            <a class="btn btn-sm btn-primary"
                                                href="/HMS-desu-y/medical-history/overview.php?patient_id=<?php echo htmlspecialchars($patient['patient_id']); ?>&as_patient=1&patient_user_id=<?php echo htmlspecialchars($patient['user_id']); ?>"
                                                data-bs-toggle="tooltip" title="View as Patient">
                                                Details
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">No patients found. Try adjusting the filter or search.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
        const toggleSidebarBtn = document.getElementById('toggleSidebar');
        toggleSidebarBtn.addEventListener('click', () => {
            sidebar.classList.toggle('sidebar-hidden');
            mainContent.classList.toggle('full-width');
        });

        // Status Update via AJAX
        document.querySelectorAll('.status').forEach(statusElement => {
            statusElement.addEventListener('click', () => {
                const patientId = statusElement.dataset.patientId;
                const currentStatus = statusElement.dataset.currentStatus;
                const spinner = statusElement.nextElementSibling;

                if (currentStatus === 'Diagnosed') return;

                spinner.style.display = 'inline-block';
                statusElement.style.opacity = '0.5';

                fetch(window.location.href, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `action=update_status&patient_id=${patientId}¤t_status=${currentStatus}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        spinner.style.display = 'none';
                        statusElement.style.opacity = '1';
                        if (data.success) {
                            statusElement.textContent = data.new_status;
                            statusElement.dataset.currentStatus = data.new_status;
                            statusElement.className = `status status-${data.new_status.toLowerCase()}`;
                        } else {
                            alert('Error updating status: ' + data.error);
                        }
                    })
                    .catch(error => {
                        spinner.style.display = 'none';
                        statusElement.style.opacity = '1';
                        alert('Network error: ' + error.message);
                    });
            });
        });

        // Real-time Search
        const searchInput = document.getElementById('search_phone');
        const tableBody = document.querySelector('#patientsTable tbody');
        const rows = Array.from(tableBody.querySelectorAll('tr'));

        searchInput.addEventListener('input', () => {
            const searchTerm = searchInput.value.toLowerCase();
            rows.forEach(row => {
                const phone = row.dataset.phone.toLowerCase();
                row.style.display = phone.includes(searchTerm) ? '' : 'none';
            });
        });

        // Tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
    </script>
</body>

</html>