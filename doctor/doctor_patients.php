<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Log session data
file_put_contents('../debug.log', "Doctor Patients - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Include database connection
require '../db_connect.php';
define('APP_NAME', 'YANET Hospital');

// Check if user is a doctor
$effective_role = $_SESSION['original_role'] ?? $_SESSION['role'] ?? null;
if ($effective_role !== 'doctor') {
    file_put_contents('../debug.log', "Unauthorized access attempt to doctor_patients.php - Effective Role: " . ($effective_role ?? 'Not Set') . "\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

// Fetch doctor details
$doctor_user_id = $_SESSION['user_id'] ?? null;
if (!$doctor_user_id) {
    file_put_contents('../debug.log', "No user_id found in session for doctor access in doctor_patients.php\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

try {
    $stmt = $conn->prepare("SELECT doctor_id, username FROM doctors d JOIN users u ON d.user_id = u.user_id WHERE d.user_id = :user_id");
    $stmt->execute(['user_id' => $doctor_user_id]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doctor) {
        file_put_contents('../debug.log', "Doctor not found for user_id: $doctor_user_id in doctor_patients.php\n", FILE_APPEND);
        header("Location: ../login.php");
        exit;
    }
    $doctor_id = $doctor['doctor_id'];
    $doctor_name = $doctor['username'];
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Database error fetching doctor details in doctor_patients.php: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Error fetching doctor details. Please try again later.");
}

// Handle sorting and filtering
$sort_by = filter_input(INPUT_GET, 'sort_by', FILTER_SANITIZE_SPECIAL_CHARS) ?: 'full_name';
$sort_order = filter_input(INPUT_GET, 'sort_order', FILTER_SANITIZE_SPECIAL_CHARS) ?: 'ASC';
$search_term = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_SPECIAL_CHARS) ?: '';

$valid_sort_columns = ['full_name', 'last_visit'];
if (!in_array($sort_by, $valid_sort_columns)) {
    $sort_by = 'full_name';
}
$sort_order = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC';

// Build the query with search and sort
$search_condition = $search_term ? "AND p.full_name LIKE :search_term" : "";
$query = "
    SELECT p.patient_id, p.full_name, po.last_visit, po.critical_notes, pd.allergies, pd.chronic_conditions
    FROM patients p
    LEFT JOIN patient_overview po ON p.patient_id = po.patient_id
    LEFT JOIN patient_details pd ON p.patient_id = pd.patient_id
    WHERE p.assigned_doctor_id = :doctor_id $search_condition
    ORDER BY $sort_by $sort_order
";

try {
    $stmt = $conn->prepare($query);
    $params = ['doctor_id' => $doctor_id];
    if ($search_term) {
        $params['search_term'] = "%$search_term%";
    }
    $stmt->execute($params);
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Error fetching patients in doctor_patients.php: " . $e->getMessage() . "\n", FILE_APPEND);
    $patients = [];
    $error = "Error fetching patient list. Please try again later.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Assigned Patients - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f0f2f5;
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

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.15);
        }

        .table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .table th {
            cursor: pointer;
            position: relative;
        }

        .table th .sort-icon {
            margin-left: 5px;
            font-size: 0.8em;
        }

        .btn-primary {
            background: #3788df;
            border: none;
            border-radius: 8px;
            transition: background 0.2s;
        }

        .btn-primary:hover {
            background: #2a4869;
        }

        .form-control {
            border-radius: 8px;
        }

        footer {
            background: #2a4869;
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

            .table-responsive {
                overflow-x: auto;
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
        <a href="../medical-history/history.php"><i class="fas fa-notes-medical me-2"></i>Medical History</a>
        <a href="laboratory.php"><i class="fas fa-vial me-2"></i>Lab Results</a>
        <a href="../medical-history/medicines.php"><i class="fas fa-pills me-2"></i>Medicines</a>
        <a href="doctor_patients.php"><i class="fas fa-users me-2"></i>My Patients</a>
        <a href="doctor_dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Back to Dashboard</a>
        <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </div>

    <!-- Navbar -->
    <nav class="navbar">
        <button class="btn btn-light" id="toggleSidebar">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="mb-0"><?php echo APP_NAME; ?> - My Assigned Patients</h1>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container">
            <h2>My Assigned Patients</h2>
            <p>Doctor: <?php echo htmlspecialchars($doctor_name); ?></p>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Search and Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <label for="search" class="form-label">Search by Name</label>
                            <input type="text" name="search" id="search" class="form-control" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Enter patient name">
                        </div>
                        <div class="col-md-3">
                            <label for="sort_by" class="form-label">Sort By</label>
                            <select name="sort_by" id="sort_by" class="form-select">
                                <option value="full_name" <?php echo $sort_by === 'full_name' ? 'selected' : ''; ?>>Name</option>
                                <option value="last_visit" <?php echo $sort_by === 'last_visit' ? 'selected' : ''; ?>>Last Visit</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="sort_order" class="form-label">Order</label>
                            <select name="sort_order" id="sort_order" class="form-select">
                                <option value="ASC" <?php echo $sort_order === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                                <option value="DESC" <?php echo $sort_order === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Apply Filters</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Patient List -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead class="table-primary">
                                <tr>
                                    <th>
                                        Patient Name
                                        <span class="sort-icon"><?php echo $sort_by === 'full_name' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></span>
                                    </th>
                                    <th>
                                        Last Visit
                                        <span class="sort-icon"><?php echo $sort_by === 'last_visit' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></span>
                                    </th>
                                    <th>Critical Notes</th>
                                    <th>Allergies</th>
                                    <th>Chronic Conditions</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($patients)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No patients assigned.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($patients as $patient): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($patient['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($patient['last_visit'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($patient['critical_notes'] ?? 'None'); ?></td>
                                            <td><?php echo htmlspecialchars($patient['allergies'] ?? 'None'); ?></td>
                                            <td><?php echo htmlspecialchars($patient['chronic_conditions'] ?? 'None'); ?></td>
                                            <td>
                                                <a href="patient_profile.php?patient_id=<?php echo $patient['patient_id']; ?>&as_doctor=1" class="btn btn-sm btn-primary">
                                                    View Profile
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <a href="doctor_dashboard.php" class="btn btn-light mt-3">Back to Dashboard</a>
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