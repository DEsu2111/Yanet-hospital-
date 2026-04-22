<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found in " . __DIR__);
}
require 'db_connect.php'; // Assuming in C:/xampp/htdocs/HMS-desu-y/

file_put_contents('debug.log', "File: " . __FILE__ . " - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

define('APP_NAME', 'YANET Hospital');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $branch_id = $_POST['hospital-branch'] ?? '';
    $full_name = trim($_POST['full-name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dob = $_POST['dob'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $blood_group = $_POST['blood-group'] ?? '';
    $town = trim($_POST['town'] ?? '');
    $werada = trim($_POST['werada'] ?? '');
    $home_no = trim($_POST['home-no'] ?? '');
    $additional_address = trim($_POST['additional-address'] ?? '');
    $consent = isset($_POST['consent']);

    $errors = [];
    if (empty($branch_id)) $errors[] = "Please select a hospital branch.";
    if (empty($full_name) || !preg_match('/^[a-zA-Z\s]+$/', $full_name)) $errors[] = "Full name is required and must contain only letters and spaces.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "A valid email is required.";
    if (empty($phone) || !preg_match('/^[0-9]{6,}$/', $phone)) $errors[] = "Phone number must be a number with at least 6 digits.";
    if (empty($dob)) $errors[] = "Date of birth is required.";
    if (empty($gender) || !in_array($gender, ['male', 'female', 'other'])) $errors[] = "Please select a valid gender.";
    if (empty($town)) $errors[] = "Town/City is required.";
    if (empty($werada)) $errors[] = "Werada/Sub-city is required.";
    if (empty($home_no)) $errors[] = "Home number is required.";
    if (!$consent) $errors[] = "You must agree to the Terms of Service and Privacy Policy.";

    $username = strtolower(explode(' ', $full_name)[0]);
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = :username OR email = :email");
        $stmt->execute(['username' => $username, 'email' => $email]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = "Username or email already exists.";
        }
    } catch (PDOException $e) {
        $errors[] = "Database error checking duplicates: " . $e->getMessage();
    }

    if (empty($errors)) {
        try {
            $password = sprintf("%06d", rand(0, 999999)); // 6-digit unhashed password

            // Insert into users table
            $stmt = $conn->prepare("INSERT INTO users (username, password, role, email) VALUES (:username, :password, 'patient', :email)");
            $stmt->execute([
                'username' => $username,
                'password' => $password,
                'email' => $email
            ]);
            $user_id = $conn->lastInsertId();

            // Insert into patients table
            $stmt = $conn->prepare("
                INSERT INTO patients (user_id, full_name, email, phone, dob, gender, blood_group, town, werada, home_no, additional_address, branch_id)
                VALUES (:user_id, :full_name, :email, :phone, :dob, :gender, :blood_group, :town, :werada, :home_no, :additional_address, :branch_id)
            ");
            $stmt->execute([
                'user_id' => $user_id,
                'full_name' => $full_name,
                'email' => $email,
                'phone' => $phone,
                'dob' => $dob,
                'gender' => $gender,
                'blood_group' => $blood_group,
                'town' => $town,
                'werada' => $werada,
                'home_no' => $home_no,
                'additional_address' => $additional_address,
                'branch_id' => $branch_id
            ]);
            $patient_id = $conn->lastInsertId();

            // Send notifications
            $roles = ['reception', 'admin', 'super_admin'];
            foreach ($roles as $role) {
                $stmt = $conn->prepare("
                    SELECT user_id FROM users 
                    WHERE role = :role 
                    AND (role = 'super_admin' OR user_id IN (SELECT user_id FROM doctors WHERE branch_id = :branch_id) OR user_id IN (SELECT user_id FROM patients WHERE branch_id = :branch_id))
                ");
                $stmt->execute(['role' => $role, 'branch_id' => $branch_id]);
                $receivers = $stmt->fetchAll(PDO::FETCH_COLUMN);

                foreach ($receivers as $receiver_id) {
                    $stmt = $conn->prepare("
                        INSERT INTO notifications (sender_id, receiver_id, message, type, patient_id, is_read)
                        VALUES (:sender_id, :receiver_id, :message, 'general', :patient_id, FALSE)
                    ");
                    $stmt->execute([
                        'sender_id' => $user_id,
                        'receiver_id' => $receiver_id,
                        'message' => "New patient registered: $full_name at branch #$branch_id. Email: $email, Phone: $phone.",
                        'patient_id' => $patient_id
                    ]);
                }
            }

            $success = "Registration successful! Your username is: $username, Password: $password. <a href='login.php'>Login here</a>";
        } catch (PDOException $e) {
            $errors[] = "Database error during registration: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Registration - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="node_modules/bootstrap/dist/css/bootstrap.min.css">
    <script src="node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        /* Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            background-image: url('images/yanet6.jpg');
            background-size: cover;
            background-attachment: fixed;
            background-position: center;
            color: #333;
            line-height: 1.6;
        }

        /* Required Field Asterisk */
        .required {
            color: #dc3545;
            font-weight: bold;
            padding-left: 2px;
        }

        /* Header with Gradient and Animation */
        header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 1.5rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        header::before {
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

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 1;
        }

        .nav-container img {
            border-radius: 50%;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            transition: transform 0.5s ease;
        }

        .nav-container img:hover {
            transform: rotate(360deg);
        }

        .nav-container h1 {
            font-size: 2rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .nav-links {
            display: flex;
            gap: 2rem;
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

        /* Registration Container with Glass Effect */
        .registration-container {
            max-width: 800px;
            margin: 3rem auto;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .registration-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }

        .form-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .form-header h2 {
            color: #007bff;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .form-header h3 {
            color: #555;
            font-weight: 500;
            margin-bottom: 1.5rem;
        }

        .form-header hr {
            width: 100px;
            height: 3px;
            background: linear-gradient(to right, #007bff, #0056b3);
            border: none;
            margin: 1rem auto;
            border-radius: 3px;
        }

        /* Form Grid Layout */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #555;
        }

        /* Form Controls with Interactive Effects */
        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            background-color: rgba(255, 255, 255, 0.8);
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
            background-color: white;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1rem;
        }

        /* Address Grid */
        .address-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        /* Submit Button with Gradient Animation */
        .submit-btn {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 1rem;
            border: none;
            border-radius: 8px;
            width: 100%;
            font-size: 1.1rem;
            font-weight: 500;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            z-index: 1;
            transition: all 0.3s ease;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #0056b3 0%, #007bff 100%);
            z-index: -1;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .submit-btn:hover::before {
            opacity: 1;
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0, 86, 179, 0.3);
        }

        /* Consent Checkbox Styling */
        .consent-group {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .consent-group input[type="checkbox"] {
            appearance: none;
            width: 20px;
            height: 20px;
            border: 2px solid #007bff;
            border-radius: 4px;
            margin-right: 10px;
            position: relative;
            cursor: pointer;
        }

        .consent-group input[type="checkbox"]:checked::before {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: #007bff;
            font-weight: bold;
        }

        .consent-group label {
            cursor: pointer;
            user-select: none;
        }

        /* Messages Styling */
        .error {
            color: #dc3545;
            background-color: rgba(220, 53, 69, 0.1);
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid #dc3545;
            animation: shake 0.5s ease;
        }

        .success {
            color: #28a745;
            background-color: rgba(40, 167, 69, 0.1);
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid #28a745;
            animation: fadeIn 0.5s ease;
        }

        @keyframes shake {

            0%,
            100% {
                transform: translateX(0);
            }

            20%,
            60% {
                transform: translateX(-5px);
            }

            40%,
            80% {
                transform: translateX(5px);
            }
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

        /* Footer Styling */
        footer {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            text-align: center;
            padding: 1.5rem;
            margin-top: 3rem;
            position: relative;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path fill="rgba(255,255,255,0.05)" d="M0,0 L100,0 L100,100 L0,100 Z"></path></svg>');
            background-size: cover;
        }

        footer p {
            position: relative;
            z-index: 1;
            font-size: 1rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

            .registration-container {
                margin: 1.5rem;
                padding: 1.5rem;
            }

            .form-grid,
            .address-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Accessibility Focus Styles */
        :focus {
            outline: 3px solid rgba(0, 123, 255, 0.5);
            outline-offset: 2px;
        }
    </style>
</head>

<body>
    <header>
        <nav class="nav-container">
            <img src="images/logo.jpg" height="120px" width="120px" alt="Yanet Logo">
            <h1>YANET ሆስፒታል</h1>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="services.php">Services</a>
                <a href="appointments.php">Appointments</a>
                <a href="login.php">Login</a>
            </div>
        </nav>
    </header>

    <main>
        <div class="registration-container">
            <div class="form-header">
                <h2>የታካሚ ምዝገባ</h2>
                <hr>
                <h3>Patient Registration</h3><br>
                <?php if (isset($success)): ?>
                    <p class="success"><?php echo $success; ?></p>
                <?php endif; ?>
                <?php if (!empty($errors)): ?>
                    <?php foreach ($errors as $error): ?>
                        <p class="error"><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <form id="patient-registration" method="POST" action="Regestteration.php">
                <div class="form-group">
                    <label for="hospital-branch">የሆስፒታል ቅርንጫፍን ይምረጡ (Select Hospital Branch)<span class="required">*</span></label><br>
                    <select id="hospital-branch" name="hospital-branch" class="form-control" required>
                        <option value="">ቅርንጫፍ ይምረጡ (Choose Branch)</option>
                        <?php
                        try {
                            $branches = $conn->query("SELECT branch_id, branch_name FROM branches")->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($branches as $branch) {
                                echo "<option value='{$branch['branch_id']}' " . (($branch_id ?? '') == $branch['branch_id'] ? 'selected' : '') . ">{$branch['branch_name']}</option>";
                            }
                        } catch (PDOException $e) {
                            echo "<option value=''>Error loading branches: " . htmlspecialchars($e->getMessage()) . "</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="full-name">ሙሉ ስም (Full Name)<span class="required">*</span></label>
                        <input type="text" id="full-name" name="full-name" class="form-control" value="<?php echo htmlspecialchars($full_name ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">ስልክ ቁጥር (Phone Number)<span class="required">*</span></label>
                        <input type="tel" id="phone" name="phone" class="form-control" pattern="[0-9]{6,}" title="Enter a number with at least 6 digits" value="<?php echo htmlspecialchars($phone ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="dob">የትውልድ ቀን (Date of Birth)<span class="required">*</span></label>
                        <input type="date" id="dob" name="dob" class="form-control" max="<?php echo date('Y-m-d', strtotime('-10 years')); ?>" value="<?php echo htmlspecialchars($dob ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="gender">ጾታ (Gender)<span class="required">*</span></label>
                        <select id="gender" name="gender" class="form-control" required>
                            <option value="">ጾታን ይምረጡ (Select Gender)</option>
                            <option value="male" <?php echo ($gender ?? '') === 'male' ? 'selected' : ''; ?>>ወንድ (Male)</option>
                            <option value="female" <?php echo ($gender ?? '') === 'female' ? 'selected' : ''; ?>>ሴት (Female)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="blood-group">የደም ቡድን (Blood Group)</label>
                        <select id="blood-group" name="blood-group" class="form-control">
                            <option value="">Select Blood Group</option>
                            <option value="A" <?php echo ($blood_group ?? '') === 'A' ? 'selected' : ''; ?>>A</option>
                            <option value="B" <?php echo ($blood_group ?? '') === 'B' ? 'selected' : ''; ?>>B</option>
                            <option value="AB" <?php echo ($blood_group ?? '') === 'A' ? 'selected' : ''; ?>>AB</option>
                            <option value="O" <?php echo ($blood_group ?? '') === 'O' ? 'selected' : ''; ?>>O</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Address<span class="required">*</span></label>
                    <div class="address-grid">
                        <input type="text" id="town" name="town" class="form-control" placeholder="Town/City" value="<?php echo htmlspecialchars($town ?? ''); ?>" required>
                        <input type="text" id="werada" name="werada" class="form-control" placeholder="Werada/Sub-city" value="<?php echo htmlspecialchars($werada ?? ''); ?>" required>
                        <input type="text" id="home-no" name="home-no" class="form-control" placeholder="Home Number" value="<?php echo htmlspecialchars($home_no ?? ''); ?>" required>
                        <input type="text" id="additional-address" name="additional-address" class="form-control" placeholder="Additional Address Info" value="<?php echo htmlspecialchars($additional_address ?? ''); ?>">
                    </div>
                </div>
                <br>

                <div class="consent-group">
                    <input type="checkbox" id="consent" name="consent" required>
                    <label for="consent">I agree to the Terms of Service and Privacy Policy<span class="required">*</span></label>
                </div>
                <br>

                <button type="submit" class="submit-btn">Complete Registration <br>ሙሉ ምዝገባ</button>
            </form>
        </div>
    </main>
    <br>

    <footer>
        <p>© 2025 <?php echo APP_NAME; ?>. All rights reserved.</p>
    </footer>
</body>

</html>