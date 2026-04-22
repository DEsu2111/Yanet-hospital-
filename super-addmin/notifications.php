<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found in " . __DIR__);
}
require 'db_connect.php';
file_put_contents('debug.log', "File: " . __FILE__ . " - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

define('APP_NAME', 'YANET Hospital');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    file_put_contents('debug.log', "Redirecting to login.php due to invalid role\n", FILE_APPEND);
    header("Location: login.php");
    exit;
}

// Handle form submission for sending notifications
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'send') {
    $receiver_id = $_POST['receiver_id'] ?? null;
    $message = $_POST['message'] ?? '';
    $type = $_POST['type'] ?? 'general';
    $patient_id = $_POST['patient_id'] ?? null;

    try {
        $stmt = $conn->prepare("INSERT INTO notifications (sender_id, receiver_id, message, type, patient_id, is_read) VALUES (:sender_id, :receiver_id, :message, :type, :patient_id, 0)");
        $stmt->execute([
            'sender_id' => $_SESSION['user_id'],
            'receiver_id' => $receiver_id,
            'message' => $message,
            'type' => $type,
            'patient_id' => $patient_id
        ]);
        file_put_contents('debug.log', "Notification sent successfully\n", FILE_APPEND);
    } catch (PDOException $e) {
        file_put_contents('debug.log', "Error sending notification: " . $e->getMessage() . "\n", FILE_APPEND);
        die("Error sending notification: " . $e->getMessage());
    }
}

// Fetch all notifications for display
try {
    $stmt = $conn->prepare("SELECT n.notification_id, n.message, n.type, n.is_read, n.created_at, u.username AS receiver_name, p.full_name AS patient_name 
                            FROM notifications n 
                            LEFT JOIN users u ON n.receiver_id = u.user_id 
                            LEFT JOIN patients p ON n.patient_id = p.patient_id");
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('debug.log', "Error fetching notifications: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Error fetching notifications: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .nav-container {
            background: #2a4869;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: bold;
        }

        .nav-links a {
            color: white;
            margin: 0 15px;
            text-decoration: none;
        }

        .table {
            margin-top: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }
    </style>
</head>

<body>
    <header>
        <nav class="nav-container">
            <img src="images/logo.jpg" height="100px" width="100px" alt="YANET Hospital Logo">
            <h1><?php echo APP_NAME; ?> - Notifications</h1>
            <div class="nav-links">
                <a href="super_admin_dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <div class="container mt-4">
        <h2>Manage Notifications</h2>
        <form method="POST" class="mb-4">
            <input type="hidden" name="action" value="send">
            <div class="form-group">
                <label for="receiver_id">Receiver ID</label>
                <input type="text" name="receiver_id" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="message">Message</label>
                <textarea name="message" class="form-control" required></textarea>
            </div>
            <div class="form-group">
                <label for="type">Type</label>
                <select name="type" class="form-control" required>
                    <option value="appointment">Appointment</option>
                    <option value="general">General</option>
                    <option value="assignment">Assignment</option>
                </select>
            </div>
            <div class="form-group">
                <label for="patient_id">Patient ID (optional)</label>
                <input type="text" name="patient_id" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary">Send Notification</button>
        </form>

        <h3>Existing Notifications</h3>
        <table class="table table-striped">
            <thead>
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
                <?php foreach ($notifications as $notification): ?>
                    <tr>
                        <td><?php echo $notification['notification_id']; ?></td>
                        <td><?php echo htmlspecialchars($notification['message']); ?></td>
                        <td><?php echo $notification['type']; ?></td>
                        <td><?php echo $notification['is_read'] ? 'Yes' : 'No'; ?></td>
                        <td><?php echo $notification['created_at']; ?></td>
                        <td><?php echo $notification['receiver_name'] ?? 'N/A'; ?></td>
                        <td><?php echo $notification['patient_name'] ?? 'N/A'; ?></td>
                        <td>
                            <button class="btn btn-sm btn-primary">Edit</button>
                            <form method="POST" action="" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="notification_id" value="<?php echo $notification['notification_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>

</html>