<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

if (!file_exists('../db_connect.php')) {
    die("Error: Database connection file not found.");
}
require '../db_connect.php';

define('APP_NAME', 'Medical-History');

// Check if user is logged in and has correct role
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['patient', 'doctor'])) {
    header("Location: ../login.php");
    exit;
}

// Handle doctor viewing as patient
$is_doctor_viewing_as_patient = false;
if (isset($_GET['as_patient']) && $_GET['as_patient'] == 1 && isset($_SESSION['original_role']) && $_SESSION['original_role'] === 'doctor') {
    $patient_user_id = filter_input(INPUT_GET, 'patient_user_id', FILTER_VALIDATE_INT);
    if (!$patient_user_id) {
        die("Patient user ID required.");
    }
    $stmt = $conn->prepare("
        SELECT p.patient_id 
        FROM patients p
        JOIN doctors d ON p.assigned_doctor_id = d.doctor_id
        WHERE p.user_id = :patient_user_id AND d.user_id = :doctor_user_id
    ");
    $stmt->execute(['patient_user_id' => $patient_user_id, 'doctor_user_id' => $_SESSION['original_user_id']]);
    if (!$stmt->fetch()) {
        die("You do not have permission to view this patient.");
    }
    $is_doctor_viewing_as_patient = true;
    $_SESSION['role'] = 'patient';
    $_SESSION['user_id'] = $patient_user_id;
    $_SESSION['is_doctor_viewing_as_patient'] = true;
}

// Fetch doctor ID from the doctors table using user_id
$doctor_id = null;
$user_id = $_SESSION['original_user_id'] ?? $_SESSION['user_id'] ?? null;
if ($user_id) {
    $stmt = $conn->prepare("SELECT doctor_id FROM doctors WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $user_id]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($doctor) {
        $doctor_id = $doctor['doctor_id'];
    } else {
        // If no matching doctor_id is found, prevent the insert
        die("Error: Doctor profile not found for this user.");
    }
} else {
    die("Error: User ID not found in session.");
}

$patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$patient_id) {
    die("Patient ID is required.");
}

// Restrict access and fetch patient name
$where_clause = ($_SESSION['role'] === 'patient')
    ? "p.user_id = :user_id"
    : "p.assigned_doctor_id = :doctor_id";
$stmt = $conn->prepare("SELECT patient_id, full_name FROM patients p WHERE p.patient_id = :patient_id AND $where_clause");
$params = ['patient_id' => $patient_id];
if ($_SESSION['role'] === 'patient') {
    $params['user_id'] = $_SESSION['user_id'];
} else {
    $params['doctor_id'] = $doctor_id;
}
$stmt->execute($params);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$patient) {
    echo "<p>Patient not found or you don't have permission to view this patient's details.</p>";
    exit;
}
$patient_name = $patient['full_name'];

// List of common medicines and dosages
$common_medicines = [
    'Paracetamol',
    'Ibuprofen',
    'Amoxicillin',
    'Metformin',
    'Aspirin'
];
$common_dosages = [
    '500 mg once daily',
    '500 mg twice daily',
    '250 mg three times daily',
    '100 mg once daily',
    '50 mg twice daily'
];

// Get disease from URL (from laboratory.php)
$disease = isset($_GET['disease']) ? filter_var(trim($_GET['disease']), FILTER_SANITIZE_SPECIAL_CHARS) : '';

// Handle adding a new prescription (for doctors only)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_medicine']) && ($_SESSION['role'] === 'doctor' || $_SESSION['original_role'] === 'doctor')) {
    $medicine_name = filter_var(trim($_POST['medicine_name']), FILTER_SANITIZE_SPECIAL_CHARS);
    $dosage = filter_var(trim($_POST['dosage']), FILTER_SANITIZE_SPECIAL_CHARS);
    $duration = filter_var(trim($_POST['duration']), FILTER_SANITIZE_SPECIAL_CHARS);
    $prescription_date = filter_var(trim($_POST['prescription_date']), FILTER_SANITIZE_SPECIAL_CHARS);
    $doctor_notes = filter_var(trim($_POST['doctor_notes']), FILTER_SANITIZE_SPECIAL_CHARS);
    $disease = filter_var(trim($_POST['disease']), FILTER_SANITIZE_SPECIAL_CHARS);

    if (empty($medicine_name) || empty($dosage) || empty($duration) || empty($prescription_date)) {
        $error = "Please fill in all required fields.";
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO medicines (patient_id, doctor_id, medicine_name, dosage, duration, prescription_date, doctor_notes, disease)
                VALUES (:patient_id, :doctor_id, :medicine_name, :dosage, :duration, :prescription_date, :doctor_notes, :disease)
            ");
            $stmt->execute([
                'patient_id' => $patient_id,
                'doctor_id' => $doctor_id,
                'medicine_name' => $medicine_name,
                'dosage' => $dosage,
                'duration' => $duration,
                'prescription_date' => $prescription_date,
                'doctor_notes' => $doctor_notes,
                'disease' => $disease
            ]);
            $success = "Prescription added successfully!";
        } catch (PDOException $e) {
            $error = "Error adding prescription: " . $e->getMessage();
        }
    }
}

// Fetch all prescriptions for this patient
$stmt = $conn->prepare("
    SELECT m.medicine_id, m.medicine_name, m.dosage, m.duration, m.prescription_date, m.doctor_notes, m.disease, m.created_at,
           d.full_name AS doctor_name
    FROM medicines m
    LEFT JOIN doctors d ON m.doctor_id = d.doctor_id
    WHERE m.patient_id = :patient_id
    ORDER BY m.created_at DESC
");
$stmt->execute(['patient_id' => $patient_id]);
$medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicines - <?php echo APP_NAME; ?></title>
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
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            line-height: 1.6;
            color: #333;
        }

        .nav-bar {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--box-shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-bar img {
            border-radius: 50%;
            height: 60px;
            width: 60px;
            object-fit: cover;
            border: 2px solid var(--accent-color);
        }

        .nav-bar a {
            color: white;
            margin-left: 1.5rem;
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            padding: 0.5rem 0;
            position: relative;
        }

        .nav-bar a:hover {
            color: var(--accent-color);
        }

        .nav-bar a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background-color: var(--accent-color);
            transition: var(--transition);
        }

        .nav-bar a:hover::after {
            width: 100%;
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        h2,
        h3 {
            color: var(--primary-color);
            margin-bottom: 1.5rem;
        }

        h2 {
            font-size: 2rem;
            font-weight: 600;
        }

        h3 {
            font-size: 1.5rem;
            font-weight: 500;
        }

        .form-box {
            background-color: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 2rem;
        }

        .form-box label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--primary-color);
        }

        .form-box input,
        .form-box select,
        .form-box textarea {
            width: 100%;
            padding: 0.75rem;
            margin-bottom: 1rem;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            transition: var(--transition);
            font-family: inherit;
        }

        .form-box input:focus,
        .form-box select:focus,
        .form-box textarea:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 2px rgba(55, 136, 223, 0.2);
        }

        .form-box button {
            padding: 0.75rem 1.5rem;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }

        .form-box button:hover {
            background-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .table {
            width: 100%;
            background-color: white;
            border-collapse: collapse;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
        }

        .table th,
        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .table th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 500;
        }

        .table tr:hover {
            background-color: rgba(55, 136, 223, 0.05);
        }

        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 500;
        }

        .alert-success {
            background-color: var(--success-color);
            color: var(--success-text);
            border-left: 4px solid var(--success-text);
        }

        .alert-danger {
            background-color: var(--error-color);
            color: var(--error-text);
            border-left: 4px solid var(--error-text);
        }

        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background-color: var(--light-color);
            color: var(--primary-color);
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            cursor: pointer;
        }

        .btn:hover {
            background-color: #e9ecef;
            transform: translateY(-2px);
        }

        footer {
            background-color: var(--dark-color);
            color: white;
            text-align: center;
            padding: 1.5rem;
            margin-top: 3rem;
        }

        footer p {
            margin: 0.5rem 0;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .nav-bar {
                flex-direction: column;
                padding: 1rem;
            }

            .nav-bar>div {
                margin: 0.5rem 0;
            }

            .nav-bar a {
                margin: 0 0.75rem;
            }

            .table {
                display: block;
                overflow-x: auto;
            }
        }

        /* Animation for form elements */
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

        .form-box>* {
            animation: fadeIn 0.3s ease forwards;
        }

        .form-box>*:nth-child(1) {
            animation-delay: 0.1s;
        }

        .form-box>*:nth-child(2) {
            animation-delay: 0.2s;
        }

        .form-box>*:nth-child(3) {
            animation-delay: 0.3s;
        }

        .form-box>*:nth-child(4) {
            animation-delay: 0.4s;
        }

        .form-box>*:nth-child(5) {
            animation-delay: 0.5s;
        }

        .form-box>*:nth-child(6) {
            animation-delay: 0.6s;
        }

        .form-box>*:nth-child(7) {
            animation-delay: 0.7s;
        }

        .form-box>*:nth-child(8) {
            animation-delay: 0.8s;
        }
    </style>
</head>

<body>
    <header>
        <nav class="nav-bar">
            <div>
                <img src="../images/yanet2.jpg" height="60px" width="60px">
                <span><?php echo APP_NAME; ?></span>
            </div>
            <div>
                <?php
                $nav_params = "patient_id=$patient_id";
                if ($is_doctor_viewing_as_patient) {
                    $nav_params .= "&as_patient=1&patient_user_id=" . $_SESSION['user_id'];
                }
                ?>
                <a href="../index.php">Home</a>
                <a href="../appointments.php">Appointments</a>
                <a href="overview.php?<?php echo $nav_params; ?>">Overview</a>
                <a href="history.php?<?php echo $nav_params; ?>">History</a>
                <a href="laboratory.php?<?php echo $nav_params; ?>">Lab Results</a>
                <a href="../logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <div class="container">
        <h2>Medicines for <?php echo htmlspecialchars($patient_name); ?></h2>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php elseif (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($_SESSION['role'] === 'doctor' || ($_SESSION['original_role'] === 'doctor' && $is_doctor_viewing_as_patient)): ?>
            <div class="form-box">
                <h3>Add Prescription</h3>
                <form method="POST">
                    <input type="hidden" name="add_medicine" value="1">
                    <label>Medicine</label>
                    <select name="medicine_name" required>
                        <option value="">Select Medicine</option>
                        <?php foreach ($common_medicines as $medicine): ?>
                            <option value="<?php echo htmlspecialchars($medicine); ?>"><?php echo htmlspecialchars($medicine); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Dosage</label>
                    <select name="dosage" required>
                        <option value="">Select Dosage</option>
                        <?php foreach ($common_dosages as $dosage): ?>
                            <option value="<?php echo htmlspecialchars($dosage); ?>"><?php echo htmlspecialchars($dosage); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label>Duration (e.g., 7 days)</label>
                    <input type="text" name="duration" required>

                    <label>Disease (from Lab Result)</label>
                    <input type="text" name="disease" value="<?php echo htmlspecialchars($disease); ?>" readonly>

                    <label>Date</label>
                    <input type="date" name="prescription_date" value="<?php echo date('Y-m-d'); ?>" required>

                    <label>Doctor's Notes (Optional)</label>
                    <textarea name="doctor_notes" placeholder="Add any notes here..."></textarea>

                    <button type="submit">Add Prescription</button>
                </form>
            </div>
        <?php endif; ?>

        <h3>Prescription List</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Dosage</th>
                    <th>Duration</th>
                    <th>Disease</th>
                    <th>Date</th>
                    <th>Doctor</th>
                    <th>Notes</th>
                    <th>Added On</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($medicines)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center;">No prescriptions found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($medicines as $medicine): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($medicine['medicine_name']); ?></td>
                            <td><?php echo htmlspecialchars($medicine['dosage']); ?></td>
                            <td><?php echo htmlspecialchars($medicine['duration']); ?></td>
                            <td><?php echo htmlspecialchars($medicine['disease'] ?: 'N/A'); ?></td>
                            <td><?php echo $medicine['prescription_date']; ?></td>
                            <td><?php echo htmlspecialchars($medicine['doctor_name'] ?: 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($medicine['doctor_notes'] ?: 'N/A'); ?></td>
                            <td><?php echo $medicine['created_at']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <a href="../medical-history.php?patient_id=<?php echo $patient_id; ?>" class="btn btn-light">Back</a>
    </div>

    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>
</body>

</html>