<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// Check for database connection file
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found in " . __DIR__);
}
require 'db_connect.php';

// Define application name
define('APP_NAME', 'YANET Hospital');

// Log session details for debugging
file_put_contents('debug.log', "File: " . __FILE__ . " - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Restrict access to allowed roles
$allowed_roles = ['super_admin', 'admin', 'doctor', 'reception'];
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
    file_put_contents('debug.log', "Redirecting to login.php due to invalid role: " . ($_SESSION['role'] ?? 'none') . "\n", FILE_APPEND);
    header("Location: login.php");
    exit;
}

// Initialize variables for feedback messages
$success_message = '';
$error_message = '';

// Handle form submission for adding/editing/deleting doctors
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['role'] === 'super_admin') {
    $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
    $doctor_id = filter_input(INPUT_POST, 'doctor_id', FILTER_VALIDATE_INT) ?: null;

    try {
        // Validate inputs
        $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $full_name = filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_STRING);
        $specialty = filter_input(INPUT_POST, 'specialty', FILTER_SANITIZE_STRING);
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
        $branch_id = filter_input(INPUT_POST, 'branch_id', FILTER_VALIDATE_INT);

        // Additional validation
        if ($action === 'add' || $action === 'edit') {
            if (!$user_id || !$full_name || !$specialty || !$email || !$phone || !$branch_id) {
                throw new Exception("All fields are required.");
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid email format.");
            }
            if (!preg_match('/^[0-9]{6,15}$/', $phone)) {
                throw new Exception("Phone number must be 6-15 digits.");
            }
            // Check for unique email in doctors table (excluding current doctor for edit)
            $email_check_query = "SELECT doctor_id FROM doctors WHERE email = :email" . ($action === 'edit' ? " AND doctor_id != :doctor_id" : "");
            $stmt = $conn->prepare($email_check_query);
            $stmt->bindValue(':email', $email);
            if ($action === 'edit') {
                $stmt->bindValue(':doctor_id', $doctor_id, PDO::PARAM_INT);
            }
            $stmt->execute();
            if ($stmt->fetch()) {
                throw new Exception("Email is already in use by another doctor.");
            }
        }

        if ($action === 'add') {
            $stmt = $conn->prepare("INSERT INTO doctors (user_id, full_name, specialty, email, phone, branch_id) VALUES (:user_id, :full_name, :specialty, :email, :phone, :branch_id)");
            $stmt->execute([
                'user_id' => $user_id,
                'full_name' => $full_name,
                'specialty' => $specialty,
                'email' => $email,
                'phone' => $phone,
                'branch_id' => $branch_id
            ]);
            $success_message = "Doctor added successfully.";
        } elseif ($action === 'edit' && $doctor_id) {
            $stmt = $conn->prepare("UPDATE doctors SET user_id = :user_id, full_name = :full_name, specialty = :specialty, email = :email, phone = :phone, branch_id = :branch_id WHERE doctor_id = :doctor_id");
            $stmt->execute([
                'user_id' => $user_id,
                'full_name' => $full_name,
                'specialty' => $specialty,
                'email' => $email,
                'phone' => $phone,
                'branch_id' => $branch_id,
                'doctor_id' => $doctor_id
            ]);
            $success_message = "Doctor updated successfully.";
        } elseif ($action === 'delete' && $doctor_id) {
            $stmt = $conn->prepare("DELETE FROM doctors WHERE doctor_id = :doctor_id");
            $stmt->execute(['doctor_id' => $doctor_id]);
            $success_message = "Doctor deleted successfully.";
        } else {
            throw new Exception("Invalid action.");
        }

        file_put_contents('debug.log', "Doctor action $action successful for doctor_id: " . ($doctor_id ?? 'new') . "\n", FILE_APPEND);
    } catch (Exception $e) {
        $error_message = "Error: " . htmlspecialchars($e->getMessage());
        file_put_contents('debug.log', "Error in doctor action: " . $e->getMessage() . "\n", FILE_APPEND);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['role'] !== 'super_admin') {
    $error_message = "Unauthorized: Only super admins can perform this action.";
}

// Fetch all doctors, branches, and users
try {
    $stmt = $conn->prepare("
        SELECT d.doctor_id, d.user_id, d.full_name, d.specialty, d.email, d.phone, b.branch_name, u.username 
        FROM doctors d 
        JOIN branches b ON d.branch_id = b.branch_id 
        JOIN users u ON d.user_id = u.user_id
        ORDER BY d.full_name
    ");
    $stmt->execute();
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT branch_id, branch_name FROM branches ORDER BY branch_name");
    $stmt->execute();
    $branches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT user_id, username FROM users WHERE role = 'doctor' ORDER BY username");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching data: " . htmlspecialchars($e->getMessage());
    file_put_contents('debug.log', "Error fetching data: " . $e->getMessage() . "\n", FILE_APPEND);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Management - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        /* Base Styles with Smooth Transitions */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }

        body {
            font-family: 'Segoe UI', 'Roboto', sans-serif;
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }

        /* Header with Gradient Background */
        .nav-container {
            background: linear-gradient(135deg, #2a4869 0%, #1a365d 100%);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        .nav-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            animation: rotate 15s linear infinite;
        }

        @keyframes rotate {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        .nav-container img {
            height: 80px;
            width: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.5s ease;
        }

        .nav-container img:hover {
            transform: rotate(15deg);
        }

        .nav-container h1 {
            font-size: 1.8rem;
            font-weight: 600;
            background: linear-gradient(to right, #fff, #e0f2fe);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            position: relative;
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background-color: white;
            transition: width 0.3s ease;
        }

        .nav-links a:hover::after {
            width: 100%;
        }

        /* Main Container */
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
            animation: fadeIn 0.5s ease;
        }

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

        /* Form Styling */
        form {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #2a4869;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #2a4869;
            box-shadow: 0 0 0 3px rgba(42, 72, 105, 0.2);
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1rem;
        }

        /* Button Styling */
        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2a4869 0%, #1a365d 100%);
            color: white;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #1a365d 0%, #2a4869 100%);
            z-index: -1;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .btn-primary:hover::before {
            opacity: 1;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(42, 72, 105, 0.3);
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #a71d2a 100%);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(220, 53, 69, 0.3);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        /* Table Styling */
        .table-responsive {
            overflow-x: auto;
            margin-top: 2rem;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        thead {
            background: linear-gradient(135deg, #2a4869 0%, #1a365d 100%);
            color: white;
        }

        th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e9ecef;
        }

        tr:hover {
            background-color: rgba(42, 72, 105, 0.05);
        }

        /* Alert Messages */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
        }

        .alert-success {
            background-color: rgba(40, 167, 69, 0.1);
            border-left: 5px solid #28a745;
            color: #28a745;
        }

        .alert-danger {
            background-color: rgba(220, 53, 69, 0.1);
            border-left: 5px solid #dc3545;
            color: #dc3545;
        }

        .alert-info {
            background-color: rgba(23, 162, 184, 0.1);
            border-left: 5px solid #17a2b8;
            color: #17a2b8;
        }

        /* Modal Styling */
        .modal-content {
            border-radius: 12px;
            overflow: hidden;
            border: none;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .modal-header {
            background: linear-gradient(135deg, #2a4869 0%, #1a365d 100%);
            color: white;
            border-bottom: none;
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            border-top: none;
            background-color: #f8f9fa;
        }

        /* Form Validation */
        .was-validated .form-control:valid {
            border-color: #28a745;
        }

        .was-validated .form-control:invalid {
            border-color: #dc3545;
        }

        .invalid-feedback {
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .nav-container {
                flex-direction: column;
                align-items: flex-start;
                padding: 1rem;
            }

            .nav-links {
                margin-top: 1rem;
                flex-wrap: wrap;
            }

            .nav-links a {
                margin: 0.5rem 0;
            }

            .container {
                margin-top: 1rem;
            }
        }

        @media (max-width: 768px) {
            .form-group {
                margin-bottom: 1rem;
            }

            .btn {
                width: 100%;
                margin-bottom: 0.5rem;
            }

            .action-buttons {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
            }

            table {
                font-size: 0.875rem;
            }

            th,
            td {
                padding: 0.75rem;
            }
        }

        /* Accessibility Focus Styles */
        :focus {
            outline: 3px solid rgba(42, 72, 105, 0.5);
            outline-offset: 2px;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.05);
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(42, 72, 105, 0.5);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(42, 72, 105, 0.7);
        }
    </style>
</head>

<body>
    <header>
        <nav class="nav-container">
            <img src="images/logo.jpg" height="120px" width="120px" alt="Yanet Logo">
            <h1><?php echo APP_NAME; ?> - Doctor Management</h1>
            <div class="nav-links">
                <a href="<?php echo $_SESSION['role']; ?>_dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <div class="container">
        <h2>Manage Doctors</h2>

        <!-- Feedback Messages -->
        <?php if ($success_message): ?>
            <div class="alert alert-success success-message" role="alert">
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert alert-danger error-message" role="alert">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Add Doctor Form (Super Admin Only) -->
        <?php if ($_SESSION['role'] === 'super_admin'): ?>
            <form method="POST" class="mb-4" id="addDoctorForm" novalidate>
                <input type="hidden" name="action" value="add">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="user_id">Select Doctor User</label>
                            <select name="user_id" id="user_id" class="form-control" required>
                                <option value="">Select a user</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['user_id']; ?>"><?php echo htmlspecialchars($user['username']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a user.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" name="full_name" id="full_name" class="form-control" required maxlength="100">
                            <div class="invalid-feedback">Please enter a valid full name.</div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="specialty">Specialty</label>
                            <input type="text" name="specialty" id="specialty" class="form-control" required maxlength="50">
                            <div class="invalid-feedback">Please enter a specialty.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" name="email" id="email" class="form-control" required maxlength="100">
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="text" name="phone" id="phone" class="form-control" required pattern="[0-9]{6,15}" title="Phone number must be 6-15 digits">
                            <div class="invalid-feedback">Please enter a valid phone number (6-15 digits).</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="branch_id">Branch</label>
                            <select name="branch_id" id="branch_id" class="form-control" required>
                                <option value="">Select a branch</option>
                                <?php foreach ($branches as $branch): ?>
                                    <option value="<?php echo $branch['branch_id']; ?>"><?php echo htmlspecialchars($branch['branch_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a branch.</div>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Add Doctor</button>
            </form>
        <?php else: ?>
            <div class="alert alert-info">Only super admins can add or modify doctor profiles.</div>
        <?php endif; ?>

        <!-- Doctors Table -->
        <h3>Existing Doctors</h3>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Specialty</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Branch</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($doctors)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No doctors found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($doctors as $doctor): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($doctor['doctor_id']); ?></td>
                                <td><?php echo htmlspecialchars($doctor['username']); ?></td>
                                <td><?php echo htmlspecialchars($doctor['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($doctor['specialty']); ?></td>
                                <td><?php echo htmlspecialchars($doctor['email']); ?></td>
                                <td><?php echo htmlspecialchars($doctor['phone']); ?></td>
                                <td><?php echo htmlspecialchars($doctor['branch_name']); ?></td>
                                <td class="action-buttons">
                                    <?php if ($_SESSION['role'] === 'super_admin'): ?>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal" onclick="populateEditForm(<?php echo htmlspecialchars(json_encode($doctor, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>)">Edit</button>
                                        <form method="POST" action="" style="display:inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="doctor_id" value="<?php echo $doctor['doctor_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this doctor?')">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">View Only</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Modal (Super Admin Only) -->
    <?php if ($_SESSION['role'] === 'super_admin'): ?>
        <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">Edit Doctor</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" id="editDoctorForm" novalidate>
                        <div class="modal-body">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="doctor_id" id="edit_doctor_id">
                            <div class="form-group">
                                <label for="edit_user_id">Select Doctor User</label>
                                <select name="user_id" id="edit_user_id" class="form-control" required>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['user_id']; ?>"><?php echo htmlspecialchars($user['username']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Please select a user.</div>
                            </div>
                            <div class="form-group">
                                <label for="edit_full_name">Full Name</label>
                                <input type="text" name="full_name" id="edit_full_name" class="form-control" required maxlength="100">
                                <div class="invalid-feedback">Please enter a valid full name.</div>
                            </div>
                            <div class="form-group">
                                <label for="edit_specialty">Specialty</label>
                                <input type="text" name="specialty" id="edit_specialty" class="form-control" required maxlength="50">
                                <div class="invalid-feedback">Please enter a specialty.</div>
                            </div>
                            <div class="form-group">
                                <label for="edit_email">Email</label>
                                <input type="email" name="email" id="edit_email" class="form-control" required maxlength="100">
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>
                            <div class="form-group">
                                <label for="edit_phone">Phone</label>
                                <input type="text" name="phone" id="edit_phone" class="form-control" required pattern="[0-9]{6,15}" title="Phone number must be 6-15 digits">
                                <div class="invalid-feedback">Please enter a valid phone number (6-15 digits).</div>
                            </div>
                            <div class="form-group">
                                <label for="edit_branch_id">Branch</label>
                                <select name="branch_id" id="edit_branch_id" class="form-control" required>
                                    <?php foreach ($branches as $branch): ?>
                                        <option value="<?php echo $branch['branch_id']; ?>"><?php echo htmlspecialchars($branch['branch_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Please select a branch.</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Populate edit form
        function populateEditForm(doctor) {
            document.getElementById('edit_doctor_id').value = doctor.doctor_id;
            document.getElementById('edit_user_id').value = doctor.user_id;
            document.getElementById('edit_full_name').value = doctor.full_name;
            document.getElementById('edit_specialty').value = doctor.specialty;
            document.getElementById('edit_email').value = doctor.email;
            document.getElementById('edit_phone').value = doctor.phone;
            document.getElementById('edit_branch_id').value = doctor.branch_id;
        }

        // Client-side form validation for Add and Edit forms
        (function() {
            'use strict';
            const forms = document.querySelectorAll('#addDoctorForm, #editDoctorForm');
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>
</body>

</html>