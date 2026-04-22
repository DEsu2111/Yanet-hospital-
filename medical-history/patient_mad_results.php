<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// Check for database connection file
if (!file_exists('../db_connect.php')) {
    die("Error: Database connection file not found.");
}
require_once '../db_connect.php';

// Define application name
define('APP_NAME', 'Medical-History');

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check if user is logged in and has patient role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'patient') {
    header("Location: ../login.php");
    exit;
}

// Get patient ID from GET parameter
$patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$patient_id) {
    die("Error: Patient ID is required.");
}

// Verify patient ID matches logged-in user
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT patient_id, full_name FROM patients WHERE patient_id = :patient_id AND user_id = :user_id");
$stmt->execute(['patient_id' => $patient_id, 'user_id' => $user_id]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$patient) {
    die("Error: You do not have permission to view this patient's details or patient ID is invalid.");
}
$patient_name = $patient['full_name'];

// Define tests array for status calculation (same as laboratory.php)
$tests = [
    [
        'name' => 'Hemoglobin',
        'unit' => 'g/dL',
        'range' => '13.5 - 17.5',
        'results' => ['14.5', '13.0', '15.0'],
        'min' => 13.5,
        'max' => 17.5
    ],
    [
        'name' => 'White Blood Cell Count',
        'unit' => 'x10³/µL',
        'range' => '4.0 - 11.0',
        'results' => ['6.2', '5.0', '7.5'],
        'min' => 4.0,
        'max' => 11.0
    ],
    [
        'name' => 'Glucose',
        'unit' => 'mg/dL',
        'range' => '70 - 99',
        'results' => ['110', '95', '120'],
        'min' => 70,
        'max' => 99
    ],
    [
        'name' => 'Cholesterol',
        'unit' => 'mg/dL',
        'range' => '< 200',
        'results' => ['210', '180', '220'],
        'min' => 0,
        'max' => 200
    ],
    [
        'name' => 'Thyroid Stimulating Hormone',
        'unit' => 'µIU/mL',
        'range' => '0.4 - 4.0',
        'results' => ['2.5', '1.8', '3.0'],
        'min' => 0.4,
        'max' => 4.0
    ]
];

// Fetch lab results
$results = [];
try {
    $stmt = $conn->prepare("
        SELECT lr.*, u.full_name AS doctor_name 
        FROM lab_results lr
        LEFT JOIN users u ON lr.created_by = u.user_id
        WHERE lr.patient_id = :patient_id
        ORDER BY lr.test_date DESC
    ");
    $stmt->execute(['patient_id' => $patient_id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching lab results: " . $e->getMessage());
    $results = [];
}

// Fetch doctor comments
$comments = '';
try {
    $stmt = $conn->prepare("
        SELECT comments 
        FROM lab_comments 
        WHERE patient_id = :patient_id 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute(['patient_id' => $patient_id]);
    $comments = $stmt->fetchColumn() ?: "No comments available.";
} catch (PDOException $e) {
    error_log("Error fetching comments: " . $e->getMessage());
    $comments = "No comments available.";
}

// Fetch medicines
$medicines = [];
try {
    $stmt = $conn->prepare("
        SELECT m.*, u.full_name AS prescribed_by_name
        FROM medicines m
        LEFT JOIN users u ON m.prescribed_by = u.user_id
        WHERE m.patient_id = :patient_id
        ORDER BY m.start_date DESC
    ");
    $stmt->execute(['patient_id' => $patient_id]);
    $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching medicines: " . $e->getMessage());
    $medicines = [];
}

// Calculate status function for lab results
function calculateStatus($testName, $result, $tests)
{
    if (empty($result)) return '';
    $test = array_filter($tests, fn($t) => $t['name'] === $testName);
    $test = reset($test) ?: null;
    if (!$test) return '';
    $value = (float)$result;
    if (!is_numeric($value)) return '';
    if ($value >= $test['min'] && $value <= $test['max']) return 'Normal';
    if ($value < $test['min']) return 'Low';
    return 'High';
}

$test_lookup = array_column($tests, null, 'name');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Health Records - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../node_modules/bootstrap/dist/css/bootstrap.min.css">
    <style>
        :root {
            --primary-color: #2a4869;
            --secondary-color: #3788df;
            --accent-color: #ffd700;
            --light-color: #f5f5f5;
            --dark-color: #234972;
            --success-color: #d4edda;
            --success-text: #155724;
            --error-color: #f8d7da;
            --error-text: #721c24;
            --border-radius: 8px;
            --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s ease;
            --hover-scale: 1.05;
            --focus-glow: 0 0 0 3px rgba(55, 136, 223, 0.3);
            --section-spacing: 2.5rem;
            --input-spacing: 1.5rem;
            --textarea-height: 150px;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(to bottom, #f8f9fa, #e9ecef);
            margin: 0;
            padding: 0;
            line-height: 1.6;
            color: #333;
        }

        .nav-bar {
            background: linear-gradient(135deg, var(--primary-color), var(--dark-color));
            color: white;
            padding: 1.5rem 2.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--box-shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: var(--transition);
        }

        .nav-bar:hover {
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
        }

        .nav-bar img {
            border-radius: 50%;
            height: 60px;
            width: 60px;
            object-fit: cover;
            border: 3px solid var(--accent-color);
            transition: var(--transition);
        }

        .nav-bar img:hover {
            transform: scale(var(--hover-scale));
            border-color: var(--secondary-color);
        }

        .nav-bar a {
            color: white;
            margin-left: 2rem;
            text-decoration: none;
            font-weight: 500;
            padding: 0.75rem 1rem;
            position: relative;
            transition: var(--transition);
        }

        .nav-bar a:hover {
            color: var(--accent-color);
            transform: translateY(-2px);
        }

        .nav-bar a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 3px;
            background: var(--accent-color);
            transition: width 0.4s ease;
        }

        .nav-bar a:hover::after {
            width: 100%;
        }

        .container {
            max-width: 1200px;
            margin: 3rem auto;
            padding: 0 2rem;
        }

        h2,
        h3 {
            color: var(--primary-color);
            margin-bottom: 2rem;
            position: relative;
        }

        h2::after,
        h3::after {
            content: '';
            display: block;
            width: 60px;
            height: 4px;
            background: var(--secondary-color);
            margin-top: 0.75rem;
            transition: width 0.3s ease;
        }

        h2:hover::after,
        h3:hover::after {
            width: 100px;
        }

        .form-box {
            background: white;
            padding: 2.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: var(--section-spacing);
            transition: var(--transition);
        }

        .form-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }

        .form-box label {
            display: block;
            margin-bottom: 0.75rem;
            font-weight: 500;
            color: var(--primary-color);
            transition: color 0.2s ease;
        }

        .form-box textarea {
            width: 100%;
            padding: 1rem;
            margin-bottom: var(--input-spacing);
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            transition: var(--transition);
            font-family: inherit;
            background: #fafafa;
            height: var(--textarea-height);
            resize: vertical;
        }

        .form-box textarea:disabled {
            background: #f0f0f0;
            color: #555;
            cursor: not-allowed;
        }

        .table {
            width: 100%;
            background: white;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            margin-bottom: var(--section-spacing);
            transition: var(--transition);
        }

        .table:hover {
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }

        .table th,
        .table td {
            padding: 1.25rem;
            text-align: left;
            border-bottom: 1px solid #eee;
            transition: background 0.3s ease;
        }

        .table th {
            background: var(--primary-color);
            color: white;
            font-weight: 500;
            position: sticky;
            top: 0;
        }

        .table tr {
            transition: var(--transition);
        }

        .table tr:hover {
            background: rgba(55, 136, 223, 0.1);
            transform: scale(1.01);
        }

        .alert {
            padding: 1.25rem;
            margin-bottom: var(--section-spacing);
            border-radius: var(--border-radius);
            font-weight: 500;
            position: relative;
            animation: slideIn 0.3s ease;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 5px solid #0c5460;
        }

        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            background: var(--light-color);
            color: var(--primary-color);
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            margin-top: 1rem;
        }

        .btn:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-3px);
            box-shadow: var(--box-shadow);
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.6s ease, height 0.6s ease;
        }

        .btn:hover::before {
            width: 250px;
            height: 250px;
        }

        .status-normal {
            color: #28a745;
            font-weight: bold;
            animation: pulse 1s infinite;
        }

        .status-high {
            color: #dc3545;
            font-weight: bold;
            animation: pulse 1s infinite;
        }

        .status-low {
            color: #007bff;
            font-weight: bold;
            animation: pulse 1s infinite;
        }

        footer {
            background: var(--dark-color);
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: 4rem;
            transition: var(--transition);
        }

        footer:hover {
            background: var(--primary-color);
        }

        @media print {
            body {
                padding: 0;
                background: #fff;
            }

            .nav-bar,
            .alert,
            .btn {
                display: none;
            }

            .table {
                box-shadow: none;
            }

            .form-box {
                box-shadow: none;
                padding: 1rem;
            }
        }

        @media (max-width: 768px) {
            .nav-bar {
                flex-direction: column;
                padding: 1.5rem;
            }

            .nav-bar>div {
                margin: 0.75rem 0;
            }

            .nav-bar a {
                margin: 0.75rem;
                padding: 0.75rem;
            }

            .table {
                display: block;
                overflow-x: auto;
            }

            .form-box textarea {
                height: 200px;
            }

            .btn {
                width: 100%;
                text-align: center;
                padding: 1rem;
            }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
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
    </style>
</head>

<body>
    <header>
        <nav class="nav-bar">
            <div>
                <img src="../images/yanet2.jpg" height="60px" width="60px" alt="Logo">
                <span><?php echo APP_NAME; ?></span>
            </div>
            <div>
                <a href="../index.php">Home</a>
                <a href="../appointments.php">Appointments</a>
                <a href="overview.php?patient_id=<?php echo $patient_id; ?>">Overview</a>
                <a href="history.php?patient_id=<?php echo $patient_id; ?>">History</a>
                <a href="laboratory.php?patient_id=<?php echo $patient_id; ?>">Lab Results</a>
                <a href="medicines.php?patient_id=<?php echo $patient_id; ?>">Medicines</a>
                <a href="../logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <div class="container">
        <h2>Your Health Records</h2>

        <?php if (empty($results) && empty($medicines)): ?>
            <div class="alert alert-info">
                No lab results or medicines available. Please check back later or contact your doctor.
            </div>
        <?php else: ?>
            <?php if (!empty($results)): ?>
                <div style="margin-top: 20px;">
                    <h3>Lab Results</h3>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Test Name</th>
                                <th>Result</th>
                                <th>Unit</th>
                                <th>Reference Range</th>
                                <th>Disease Type</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $result): ?>
                                <?php
                                $status = isset($test_lookup[$result['test_name']]) ? calculateStatus($result['test_name'], $result['result'], $tests) : '';
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($result['test_name']); ?></td>
                                    <td><?php echo htmlspecialchars($result['result']); ?></td>
                                    <td><?php echo htmlspecialchars($test_lookup[$result['test_name']]['unit'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($test_lookup[$result['test_name']]['range'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($result['disease']); ?></td>
                                    <td class="<?php echo $status ? 'status-' . strtolower($status) : ''; ?>">
                                        <?php echo $status; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (!empty($medicines)): ?>
                <div style="margin-top: 20px;">
                    <h3>Prescribed Medicines</h3>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Medicine Name</th>
                                <th>Dosage</th>
                                <th>Frequency</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Prescribed By</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($medicines as $medicine): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($medicine['medicine_name']); ?></td>
                                    <td><?php echo htmlspecialchars($medicine['dosage'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($medicine['frequency'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($medicine['start_date'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($medicine['end_date'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($medicine['prescribed_by_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($medicine['notes'] ?? 'None'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="form-box" style="margin-top: 20px;">
                <h3>Doctor's Comments</h3>
                <textarea disabled><?php echo htmlspecialchars($comments); ?></textarea>
            </div>
        <?php endif; ?>

        <a href="../medical-history.php?patient_id=<?php echo $patient_id; ?>" class="btn">Back</a>
    </div>

    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>