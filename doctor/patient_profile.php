<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// Log session data
file_put_contents('../debug.log', "Patient Profile - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

require '../db_connect.php';
define('APP_NAME', 'YANET Hospital');

// Check if user is a doctor (either directly or viewing as a patient)
$effective_role = $_SESSION['original_role'] ?? $_SESSION['role'] ?? null;
if ($effective_role !== 'doctor') {
    file_put_contents('../debug.log', "Unauthorized access attempt to patient_profile.php - Effective Role: " . ($effective_role ?? 'Not Set') . "\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

// Check if the doctor is accessing directly (not impersonating a patient)
$is_doctor_direct_access = isset($_GET['as_doctor']) && $_GET['as_doctor'] == 1;

// Fetch doctor details
$doctor_id = $_SESSION['user_id'] ?? null;
$doctor_name = '';
$doctor_db_id = null;

if (!$doctor_id) {
    file_put_contents('../debug.log', "No user_id found in session for doctor access in patient_profile.php\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT u.username, d.doctor_id 
        FROM users u 
        JOIN doctors d ON u.user_id = d.user_id 
        WHERE u.user_id = :user_id AND u.role = 'doctor'
    ");
    $stmt->execute(['user_id' => $doctor_id]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doctor) {
        file_put_contents('../debug.log', "Doctor not found for user_id: $doctor_id in patient_profile.php\n", FILE_APPEND);
        header("Location: ../login.php");
        exit;
    }

    $doctor_name = $doctor['username'];
    $doctor_db_id = $doctor['doctor_id'];
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Database error fetching doctor details in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Error fetching doctor details. Please try again later.");
}

// Get patient ID from URL
$patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$patient_id) {
    file_put_contents('../debug.log', "Invalid patient ID in patient_profile.php\n", FILE_APPEND);
    echo "<p>Invalid patient ID.</p>";
    exit;
}

// Fetch patient details and verify assignment
try {
    $stmt = $conn->prepare("
        SELECT p.patient_id, p.full_name, p.gender, p.phone, p.email, p.dob, p.blood_group, 
               p.town, p.werada, p.home_no, p.additional_address, p.registration_date,
               po.summary, po.last_visit, po.critical_notes, po.profile_picture
        FROM patients p
        LEFT JOIN patient_overview po ON p.patient_id = po.patient_id
        WHERE p.patient_id = :patient_id AND p.assigned_doctor_id = :doctor_id
    ");
    $stmt->execute(['patient_id' => $patient_id, 'doctor_id' => $doctor_db_id]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$patient) {
        file_put_contents('../debug.log', "Patient not found or not assigned to doctor - Patient ID: $patient_id, Doctor ID: $doctor_db_id\n", FILE_APPEND);
        echo "<p>Patient not found or you don't have permission to view this patient.</p>";
        exit;
    }
    $patient_name = $patient['full_name'];
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Database error fetching patient details in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Error fetching patient details. Please try again later.");
}

// Fetch additional patient details
try {
    $stmt = $conn->prepare("
        SELECT allergies, chronic_conditions, emergency_contact_name, emergency_contact_phone 
        FROM patient_details 
        WHERE patient_id = :patient_id
    ");
    $stmt->execute(['patient_id' => $patient_id]);
    $patient_details = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Error fetching patient details in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
    $patient_details = [];
}

// Handle additional info submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['allergies'])) {
    try {
        $stmt = $conn->prepare("
            INSERT INTO patient_details (patient_id, allergies, chronic_conditions, emergency_contact_name, emergency_contact_phone, updated_by)
            VALUES (:patient_id, :allergies, :chronic_conditions, :emergency_contact_name, :emergency_contact_phone, :updated_by)
            ON DUPLICATE KEY UPDATE
                allergies = :allergies,
                chronic_conditions = :chronic_conditions,
                emergency_contact_name = :emergency_contact_name,
                emergency_contact_phone = :emergency_contact_phone,
                updated_by = :updated_by,
                updated_at = NOW()
        ");
        $stmt->execute([
            'patient_id' => $patient_id,
            'allergies' => $_POST['allergies'] ?: null,
            'chronic_conditions' => $_POST['chronic_conditions'] ?: null,
            'emergency_contact_name' => $_POST['emergency_contact_name'] ?: null,
            'emergency_contact_phone' => $_POST['emergency_contact_phone'] ?: null,
            'updated_by' => $doctor_id
        ]);
        $success = "Additional patient information saved!";
        header("Location: patient_profile.php?patient_id=$patient_id&as_doctor=1");
        exit;
    } catch (PDOException $e) {
        $error = "Error saving additional info: " . $e->getMessage();
        file_put_contents('../debug.log', "Error saving additional info in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
    }
}

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {
    $patient_id = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT);
    if (!$patient_id) {
        $error = "Invalid patient ID.";
    } else {
        file_put_contents('../debug.log', "Profile Upload - File: " . print_r($_FILES, true) . ", Patient ID: $patient_id\n", FILE_APPEND);
        $file = $_FILES['profile_picture'];
        if ($file['error'] === 0) {
            if (!in_array($file['type'], ['image/jpeg', 'image/png'])) {
                $error = "Only JPEG or PNG images are allowed.";
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $error = "File size must be less than 5MB.";
            } else {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $newName = '../Uploads/patient_' . $patient_id . '.' . $ext;
                if (!is_dir('../Uploads')) {
                    mkdir('../Uploads', 0777, true);
                }
                if (move_uploaded_file($file['tmp_name'], $newName)) {
                    try {
                        $stmt = $conn->prepare("
                            INSERT INTO patient_overview (patient_id, profile_picture)
                            VALUES (:patient_id, :pic)
                            ON DUPLICATE KEY UPDATE profile_picture = :pic
                        ");
                        $stmt->execute(['patient_id' => $patient_id, 'pic' => "Uploads/patient_$patient_id.$ext"]);
                        $success = "Profile picture uploaded successfully!";
                        header("Location: patient_profile.php?patient_id=$patient_id&as_doctor=1");
                        exit;
                    } catch (PDOException $e) {
                        $error = "Error updating database: " . $e->getMessage();
                        file_put_contents('../debug.log', "Error updating profile picture in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
                    }
                } else {
                    $error = "Error moving uploaded file.";
                }
            }
        } else {
            $error = "Invalid file upload: " . $file['error'];
        }
    }
}

// Handle diagnosis status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['diagnosis_status'])) {
    $status = $_POST['diagnosis_status'];
    try {
        $stmt = $conn->prepare("
            UPDATE medical_history 
            SET status = :status, updated_by = :user_id, updated_at = NOW()
            WHERE patient_id = :patient_id
        ");
        $stmt->execute([
            'status' => $status,
            'user_id' => $doctor_id,
            'patient_id' => $patient_id
        ]);
        $stmt = $conn->prepare("
            INSERT INTO notifications (sender_id, receiver_id, message, type, patient_id)
            SELECT :user_id, p.user_id, :message, 'history_update', :patient_id
            FROM patients p WHERE p.patient_id = :patient_id
        ");
        $stmt->execute([
            'user_id' => $doctor_id,
            'message' => "Diagnosis status updated to $status",
            'patient_id' => $patient_id
        ]);
        $success = "Diagnosis status updated to $status!";
    } catch (PDOException $e) {
        $error = "Error updating status: " . $e->getMessage();
        file_put_contents('../debug.log', "Error updating diagnosis status in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
    }
}

// Fetch current diagnosis status
try {
    $stmt = $conn->prepare("
        SELECT status FROM medical_history 
        WHERE patient_id = :patient_id 
        ORDER BY created_at DESC LIMIT 1
    ");
    $stmt->execute(['patient_id' => $patient_id]);
    $current_status = $stmt->fetchColumn() ?: 'Pending';
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Error fetching diagnosis status in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
    $current_status = 'Pending';
}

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
                INSERT INTO lab_results (patient_id, test_name, result, test_date, updated_by)
                VALUES (:patient_id, :test_name, :result, :test_date, :updated_by)
            ");
            $stmt->execute([
                'patient_id' => $patient_id,
                'test_name' => $test_name,
                'result' => $result,
                'test_date' => $test_date,
                'updated_by' => $doctor_id
            ]);
            $success = "Lab result added successfully!";
        } catch (PDOException $e) {
            $error = "Error adding lab result: " . $e->getMessage();
            file_put_contents('../debug.log', "Lab Result Insert Error in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
}

// Handle Edit and Delete for Lab Results
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_lab'])) {
    $lab_id = filter_input(INPUT_POST, 'lab_id', FILTER_VALIDATE_INT);
    $test_name = filter_var(trim($_POST['test_name']), FILTER_SANITIZE_SPECIAL_CHARS);
    $result = filter_var(trim($_POST['result']), FILTER_SANITIZE_SPECIAL_CHARS);
    $test_date = filter_var(trim($_POST['test_date']), FILTER_SANITIZE_SPECIAL_CHARS);

    $error = '';
    if (empty($test_name) || empty($result) || empty($test_date) || !$lab_id) {
        $error = "All fields are required.";
    }

    if (!$error) {
        try {
            $stmt = $conn->prepare("
                UPDATE lab_results 
                SET test_name = :test_name, result = :result, test_date = :test_date, updated_by = :updated_by 
                WHERE lab_id = :lab_id AND patient_id = :patient_id
            ");
            $stmt->execute([
                'test_name' => $test_name,
                'result' => $result,
                'test_date' => $test_date,
                'updated_by' => $doctor_id,
                'lab_id' => $lab_id,
                'patient_id' => $patient_id
            ]);
            $success = "Lab result updated successfully!";
        } catch (PDOException $e) {
            $error = "Error updating lab result: " . $e->getMessage();
            file_put_contents('../debug.log', "Lab Result Update Error in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_lab'])) {
    $lab_id = filter_input(INPUT_POST, 'lab_id', FILTER_VALIDATE_INT);

    if ($lab_id) {
        try {
            $stmt = $conn->prepare("
                DELETE FROM lab_results 
                WHERE lab_id = :lab_id AND patient_id = :patient_id
            ");
            $stmt->execute([
                'lab_id' => $lab_id,
                'patient_id' => $patient_id
            ]);
            $success = "Lab result deleted successfully!";
        } catch (PDOException $e) {
            $error = "Error deleting lab result: " . $e->getMessage();
            file_put_contents('../debug.log', "Lab Result Delete Error in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
}

// Fetch lab results (refresh after add/edit/delete)
try {
    $stmt = $conn->prepare("SELECT * FROM lab_results WHERE patient_id = :patient_id ORDER BY test_date DESC");
    $stmt->execute(['patient_id' => $patient_id]);
    $lab_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Error fetching lab results in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
    $lab_results = [];
}

// Medication Handling
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_medication'])) {
    $medication_name = filter_var(trim($_POST['medication_name']), FILTER_SANITIZE_SPECIAL_CHARS);
    $dosage = filter_var(trim($_POST['dosage']), FILTER_SANITIZE_SPECIAL_CHARS);
    $frequency = filter_var(trim($_POST['frequency']), FILTER_SANITIZE_SPECIAL_CHARS);
    $duration = filter_var(trim($_POST['duration']), FILTER_SANITIZE_SPECIAL_CHARS);

    $error = '';
    if (empty($medication_name) || empty($dosage) || empty($frequency) || empty($duration)) {
        $error = "All fields are required.";
    }

    if (!$error) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO medicines (patient_id, doctor_id, medicine_name, dosage, duration, prescription_date, updated_by)
                VALUES (:patient_id, :doctor_id, :medicine_name, :dosage, :duration, :prescription_date, :updated_by)
            ");
            $stmt->execute([
                'patient_id' => $patient_id,
                'doctor_id' => $doctor_db_id,
                'medicine_name' => $medication_name,
                'dosage' => $dosage . ' - ' . $frequency,
                'duration' => $duration,
                'prescription_date' => date('Y-m-d'),
                'updated_by' => $doctor_id
            ]);
            $success = "Medication added successfully!";
        } catch (PDOException $e) {
            $error = "Error adding medication: " . $e->getMessage();
            file_put_contents('../debug.log', "Medication Insert Error in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
}

// Fetch medications
try {
    $stmt = $conn->prepare("SELECT * FROM medicines WHERE patient_id = :patient_id ORDER BY prescription_date DESC");
    $stmt->execute(['patient_id' => $patient_id]);
    $medications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Error fetching medications in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
    $medications = [];
}

// Prescription Handling
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_prescription'])) {
    $drug_name = filter_var(trim($_POST['drug_name']), FILTER_SANITIZE_SPECIAL_CHARS);
    $dosage = filter_var(trim($_POST['dosage']), FILTER_SANITIZE_SPECIAL_CHARS);
    $instructions = filter_var(trim($_POST['instructions']), FILTER_SANITIZE_SPECIAL_CHARS);

    $error = '';
    if (empty($drug_name) || empty($dosage) || empty($instructions)) {
        $error = "All fields are required.";
    }

    if (!$error) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO medicines (patient_id, doctor_id, medicine_name, dosage, duration, prescription_date, updated_by)
                VALUES (:patient_id, :doctor_id, :medicine_name, :dosage, :duration, :prescription_date, :updated_by)
            ");
            $stmt->execute([
                'patient_id' => $patient_id,
                'doctor_id' => $doctor_db_id,
                'medicine_name' => $drug_name,
                'dosage' => $dosage,
                'duration' => $instructions,
                'prescription_date' => date('Y-m-d'),
                'updated_by' => $doctor_id
            ]);
            $success = "Prescription added successfully!";
        } catch (PDOException $e) {
            $error = "Error adding prescription: " . $e->getMessage();
            file_put_contents('../debug.log', "Prescription Insert Error in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
}

// Fetch prescriptions (using medicines table as per your schema)
try {
    $stmt = $conn->prepare("SELECT * FROM medicines WHERE patient_id = :patient_id ORDER BY prescription_date DESC");
    $stmt->execute(['patient_id' => $patient_id]);
    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Error fetching prescriptions in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
    $prescriptions = [];
}

// Clinical Notes Handling
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_notes'])) {
    $notes = filter_var(trim($_POST['notes']), FILTER_SANITIZE_SPECIAL_CHARS);
    $notes_date = filter_var(trim($_POST['notes_date']), FILTER_SANITIZE_SPECIAL_CHARS);

    $error = '';
    if (empty($notes) || empty($notes_date)) {
        $error = "All fields are required.";
    }

    if (!$error) {
        try {
            $stmt = $conn->prepare("
                INSERT INTO medical_history (patient_id, doctor_id, visit_date, symptoms, created_at, updated_by)
                VALUES (:patient_id, :doctor_id, :visit_date, :symptoms, NOW(), :updated_by)
            ");
            $stmt->execute([
                'patient_id' => $patient_id,
                'doctor_id' => $doctor_db_id,
                'visit_date' => $notes_date,
                'symptoms' => $notes,
                'updated_by' => $doctor_id
            ]);
            $success = "Clinical notes added successfully!";
        } catch (PDOException $e) {
            $error = "Error adding clinical notes: " . $e->getMessage();
            file_put_contents('../debug.log', "Clinical Notes Insert Error in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
}

// Fetch clinical notes (using medical_history table as per your schema)
try {
    $stmt = $conn->prepare("SELECT history_id AS note_id, symptoms AS notes, visit_date AS notes_date FROM medical_history WHERE patient_id = :patient_id ORDER BY visit_date DESC");
    $stmt->execute(['patient_id' => $patient_id]);
    $clinical_notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Error fetching clinical notes in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
    $clinical_notes = [];
}

// Fetch recent appointments for the patient
try {
    $stmt = $conn->prepare("
        SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.specialty, a.status
        FROM appointments a
        WHERE a.patient_id = :patient_id AND a.doctor_id = :doctor_id
        ORDER BY a.appointment_date DESC
        LIMIT 5
    ");
    $stmt->execute(['patient_id' => $patient_id, 'doctor_id' => $doctor_db_id]);
    $recent_appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('../debug.log', "Error fetching recent appointments in patient_profile.php: " . $e->getMessage() . "\n", FILE_APPEND);
    $recent_appointments = [];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Profile - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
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

        .profile-pic {
            max-width: 150px;
            border-radius: 50%;
            border: 3px solid #3788df;
            margin-bottom: 15px;
            transition: transform 0.3s;
        }

        .profile-pic:hover {
            transform: scale(1.05);
        }

        .drop-zone {
            border: 2px dashed #3788df;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            border-radius: 8px;
            background: #f8f9fa;
            transition: background 0.2s;
        }

        .drop-zone.dragover {
            background: #e1f0ff;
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

        #cropModal .modal-dialog {
            max-width: 800px;
        }

        #cropper-container {
            max-height: 400px;
            overflow: auto;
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
        <a href="../medical-history/history.php?patient_id=<?php echo $patient_id; ?>"><i class="fas fa-notes-medical me-2"></i>Medical History</a>
        <a href="laboratory.php?patient_id=<?php echo $patient_id; ?>"><i class="fas fa-vial me-2"></i>Lab Results</a>
        <a href="../medical-history/medicines.php?patient_id=<?php echo $patient_id; ?>"><i class="fas fa-pills me-2"></i>Medicines</a>
        <a href="doctor_patients.php"><i class="fas fa-users me-2"></i>My Patients</a>
        <a href="../login/doctor_dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Back to Dashboard</a>
        <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </div>

    <!-- Navbar -->
    <nav class="navbar">
        <button class="btn btn-light" id="toggleSidebar">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="mb-0"><?php echo APP_NAME; ?> - Patient Profile</h1>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container">
            <h2>Patient Profile: <?php echo htmlspecialchars($patient_name); ?></h2>
            <p>Doctor: <?php echo htmlspecialchars($doctor_name); ?></p>
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php elseif (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Patient Details and Profile Picture -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 text-center">
                            <?php if (!empty($patient['profile_picture'])): ?>
                                <img src="../<?php echo htmlspecialchars($patient['profile_picture']); ?>" class="profile-pic" alt="Profile Picture" data-bs-toggle="tooltip" title="Click to view full size" onclick="window.open(this.src, '_blank')">
                            <?php else: ?>
                                <p>No profile picture available.</p>
                            <?php endif; ?>
                            <form id="profilePicForm" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="patient_id" value="<?php echo $patient_id; ?>">
                                <div class="drop-zone" id="dropZone">
                                    <p>Drag & drop profile picture or click to select (JPEG, PNG, max 5MB)</p>
                                    <input type="file" name="profile_picture" id="fileInput" accept="image/jpeg,image/png" style="display: none;">
                                </div>
                                <button type="button" class="btn btn-primary mt-2" id="cropBtn" disabled>Crop & Upload</button>
                            </form>
                        </div>
                        <div class="col-md-8">
                            <h3>Patient Details</h3>
                            <p><strong>Full Name:</strong> <?php echo htmlspecialchars($patient['full_name']); ?></p>
                            <p><strong>Gender:</strong> <?php echo htmlspecialchars($patient['gender']); ?></p>
                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($patient['phone']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($patient['email']); ?></p>
                            <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($patient['dob']); ?></p>
                            <p><strong>Blood Group:</strong> <?php echo htmlspecialchars($patient['blood_group'] ?: 'Not specified'); ?></p>
                            <p><strong>Address:</strong> <?php echo htmlspecialchars($patient['town'] . ', ' . $patient['werada'] . ', ' . $patient['home_no']); ?></p>
                            <p><strong>Additional Address:</strong> <?php echo htmlspecialchars($patient['additional_address'] ?: 'N/A'); ?></p>
                            <p><strong>Registration Date:</strong> <?php echo htmlspecialchars($patient['registration_date']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Medical Overview -->
            <div class="card mb-4">
                <div class="card-body">
                    <h3>Medical Overview</h3>
                    <p><strong>Summary:</strong> <?php echo htmlspecialchars($patient['summary'] ?: 'No summary available.'); ?></p>
                    <p><strong>Last Visit:</strong> <?php echo htmlspecialchars($patient['last_visit'] ?: 'No visits recorded.'); ?></p>
                    <p><strong>Critical Notes:</strong> <?php echo htmlspecialchars($patient['critical_notes'] ?: 'No critical notes.'); ?></p>
                    <p><strong>Diagnosis Status:</strong> <?php echo htmlspecialchars($current_status); ?></p>
                </div>
            </div>

            <!-- Additional Patient Details Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <h3>Additional Patient Information</h3>
                    <form method="POST" id="additionalInfoForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="allergies" class="form-label">Allergies</label>
                                <textarea class="form-control" id="allergies" name="allergies" rows="3" placeholder="e.g., Penicillin, Peanuts"><?php echo htmlspecialchars($patient_details['allergies'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="chronic_conditions" class="form-label">Chronic Conditions</label>
                                <textarea class="form-control" id="chronic_conditions" name="chronic_conditions" rows="3" placeholder="e.g., Diabetes, Hypertension"><?php echo htmlspecialchars($patient_details['chronic_conditions'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="emergency_contact_name" class="form-label">Emergency Contact Name</label>
                                <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name" value="<?php echo htmlspecialchars($patient_details['emergency_contact_name'] ?? ''); ?>" placeholder="e.g., John Doe">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="emergency_contact_phone" class="form-label">Emergency Contact Phone</label>
                                <input type="tel" class="form-control" id="emergency_contact_phone" name="emergency_contact_phone" value="<?php echo htmlspecialchars($patient_details['emergency_contact_phone'] ?? ''); ?>" placeholder="e.g., +251912345678">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Save Additional Information</button>
                    </form>
                </div>
            </div>

            <!-- Diagnosis Status Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <h3>Update Diagnosis Status</h3>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="diagnosis_status" class="form-label">Status</label>
                            <select name="diagnosis_status" id="diagnosis_status" class="form-select" required>
                                <option value="Pending" <?php echo $current_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="Viewed" <?php echo $current_status === 'Viewed' ? 'selected' : ''; ?>>Viewed</option>
                                <option value="Diagnosed" <?php echo $current_status === 'Diagnosed' ? 'selected' : ''; ?>>Diagnosed</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </form>
                </div>
            </div>

            <!-- Recent Appointments Section -->
            <div class="card mb-4">
                <div class="card-body">
                    <h3>Recent Appointments</h3>
                    <table class="table table-striped">
                        <thead class="table-primary">
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Specialty</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_appointments)): ?>
                                <tr>
                                    <td colspan="4">No recent appointments found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_appointments as $appt): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($appt['appointment_date']); ?></td>
                                        <td><?php echo htmlspecialchars($appt['appointment_time']); ?></td>
                                        <td><?php echo htmlspecialchars($appt['specialty']); ?></td>
                                        <td><?php echo htmlspecialchars($appt['status']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tabs for Different Activities -->
            <ul class="nav nav-tabs" id="patientTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="overview-tab" data-bs-toggle="tab" href="#overview" role="tab">Overview</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="lab-results-tab" data-bs-toggle="tab" href="#lab-results" role="tab">Lab Results</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="medications-tab" data-bs-toggle="tab" href="#medications" role="tab">Medications</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="prescriptions-tab" data-bs-toggle="tab" href="#prescriptions" role="tab">Prescriptions</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="clinical-notes-tab" data-bs-toggle="tab" href="#clinical-notes" role="tab">Clinical Notes</a>
                </li>
            </ul>

            <div class="tab-content mt-3" id="patientTabsContent">
                <!-- Overview Tab -->
                <div class="tab-pane fade show active" id="overview" role="tabpanel">
                    <div class="card">
                        <div class="card-body">
                            <h3>Patient Overview</h3>
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($patient['full_name']); ?></p>
                            <p><strong>Gender:</strong> <?php echo htmlspecialchars($patient['gender']); ?></p>
                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($patient['phone']); ?></p>
                            <p><strong>Registration Date:</strong> <?php echo htmlspecialchars($patient['registration_date']); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Lab Results Tab -->
                <div class="tab-pane fade" id="lab-results" role="tabpanel">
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
                                                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editLabModal<?php echo $result['lab_id']; ?>">Edit</button>
                                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this lab result?');">
                                                        <input type="hidden" name="delete_lab" value="1">
                                                        <input type="hidden" name="lab_id" value="<?php echo $result['lab_id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                    </form>
                                                </td>
                                            </tr>

                                            <!-- Edit Lab Result Modal -->
                                            <div class="modal fade" id="editLabModal<?php echo $result['lab_id']; ?>" tabindex="-1" aria-labelledby="editLabModalLabel<?php echo $result['lab_id']; ?>" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="editLabModalLabel<?php echo $result['lab_id']; ?>">Edit Lab Result</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <form method="POST">
                                                                <input type="hidden" name="edit_lab" value="1">
                                                                <input type="hidden" name="lab_id" value="<?php echo $result['lab_id']; ?>">
                                                                <div class="mb-3">
                                                                    <label for="test_name" class="form-label">Test Name</label>
                                                                    <select name="test_name" id="test_name" class="form-select" required onchange="updateResultTemplate(this)">
                                                                        <option value="">Select Test</option>
                                                                        <?php foreach ($result_templates as $test => $template): ?>
                                                                            <option value="<?php echo htmlspecialchars($test); ?>" <?php echo $test === $result['test_name'] ? 'selected' : ''; ?>>
                                                                                <?php echo htmlspecialchars($test); ?>
                                                                            </option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label for="result" class="form-label">Result</label>
                                                                    <textarea name="result" id="result" class="form-control" rows="4" required><?php echo htmlspecialchars($result['result']); ?></textarea>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label for="test_date" class="form-label">Test Date</label>
                                                                    <input type="date" name="test_date" id="test_date" class="form-control" value="<?php echo $result['test_date']; ?>" required>
                                                                </div>
                                                                <button type="submit" class="btn btn-primary">Update Lab Result</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Medications Tab -->
                <div class="tab-pane fade" id="medications" role="tabpanel">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h3>Add Medication</h3>
                            <form method="POST">
                                <input type="hidden" name="add_medication" value="1">
                                <div class="mb-3">
                                    <label for="medication_name" class="form-label">Medication Name</label>
                                    <input type="text" name="medication_name" id="medication_name" class="form-control" required placeholder="e.g., Paracetamol">
                                </div>
                                <div class="mb-3">
                                    <label for="dosage" class="form-label">Dosage</label>
                                    <input type="text" name="dosage" id="dosage" class="form-control" required placeholder="e.g., 500 mg">
                                </div>
                                <div class="mb-3">
                                    <label for="frequency" class="form-label">Frequency</label>
                                    <input type="text" name="frequency" id="frequency" class="form-control" required placeholder="e.g., Twice daily">
                                </div>
                                <div class="mb-3">
                                    <label for="duration" class="form-label">Duration</label>
                                    <input type="text" name="duration" id="duration" class="form-control" required placeholder="e.g., 5 days">
                                </div>
                                <button type="submit" class="btn btn-primary">Add Medication</button>
                            </form>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-body">
                            <h3>Medications History</h3>
                            <table class="table table-striped">
                                <thead class="table-primary">
                                    <tr>
                                        <th>Medication Name</th>
                                        <th>Dosage</th>
                                        <th>Duration</th>
                                        <th>Prescription Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($medications)): ?>
                                        <tr>
                                            <td colspan="5">No medications found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($medications as $med): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($med['medicine_name']); ?></td>
                                                <td><?php echo htmlspecialchars($med['dosage']); ?></td>
                                                <td><?php echo htmlspecialchars($med['duration']); ?></td>
                                                <td><?php echo htmlspecialchars($med['prescription_date']); ?></td>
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

                <!-- Prescriptions Tab -->
                <div class="tab-pane fade" id="prescriptions" role="tabpanel">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h3>Add Prescription</h3>
                            <form method="POST">
                                <input type="hidden" name="add_prescription" value="1">
                                <div class="mb-3">
                                    <label for="drug_name" class="form-label">Drug Name</label>
                                    <input type="text" name="drug_name" id="drug_name" class="form-control" required placeholder="e.g., Amoxicillin">
                                </div>
                                <div class="mb-3">
                                    <label for="dosage" class="form-label">Dosage</label>
                                    <input type="text" name="dosage" id="dosage" class="form-control" required placeholder="e.g., 500 mg">
                                </div>
                                <div class="mb-3">
                                    <label for="instructions" class="form-label">Instructions</label>
                                    <textarea name="instructions" id="instructions" class="form-control" rows="3" required placeholder="e.g., Take with food"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Add Prescription</button>
                            </form>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-body">
                            <h3>Prescriptions History</h3>
                            <table class="table table-striped">
                                <thead class="table-primary">
                                    <tr>
                                        <th>Drug Name</th>
                                        <th>Dosage</th>
                                        <th>Instructions</th>
                                        <th>Date Added</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($prescriptions)): ?>
                                        <tr>
                                            <td colspan="5">No prescriptions found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($prescriptions as $pres): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($pres['medicine_name']); ?></td>
                                                <td><?php echo htmlspecialchars($pres['dosage']); ?></td>
                                                <td><?php echo htmlspecialchars($pres['duration']); ?></td>
                                                <td><?php echo htmlspecialchars($pres['prescription_date']); ?></td>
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

                <!-- Clinical Notes Tab -->
                <div class="tab-pane fade" id="clinical-notes" role="tabpanel">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h3>Add Clinical Notes</h3>
                            <form method="POST">
                                <input type="hidden" name="add_notes" value="1">
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea name="notes" id="notes" class="form-control" rows="5" required placeholder="Enter clinical observations"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="notes_date" class="form-label">Date</label>
                                    <input type="date" name="notes_date" id="notes_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <button type="submit" class="btn btn-primary">Add Notes</button>
                            </form>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-body">
                            <h3>Clinical Notes History</h3>
                            <table class="table table-striped">
                                <thead class="table-primary">
                                    <tr>
                                        <th>Notes</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($clinical_notes)): ?>
                                        <tr>
                                            <td colspan="3">No clinical notes found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($clinical_notes as $note): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($note['notes']); ?></td>
                                                <td><?php echo htmlspecialchars($note['notes_date']); ?></td>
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

            <a href="../medical-history/index.php?patient_id=<?php echo $patient_id; ?>" class="btn btn-light mt-3">Back to Index</a>
        </div>
    </div>

    <!-- Cropper Modal -->
    <div class="modal fade" id="cropModal" tabindex="-1" aria-labelledby="cropModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cropModalLabel">Crop Profile Picture</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="cropper-container">
                        <img id="cropper-image" src="" alt="Image to crop">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="cropBtn">Crop & Upload</button>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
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

        // Profile Picture Upload with Cropper.js
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const cropBtn = document.getElementById('cropBtn');
        const cropModal = new bootstrap.Modal(document.getElementById('cropModal'));
        let cropper;

        if (dropZone && fileInput) {
            dropZone.addEventListener('click', () => fileInput.click());
            dropZone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropZone.classList.add('dragover');
            });
            dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
            dropZone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropZone.classList.remove('dragover');
                fileInput.files = e.dataTransfer.files;
                handleFileSelect();
            });
            fileInput.addEventListener('change', handleFileSelect);
        }

        function handleFileSelect() {
            const file = fileInput.files[0];
            if (file) {
                if (!['image/jpeg', 'image/png'].includes(file.type)) {
                    alert('Please select a JPEG or PNG image.');
                    fileInput.value = '';
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size must be less than 5MB.');
                    fileInput.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => {
                    const img = document.getElementById('cropper-image');
                    img.src = e.target.result;
                    cropModal.show();
                    if (cropper) cropper.destroy();
                    cropper = new Cropper(img, {
                        aspectRatio: 1,
                        viewMode: 1,
                        autoCropArea: 0.8,
                        responsive: true,
                    });
                    cropBtn.disabled = false;
                };
                reader.readAsDataURL(file);
            }
        }

        document.getElementById('cropBtn').addEventListener('click', () => {
            if (cropper) {
                cropper.getCroppedCanvas({
                    width: 150,
                    height: 150,
                }).toBlob((blob) => {
                    const formData = new FormData();
                    formData.append('profile_picture', blob, `patient_${<?php echo $patient_id; ?>}.jpg`);
                    formData.append('patient_id', <?php echo $patient_id; ?>);
                    fetch(window.location.href, {
                        method: 'POST',
                        body: formData,
                    }).then(response => {
                        if (response.ok) {
                            window.location.reload();
                        } else {
                            alert('Error uploading image.');
                        }
                    }).catch(error => {
                        alert('Network error: ' + error.message);
                    });
                    cropModal.hide();
                }, 'image/jpeg');
            }
        });

        // Tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
    </script>
</body>

</html>