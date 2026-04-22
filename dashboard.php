<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['reception', 'admin', 'super_admin'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch notifications based on role and branch
if ($role === 'super_admin') {
    $stmt = $conn->prepare("SELECT n.*, p.full_name FROM notifications n LEFT JOIN patients p ON n.patient_id = p.patient_id WHERE n.is_read = FALSE");
    $stmt->execute();
} else {
    $stmt = $conn->prepare("
        SELECT n.*, p.full_name 
        FROM notifications n 
        LEFT JOIN patients p ON n.patient_id = p.patient_id 
        WHERE n.receiver_id = :user_id 
        AND n.is_read = FALSE 
        AND (p.branch_id IN (SELECT branch_id FROM doctors WHERE user_id = :user_id) OR p.branch_id IN (SELECT branch_id FROM patients WHERE user_id = :user_id))
    ");
    $stmt->execute(['user_id' => $user_id]);
}
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - Yanet Hospital</title>
    <link rel="stylesheet" href="node_modules/bootstrap/dist/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f8f9fa;
            padding: 20px;
        }

        .notification {
            background: white;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>
    <h1>Welcome, <?php echo $role; ?></h1>
    <h2>Notifications</h2>
    <?php if (empty($notifications)): ?>
        <p>No new notifications.</p>
    <?php else: ?>
        <?php foreach ($notifications as $notification): ?>
            <div class="notification">
                <p><strong>From:</strong> Patient ID <?php echo $notification['sender_id']; ?></p>
                <p><strong>Patient:</strong> <?php echo htmlspecialchars($notification['full_name']); ?></p>
                <p><strong>Message:</strong> <?php echo htmlspecialchars($notification['message']); ?></p>
                <p><strong>Time:</strong> <?php echo $notification['created_at']; ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <a href="logout.php">Logout</a>
</body>

</html>