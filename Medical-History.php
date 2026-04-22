<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found in " . __DIR__);
}
require 'db_connect.php';
file_put_contents('debug.log', "File: " . __FILE__ . " - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

define('APP_NAME', 'Medical-History');

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['patient', 'doctor'])) {
    file_put_contents('debug.log', "Redirecting to login.php due to invalid role\n", FILE_APPEND);
    header("Location: login.php");
    exit;
}

// Determine patient_id based on role
$patient_id = null;
try {
    if ($_SESSION['role'] == 'patient') {
        $stmt = $conn->prepare("SELECT patient_id FROM patients WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $_SESSION['user_id']]);
        $patient_id = $stmt->fetchColumn();
        if ($patient_id === false) {
            die("No patient ID associated with this user.");
        }
    } else { // Doctor role
        $patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
        if (!$patient_id) {
            header("Location: patients.php");
            exit;
        }
        // Verify doctor assignment
        $stmt = $conn->prepare("SELECT patient_id FROM patients WHERE patient_id = :patient_id AND assigned_doctor_id = :doctor_id");
        $stmt->execute(['patient_id' => $patient_id, 'doctor_id' => $_SESSION['user_id']]);
        if (!$stmt->fetchColumn()) {
            die("You are not assigned to this patient.");
        }
    }
} catch (PDOException $e) {
    die("Error retrieving patient info: " . $e->getMessage());
}

// Fetch patient details
try {
    $stmt = $conn->prepare("
        SELECT p.full_name, p.registration_date, d.full_name AS doctor_name, d.specialty, b.branch_name 
        FROM patients p 
        LEFT JOIN doctors d ON p.assigned_doctor_id = d.doctor_id 
        LEFT JOIN branches b ON p.branch_id = b.branch_id 
        WHERE p.patient_id = :patient_id 
        LIMIT 1
    ");
    $stmt->execute(['patient_id' => $patient_id]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$patient) {
        die("No patient data found for ID: $patient_id.");
    }
} catch (PDOException $e) {
    die("Error fetching patient data: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Medical History - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="node_modules/bootstrap/dist/css/bootstrap.min.css">
    <script src="node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        /* General Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(to bottom, #f0f4f8, #e3f0ff);
            color: #2a2a2a;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Header and Navigation */
        .nav-container {
            background: linear-gradient(90deg, #003087, #0093e9);
            color: #fff;
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e6f0ff;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .nav-container img:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .nav-container h1 {
            font-size: 1.8rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }

        .nav-links a {
            color: #e6f0ff;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: background-color 0.3s ease, transform 0.2s ease, color 0.3s ease;
        }

        .nav-links a:hover {
            color: #ffd700;
            background-color: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }

        /* Main Container */
        .container.patient-detail-page {
            max-width: 1280px;
            margin: 2rem auto;
            padding: 0 1.5rem;
            flex: 1;
        }

        /* Clinical Header (Tray-Like Card) */
        .clinical-header {
            background: #fff;
            border-radius: 16px;
            padding: 2rem;
            margin: 2rem 0;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            animation: traySlide 0.5s ease-out forwards;
        }

        .clinical-header:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .clinical-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #003087;
            margin-bottom: 1rem;
        }

        .clinical-header p {
            font-size: 1rem;
            color: #4a4a4a;
            margin-bottom: 0.75rem;
        }

        .clinical-header p span {
            color: #005c99;
            font-weight: 600;
        }

        .clinical-header button {
            background: #0093e9;
            color: #fff;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
        }

        .clinical-header button:hover {
            background: #006db3;
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        /* Clinical Navigation (Tray-Like Tabs) */
        .clinical-nav {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 2rem;
        }

        .nav-item {
            background: #0093e9;
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease;
            animation: traySlide 0.5s ease-out forwards;
            animation-delay: calc(0.1s * var(--i));
        }

        .nav-item:hover {
            background: #006db3;
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .nav-item a {
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
        }

        /* Footer Styles */
        footer {
            background: linear-gradient(135deg, #003087, #0093e9);
            color: #fff;
            text-align: center;
            padding: 2rem;
            margin-top: auto;
        }

        footer p {
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
        }

        /* Smart Tray Animation */
        @keyframes traySlide {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }

            .nav-container h1 {
                font-size: 1.5rem;
            }

            .nav-links {
                flex-direction: column;
                gap: 0.75rem;
            }

            .nav-links a {
                font-size: 1rem;
                padding: 0.5rem;
            }

            .clinical-header {
                padding: 1.5rem;
            }

            .clinical-header h2 {
                font-size: 1.6rem;
            }

            .clinical-nav {
                gap: 0.75rem;
            }

            .nav-item {
                padding: 0.6rem 1rem;
            }

            .container.patient-detail-page {
                margin: 1.5rem;
                padding: 0 1rem;
            }
        }

        @media (max-width: 576px) {
            .nav-container img {
                width: 60px;
                height: 60px;
            }

            .clinical-header button {
                width: 100%;
                padding: 0.8rem;
                font-size: 0.95rem;
            }

            .nav-item {
                width: 100%;
                text-align: center;
                padding: 0.6rem;
            }

            .nav-item a {
                font-size: 0.9rem;
            }

            .clinical-header h2 {
                font-size: 1.4rem;
            }

            .clinical-header p {
                font-size: 0.9rem;
            }
        }
    </style>
</head>

<body>
    <header>
        <nav class="nav-container">
            <img src="images/logo.jpg" height="80px" width="80px">
            <h1><?php echo APP_NAME; ?></h1>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="appointments.php">Appointments</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>
    </header>

    <div class="container patient-detail-page">
        <div class="clinical-header">
            <h2><?php echo htmlspecialchars($patient['full_name']); ?></h2>
            <p><strong>Registered on:</strong> <span><?php echo $patient['registration_date']; ?></span></p>
            <p><strong>Doctor:</strong> <span><?php echo htmlspecialchars($patient['doctor_name'] ?? 'N/A'); ?></span> | <span><?php echo htmlspecialchars($patient['specialty'] ?? 'N/A'); ?></span></p>
            <p><strong>Branch:</strong> <span><?php echo htmlspecialchars($patient['branch_name'] ?? 'N/A'); ?></span></p>
            <button onclick="history.back()">← Back to List</button>
        </div>

        <div class="clinical-nav">
            <div class="nav-item"><a href="medical-history/patient_profile.php?patient_id=<?php echo $patient_id; ?>">patient profile</a></div>
            <div class="nav-item"><a href="medical-history/overview.php?patient_id=<?php echo $patient_id; ?>">Overview</a></div>
            <div class="nav-item"><a href="medical-history/history.php?patient_id=<?php echo $patient_id; ?>">History</a></div>
            <div class="nav-item"><a href="medical-history/laboratory.php?patient_id=<?php echo $patient_id; ?>">Laboratory </a></div>
            <div class="nav-item"><a href="medical-history/medicines.php?patient_id=<?php echo $patient_id; ?>">Medicines </a></div>
            <!-- <div class="nav-item"><a href="medical-history/patient_labe_results.php?patient_id=<?php echo $patient_id; ?>">Laboratory</a></div>
            <div class="nav-item"><a href="medical-history/patient_mad_results.php?patient_id=<?php echo $patient_id; ?>">Medicines</a></div> -->
        </div>
    </div>

    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>
</body>

</html>