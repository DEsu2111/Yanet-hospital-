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

// Get user_id for fetching notifications
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    die("Error: User ID not found in session.");
}

// Get patient_id from URL (if applicable)
$patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$patient_id && $_SESSION['role'] === 'patient') {
    // If patient_id isn't provided and the user is a patient, fetch their patient_id
    $stmt = $conn->prepare("SELECT patient_id FROM patients WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $user_id]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($patient) {
        $patient_id = $patient['patient_id'];
    }
}

// Mark a single notification as read
if (isset($_GET['mark_read']) && $_GET['mark_read']) {
    $notification_id = filter_input(INPUT_GET, 'mark_read', FILTER_VALIDATE_INT);
    if ($notification_id) {
        $stmt = $conn->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE id = :notification_id AND user_id = :user_id
        ");
        $stmt->execute([
            'notification_id' => $notification_id,
            'user_id' => $user_id
        ]);
        header("Location: notifications.php?" . http_build_query($_GET));
        exit;
    }
}

// Mark all notifications as read
if (isset($_GET['mark_all_read'])) {
    $stmt = $conn->prepare("
        UPDATE notifications 
        SET is_read = 1 
        WHERE user_id = :user_id AND is_read = 0
    ");
    $stmt->execute(['user_id' => $user_id]);
    header("Location: notifications.php?" . http_build_query($_GET));
    exit;
}

// Fetch notifications for the logged-in user
$stmt = $conn->prepare("
    SELECT id, message, created_at, is_read 
    FROM notifications 
    WHERE user_id = :user_id 
    ORDER BY created_at DESC
");
$stmt->execute(['user_id' => $user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count unread notifications
$unread_count = 0;
foreach ($notifications as $notification) {
    if ($notification['is_read'] == 0) {
        $unread_count++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../node_modules/bootstrap/dist/css/bootstrap.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }

        .nav-bar {
            background-color: #2a4869;
            color: white;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-bar img {
            border-radius: 50%;
        }

        .nav-bar a {
            color: white;
            margin-left: 15px;
            text-decoration: none;
        }

        .nav-bar a:hover {
            color: #ffd700;
        }

        .container {
            margin: 20px;
        }

        .table {
            background-color: white;
            border: 1px solid #ddd;
        }

        .table th,
        .table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }

        .unread {
            font-weight: bold;
            background-color: #fff3cd;
        }

        footer {
            background-color: #234972;
            color: white;
            text-align: center;
            padding: 10px;
            position: fixed;
            bottom: 0;
            width: 100%;
        }

        .btn-mark-read {
            padding: 5px 10px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            text-decoration: none;
        }

        .btn-mark-read:hover {
            background-color: #218838;
        }

        .btn-mark-all-read {
            padding: 8px 15px;
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 4px;
            text-decoration: none;
        }

        .btn-mark-all-read:hover {
            background-color: #c82333;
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
                $nav_params = $patient_id ? "patient_id=$patient_id" : '';
                if ($is_doctor_viewing_as_patient) {
                    $nav_params .= "&as_patient=1&patient_user_id=" . $_SESSION['user_id'];
                }
                ?>
                <a href="../index.php">Home</a>
                <a href="../appointments.php">Appointments</a>
                <?php if ($patient_id): ?>
                    <a href="overview.php?<?php echo $nav_params; ?>">Overview</a>
                    <a href="history.php?<?php echo $nav_params; ?>">History</a>
                    <a href="laboratory.php?<?php echo $nav_params; ?>">Lab Results</a>
                    <a href="medicines.php?<?php echo $nav_params; ?>">Medicines</a>
                <?php endif; ?>
                <a href="../logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <div class="container">
        <h2>Notifications <?php if ($unread_count > 0): ?>(<?php echo $unread_count; ?> Unread)<?php endif; ?></h2>

        <?php if ($unread_count > 0): ?>
            <a href="?mark_all_read=1&<?php echo http_build_query($_GET); ?>" class="btn-mark-all-read">Mark All as Read</a>
        <?php endif; ?>

        <table class="table">
            <thead>
                <tr>
                    <th>Message</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($notifications)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center;">No notifications found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($notifications as $notification): ?>
                        <tr class="<?php echo $notification['is_read'] == 0 ? 'unread' : ''; ?>">
                            <td><?php echo htmlspecialchars($notification['message']); ?></td>
                            <td><?php echo $notification['created_at']; ?></td>
                            <td><?php echo $notification['is_read'] == 0 ? 'Unread' : 'Read'; ?></td>
                            <td>
                                <?php if ($notification['is_read'] == 0): ?>
                                    <a href="?mark_read=<?php echo $notification['id']; ?>&<?php echo http_build_query($_GET); ?>" class="btn-mark-read">Mark as Read</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ($patient_id): ?>
            <a href="../medical-history.php?patient_id=<?php echo $patient_id; ?>" class="btn btn-light">Back</a>
        <?php else: ?>
            <a href="../index.php" class="btn btn-light">Back to Home</a>
        <?php endif; ?>
    </div>

    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>
</body>

</html>