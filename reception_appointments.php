<?php
session_start();
require 'db_connect.php';

// Log session data
file_put_contents('debug.log', "Reception Appointments - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'reception') {
    file_put_contents('debug.log', "Access Denied - User ID: " . ($_SESSION['user_id'] ?? 'Not Set') . ", Role: " . ($_SESSION['role'] ?? 'Not Set') . "\n", FILE_APPEND);
    header("Location: login.php");
    exit;
}

// Fetch receptionist's branch
try {
    $stmt = $conn->prepare("SELECT branch_id FROM receptionists WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $receptionist = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$receptionist) {
        file_put_contents('debug.log', "No receptionist found for user_id: " . $_SESSION['user_id'] . "\n", FILE_APPEND);
        header("Location: login.php");
        exit;
    }
    $branch_id = $receptionist['branch_id'];
} catch (PDOException $e) {
    file_put_contents('debug.log', "Receptionist Query Error: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Database error. Please try again later.");
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appointment_id'], $_POST['status'])) {
    try {
        $stmt = $conn->prepare("
            UPDATE appointments 
            SET status = :status 
            WHERE appointment_id = :appointment_id AND branch_id = :branch_id
        ");
        $stmt->execute([
            'status' => $_POST['status'],
            'appointment_id' => $_POST['appointment_id'],
            'branch_id' => $branch_id
        ]);
        // Add notification
        $stmt = $conn->prepare("
            INSERT INTO notifications (sender_id, receiver_id, message, type, appointment_id)
            SELECT :sender_id, p.user_id, :message, 'appointment_status', :appointment_id
            FROM appointments a
            JOIN patients p ON a.patient_id = p.patient_id
            WHERE a.appointment_id = :appointment_id AND a.branch_id = :branch_id
        ");
        $message = "Your appointment status updated to: " . $_POST['status'];
        $stmt->execute([
            'sender_id' => $_SESSION['user_id'],
            'message' => $message,
            'appointment_id' => $_POST['appointment_id'],
            'branch_id' => $branch_id
        ]);
        $success = "Appointment status updated successfully!";
    } catch (PDOException $e) {
        $error = "Error updating status: " . $e->getMessage();
        file_put_contents('debug.log', "Status Update Error: " . $e->getMessage() . "\n", FILE_APPEND);
    }
}

// Fetch appointments for the branch
try {
    $stmt = $conn->prepare("
        SELECT a.appointment_id, a.patient_id, a.branch_id, a.specialty, a.appointment_date, a.appointment_time, 
               a.symptoms, a.additional_symptoms, a.status, p.full_name AS patient_name, b.branch_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.patient_id
        JOIN branches b ON a.branch_id = b.branch_id
        WHERE a.branch_id = :branch_id
        ORDER BY a.appointment_date, a.appointment_time
    ");
    $stmt->execute(['branch_id' => $branch_id]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    file_put_contents('debug.log', "Appointment Query Error: " . $e->getMessage() . "\n", FILE_APPEND);
    $appointments = [];
    $error = "Failed to load appointments. Please try again.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments - YANET Hospital</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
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
            <img src="images/logo.jpg" height="80px" width="80px" class="rounded-circle" alt="Health Desu Logo">
            <h4 class="mt-2">Health Desu</h4>
        </div>
        <a href="reception_dashboard.php"><i class="fas fa-home me-2"></i>Home</a>
        <a href="services.php"><i class="fas fa-briefcase-medical me-2"></i>Services</a>
        <a href="reception_appointments.php"><i class="fas fa-calendar-check me-2"></i>Appointments</a>
        <a href="reception_assign_doctor.php"><i class="fas fa-user-md me-2"></i>Assign Doctors</a>
        <a href="notifications.php"><i class="fas fa-bell me-2"></i>Notifications</a>
        <a href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </div>

    <!-- Navbar -->
    <nav class="navbar">
        <button class="btn btn-light" id="toggleSidebar">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="mb-0">Manage Appointments - YANET Hospital</h1>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container">
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php elseif (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <div class="card">
                <div class="card-body">
                    <h2>Appointments</h2>
                    <?php if (empty($appointments)): ?>
                        <p class="text-danger">No appointments available in your branch.</p>
                    <?php else: ?>
                        <table class="table table-bordered mt-4">
                            <thead class="table-primary">
                                <tr>
                                    <th>Patient Name</th>
                                    <th>Branch</th>
                                    <th>Specialty</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Symptoms</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $appointment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['branch_name']); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['specialty']); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['appointment_date']); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['appointment_time']); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['symptoms'] . ($appointment['additional_symptoms'] ? ': ' . $appointment['additional_symptoms'] : '')); ?></td>
                                        <td><?php echo htmlspecialchars($appointment['status']); ?></td>
                                        <td>
                                            <form method="POST" class="d-flex">
                                                <input type="hidden" name="appointment_id" value="<?php echo $appointment['appointment_id']; ?>">
                                                <select name="status" class="form-select me-2" required>
                                                    <option value="pending" <?php echo $appointment['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="confirmed" <?php echo $appointment['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                    <option value="cancelled" <?php echo $appointment['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                                <button type="submit" class="btn btn-primary">Update</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar Toggle
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const toggleSidebarBtn = document.getElementById('toggleSidebar');
        toggleSidebarBtn.addEventListener('click', () => {
            sidebar.classList.toggle('sidebar-hidden');
            mainContent.classList.toggle('full-width');
        });
    </script>
</body>

</html>