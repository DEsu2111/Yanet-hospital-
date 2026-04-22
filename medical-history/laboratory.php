<?php

/**
 * Laboratory Results Management System
 * Handles viewing and managing laboratory test results for patients.
 */
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check database connection file
if (!file_exists('../db_connect.php')) {
    die("Error: Database connection file not found.");
}
require '../db_connect.php';

// Application constants
define('APP_NAME', 'Medical-History');
define('TESTS', [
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
]);

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Authentication
function checkAuthentication()
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../login.php");
        exit;
    }
    if ($_SESSION['role'] === 'reception') {
        header("Location: reception_assign_doctor.php");
        exit;
    }
    if (!in_array($_SESSION['role'], ['patient', 'doctor'])) {
        header("Location: ../login.php");
        exit;
    }
}
checkAuthentication();

// Doctor view handling
function handleDoctorView($conn)
{
    $is_doctor_viewing_as_patient = false;
    $effective_role = $_SESSION['role'];
    $effective_user_id = $_SESSION['user_id'];

    if (
        isset($_GET['as_patient']) && $_GET['as_patient'] == 1 &&
        isset($_SESSION['original_role']) && $_SESSION['original_role'] === 'doctor'
    ) {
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
        $stmt->execute([
            'patient_user_id' => $patient_user_id,
            'doctor_user_id' => $_SESSION['original_user_id']
        ]);
        if (!$stmt->fetch()) {
            die("You do not have permission to view this patient.");
        }
        $is_doctor_viewing_as_patient = true;
        $effective_role = 'patient';
        $effective_user_id = $patient_user_id;
    }

    $is_doctor = ($is_doctor_viewing_as_patient ||
        ($_SESSION['original_role'] ?? $_SESSION['role']) === 'doctor');

    return [
        'is_doctor_viewing_as_patient' => $is_doctor_viewing_as_patient,
        'effective_role' => $effective_role,
        'effective_user_id' => $effective_user_id,
        'is_doctor' => $is_doctor
    ];
}
$viewData = handleDoctorView($conn);
$is_doctor_viewing_as_patient = $viewData['is_doctor_viewing_as_patient'];
$effective_role = $viewData['effective_role'];
$effective_user_id = $viewData['effective_user_id'];
$is_doctor = $viewData['is_doctor'];

// Doctor information
function getDoctorInfo($conn, $is_doctor)
{
    $doctor_id = null;
    $doctor_name = '';
    if ($is_doctor) {
        $user_id = $_SESSION['original_user_id'] ?? $_SESSION['user_id'] ?? null;
        if ($user_id) {
            $stmt = $conn->prepare("SELECT doctor_id, full_name FROM doctors WHERE user_id = :user_id");
            $stmt->execute(['user_id' => $user_id]);
            $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$doctor) {
                die("Error: Doctor profile not found for this user.");
            }
            $doctor_id = $doctor['doctor_id'];
            $doctor_name = $doctor['full_name'];
        }
    }
    return ['doctor_id' => $doctor_id, 'doctor_name' => $doctor_name];
}
$doctorInfo = getDoctorInfo($conn, $is_doctor);
$doctor_id = $doctorInfo['doctor_id'];
$doctor_name = $doctorInfo['doctor_name'];

// Patient information
function getPatientInfo($conn, $patient_id, $effective_role, $doctor_id, $effective_user_id)
{
    $where_clause = ($effective_role === 'patient') ? "p.user_id = :user_id" : "p.assigned_doctor_id = :doctor_id";
    $params = ['patient_id' => $patient_id];
    $stmt = $conn->prepare("
        SELECT patient_id, full_name, dob, gender, phone, additional_address 
        FROM patients p 
        WHERE p.patient_id = :patient_id AND $where_clause
    ");
    if ($effective_role === 'patient') {
        $params['user_id'] = $effective_user_id;
    } else {
        $params['doctor_id'] = $doctor_id;
    }
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
$patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$patient_id) {
    die("Patient ID is required.");
}
$patient = getPatientInfo($conn, $patient_id, $effective_role, $doctor_id, $effective_user_id);
if (!$patient) {
    die("Patient not found or you don't have permission to view this patient's details.");
}
$patient_name = $patient['full_name'];

// Test information
function getTestInfo($conn, $patient_id, $doctor_name, $is_doctor)
{
    if (!$is_doctor) return [];
    try {
        $stmt = $conn->prepare("SELECT * FROM tests WHERE patient_id = :patient_id ORDER BY created_at DESC LIMIT 1");
        $stmt->execute(['patient_id' => $patient_id]);
        $test_info = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'test_date' => '',
            'report_date' => '',
            'physician' => '',
            'lab_id' => '',
            'doctor_name' => $doctor_name
        ];
        $test_info['test_date'] = $test_info['test_date'] ?? '';
        $test_info['report_date'] = $test_info['report_date'] ?? '';
        $test_info['physician'] = $test_info['physician'] ?? '';
        $test_info['lab_id'] = $test_info['lab_id'] ?? '';
        $test_info['doctor_name'] = $test_info['doctor_name'] ?? $doctor_name;
        return $test_info;
    } catch (PDOException $e) {
        error_log("Test info fetch error: " . $e->getMessage());
        return [
            'test_date' => '',
            'report_date' => '',
            'physician' => '',
            'lab_id' => '',
            'doctor_name' => $doctor_name
        ];
    }
}
$test_info = getTestInfo($conn, $patient_id, $doctor_name, $is_doctor);

// Lab results
function getLabResults($conn, $patient_id)
{
    try {
        $stmt = $conn->prepare("
            SELECT lr.*, u.full_name AS doctor_name 
            FROM lab_results lr
            LEFT JOIN users u ON lr.created_by = u.user_id
            WHERE lr.patient_id = :patient_id
            ORDER BY lr.test_date DESC
        ");
        $stmt->execute(['patient_id' => $patient_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching lab results: " . $e->getMessage());
        return [];
    }
}
$results = getLabResults($conn, $patient_id);

// Comments
function getComments($conn, $patient_id, $is_doctor)
{
    if (!$is_doctor) return '';
    $stmt = $conn->prepare("SELECT comments FROM lab_comments WHERE patient_id = :patient_id ORDER BY created_at DESC LIMIT 1");
    $stmt->execute(['patient_id' => $patient_id]);
    $comments = $stmt->fetchColumn() ?: "No comments available.";
    $_SESSION['lab_comments'] = $comments;
    return $comments;
}
$comments = getComments($conn, $patient_id, $is_doctor);

// Test result management
function addTestResult($conn, $patient_id, $test_data, $user_id)
{
    try {
        $stmt = $conn->prepare("
            INSERT INTO lab_results (
                patient_id, test_name, result, unit, reference_range,
                disease, test_date, doctor_note, created_by
            ) VALUES (
                :patient_id, :test_name, :result, :unit, :reference_range,
                :disease, :test_date, :doctor_note, :created_by
            )
        ");
        $stmt->execute([
            'patient_id' => $patient_id,
            'test_name' => $test_data['test_name'],
            'result' => $test_data['result'],
            'unit' => $test_data['unit'],
            'reference_range' => $test_data['reference_range'],
            'disease' => $test_data['disease'],
            'test_date' => $test_data['test_date'],
            'doctor_note' => $test_data['doctor_note'],
            'created_by' => $user_id
        ]);
        return $conn->lastInsertId();
    } catch (PDOException $e) {
        error_log("Error adding test result: " . $e->getMessage());
        return false;
    }
}

function updateTestResult($conn, $lab_id, $test_data)
{
    try {
        $stmt = $conn->prepare("
            UPDATE lab_results SET
                test_name = :test_name,
                result = :result,
                unit = :unit,
                reference_range = :reference_range,
                disease = :disease,
                test_date = :test_date,
                doctor_note = :doctor_note
            WHERE lab_id = :lab_id
        ");
        return $stmt->execute([
            'test_name' => $test_data['test_name'],
            'result' => $test_data['result'],
            'unit' => $test_data['unit'],
            'reference_range' => $test_data['reference_range'],
            'disease' => $test_data['disease'],
            'test_date' => $test_data['test_date'],
            'doctor_note' => $test_data['doctor_note'],
            'lab_id' => $lab_id
        ]);
    } catch (PDOException $e) {
        error_log("Error updating test result: " . $e->getMessage());
        return false;
    }
}

function deleteTestResult($conn, $lab_id, $patient_id)
{
    try {
        $stmt = $conn->prepare("
            DELETE FROM lab_results 
            WHERE lab_id = :lab_id AND patient_id = :patient_id
        ");
        return $stmt->execute([
            'lab_id' => $lab_id,
            'patient_id' => $patient_id
        ]);
    } catch (PDOException $e) {
        error_log("Error deleting test result: " . $e->getMessage());
        return false;
    }
}

// Test status calculation
function calculateStatus($testName, $result)
{
    if (empty($result)) return '';
    $test = array_filter(TESTS, fn($t) => $t['name'] === $testName);
    $test = reset($test) ?: null;
    if (!$test) return '';
    $value = (float)$result;
    if (!is_numeric($value)) return '';
    if ($value >= $test['min'] && $value <= $test['max']) return 'Normal';
    if ($value < $test['min']) return 'Low';
    return 'High';
}
$test_lookup = array_column(TESTS, null, 'name');

// Form handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        header('Content-Type: application/json');
        $response = ['success' => false, 'message' => ''];

        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $response['message'] = "Invalid CSRF token.";
            echo json_encode($response);
            exit;
        }

        try {
            switch ($_POST['action']) {
                case 'delete_lab':
                    $lab_id = filter_input(INPUT_POST, 'lab_id', FILTER_VALIDATE_INT);
                    if (!$lab_id) {
                        throw new Exception("Invalid lab result ID.");
                    }
                    if (deleteTestResult($conn, $lab_id, $patient_id)) {
                        $response['success'] = true;
                        $response['message'] = "Test result deleted successfully.";
                    } else {
                        $response['message'] = "Failed to delete test result.";
                    }
                    break;

                case 'save_comments':
                    $comments = filter_var(trim($_POST['comments'] ?? ''), FILTER_SANITIZE_SPECIAL_CHARS);
                    $stmt = $conn->prepare("
                        INSERT INTO lab_comments (patient_id, comments, created_by, created_at)
                        VALUES (:patient_id, :comments, :created_by, NOW())
                        ON DUPLICATE KEY UPDATE comments = :comments, created_by = :created_by, created_at = NOW()
                    ");
                    $stmt->execute([
                        'patient_id' => $patient_id,
                        'comments' => $comments,
                        'created_by' => $_SESSION['user_id']
                    ]);
                    $response['success'] = true;
                    $response['message'] = "Comments saved successfully.";
                    break;

                default:
                    $response['message'] = "Invalid action requested.";
                    break;
            }
        } catch (Exception $e) {
            $response['message'] = $e->getMessage();
            error_log("AJAX error: " . $e->getMessage());
        }

        echo json_encode($response);
        exit;
    } elseif (isset($_POST['submit_test'])) {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $_SESSION['error'] = "Invalid CSRF token.";
            header("Location: laboratory.php?patient_id=" . $patient_id);
            exit;
        }

        $test_data = [
            'test_name' => $_POST['test_name'] === 'Other' ? filter_var($_POST['custom_test_name'], FILTER_SANITIZE_SPECIAL_CHARS) : filter_var($_POST['test_name'], FILTER_SANITIZE_SPECIAL_CHARS),
            'result' => filter_var($_POST['result'], FILTER_SANITIZE_STRING),
            'unit' => filter_var($_POST['unit'], FILTER_SANITIZE_STRING),
            'reference_range' => filter_var($_POST['reference_range'], FILTER_SANITIZE_STRING),
            'disease' => filter_var($_POST['disease'], FILTER_SANITIZE_STRING),
            'test_date' => filter_var($_POST['test_date'], FILTER_SANITIZE_STRING),
            'doctor_note' => filter_var($_POST['doctor_note'], FILTER_SANITIZE_STRING)
        ];

        if (empty($test_data['test_name']) || empty($test_data['result']) || empty($test_data['test_date']) || empty($test_data['disease'])) {
            $_SESSION['error'] = "Please fill in all required fields.";
            header("Location: laboratory.php?patient_id=" . $patient_id);
            exit;
        }

        if (!DateTime::createFromFormat('Y-m-d', $test_data['test_date']) || strtotime($test_data['test_date']) > time()) {
            $_SESSION['error'] = "Valid test date is required and cannot be in the future.";
            header("Location: laboratory.php?patient_id=" . $patient_id);
            exit;
        }

        if (!is_numeric($test_data['result'])) {
            $_SESSION['error'] = "Result must be a numeric value.";
            header("Location: laboratory.php?patient_id=" . $patient_id);
            exit;
        }

        if (!empty($_POST['lab_id'])) {
            $lab_id = filter_input(INPUT_POST, 'lab_id', FILTER_VALIDATE_INT);
            if (updateTestResult($conn, $lab_id, $test_data)) {
                $_SESSION['success'] = "Test result updated successfully!";
            } else {
                $_SESSION['error'] = "Failed to update test result.";
            }
        } else {
            if (addTestResult($conn, $patient_id, $test_data, $_SESSION['user_id'])) {
                $_SESSION['success'] = "Test result added successfully!";
            } else {
                $_SESSION['error'] = "Failed to add test result.";
            }
        }

        header("Location: laboratory.php?patient_id=" . $patient_id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laboratory Results - <?= htmlspecialchars(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        /* Modern CSS for Laboratory Results Management System */

        /* Root variables for theming and consistency */
        :root {
            --primary: #2563eb;
            /* Vibrant blue */
            --secondary: #6b7280;
            /* Neutral gray */
            --success: #10b981;
            /* Emerald green */
            --danger: #ef4444;
            /* Bright red */
            --info: #3b82f6;
            /* Light blue */
            --background: #f9fafb;
            /* Light gray */
            --card-bg: #ffffff;
            /* White */
            --doctor-bg: #eff6ff;
            /* Light blue tint */
            --patient-bg: #f3f4f6;
            /* Light gray */
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
            --shadow-hover: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
            --border-radius: 0.5rem;
            --transition: all 0.2s ease-in-out;
            --font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        /* Reset and base styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-family);
            background: var(--background);
            color: #1f2937;
            line-height: 1.6;
            font-size: clamp(14px, 1.5vw, 16px);
            transition: background var(--transition);
        }

        body.doctor-view {
            background: var(--doctor-bg);
        }

        body.patient-view {
            background: var(--patient-bg);
        }

        /* Typography */
        h2,
        h3,
        h4 {
            font-weight: 600;
            color: #111827;
        }

        h2 {
            font-size: clamp(1.5rem, 3vw, 1.875rem);
        }

        h3 {
            font-size: clamp(1.25rem, 2.5vw, 1.5rem);
        }

        h4 {
            font-size: clamp(1rem, 2vw, 1.25rem);
        }

        /* Access badge */
        .access-badge {
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(8px);
            border-radius: var(--border-radius);
            padding: 0.5rem 1rem;
            box-shadow: var(--shadow);
            font-size: 0.875rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Read-only fields */
        .read-only-field {
            background: rgba(255, 255, 255, 0.7);
            border: 1px solid #e5e7eb;
            border-radius: 0.375rem;
            padding: 0.75rem;
            min-height: 2.5rem;
            display: flex;
            align-items: center;
            font-size: 0.875rem;
            color: #374151;
            transition: background var(--transition);
        }

        /* Doctor-only elements */
        .doctor-only {
            display: none;
        }

        .doctor-view .doctor-only {
            display: block;
        }

        /* Patient view restrictions */
        .patient-view .form-control,
        .patient-view .form-select,
        .patient-view button:not(.btn-back) {
            background: #e5e7eb !important;
            cursor: not-allowed;
            opacity: 0.7;
            pointer-events: none;
        }

        /* Status indicators */
        .status-normal {
            color: var(--success);
            font-weight: 600;
            text-align: center;
            text-transform: uppercase;
            font-size: 0.75rem;
        }

        .status-high {
            color: var(--danger);
            font-weight: 600;
            text-align: center;
            text-transform: uppercase;
            font-size: 0.75rem;
        }

        .status-low {
            color: var(--info);
            font-weight: 600;
            text-align: center;
            text-transform: uppercase;
            font-size: 0.75rem;
        }

        /* Cards */
        .card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: transform var(--transition), box-shadow var(--transition);
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary) 0%, #3b82f6 100%);
            color: white;
            padding: 1rem;
            font-weight: 600;
        }

        .result-card {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
        }

        /* Action buttons */
        .action-buttons {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            margin-top: 1.5rem;
        }

        .btn {
            border-radius: 0.375rem;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            font-weight: 500;
            transition: var(--transition);
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn-success {
            background: var(--success);
            border-color: var(--success);
        }

        .btn-danger {
            background: var(--danger);
            border-color: var(--danger);
        }

        .btn-info {
            background: var(--info);
            border-color: var(--info);
        }

        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
        }

        .btn-secondary {
            background: var(--secondary);
            border-color: var(--secondary);
        }

        /* Table */
        .table-responsive {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            background: #f3f4f6;
            font-weight: 600;
            padding: 1rem;
            font-size: 0.875rem;
            color: #374151;
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            font-size: 0.875rem;
        }

        .table-hover tbody tr:hover {
            background: rgba(0, 0, 0, 0.02);
        }

        /* Search container */
        .search-container {
            position: relative;
            width: 250px;
        }

        .search-results {
            position: absolute;
            top: calc(100% + 0.25rem);
            left: 0;
            right: 0;
            background: var(--card-bg);
            border: 1px solid #e5e7eb;
            border-radius: 0.375rem;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: var(--shadow);
        }

        .search-results div {
            padding: 0.5rem 1rem;
            cursor: pointer;
            font-size: 0.875rem;
            transition: background var(--transition);
        }

        .search-results div:hover {
            background: #f3f4f6;
        }

        /* Navigation */
        .navbar {
            background: linear-gradient(135deg, var(--primary) 0%, #1d4ed8 100%);
            box-shadow: var(--shadow);
            padding: 0.75rem 1rem;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
        }

        .navbar-brand img {
            border-radius: 50%;
            object-fit: cover;
        }

        /* Alerts */
        .alert {
            border-radius: 0.375rem;
            padding: 1rem;
            font-size: 0.875rem;
            margin-bottom: 1.5rem;
        }

        /* Modal */
        .modal-content {
            border-radius: var(--border-radius);
            border: none;
            box-shadow: var(--shadow-hover);
        }

        .modal-header {
            background: var(--primary);
            color: white;
            border-top-left-radius: var(--border-radius);
            border-top-right-radius: var(--border-radius);
            padding: 1rem 1.5rem;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid #e5e7eb;
        }

        /* Form elements */
        .form-control,
        .form-select {
            border-radius: 0.375rem;
            padding: 0.75rem;
            font-size: 0.875rem;
            border: 1px solid #d1d5db;
            transition: border-color var(--transition);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .form-label {
            font-weight: 500;
            font-size: 0.875rem;
            color: #374151;
        }

        /* Footer */
        footer {
            background: #1f2937;
            color: white;
            padding: 1.5rem;
            text-align: center;
            font-size: 0.875rem;
            margin-top: 2rem;
        }

        /* Responsive design */
        @media (max-width: 1024px) {
            .search-container {
                width: 200px;
            }

            .action-buttons {
                flex-direction: column;
                gap: 0.5rem;
            }
        }

        @media (max-width: 768px) {
            .table-responsive {
                font-size: 0.75rem;
            }

            .table th,
            .table td {
                padding: 0.5rem;
            }

            .access-badge {
                font-size: 0.75rem;
                padding: 0.4rem 0.8rem;
            }

            .card-header {
                padding: 0.75rem;
            }

            .read-only-field {
                padding: 0.5rem;
                font-size: 0.75rem;
            }

            .search-container {
                width: 100%;
                margin-bottom: 1rem;
            }
        }

        @media (max-width: 576px) {
            h2 {
                font-size: 1.25rem;
            }

            h3 {
                font-size: 1rem;
            }

            .btn {
                font-size: 0.75rem;
                padding: 0.5rem 0.75rem;
            }

            .navbar-brand {
                font-size: 0.875rem;
            }

            .navbar-brand img {
                height: 28px;
            }

            .modal-body {
                padding: 1rem;
            }
        }
    </style>
</head>

<body class="<?= $is_doctor ? 'doctor-view' : 'patient-view' ?>">
    <span class="badge bg-<?= $is_doctor ? 'primary' : 'success' ?> p-2 access-badge">
        <i class="bi bi-person-badge"></i>
        <?= $is_doctor ? 'Doctor View' : 'Patient View' ?>
    </span>

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="../images/yanet2.jpg" height="40" class="d-inline-block align-top rounded-circle me-2" alt="Logo">
                <?= htmlspecialchars(APP_NAME) ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php
                    $nav_params = "patient_id=" . htmlspecialchars($patient_id);
                    if ($is_doctor_viewing_as_patient) {
                        $nav_params .= "&as_patient=1&patient_user_id=" . htmlspecialchars($effective_user_id);
                    }
                    ?>
                    <li class="nav-item"><a class="nav-link" href="../index.php"><i class="bi bi-house-door"></i> Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="../appointments.php"><i class="bi bi-calendar-check"></i> Appointments</a></li>
                    <li class="nav-item"><a class="nav-link" href="overview.php?<?= $nav_params ?>"><i class="bi bi-clipboard-pulse"></i> Overview</a></li>
                    <li class="nav-item"><a class="nav-link" href="history.php?<?= $nav_params ?>"><i class="bi bi-clock-history"></i> History</a></li>
                    <li class="nav-item"><a class="nav-link active" href="laboratory.php?<?= $nav_params ?>"><i class="bi bi-droplet"></i> Lab Results</a></li>
                    <li class="nav-item"><a class="nav-link" href="medicines.php?<?= $nav_params ?>"><i class="bi bi-capsule"></i> Medicines</a></li>
                </ul>
                <a href="../logout.php" class="btn btn-outline-light"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Laboratory Results for <?= htmlspecialchars($patient_name) ?></h2>
            <a href="../medical-history.php?patient_id=<?= htmlspecialchars($patient_id) ?>" class="btn btn-outline-secondary btn-back">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']) ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']) ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if ($is_doctor): ?>
            <div class="card mb-4" id="formContainer">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Lab Test Result Form</h3>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Patient Name</label>
                                <input type="text" id="patientName" class="form-control" value="<?= htmlspecialchars($patient['full_name']) ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Patient ID</label>
                                <input type="text" id="patientId" class="form-control" value="PT-<?= htmlspecialchars($patient_id) ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Date of Birth</label>
                                <input type="date" id="dob" class="form-control" value="<?= htmlspecialchars($patient['dob'] ?? '') ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Gender</label>
                                <input type="text" id="gender" class="form-control" value="<?= htmlspecialchars($patient['gender'] ?? '') ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Contact</label>
                                <input type="text" id="contact" class="form-control" value="<?= htmlspecialchars($patient['phone'] ?? '') ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <input type="text" id="address" class="form-control" value="<?= htmlspecialchars($patient['additional_address'] ?? '') ?>" readonly>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Test Information</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Test Date</label>
                            <input type="date" id="testDate" class="form-control" value="<?= htmlspecialchars($test_info['test_date']) ?>" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Report Date</label>
                            <input type="date" id="reportDate" class="form-control" value="<?= htmlspecialchars($test_info['report_date']) ?>" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Physician</label>
                            <input type="text" id="physician" class="form-control" value="<?= htmlspecialchars($test_info['physician']) ?>" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Lab ID</label>
                            <input type="text" id="labId" class="form-control" value="<?= htmlspecialchars($test_info['lab_id']) ?>" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Doctor Name</label>
                            <input type="text" id="doctorName" class="form-control" value="<?= htmlspecialchars($test_info['doctor_name']) ?>" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Current Date/Time</label>
                            <input type="datetime-local" id="currentDateTime" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" readonly>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header bg-<?= $is_doctor ? 'primary' : 'success' ?> text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="mb-0">Test Results</h3>
                    <?php if ($is_doctor): ?>
                        <div class="search-container">
                            <input type="text" id="testSearch" class="form-control" placeholder="Search Test Name...">
                            <div class="search-results" id="searchResults"></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($results)): ?>
                    <div class="alert alert-info text-center">
                        No lab results available. Please check back later.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Test Name</th>
                                    <th>Result</th>
                                    <th>Unit</th>
                                    <th>Reference Range</th>
                                    <th>Disease Type</th>
                                    <th>Status</th>
                                    <th>Test Date</th>
                                    <th>Doctor</th>
                                    <?php if ($is_doctor): ?>
                                        <th>Actions</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody id="resultsBody">
                                <?php foreach ($results as $result): ?>
                                    <?php
                                    $status = isset($test_lookup[$result['test_name']]) ?
                                        calculateStatus($result['test_name'], $result['result']) : '';
                                    ?>
                                    <tr data-lab-id="<?= htmlspecialchars($result['lab_id'] ?? '') ?>">
                                        <td>
                                            <div class="read-only-field">
                                                <?= htmlspecialchars($result['test_name']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="read-only-field">
                                                <?= htmlspecialchars($result['result']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="read-only-field">
                                                <?= htmlspecialchars($result['unit'] ?? '') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="read-only-field">
                                                <?= htmlspecialchars($result['reference_range'] ?? '') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="read-only-field">
                                                <?= htmlspecialchars($result['disease'] ?? '') ?>
                                            </div>
                                        </td>
                                        <td class="fw-bold text-center <?= $status ? 'status-' . strtolower($status) : '' ?>">
                                            <?= $status ?>
                                        </td>
                                        <td>
                                            <div class="read-only-field">
                                                <?= htmlspecialchars($result['test_date']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="read-only-field">
                                                <?= htmlspecialchars($result['doctor_name'] ?? 'N/A') ?>
                                            </div>
                                        </td>
                                        <?php if ($is_doctor): ?>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-outline-primary"
                                                        onclick="editTestResult('<?= $result['lab_id'] ?>')">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger"
                                                        onclick="deleteRow(this)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <?php if ($is_doctor): ?>
                    <div class="action-buttons">
                        <button class="btn btn-success" onclick="addRow()">
                            <i class="bi bi-plus-circle"></i> Add Test
                        </button>
                        <button class="btn btn-info" onclick="downloadPDF()">
                            <i class="bi bi-download"></i> Download PDF
                        </button>
                        <button class="btn btn-secondary" onclick="printForm()">
                            <i class="bi bi-printer"></i> Print Form
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($is_doctor): ?>
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h4 class="mb-0">Doctor's Notes</h4>
                        </div>
                        <div class="card-body">
                            <textarea id="doctorNotes" class="form-control" rows="4"><?= htmlspecialchars($results[0]['doctor_note'] ?? 'No notes available.') ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h4 class="mb-0">Comments</h4>
                        </div>
                        <div class="card-body">
                            <textarea id="comments" class="form-control" rows="4"><?= htmlspecialchars($comments) ?></textarea>
                            <div class="action-buttons mt-3">
                                <button class="btn btn-primary" onclick="saveComments()">
                                    <i class="bi bi-save"></i> Save Comments
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Test Result Modal Form -->
        <div class="modal fade" id="testResultModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="testResultModalLabel">Add/Edit Test Result</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="laboratory.php?patient_id=<?= $patient_id ?>">
                        <div class="modal-body">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="lab_id" id="editLabId" value="">
                            <input type="hidden" name="submit_test" value="1">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Test Name *</label>
                                    <select class="form-select" name="test_name" id="testNameSelect" required onchange="updateTestFields()">
                                        <option value="">Select Test</option>
                                        <?php foreach (TESTS as $test): ?>
                                            <option value="<?= htmlspecialchars($test['name']) ?>"
                                                data-unit="<?= htmlspecialchars($test['unit']) ?>"
                                                data-range="<?= htmlspecialchars($test['range']) ?>">
                                                <?= htmlspecialchars($test['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="customTestNameContainer" style="display: none;">
                                    <label class="form-label">Custom Test Name *</label>
                                    <input type="text" class="form-control" name="custom_test_name" id="customTestName">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Result *</label>
                                    <input type="text" class="form-control" name="result" id="testResult" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Unit *</label>
                                    <input type="text" class="form-control" name="unit" id="testUnit" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Reference Range *</label>
                                    <input type="text" class="form-control" name="reference_range" id="testRange" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Disease Type *</label>
                                    <select class="form-select" name="disease" id="testDisease" required>
                                        <option value="">Select Disease</option>
                                        <option value="Anemia">Anemia</option>
                                        <option value="Infection">Infection</option>
                                        <option value="Diabetes">Diabetes</option>
                                        <option value="Cardiovascular">Cardiovascular</option>
                                        <option value="Thyroid Disorder">Thyroid Disorder</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Test Date *</label>
                                    <input type="date" class="form-control" name="test_date" id="testDateInput" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Doctor Note</label>
                                    <textarea class="form-control" name="doctor_note" id="doctorNote" rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save Test</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-4">
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const tests = <?= json_encode(TESTS) ?>;
        const patientId = <?= $patient_id ?>;

        <?php if ($is_doctor): ?>
            $(document).ready(function() {
                $('#testSearch').on('input', function() {
                    const query = $(this).val().toLowerCase();
                    const resultsDiv = $('#searchResults');
                    resultsDiv.empty();
                    if (query.length < 2) return;
                    const matches = tests.filter(test => test.name.toLowerCase().includes(query));
                    if (matches.length) {
                        matches.forEach(test => {
                            $('<div>').text(test.name).on('click', function() {
                                $('#testSearch').val(test.name);
                                resultsDiv.empty();
                                addRow(test);
                            }).appendTo(resultsDiv);
                        });
                    }
                });

                $(document).on('click', function(e) {
                    if (!$(e.target).closest('.search-container').length) {
                        $('#searchResults').empty();
                    }
                });
            });

            function updateTestFields() {
                const select = $('#testNameSelect');
                const selectedOption = select.find('option:selected');
                const unit = selectedOption.data('unit') || '';
                const range = selectedOption.data('range') || '';
                const isOther = select.val() === 'Other';

                $('#testUnit').val(unit);
                $('#testRange').val(range);
                $('#customTestNameContainer').toggle(isOther);
                if (isOther) {
                    $('#customTestName').prop('required', true);
                    $('#testUnit').val('');
                    $('#testRange').val('');
                } else {
                    $('#customTestName').prop('required', false);
                }
            }

            function addRow(test = null) {
                $('#testResultModalLabel').text('Add Test Result');
                $('#editLabId').val('');
                $('#testNameSelect').val(test ? test.name : '');
                $('#testResult').val('');
                $('#testUnit').val(test ? test.unit : '');
                $('#testRange').val(test ? test.range : '');
                $('#testDisease').val('');
                $('#testDateInput').val(new Date().toISOString().split('T')[0]);
                $('#doctorNote').val('');
                $('#customTestNameContainer').hide();
                $('#customTestName').val('').prop('required', false);
                new bootstrap.Modal(document.getElementById('testResultModal')).show();
            }

            function editTestResult(labId) {
                $.ajax({
                    url: `laboratory.php?patient_id=${patientId}`,
                    method: 'GET',
                    success: function() {
                        const row = $(`tr[data-lab-id="${labId}"]`);
                        const testName = row.find('td:eq(0) .read-only-field').text().trim();
                        const result = row.find('td:eq(1) .read-only-field').text().trim();
                        const unit = row.find('td:eq(2) .read-only-field').text().trim();
                        const range = row.find('td:eq(3) .read-only-field').text().trim();
                        const disease = row.find('td:eq(4) .read-only-field').text().trim();
                        const testDate = row.find('td:eq(6) .read-only-field').text().trim();
                        const doctorNote = $('#doctorNotes').val();

                        $('#testResultModalLabel').text('Edit Test Result');
                        $('#editLabId').val(labId);
                        $('#testNameSelect').val(tests.some(t => t.name === testName) ? testName : 'Other');
                        $('#customTestName').val(tests.some(t => t.name === testName) ? '' : testName);
                        $('#testResult').val(result);
                        $('#testUnit').val(unit);
                        $('#testRange').val(range);
                        $('#testDisease').val(disease);
                        $('#testDateInput').val(testDate);
                        $('#doctorNote').val(doctorNote);
                        $('#customTestNameContainer').toggle($('#testNameSelect').val() === 'Other');
                        new bootstrap.Modal(document.getElementById('testResultModal')).show();
                    }
                });
            }

            function deleteRow(button) {
                if (!confirm('Are you sure you want to delete this test result?')) return;
                const row = $(button).closest('tr');
                const labId = row.data('lab-id');
                $.ajax({
                    url: window.location.href,
                    method: 'POST',
                    data: {
                        action: 'delete_lab',
                        lab_id: labId,
                        patient_id: patientId,
                        csrf_token: '<?= $_SESSION['csrf_token'] ?>'
                    },
                    dataType: 'json',
                    success: function(response) {
                        showAlert(response.success ? 'success' : 'error', response.message);
                        if (response.success) row.remove();
                    },
                    error: function(xhr) {
                        showAlert('error', 'An error occurred: ' + (xhr.responseJSON?.message || xhr.statusText));
                    }
                });
            }

            function saveComments() {
                $.ajax({
                    url: window.location.href,
                    method: 'POST',
                    data: {
                        action: 'save_comments',
                        comments: $('#comments').val(),
                        patient_id: patientId,
                        csrf_token: '<?= $_SESSION['csrf_token'] ?>'
                    },
                    dataType: 'json',
                    success: function(response) {
                        showAlert(response.success ? 'success' : 'error', response.message);
                    },
                    error: function(xhr) {
                        showAlert('error', 'An error occurred: ' + (xhr.responseJSON?.message || xhr.statusText));
                    }
                });
            }

            function downloadPDF() {
                const element = document.getElementById('formContainer');
                const opt = {
                    margin: 0.5,
                    filename: `Lab_Result_PT-${patientId}.pdf`,
                    image: {
                        type: 'jpeg',
                        quality: 0.98
                    },
                    html2canvas: {
                        scale: 2
                    },
                    jsPDF: {
                        unit: 'in',
                        format: 'letter',
                        orientation: 'portrait'
                    }
                };
                html2pdf().set(opt).from(element).save();
            }

            function printForm() {
                window.print();
            }
        <?php endif; ?>

        function showAlert(type, message) {
            const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
            const alertDiv = $(`
                <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `);
            $('.container').prepend(alertDiv);
            setTimeout(() => alertDiv.alert('close'), 5000);
        }
    </script>
</body>

</html>