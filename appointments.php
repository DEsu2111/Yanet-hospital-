<?php
session_start();
require 'db_connect.php';

// Restrict access to logged-in patients
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'patient') {
    file_put_contents('debug.log', "Access Denied - User ID: " . ($_SESSION['user_id'] ?? 'Not Set') . ", Role: " . ($_SESSION['role'] ?? 'Not Set') . "\n", FILE_APPEND);
    header("Location: login.php");
    exit;
}

// Fetch patient_id based on user_id
try {
    $stmt = $conn->prepare("SELECT patient_id FROM patients WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $patient_id = $stmt->fetchColumn();
    if (!$patient_id) {
        file_put_contents('debug.log', "No patient found for user_id: " . $_SESSION['user_id'] . "\n", FILE_APPEND);
        die("Patient ID not found for this user.");
    }
} catch (PDOException $e) {
    file_put_contents('debug.log', "Patient Query Error: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Database error. Please try again later.");
}

// Initialize variables
$error = '';
$success = '';
$appointments = [];
$current_index = isset($_GET['index']) ? (int)$_GET['index'] : 0;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_name = filter_input(INPUT_POST, 'patient-name') ?? '';
    $branch_id = filter_input(INPUT_POST, 'branch') ?? '';
    $specialty = filter_input(INPUT_POST, 'specialty') ?? '';
    $date = filter_input(INPUT_POST, 'appointment-date') ?? '';
    $time = filter_input(INPUT_POST, 'appointment-time') ?? '';
    $symptoms = filter_input(INPUT_POST, 'symptoms') ?? '';

    // Log form data
    file_put_contents('debug.log', "Form Submission - Patient ID: $patient_id, Name: $patient_name, Branch ID: $branch_id, Specialty: $specialty, Date: $date, Time: $time, Symptoms: $symptoms\n", FILE_APPEND);

    // Validate required fields
    if (empty($patient_name) || empty($branch_id) || empty($specialty) || empty($date) || empty($time)) {
        $error = "All required fields must be filled.";
        file_put_contents('debug.log', "Validation Failed: Missing required fields - Name: $patient_name, Branch ID: $branch_id, Specialty: $specialty, Date: $date, Time: $time\n", FILE_APPEND);
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO appointments (patient_id, branch_id, specialty, appointment_date, appointment_time, symptoms, status)
                VALUES (:patient_id, :branch_id, :specialty, :date, :time, :symptoms, 'pending')
            ");
            $stmt->execute([
                'patient_id' => $patient_id,
                'branch_id' => $branch_id,
                'specialty' => $specialty,
                'date' => $date,
                'time' => $time,
                'symptoms' => $symptoms
            ]);

            $success = "Appointment booked successfully!";
            file_put_contents('debug.log', "Appointment Inserted Successfully: ID " . $conn->lastInsertId() . "\n", FILE_APPEND);
        } catch (PDOException $e) {
            $error = "Error booking appointment: " . $e->getMessage();
            file_put_contents('debug.log', "Appointment Error: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
}

// Fetch all appointments for the logged-in patient
try {
    $stmt = $conn->prepare("
        SELECT a.*, p.full_name AS patient_name, b.branch_name 
        FROM appointments a
        JOIN patients p ON a.patient_id = p.patient_id
        JOIN branches b ON a.branch_id = b.branch_id
        WHERE a.patient_id = :patient_id
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
    ");
    $stmt->execute(['patient_id' => $patient_id]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ensure current_index is within bounds
    if ($current_index < 0) $current_index = 0;
    if ($current_index >= count($appointments)) $current_index = count($appointments) - 1;
} catch (PDOException $e) {
    $error = "Error fetching appointments: " . $e->getMessage();
    file_put_contents('debug.log', "Fetch Appointments Error: " . $e->getMessage() . "\n", FILE_APPEND);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - Yanet Hospital</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            background-image: url('images/yanet6.jpg');
        }

        header {
            background: linear-gradient(90deg, #3788df, #2a4869);
            color: white;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .logo-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .logo-container img {
            height: 40px;
            width: auto;
        }

        header h1 {
            margin: 0;
            font-size: 2rem;
            font-weight: 600;
        }

        nav ul {
            list-style: none;
            padding: 0;
            margin: 1rem 0 0;
            display: flex;
            justify-content: center;
            gap: 1.5rem;
        }

        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: bold;
            /* Make navigation links bold */
            transition: color 0.3s ease, transform 0.3s ease;
        }

        nav ul li a:hover {
            color: #ffd700;
            transform: scale(1.1);
        }

        .appointment-form {
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .appointment-form:hover {
            transform: translateY(-5px);
        }

        .appointment-form h2 {
            text-align: center;
            color: #2a4869;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin: 0.5rem 0;
            font-weight: 500;
            color: #2a4869;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 0.75rem;
            margin-bottom: 1rem;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #3788df;
            box-shadow: 0 0 5px rgba(55, 136, 223, 0.3);
            outline: none;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        button {
            display: block;
            width: 100%;
            padding: 0.75rem;
            background: #3788df;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.3s ease;
        }

        button:hover {
            background: #2a4869;
            transform: scale(1.02);
        }

        .alert {
            text-align: center;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            opacity: 0;
            animation: fadeIn 0.5s ease forwards;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .appointment-details {
            max-width: 600px;
            margin: 2rem auto;
            padding: 1.5rem;
            background: #f1f5f9;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        .appointment-details h3 {
            color: #2a4869;
            margin-bottom: 1rem;
        }

        .appointment-details p {
            margin: 0.5rem 0;
            font-size: 0.95rem;
        }

        .navigation {
            text-align: center;
            margin: 1.5rem 0;
        }

        .navigation a {
            display: inline-block;
            margin: 0 0.5rem;
            padding: 0.5rem 1rem;
            background: #3788df;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
        }

        .navigation a:hover {
            background: #2a4869;
        }

        .navigation a.disabled {
            background: #ccc;
            pointer-events: none;
        }

        footer {
            text-align: center;
            padding: 1rem;
            background: #134071;
            color: white;
            box-shadow: 0 -2px 5px rgba(0, 0, 0, 0.1);
        }

        footer p {
            margin: 0.3rem 0;
            transition: color 0.3s ease;
        }

        footer p:hover {
            color: #ffd700;
        }

        @media (max-width: 640px) {

            .appointment-form,
            .appointment-details {
                margin: 1rem;
                padding: 1rem;
            }

            header h1 {
                font-size: 1.5rem;
            }

            nav ul {
                flex-direction: column;
                gap: 0.5rem;
            }

            .logo-container img {
                height: 30px;
            }
        }
    </style>
</head>

<body>
    <header>
        <div class="logo-container">
            <img src="https://via.placeholder.com/40" alt="Yanet Hospital Logo">
            <h1>Appointments Now</h1>
        </div>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="services.php">Services</a></li>
                <li><a href="appointments.php">Appointments</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="login.php" class="login-btn">Logout</a></li>
            </ul>
        </nav>
    </header>

    <section class="appointment-form">
        <h2>Book Your Appointment</h2>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST" action="appointments.php">
            <label for="patient-name">Name</label>
            <input type="text" id="patient-name" name="patient-name" placeholder="Enter your full name" required>

            <label for="branch">Select Branch</label>
            <select id="branch" name="branch" required>
                <option value="">-- Choose Branch --</option>
                <?php
                $branches = $conn->query("SELECT branch_id, branch_name FROM branches")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($branches as $branch) {
                    echo "<option value='{$branch['branch_id']}'>{$branch['branch_name']}</option>";
                }
                ?>
            </select>

            <label for="specialty">Specialty</label>
            <select id="specialty" name="specialty" required>
                <option value="">-- Choose Specialty --</option>
                <?php
                $specialties = $conn->query("SELECT DISTINCT specialty FROM doctors")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($specialties as $specialty) {
                    echo "<option value='$specialty'>$specialty</option>";
                }
                ?>
            </select>

            <label for="appointment-date">Select Date</label>
            <input type="date" id="appointment-date" name="appointment-date" required>

            <label for="appointment-time">Select Time</label>
            <input type="time" id="appointment-time" name="appointment-time" required>

            <label for="symptoms">Symptoms</label>
            <textarea id="symptoms" name="symptoms" placeholder="Describe your symptoms"></textarea>

            <button type="submit">Book Appointment</button>
        </form>
    </section>



    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>
</body>

</html>