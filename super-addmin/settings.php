<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// Check for database connection file
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found in " . __DIR__);
}
require 'db_connect.php'; // Path: C:/xampp/htdocs/HMS-desu-y/

// Log session details for debugging
file_put_contents('debug.log', "File: " . __FILE__ . " - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

// Define application name
define('APP_NAME', 'YANET Hospital');

// Restrict access to super_admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    file_put_contents('debug.log', "Redirecting to login.php due to invalid role: " . ($_SESSION['role'] ?? 'none') . "\n", FILE_APPEND);
    header("Location: login.php");
    exit;
}

// Initialize feedback messages
$success_message = '';
$error_message = '';

// Handle form submission for settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
    $setting_key = filter_input(INPUT_POST, 'setting_key', FILTER_SANITIZE_STRING);
    $setting_value = filter_input(INPUT_POST, 'setting_value', FILTER_SANITIZE_STRING);

    try {
        // Validation
        if (!$setting_key || !$setting_value) {
            throw new Exception("Setting key and value are required.");
        }
        if (strlen($setting_key) > 100 || strlen($setting_value) > 255) {
            throw new Exception("Setting key or value exceeds maximum length.");
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $setting_key)) {
            throw new Exception("Setting key must contain only letters, numbers, or underscores.");
        }

        if ($action === 'add' || $action === 'edit') {
            $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (:key, :value) ON DUPLICATE KEY UPDATE setting_value = :value");
            $stmt->execute(['key' => $setting_key, 'value' => $setting_value]);
            $success_message = "Setting " . ($action === 'add' ? "added" : "updated") . " successfully.";
            file_put_contents('debug.log', "Setting $action successful: $setting_key = $setting_value\n", FILE_APPEND);
        } elseif ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM settings WHERE setting_key = :key");
            $stmt->execute(['key' => $setting_key]);
            $success_message = "Setting deleted successfully.";
            file_put_contents('debug.log', "Setting deleted: $setting_key\n", FILE_APPEND);
        } else {
            throw new Exception("Invalid action.");
        }
    } catch (Exception $e) {
        $error_message = "Error: " . htmlspecialchars($e->getMessage());
        file_put_contents('debug.log', "Error in setting action: " . $e->getMessage() . "\n", FILE_APPEND);
    }
}

// Fetch current settings
try {
    $stmt = $conn->prepare("SELECT setting_key, setting_value FROM settings ORDER BY setting_key");
    $stmt->execute();
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching settings: " . htmlspecialchars($e->getMessage());
    file_put_contents('debug.log', "Error fetching settings: " . $e->getMessage() . "\n", FILE_APPEND);
    $settings = [];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: rgb(69, 111, 153);
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100%;
            width: 250px;
            background: #2a4869;
            color: white;
            padding-top: 20px;
            transition: all 0.3s;
        }

        .sidebar .logo {
            text-align: center;
            padding: 15px;
        }

        .sidebar ul {
            list-style: none;
            padding: 0;
        }

        .sidebar ul li {
            padding: 10px 20px;
        }

        .sidebar ul li a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: background 0.2s;
        }

        .sidebar ul li a i {
            margin-right: 10px;
        }

        .sidebar ul li a:hover {
            background: #3788df;
            border-radius: 5px;
        }

        .content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
        }

        .form-section,
        .table-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .table-responsive {
            margin-top: 20px;
        }

        .action-buttons form {
            display: inline;
        }

        .error-message,
        .success-message {
            margin-bottom: 20px;
        }

        .modal-body .form-group {
            margin-bottom: 15px;
        }

        .toggle-btn {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1000;
            background: #3788df;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 5px;
        }

        footer {
            background: #234972;
            color: white;
            text-align: center;
            padding: 15px;
            margin-top: 30px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
                transform: translateX(-200px);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .content {
                margin-left: 0;
            }

            .toggle-btn {
                display: block;
            }
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <button class="toggle-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
    <div class="sidebar" id="sidebar">
        <div class="logo">
            <img src="images/yanet2.jpg" height="80px" width="80px" alt="YANET Hospital Logo">
            <h4><?php echo htmlspecialchars(APP_NAME); ?></h4>
        </div>


        <!-- Main Content -->
        <div class="content">
            <div class="container">
                <h2>Manage System Settings</h2>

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

                <!-- Add Setting Form -->
                <div class="form-section">
                    <h3>Add New Setting</h3>
                    <form method="POST" id="addSettingForm" novalidate>
                        <input type="hidden" name="action" value="add">
                        <div class="form-group">
                            <label for="setting_key">Setting Key</label>
                            <input type="text" name="setting_key" id="setting_key" class="form-control" required pattern="[a-zA-Z0-9_]+" maxlength="100" title="Only letters, numbers, or underscores allowed">
                            <div class="invalid-feedback">Please enter a valid setting key (letters, numbers, underscores).</div>
                        </div>
                        <div class="form-group">
                            <label for="setting_value">Setting Value</label>
                            <input type="text" name="setting_value" id="setting_value" class="form-control" required maxlength="255">
                            <div class="invalid-feedback">Please enter a valid setting value.</div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Setting</button>
                    </form>
                </div>

                <!-- Settings Table -->
                <div class="table-section">
                    <h3>Current Settings</h3>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Key</th>
                                    <th>Value</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($settings)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center">No settings found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($settings as $setting): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($setting['setting_key']); ?></td>
                                            <td><?php echo htmlspecialchars($setting['setting_value']); ?></td>
                                            <td class="action-buttons">
                                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal" onclick="populateEditForm(<?php echo htmlspecialchars(json_encode($setting, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>)"><i class="fas fa-edit"></i> Edit</button>
                                                <form method="POST" action="" style="display:inline;">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="setting_key" value="<?php echo htmlspecialchars($setting['setting_key']); ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this setting?')"><i class="fas fa-trash"></i> Delete</button>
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
        </div>

        <!-- Edit Modal -->
        <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">Edit Setting</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" id="editSettingForm" novalidate>
                        <div class="modal-body">
                            <input type="hidden" name="action" value="edit">
                            <input type="hidden" name="setting_key" id="edit_setting_key">
                            <div class="form-group">
                                <label for="edit_setting_key_display">Setting Key</label>
                                <input type="text" id="edit_setting_key_display" class="form-control" disabled>
                            </div>
                            <div class="form-group">
                                <label for="edit_setting_value">Setting Value</label>
                                <input type="text" name="setting_value" id="edit_setting_value" class="form-control" required maxlength="255">
                                <div class="invalid-feedback">Please enter a valid setting value.</div>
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

        <footer>
            <p>© 2025 <?php echo htmlspecialchars(APP_NAME); ?>. All rights reserved.</p>
            <p>Hawassa, Ethiopia</p>
        </footer>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            // Toggle sidebar on mobile
            function toggleSidebar() {
                document.getElementById('sidebar').classList.toggle('active');
            }

            // Populate edit form
            function populateEditForm(setting) {
                document.getElementById('edit_setting_key').value = setting.setting_key;
                document.getElementById('edit_setting_key_display').value = setting.setting_key;
                document.getElementById('edit_setting_value').value = setting.setting_value;
            }

            // Client-side form validation
            (function() {
                'use strict';
                const forms = document.querySelectorAll('#addSettingForm, #editSettingForm');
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