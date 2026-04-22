<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// Log session data
file_put_contents('../debug.log', "Laboratory - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

require '../db_connect.php';
define('APP_NAME', 'Health Desu');

// Check if doctor is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'doctor') {
    file_put_contents('../debug.log', "Unauthorized access attempt to laboratory.php - Role: " . ($_SESSION['role'] ?? 'Not Set') . "\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

// Fetch doctor details
$doctor_id = $_SESSION['user_id'] ?? null;
$doctor_name = '';
if ($doctor_id) {
    $stmt = $conn->prepare("SELECT username, doctor_id FROM users u JOIN doctors d ON u.user_id = d.user_id WHERE u.user_id = :user_id AND role = 'doctor'");
    $stmt->execute(['user_id' => $doctor_id]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($doctor) {
        $doctor_name = $doctor['username'];
        $doctor_id = $doctor['doctor_id'];
    } else {
        file_put_contents('../debug.log', "Doctor not found for user_id: $doctor_id\n", FILE_APPEND);
        header("Location: ../login.php");
        exit;
    }
}

// Get patient ID from URL
$patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$patient_id) {
    file_put_contents('../debug.log', "Invalid patient ID in laboratory.php\n", FILE_APPEND);
    echo "<p>Invalid patient ID.</p>";
    exit;
}

// Fetch patient details and verify assignment
$stmt = $conn->prepare("SELECT p.full_name, p.gender, p.phone, p.registration_date FROM patients p WHERE p.patient_id = :patient_id AND p.assigned_doctor_id = :doctor_id");
$stmt->execute(['patient_id' => $patient_id, 'doctor_id' => $doctor_id]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$patient) {
    file_put_contents('../debug.log', "Patient not found or not assigned to doctor - Patient ID: $patient_id, Doctor ID: $doctor_id\n", FILE_APPEND);
    echo "<p>Patient not found or you don't have permission to view this patient.</p>";
    exit;
}
$patient_name = $patient['full_name'];

// Lab Results Handling
$result_templates = [
    'Complete Blood Count (CBC)' => "WBC: __ x10^9/L, RBC: __ x10^12/L, Hemoglobin: __ g/dL, Platelets: __ x10^9/L",
    'Blood Glucose (Fasting)' => "__ mg/dL",
    'Hemoglobin A1c (HbA1c)' => "__ %",
    // Add more as needed
];
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_lab'])) {
    $test_name = filter_var(trim($_POST['test_name']), FILTER_SANITIZE_SPECIAL_CHARS);
    $result = filter_var(trim($_POST['result']), FILTER_SANITIZE_SPECIAL_CHARS);
    $test_date = filter_var(trim($_POST['test_date']), FILTER_SANITIZE_SPECIAL_CHARS);

    $error = '';
    if (empty($test_name) || empty($result) || empty($test_date)) {
        $error = "All fields are required.";
    }

    if (!$error) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO lab_results (patient_id, test_name, result, test_date, doctor_id, updated_by)
                VALUES (:patient_id, :test_name, :result, :test_date, :doctor_id, :updated_by)
            ");
            $stmt->execute([
                'patient_id' => $patient_id,
                'test_name' => $test_name,
                'result' => $result,
                'test_date' => $test_date,
                'doctor_id' => $doctor_id,
                'updated_by' => $_SESSION['user_id']
            ]);
            $success = "Lab result added successfully!";
        } catch (PDOException $e) {
            $error = "Error adding lab result: " . $e->getMessage();
            file_put_contents('../debug.log', "Lab Result Insert Error: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
}

// Fetch lab results
try {
    $stmt = $conn->prepare("SELECT * FROM lab_results WHERE patient_id = :patient_id ORDER BY test_date DESC");
    $stmt->execute(['patient_id' => $patient_id]);
    $lab_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching lab results: " . $e->getMessage();
    $lab_results = [];
    file_put_contents('../debug.log', "Lab Results Query Error: " . $e->getMessage() . "\n", FILE_APPEND);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Results - YANET Hospital</title>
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

        .form-control,
        .form-select {
            border-radius: 8px;
            transition: border-color 0.2s;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #3788df;
            box-shadow: 0 0 5px rgba(55, 136, 223, 0.5);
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
        <a href="../login/doctor_dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
        <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </div>

    <!-- Navbar -->
    <nav class="navbar">
        <button class="btn btn-light" id="toggleSidebar">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="mb-0">Lab Results - YANET Hospital</h1>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container">
            <h2>Lab Results for <?php echo htmlspecialchars($patient_name); ?></h2>
            <p>Doctor: <?php echo htmlspecialchars($doctor_name); ?></p>
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php elseif (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card mb-4">
                <div class="card-body">
                    <h3>Add Lab Result</h3>
                    <form method="POST">
                        <input type="hidden" name="add_lab" value="1">
                        <div class="mb-3">
                            <label for="test_name" class="form-label">Test Name</label>
                            <select name="test_name" id="test_name" class="form-select" required onchange="updateResultTemplate(this)">
                                <option value="">Select Test</option>
                                <?php foreach ($result_templates as $test => $template): ?>
                                    <option value="<?php echo htmlspecialchars($test); ?>"><?php echo htmlspecialchars($test); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="result" class="form-label">Result</label>
                            <textarea name="result" id="result" class="form-control" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="test_date" class="form-label">Test Date</label>
                            <input type="date" name="test_date" id="test_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Add Lab Result</button>
                        <a href="../medical-history/overview.php?patient_id=<?php echo $patient_id; ?>&as_patient=1&patient_user_id=<?php echo $_SESSION['user_id']; ?>" class="btn btn-light">Back to Overview</a>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h3>Lab Results History</h3>
                    <table class="table table-striped">
                        <thead class="table-primary">
                            <tr>
                                <th>Test Name</th>
                                <th>Result</th>
                                <th>Test Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lab_results)): ?>
                                <tr>
                                    <td colspan="4">No lab results found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($lab_results as $result): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($result['test_name']); ?></td>
                                        <td><?php echo htmlspecialchars($result['result']); ?></td>
                                        <td><?php echo htmlspecialchars($result['test_date']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-warning">Edit</button>
                                            <button class="btn btn-sm btn-danger">Delete</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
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

        // Result Templates for Lab Results
        const resultTemplates = <?php echo json_encode($result_templates); ?>;

        function updateResultTemplate(selectElement) {
            const testName = selectElement.value;
            const resultField = selectElement.closest('form').querySelector('textarea[name="result"]');
            resultField.value = resultTemplates[testName] || '';
        }
    </script>
</body>

</html>