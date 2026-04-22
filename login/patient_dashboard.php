<?php
// -
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("Location: login.php");
    exit;
}

// Fetch patient details from the patients table
$patient = []; // Default to empty array
try {
    $stmt = $conn->prepare("
        SELECT p.full_name, p.email, p.phone, p.dob, p.gender, p.blood_group, 
               p.town, p.werada, p.home_no, p.additional_address, p.branch_id, 
               p.registration_date, b.branch_name 
        FROM patients p 
        JOIN branches b ON p.branch_id = b.branch_id 
        WHERE p.user_id = :user_id
    ");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$patient) {
        $error = "No patient data found for this user.";
    }
} catch (PDOException $e) {
    $error = "Error fetching patient data: " . $e->getMessage();
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dob = $_POST['dob'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $blood_group = $_POST['blood_group'] ?? '';
    $town = trim($_POST['town'] ?? '');
    $werada = trim($_POST['werada'] ?? '');
    $home_no = trim($_POST['home_no'] ?? '');
    $additional_address = trim($_POST['additional_address'] ?? '');

    $errors = [];
    if (empty($full_name) || !preg_match('/^[a-zA-Z\s]+$/', $full_name)) $errors[] = "Full name must contain only letters and spaces.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "A valid email is required.";
    if (empty($phone) || !preg_match('/^[0-9]{6,}$/', $phone)) $errors[] = "Phone must be a number with at least 6 digits.";
    if (empty($dob)) $errors[] = "Date of birth is required.";
    if (empty($gender) || !in_array($gender, ['male', 'female', 'other'])) $errors[] = "Invalid gender.";
    if (empty($town)) $errors[] = "Town/City is required.";
    if (empty($werada)) $errors[] = "Werada/Sub-city is required.";
    if (empty($home_no)) $errors[] = "Home number is required.";

    if (empty($errors)) {
        try {
            // Update patients table
            $stmt = $conn->prepare("
                UPDATE patients 
                SET full_name = :full_name, email = :email, phone = :phone, 
                    dob = :dob, gender = :gender, blood_group = :blood_group, 
                    town = :town, werada = :werada, home_no = :home_no, 
                    additional_address = :additional_address 
                WHERE user_id = :user_id
            ");
            $stmt->execute([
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
                'user_id' => $_SESSION['user_id']
            ]);

            // Update users table (email only)
            $stmt = $conn->prepare("
                UPDATE users 
                SET email = :email 
                WHERE user_id = :user_id
            ");
            $stmt->execute([
                'email' => $email,
                'user_id' => $_SESSION['user_id']
            ]);

            $success = "Profile updated successfully!";
            // Refresh patient data
            $stmt = $conn->prepare("
                SELECT p.full_name, p.email, p.phone, p.dob, p.gender, p.blood_group, 
                       p.town, p.werada, p.home_no, p.additional_address, p.branch_id, 
                       p.registration_date, b.branch_name 
                FROM patients p 
                JOIN branches b ON p.branch_id = b.branch_id 
                WHERE p.user_id = :user_id
            ");
            $stmt->execute(['user_id' => $_SESSION['user_id']]);
            $patient = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $errors[] = "Error updating profile: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - YANET Hospital</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f8f8f8;
        }

        header {
            background: #3788df;
            color: white;
            padding: 20px;
            text-align: center;
        }

        nav ul {
            list-style: none;
            padding: 0;
        }

        nav ul li {
            display: inline;
            margin: 0 15px;
        }

        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        .container {
            margin-top: 20px;
        }

        footer {
            background: #234972;
            color: white;
            text-align: center;
            padding: 10px;
            width: 100%;
        }

        .patient-info {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .error {
            color: red;
            text-align: center;
        }

        .success {
            color: green;
            text-align: center;
        }

        .modal-body .form-group {
            margin-bottom: 15px;
        }
    </style>
</head>

<body>
    <header>
        <h1>Patient Dashboard</h1>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="services.php">Services</a></li>
                <li><a href="Medical-History.php">Medical History</a></li>
                <li><a href="logout.php">Logout</a></li>
                <li><a href="appointments.php">Appointments</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h2>Welcome, Patient <?php echo htmlspecialchars($patient['full_name'] ?? $_SESSION['user_id']); ?>!</h2>
        <H3>Book appointments, view medical history, and request prescriptions.</H3>

        <?php if (isset($error)): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php elseif (isset($success)): ?>
            <p class="success"><?php echo $success; ?></p>
        <?php endif; ?>

        <?php if (!empty($patient)): ?>
            <div class="patient-info">
                <h3>Your Profile</h3>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Full Name:</strong> <?php echo htmlspecialchars($patient['full_name']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($patient['email']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($patient['phone']); ?></p>
                        <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($patient['dob']); ?></p>
                        <p><strong>Gender:</strong> <?php echo htmlspecialchars($patient['gender']); ?></p>
                        <p><strong>Blood Group:</strong> <?php echo htmlspecialchars($patient['blood_group'] ?: 'Not specified'); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Town/City:</strong> <?php echo htmlspecialchars($patient['town']); ?></p>
                        <p><strong>Werada/Sub-city:</strong> <?php echo htmlspecialchars($patient['werada']); ?></p>
                        <p><strong>Home Number:</strong> <?php echo htmlspecialchars($patient['home_no']); ?></p>
                        <p><strong>Additional Address:</strong> <?php echo htmlspecialchars($patient['additional_address'] ?: 'N/A'); ?></p>
                        <p><strong>Branch:</strong> <?php echo htmlspecialchars($patient['branch_name']); ?></p>
                        <p><strong>Registration Date:</strong> <?php echo htmlspecialchars($patient['registration_date']); ?></p>
                    </div>
                </div>
                <button class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#editProfileModal">Edit Profile</button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProfileLabel">Edit Your Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <?php if (!empty($errors)): ?>
                            <?php foreach ($errors as $error): ?>
                                <p class="error"><?php echo $error; ?></p>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <input type="hidden" name="update_profile" value="1">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="full_name">Full Name</label>
                                    <input type="text" name="full_name" id="full_name" class="form-control" value="<?php echo htmlspecialchars($patient['full_name'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($patient['email'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="phone">Phone</label>
                                    <input type="text" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($patient['phone'] ?? ''); ?>" pattern="[0-9]{6,}" required>
                                </div>
                                <div class="form-group">
                                    <label for="dob">Date of Birth</label>
                                    <input type="date" name="dob" id="dob" class="form-control" value="<?php echo htmlspecialchars($patient['dob'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="gender">Gender</label>
                                    <select name="gender" id="gender" class="form-control" required>
                                        <option value="male" <?php echo ($patient['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo ($patient['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="other" <?php echo ($patient['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="blood_group">Blood Group</label>
                                    <select name="blood_group" id="blood_group" class="form-control">
                                        <option value="" <?php echo empty($patient['blood_group']) ? 'selected' : ''; ?>>Not specified</option>
                                        <option value="A" <?php echo ($patient['blood_group'] ?? '') === 'A' ? 'selected' : ''; ?>>A</option>
                                        <option value="B" <?php echo ($patient['blood_group'] ?? '') === 'B' ? 'selected' : ''; ?>>B</option>
                                        <option value="AB" <?php echo ($patient['blood_group'] ?? '') === 'AB' ? 'selected' : ''; ?>>AB</option>
                                        <option value="O" <?php echo ($patient['blood_group'] ?? '') === 'O' ? 'selected' : ''; ?>>O</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="town">Town/City</label>
                                    <input type="text" name="town" id="town" class="form-control" value="<?php echo htmlspecialchars($patient['town'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="werada">Werada/Sub-city</label>
                                    <input type="text" name="werada" id="werada" class="form-control" value="<?php echo htmlspecialchars($patient['werada'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="home_no">Home Number</label>
                                    <input type="text" name="home_no" id="home_no" class="form-control" value="<?php echo htmlspecialchars($patient['home_no'] ?? ''); ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="additional_address">Additional Address</label>
                            <input type="text" name="additional_address" id="additional_address" class="form-control" value="<?php echo htmlspecialchars($patient['additional_address'] ?? ''); ?>">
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

    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>