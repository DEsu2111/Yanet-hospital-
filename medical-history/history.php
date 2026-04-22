<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
if (!file_exists('../db_connect.php')) {
    die("Error: db_connect.php not found in " . __DIR__);
}
require '../db_connect.php';
file_put_contents('../debug.log', "File: " . __FILE__ . " - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

define('APP_NAME', 'Medical-History');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['patient', 'doctor'])) {
    header("Location: ../login.php");
    exit;
}

$patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$patient_id) {
    die("Patient ID required.");
}

// Restrict access
$where_clause = ($_SESSION['role'] === 'patient')
    ? "p.user_id = :user_id"
    : "p.assigned_doctor_id = :doctor_id";

$stmt = $conn->prepare("SELECT patient_id FROM patients p WHERE p.patient_id = :patient_id AND $where_clause");
$params = ['patient_id' => $patient_id];
if ($_SESSION['role'] === 'patient') {
    $params['user_id'] = $_SESSION['user_id'];
} else {
    $params['doctor_id'] = $_SESSION['user_id'];
}
$stmt->execute($params);
if (!$stmt->fetchColumn()) {
    echo "<p>Patient not found or you don't have permission to view this patient's details.</p>";
    exit;
}

// Handle new history entry (for doctors)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_SESSION['role'] == 'doctor' && isset($_POST['add_history'])) {
    $visit_date = $_POST['visit_date'];
    $symptoms = $_POST['symptoms'];
    $diagnosis = $_POST['diagnosis'];
    $treatment = $_POST['treatment'];
    $chronic_condition = $_POST['chronic_condition'];

    try {
        $stmt = $conn->prepare("
            INSERT INTO medical_history (patient_id, doctor_id, visit_date, symptoms, diagnosis, treatment, chronic_condition, updated_by, status)
            VALUES (:patient_id, :doctor_id, :visit_date, :symptoms, :diagnosis, :treatment, :chronic_condition, :updated_by, 'Pending')
        ");
        $stmt->execute([
            'patient_id' => $patient_id,
            'doctor_id' => $_SESSION['user_id'],
            'visit_date' => $visit_date,
            'symptoms' => $symptoms,
            'diagnosis' => $diagnosis,
            'treatment' => $treatment,
            'chronic_condition' => $chronic_condition,
            'updated_by' => $_SESSION['user_id']
        ]);
        $success = "Medical history added successfully!";
    } catch (PDOException $e) {
        $error = "Error adding history: " . $e->getMessage();
    }
}

// Fetch medical history
$stmt = $conn->prepare("
    SELECT mh.history_id, mh.visit_date, mh.symptoms, mh.diagnosis, mh.treatment, mh.chronic_condition, 
           mh.created_at, d.full_name AS doctor_name
    FROM medical_history mh
    LEFT JOIN doctors d ON mh.doctor_id = d.doctor_id
    WHERE mh.patient_id = :patient_id
    ORDER BY mh.created_at DESC
");
$stmt->execute(['patient_id' => $patient_id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical History - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../node_modules/bootstrap/dist/css/bootstrap.min.css">
    <script src="../node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7fa;
            margin: 0;
        }

        .nav-container {
            background: linear-gradient(90deg, #2a4869, #3788df);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .nav-container img {
            border-radius: 50%;
        }

        .nav-links a {
            color: white;
            margin: 0 20px;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: #ffd700;
        }

        .container {
            margin-top: 20px;
        }

        .table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .form-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        footer {
            background: #234972;
            color: white;
            text-align: center;
            padding: 15px;
            position: fixed;
            bottom: 0;
            width: 100%;
        }
    </style>
</head>

<body>
    <header>
        <nav class="nav-container">
            <img src="../images/yanet2.jpg" height="80px" width="80px">
            <h1><?php echo APP_NAME; ?></h1>
            <div class="nav-links">
                <a href="../index.php">Home</a>
                <a href="../appointments.php">Appointments</a>
                <a href="overview.php?patient_id=<?php echo $patient_id; ?>">Overview</a>
                <a href="laboratory.php?patient_id=<?php echo $patient_id; ?>">Lab Results</a>
                <a href="medicines.php?patient_id=<?php echo $patient_id; ?>">Medicines</a>
                <a href="../logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <div class="container mt-4">
        <h2>Medical History</h2>
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php elseif (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($_SESSION['role'] == 'doctor'): ?>
            <div class="form-section">
                <h3>Add New History</h3>
                <form method="POST">
                    <input type="hidden" name="add_history" value="1">
                    <div class="mb-3">
                        <label>Visit Date</label>
                        <input type="date" name="visit_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Symptoms</label>
                        <textarea name="symptoms" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Diagnosis</label>
                        <textarea name="diagnosis" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Treatment</label>
                        <textarea name="treatment" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Chronic Condition (Optional)</label>
                        <input type="text" name="chronic_condition" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary">Add History</button>
                </form>
            </div>
        <?php endif; ?>
        <input type="text" id="search" class="form-control mb-3" placeholder="Search history..." onkeyup="searchHistory()">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Visit Date</th>
                    <th>Symptoms</th>
                    <th>Diagnosis</th>
                    <th>Treatment</th>
                    <th>Chronic Condition</th>
                    <th>Doctor</th>
                    <th>Added On</th>
                </tr>
            </thead>
            <tbody id="historyTable">
                <?php foreach ($history as $record): ?>
                    <tr>
                        <td><?php echo $record['visit_date']; ?></td>
                        <td><?php echo htmlspecialchars($record['symptoms']); ?></td>
                        <td><?php echo htmlspecialchars($record['diagnosis']); ?></td>
                        <td><?php echo htmlspecialchars($record['treatment']); ?></td>
                        <td><?php echo htmlspecialchars($record['chronic_condition'] ?: 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($record['doctor_name'] ?: 'N/A'); ?></td>
                        <td><?php echo $record['created_at']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <a href="../medical-history.php?patient_id=<?php echo $patient_id; ?>" class="btn btn-light">Back</a>
        <button class="btn btn-primary" onclick="window.print()">Export to PDF</button>
    </div>

    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script>
        function searchHistory() {
            let input = document.getElementById('search').value.toLowerCase();
            let rows = document.querySelectorAll('#historyTable tr');
            rows.forEach(row => {
                let text = row.textContent.toLowerCase();
                row.style.display = text.includes(input) ? '' : 'none';
            });
        }
    </script>
</body>

</html>