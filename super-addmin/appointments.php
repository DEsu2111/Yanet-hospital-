<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

// Configuration
define('APP_NAME', 'YANET Hospital');
define('DEBUG_LOG', 'debug.log');
define('BASE_DIR', dirname(__DIR__));

// Database connection
if (!file_exists(BASE_DIR . '/db_connect.php')) {
    die("Error: db_connect.php not found in " . BASE_DIR);
}
require BASE_DIR . '/db_connect.php';

// Log session details
file_put_contents(DEBUG_LOG, "File: " . __FILE__ . " - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Restrict access to super_admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    file_put_contents(DEBUG_LOG, "Redirecting to login.php due to invalid role: " . ($_SESSION['role'] ?? 'none') . "\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

// Initialize feedback messages
$success_message = '';
$error_message = '';

// Validate and sanitize input
function sanitize_input($input, $filter = FILTER_SANITIZE_STRING)
{
    return filter_var(trim($input), $filter);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize_input($_POST['action']);
    $notification_id = filter_input(INPUT_POST, 'notification_id', FILTER_VALIDATE_INT) ?: null;
    $receiver_id = filter_input(INPUT_POST, 'receiver_id', FILTER_VALIDATE_INT) ?: null;
    $message = sanitize_input($_POST['message']);
    $type = sanitize_input($_POST['type']);
    $patient_id = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT) ?: null;

    try {
        if ($action === 'send' || $action === 'edit') {
            if (!$receiver_id || !$message || !$type) {
                throw new Exception("Receiver, message, and type are required.");
            }
            if (!in_array($type, ['appointment', 'general', 'assignment'])) {
                throw new Exception("Invalid notification type.");
            }
            if (strlen($message) > 1000) {
                throw new Exception("Message exceeds maximum length of 1000 characters.");
            }
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE user_id = ?");
            $stmt->execute([$receiver_id]);
            if (!$stmt->fetch()) {
                throw new Exception("Invalid receiver ID.");
            }
            if ($patient_id) {
                $stmt = $conn->prepare("SELECT patient_id FROM patients WHERE patient_id = ?");
                $stmt->execute([$patient_id]);
                if (!$stmt->fetch()) {
                    throw new Exception("Invalid patient ID.");
                }
            }
        }

        if ($action === 'send') {
            $stmt = $conn->prepare("INSERT INTO notifications (sender_id, receiver_id, message, type, patient_id, is_read) VALUES (?, ?, ?, ?, ?, 0)");
            $stmt->execute([$_SESSION['user_id'], $receiver_id, $message, $type, $patient_id]);
            $success_message = "Notification sent successfully.";
            file_put_contents(DEBUG_LOG, "Notification sent: receiver_id=$receiver_id, type=$type\n", FILE_APPEND);
        } elseif ($action === 'edit' && $notification_id) {
            $stmt = $conn->prepare("UPDATE notifications SET receiver_id = ?, message = ?, type = ?, patient_id = ? WHERE notification_id = ?");
            $stmt->execute([$receiver_id, $message, $type, $patient_id, $notification_id]);
            $success_message = "Notification updated successfully.";
            file_put_contents(DEBUG_LOG, "Notification updated: notification_id=$notification_id\n", FILE_APPEND);
        } elseif ($action === 'delete' && $notification_id) {
            $stmt = $conn->prepare("DELETE FROM notifications WHERE notification_id = ?");
            $stmt->execute([$notification_id]);
            $success_message = "Notification deleted successfully.";
            file_put_contents(DEBUG_LOG, "Notification deleted: notification_id=$notification_id\n", FILE_APPEND);
        } else {
            throw new Exception("Invalid action.");
        }
    } catch (Exception $e) {
        $error_message = "Error: " . htmlspecialchars($e->getMessage());
        file_put_contents(DEBUG_LOG, "Error in notification action: " . $e->getMessage() . "\n", FILE_APPEND);
    }
}

// Fetch data
try {
    $stmt = $conn->prepare("
        SELECT 
            n.notification_id, n.sender_id, n.receiver_id, n.message, n.type, n.is_read, n.created_at, 
            u.username AS receiver_name, p.full_name AS patient_name
        FROM notifications n 
        LEFT JOIN users u ON n.receiver_id = u.user_id 
        LEFT JOIN patients p ON n.patient_id = p.patient_id
        ORDER BY n.created_at DESC
    ");
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT user_id, username FROM users WHERE role IN ('admin', 'doctor', 'reception') ORDER BY username");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT patient_id, full_name FROM patients ORDER BY full_name");
    $stmt->execute();
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching data: " . htmlspecialchars($e->getMessage());
    file_put_contents(DEBUG_LOG, "Error fetching data: " . $e->getMessage() . "\n", FILE_APPEND);
    $notifications = $users = $patients = [];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* General Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: all 0.3s ease-in-out;
        }

        body {
            font-family: 'Poppins', -apple-system, sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            color: #1f2937;
            line-height: 1.8;
            scroll-behavior: smooth;
            overflow-x: hidden;
        }

        /* CSS Variables */
        :root {
            --primary-bg: #f0f9ff;
            --navbar-bg: #1a3556;
            --accent-color: #2563eb;
            --text-color: #ffffff;
            --card-bg: #ffffff;
            --shadow: 0 6px 16px rgba(0, 0, 0, 0.1);
            --border-radius: 12px;
            --transition: all 0.3s ease;
            --hover-scale: scale(1.05);
        }

        /* Navbar */
        .navbar {
            position: sticky;
            top: 0;
            left: 0;
            width: 100%;
            background: linear-gradient(135deg, var(--navbar-bg) 0%, #2a4869 100%);
            color: var(--text-color);
            z-index: 1000;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            animation: slideInDown 0.8s ease-out;
        }

        @keyframes slideInDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .navbar-container {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 2rem;
        }

        .navbar .logo {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .navbar img {
            border-radius: 50%;
            border: 2px solid var(--text-color);
            transition: transform 0.5s ease;
        }

        .navbar img:hover {
            transform: rotate(360deg);
        }

        .navbar h4 {
            font-size: 1.5rem;
            font-weight: 600;
            background: linear-gradient(to right, #fff, #e0e7ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 1.5rem;
        }

        .nav-links li a {
            color: var(--text-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 1rem;
            position: relative;
        }

        .nav-links li a i {
            margin-right: 0.5rem;
            font-size: 1.1rem;
        }

        .nav-links li a::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--text-color);
            transition: width 0.3s ease;
        }

        .nav-links li a:hover::before,
        .nav-links li a:focus::before {
            width: 100%;
        }

        .nav-links li a:hover,
        .nav-links li a:focus {
            background: var(--accent-color);
            transform: translateY(-2px);
        }

        /* Toggle Button */
        .toggle-btn {
            display: none;
            background: var(--accent-color);
            color: var(--text-color);
            border: none;
            padding: 0.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.2rem;
        }

        .toggle-btn:hover {
            background: #1e40af;
            transform: rotate(180deg);
        }

        /* Main Content */
        .content {
            padding: 2rem 1.5rem;
            min-height: calc(100vh - 80px);
            animation: fadeInUp 1s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
        }

        /* Headings */
        h2,
        h3 {
            color: var(--navbar-bg);
            font-weight: 600;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        /* Form and Table Sections */
        .form-section,
        .table-section {
            background: var(--card-bg);
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 2.5rem;
            position: relative;
            overflow: hidden;
        }

        .form-section:hover,
        .table-section:hover {
            transform: var(--hover-scale);
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.75rem;
        }

        .form-group label {
            font-weight: 500;
            font-size: 1rem;
            color: var(--navbar-bg);
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-control,
        .form-control select,
        .form-control textarea {
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            padding: 0.85rem;
            font-size: 1rem;
            background: #f9fafb;
            width: 100%;
        }

        .form-control textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-control:focus,
        .form-control select:focus,
        .form-control textarea:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 10px rgba(37, 99, 235, 0.2);
            outline: none;
        }

        .invalid-feedback {
            color: #dc2626;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }

        /* Button Styles */
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 2rem;
            font-weight: 500;
            border: none;
            position: relative;
            overflow: hidden;
            z-index: 1;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent-color) 0%, var(--navbar-bg) 100%);
            color: var(--text-color);
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--navbar-bg) 0%, var(--accent-color) 100%);
            z-index: -1;
            opacity: 0;
        }

        .btn-primary:hover::before {
            opacity: 1;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(37, 99, 235, 0.3);
        }

        .btn-danger {
            background: #dc2626;
            color: var(--text-color);
        }

        .btn-danger:hover {
            background: #b91c1c;
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(220, 38, 38, 0.3);
        }

        .btn-secondary {
            background: #6b7280;
            color: var(--text-color);
        }

        .btn-secondary:hover {
            background: #4b5563;
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(107, 114, 128, 0.3);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        /* Alerts */
        .alert {
            border-radius: 0.75rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            animation: slideIn 0.5s ease;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
        }

        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Table Styles */
        .table-responsive {
            margin-top: 1.75rem;
            overflow-x: auto;
        }

        .table {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .table-dark th {
            background: var(--navbar-bg);
            color: var(--text-color);
            font-weight: 600;
        }

        .table th,
        .table td {
            padding: 1rem;
            font-size: 1rem;
            vertical-align: middle;
        }

        .table-hover tbody tr:hover {
            background: rgba(37, 99, 235, 0.1);
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        /* Modal Styles */
        .modal-content {
            border-radius: var(--border-radius);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
            background: var(--card-bg);
            animation: slideIn 0.5s ease;
        }

        .modal-backdrop {
            background: rgba(0, 0, 0, 0.7);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--accent-color) 0%, var(--navbar-bg) 100%);
            color: var(--text-color);
            border-top-left-radius: var(--border-radius);
            border-top-right-radius: var(--border-radius);
        }

        .modal-title {
            font-weight: 600;
        }

        .modal-body .form-group {
            margin-bottom: 1.25rem;
        }

        .modal-footer {
            border-top: none;
        }

        /* Footer */
        footer {
            background: linear-gradient(135deg, var(--navbar-bg) 0%, #2a4869 100%);
            color: var(--text-color);
            padding: 2rem;
            margin-top: 3rem;
            border-top: 3px solid var(--accent-color);
        }

        .footer-container {
            max-width: 1280px;
            margin: 0 auto;
            text-align: center;
            font-size: 1rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .navbar {
                padding: 1rem;
            }

            .navbar-container {
                flex-direction: column;
                align-items: flex-start;
            }

            .nav-links {
                display: none;
                flex-direction: column;
                width: 100%;
                gap: 0.5rem;
                padding: 1rem 0;
            }

            .nav-links.active {
                display: flex;
            }

            .toggle-btn {
                display: block;
                position: absolute;
                top: 1rem;
                right: 1rem;
            }

            .content {
                padding: 1.5rem 1rem;
            }

            .form-section,
            .table-section {
                padding: 1.5rem;
            }

            .table th,
            .table td {
                font-size: 0.9rem;
                padding: 0.75rem;
            }

            .action-buttons {
                flex-direction: column;
                gap: 0.3rem;
            }

            .action-buttons .btn {
                width: 100%;
                text-align: center;
            }
        }

        /* Accessibility */
        a:focus,
        button:focus,
        input:focus,
        select:focus,
        textarea:focus {
            outline: 3px solid var(--accent-color);
            outline-offset: 2px;
        }

        .nav-links li a:focus {
            background: var(--accent-color);
            transform: translateY(-2px);
        }
    </style>
</head>

<body>
    <!-- Top Navbar -->
    <nav class="navbar" id="navbar">
        <div class="navbar-container">
            <div class="logo">
                <img src="../images/logo.jpg" height="60" width="60" alt="YANET Hospital Logo">
                <h4><?php echo htmlspecialchars(APP_NAME); ?></h4>
            </div>
            <button class="toggle-btn" onclick="toggleNavbar()"><i class="fas fa-bars"></i></button>
            <ul class="nav-links">
                <li><a href="../super_admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="../super_admin/doctor-management.php"><i class="fas fa-user-md"></i> Doctor Management</a></li>
                <li><a href="../super_admin/user-management.php"><i class="fas fa-users"></i> User Management</a></li>
                <li><a href="../super_admin/appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                <li><a href="../super_admin/notifications.php"><i class="fas fa-bell"></i> Notifications</a></li>
                <li><a href="../super_admin/consultations.php"><i class="fas fa-stethoscope"></i> Consultations</a></li>
                <li><a href="../index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="../super_admin/settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="content">
        <div class="container">
            <h2>Manage Notifications</h2>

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

            <!-- Send Notification Form -->
            <div class="form-section">
                <h3>Send New Notification</h3>
                <form method="POST" id="sendNotificationForm" novalidate>
                    <input type="hidden" name="action" value="send">
                    <div class="form-group">
                        <label for="receiver_id">Receiver</label>
                        <select name="receiver_id" id="receiver_id" class="form-control" required>
                            <option value="">Select a receiver</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo htmlspecialchars($user['user_id']); ?>">
                                    <?php echo htmlspecialchars($user['username']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Please select a receiver.</div>
                    </div>
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea name="message" id="message" class="form-control" required maxlength="1000" rows="4"></textarea>
                        <div class="invalid-feedback">Please enter a message (max 1000 characters).</div>
                    </div>
                    <div class="form-group">
                        <label for="type">Type</label>
                        <select name="type" id="type" class="form-control" required>
                            <option value="general">General</option>
                            <option value="appointment">Appointment</option>
                            <option value="assignment">Assignment</option>
                        </select>
                        <div class="invalid-feedback">Please select a type.</div>
                    </div>
                    <div class="form-group">
                        <label for="patient_id">Patient (optional)</label>
                        <select name="patient_id" id="patient_id" class="form-control">
                            <option value="">Select a patient (optional)</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo htmlspecialchars($patient['patient_id']); ?>">
                                    <?php echo htmlspecialchars($patient['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Notification</button>
                </form>
            </div>

            <!-- Notifications Table -->
            <div class="table-section">
                <h3>Existing Notifications</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Message</th>
                                <th>Type</th>
                                <th>Read</th>
                                <th>Created At</th>
                                <th>Receiver</th>
                                <th>Patient</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($notifications)): ?>
                                <tr>
                                    <td colspan="8" class="text-center">No notifications found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($notifications as $notification): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($notification['notification_id']); ?></td>
                                        <td><?php echo htmlspecialchars(substr($notification['message'], 0, 50)) . (strlen($notification['message']) > 50 ? '...' : ''); ?></td>
                                        <td><?php echo htmlspecialchars(ucfirst($notification['type'])); ?></td>
                                        <td><?php echo $notification['is_read'] ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="fas fa-circle text-muted"></i>'; ?></td>
                                        <td><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($notification['created_at']))); ?></td>
                                        <td><?php echo htmlspecialchars($notification['receiver_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($notification['patient_name'] ?? 'N/A'); ?></td>
                                        <td class="action-buttons">
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal" onclick="populateEditForm(<?php echo htmlspecialchars(json_encode($notification, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="notification_id" value="<?php echo htmlspecialchars($notification['notification_id']); ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this notification?')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Notification</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="editNotificationForm" novalidate>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="notification_id" id="edit_notification_id">
                        <div class="form-group">
                            <label for="edit_receiver_id">Receiver</label>
                            <select name="receiver_id" id="edit_receiver_id" class="form-control" required>
                                <option value="">Select a receiver</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo htmlspecialchars($user['user_id']); ?>">
                                        <?php echo htmlspecialchars($user['username']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a receiver.</div>
                        </div>
                        <div class="form-group">
                            <label for="edit_message">Message</label>
                            <textarea name="message" id="edit_message" class="form-control" required maxlength="1000" rows="4"></textarea>
                            <div class="invalid-feedback">Please enter a message (max 1000 characters).</div>
                        </div>
                        <div class="form-group">
                            <label for="edit_type">Type</label>
                            <select name="type" id="edit_type" class="form-control" required>
                                <option value="general">General</option>
                                <option value="appointment">Appointment</option>
                                <option value="assignment">Assignment</option>
                            </select>
                            <div class="invalid-feedback">Please select a type.</div>
                        </div>
                        <div class="form-group">
                            <label for="edit_patient_id">Patient (optional)</label>
                            <select name="patient_id" id="edit_patient_id" class="form-control">
                                <option value="">Select a patient (optional)</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?php echo htmlspecialchars($patient['patient_id']); ?>">
                                        <?php echo htmlspecialchars($patient['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="footer-container">
            <p>© <?php echo date('Y'); ?> <?php echo htmlspecialchars(APP_NAME); ?>. All rights reserved.</p>
            <p>Hawassa, Ethiopia</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle navbar on mobile
        function toggleNavbar() {
            document.getElementById('navbar').classList.toggle('active');
        }

        // Populate edit form
        function populateEditForm(notification) {
            document.getElementById('edit_notification_id').value = notification.notification_id;
            document.getElementById('edit_receiver_id').value = notification.receiver_id || '';
            document.getElementById('edit_message').value = notification.message;
            document.getElementById('edit_type').value = notification.type;
            document.getElementById('edit_patient_id').value = notification.patient_id || '';
        }

        // Client-side form validation
        (function() {
            'use strict';
            const forms = document.querySelectorAll('#sendNotificationForm, #editNotificationForm');
            forms.forEach(form => {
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