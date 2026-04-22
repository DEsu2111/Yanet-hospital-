<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

// Log session data
file_put_contents('debug.log', "Patient Overview - Session: " . print_r($_SESSION, true) . "\n", FILE_APPEND);

require_once '../db_connect.php';
define('APP_NAME', 'Health Desu');

// Check role and access
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['patient', 'doctor'])) {
    file_put_contents('debug.log', "Access Denied - Role: " . ($_SESSION['role'] ?? 'Not Set') . "\n", FILE_APPEND);
    header("Location: ../login.php");
    exit;
}

$patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$patient_id) {
    file_put_contents('debug.log', "Error: Patient ID missing\n", FILE_APPEND);
    die("Patient ID required.");
}

// Handle patient-like access for doctors
$is_doctor_viewing_as_patient = false;
if (isset($_GET['as_patient']) && $_GET['as_patient'] == 1 && $_SESSION['role'] === 'doctor') {
    $patient_user_id = filter_input(INPUT_GET, 'patient_user_id', FILTER_VALIDATE_INT);
    if (!$patient_user_id) {
        file_put_contents('debug.log', "Error: Patient user ID missing\n", FILE_APPEND);
        die("Patient user ID required.");
    }
    // Verify patient is assigned to this doctor
    $stmt = $conn->prepare("
        SELECT p.patient_id 
        FROM patients p
        JOIN doctors d ON p.assigned_doctor_id = d.doctor_id
        WHERE p.user_id = :patient_user_id AND d.user_id = :doctor_user_id
    ");
    $stmt->execute(['patient_user_id' => $patient_user_id, 'doctor_user_id' => $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        file_put_contents('debug.log', "Error: Patient not assigned to doctor\n", FILE_APPEND);
        die("You do not have permission to view this patient.");
    }
    $_SESSION['original_role'] = $_SESSION['role'];
    $_SESSION['original_user_id'] = $_SESSION['user_id'];
    $_SESSION['role'] = 'patient';
    $_SESSION['user_id'] = $patient_user_id;
    $_SESSION['is_doctor_viewing_as_patient'] = true;
    $is_doctor_viewing_as_patient = true;
}

// Restrict access
$user_id = $_SESSION['user_id'];
$where_clause = ($_SESSION['role'] === 'patient')
    ? "p.user_id = :user_id"
    : "p.assigned_doctor_id = (SELECT doctor_id FROM doctors WHERE user_id = :user_id)";

$stmt = $conn->prepare("
    SELECT p.patient_id, p.full_name, p.gender, p.phone, p.email, p.dob, p.blood_group, 
           p.town, p.werada, p.home_no, p.additional_address, p.registration_date,
           po.summary, po.last_visit, po.critical_notes, po.profile_picture
    FROM patients p
    LEFT JOIN patient_overview po ON p.patient_id = po.patient_id
    WHERE p.patient_id = :patient_id AND $where_clause
");
$params = ['patient_id' => $patient_id, 'user_id' => $user_id];
$stmt->execute($params);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$patient) {
    file_put_contents('debug.log', "Patient not found or no permission - Patient ID: $patient_id, User ID: $user_id\n", FILE_APPEND);
    echo "<p>Patient not found or you don't have permission to view this patient's details.</p>";
    exit;
}

// Fetch additional patient details
$stmt = $conn->prepare("SELECT allergies, chronic_conditions, emergency_contact_name, emergency_contact_phone FROM patient_details WHERE patient_id = :patient_id");
$stmt->execute(['patient_id' => $patient_id]);
$patient_details = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

// Handle additional info submission (for doctors or patient-like view)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['allergies']) && ($_SESSION['role'] === 'doctor' || $is_doctor_viewing_as_patient)) {
    try {
        $stmt = $conn->prepare("
            INSERT INTO patient_details (patient_id, allergies, chronic_conditions, emergency_contact_name, emergency_contact_phone, updated_by)
            VALUES (:patient_id, :allergies, :chronic_conditions, :emergency_contact_name, :emergency_contact_phone, :updated_by)
            ON DUPLICATE KEY UPDATE
                allergies = :allergies,
                chronic_conditions = :chronic_conditions,
                emergency_contact_name = :emergency_contact_name,
                emergency_contact_phone = :emergency_contact_phone,
                updated_by = :updated_by,
                updated_at = NOW()
        ");
        $stmt->execute([
            'patient_id' => $patient_id,
            'allergies' => $_POST['allergies'] ?: null,
            'chronic_conditions' => $_POST['chronic_conditions'] ?: null,
            'emergency_contact_name' => $_POST['emergency_contact_name'] ?: null,
            'emergency_contact_phone' => $_POST['emergency_contact_phone'] ?: null,
            'updated_by' => $_SESSION['original_user_id'] ?? $user_id
        ]);
        $success = "Additional patient information saved!";
        header("Location: overview.php?patient_id=$patient_id" . ($is_doctor_viewing_as_patient ? "&as_patient=1&patient_user_id=$user_id" : ""));
        exit;
    } catch (PDOException $e) {
        $error = "Error saving additional info: " . $e->getMessage();
    }
}

// Handle profile picture upload (for doctors or patient-like view)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture']) && ($_SESSION['role'] === 'doctor' || $is_doctor_viewing_as_patient)) {
    $patient_id = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT);
    if (!$patient_id) {
        $error = "Invalid patient ID.";
    } else {
        file_put_contents('debug.log', "Profile Upload - File: " . print_r($_FILES, true) . ", Patient ID: $patient_id\n", FILE_APPEND);
        $file = $_FILES['profile_picture'];
        if ($file['error'] === 0) {
            if (!in_array($file['type'], ['image/jpeg', 'image/png'])) {
                $error = "Only JPEG or PNG images are allowed.";
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $error = "File size must be less than 5MB.";
            } else {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $newName = 'Uploads/patient_' . $patient_id . '.' . $ext;
                if (!is_dir('Uploads')) {
                    mkdir('Uploads', 0777, true);
                }
                if (move_uploaded_file($file['tmp_name'], $newName)) {
                    try {
                        $stmt = $conn->prepare("
                            INSERT INTO patient_overview (patient_id, profile_picture)
                            VALUES (:patient_id, :pic)
                            ON DUPLICATE KEY UPDATE profile_picture = :pic
                        ");
                        $stmt->execute(['patient_id' => $patient_id, 'pic' => $newName]);
                        $success = "Profile picture uploaded successfully!";
                        header("Location: overview.php?patient_id=$patient_id" . ($is_doctor_viewing_as_patient ? "&as_patient=1&patient_user_id=$user_id" : ""));
                        exit;
                    } catch (PDOException $e) {
                        $error = "Error updating database: " . $e->getMessage();
                    }
                } else {
                    $error = "Error moving uploaded file.";
                }
            }
        } else {
            $error = "Invalid file upload: " . $file['error'];
        }
    }
}

// Handle diagnosis status update (for doctors or patient-like view)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['diagnosis_status']) && ($_SESSION['role'] === 'doctor' || $is_doctor_viewing_as_patient)) {
    $status = $_POST['diagnosis_status'];
    try {
        $stmt = $conn->prepare("
            UPDATE medical_history 
            SET status = :status, updated_by = :user_id, updated_at = NOW()
            WHERE patient_id = :patient_id
        ");
        $stmt->execute([
            'status' => $status,
            'user_id' => $_SESSION['original_user_id'] ?? $user_id,
            'patient_id' => $patient_id
        ]);
        $stmt = $conn->prepare("
            INSERT INTO notifications (sender_id, receiver_id, message, type, patient_id)
            SELECT :user_id, p.user_id, :message, 'history_update', :patient_id
            FROM patients p WHERE p.patient_id = :patient_id
        ");
        $stmt->execute([
            'user_id' => $_SESSION['original_user_id'] ?? $user_id,
            'message' => "Diagnosis status updated to $status",
            'patient_id' => $patient_id
        ]);
        $success = "Diagnosis status updated to $status!";
    } catch (PDOException $e) {
        $error = "Error updating status: " . $e->getMessage();
    }
}

// Fetch current diagnosis status
$stmt = $conn->prepare("
    SELECT status FROM medical_history 
    WHERE patient_id = :patient_id 
    ORDER BY created_at DESC LIMIT 1
");
$stmt->execute(['patient_id' => $patient_id]);
$current_status = $stmt->fetchColumn() ?: 'Pending';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Overview - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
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

        .profile-pic {
            max-width: 150px;
            border-radius: 50%;
            border: 3px solid #3788df;
            margin-bottom: 15px;
            transition: transform 0.3s;
        }

        .profile-pic:hover {
            transform: scale(1.05);
        }

        .drop-zone {
            border: 2px dashed #3788df;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            border-radius: 8px;
            background: #f8f9fa;
            transition: background 0.2s;
        }

        .drop-zone.dragover {
            background: #e1f0ff;
        }

        .form-control,
        .form-select {
            border-radius: 8px;
            transition: border-color 0.2s;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #3788df;
            box-shadow: 0 0 5px rgba(55, 136, 223, 0.5);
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

        .doctor-note {
            background: #e1f0ff;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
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

        #cropModal .modal-dialog {
            max-width: 800px;
        }

        #cropper-container {
            max-height: 400px;
            overflow: auto;
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="text-center mb-4">
            <img src="../images/health_desu.jpg" height="80px" width="80px" class="rounded-circle">
            <h4 class="mt-2"><?php echo APP_NAME; ?></h4>
        </div>
        <?php
        $query_params = "patient_id=" . (isset($patient_id) ? $patient_id : '');
        if ($is_doctor_viewing_as_patient) {
            $query_params .= "&as_patient=1&patient_user_id=" . $_SESSION['user_id'];
        }
        ?>
        <a href="index.php?<?php echo $query_params; ?>"><i class="fas fa-home me-2"></i>Overview</a>
        <a href="history.php?<?php echo $query_params; ?>"><i class="fas fa-notes-medical me-2"></i>Medical History</a>
        <a href="laboratory.php?<?php echo $query_params; ?>"><i class="fas fa-vial me-2"></i>Lab Results</a>
        <a href="medicines.php?<?php echo $query_params; ?>"><i class="fas fa-pills me-2"></i>Medicines</a>
        <?php if ($is_doctor_viewing_as_patient): ?>
            <a href="../login/doctor_dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Back to Dashboard</a>
        <?php endif; ?>
        <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </div>
    <!-- Navbar -->
    <nav class="navbar">
        <button class="btn btn-light" id="toggleSidebar">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="mb-0"><?php echo APP_NAME; ?> - Patient Overview</h1>
    </nav>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="container">
            <?php if ($is_doctor_viewing_as_patient): ?>
                <div class="doctor-note">
                    <p><strong>Note:</strong> You are viewing this page as the patient <?php echo htmlspecialchars($patient['full_name']); ?>. Use the forms below to add or update information.</p>
                </div>
            <?php endif; ?>
            <?php if (isset($success)): ?>
                <div class="alert alert-success animate__animated animate__fadeIn"><?php echo $success; ?></div>
            <?php elseif (isset($error)): ?>
                <div class="alert alert-danger animate__animated animate__fadeIn"><?php echo $error; ?></div>
            <?php endif; ?>
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 text-center">
                            <?php if (!empty($patient['profile_picture'])): ?>
                                <img src="../<?php echo htmlspecialchars($patient['profile_picture']); ?>" class="profile-pic" alt="Profile Picture" data-bs-toggle="tooltip" title="Click to view full size" onclick="window.open(this.src, '_blank')">
                            <?php else: ?>
                                <p>No profile picture available.</p>
                            <?php endif; ?>
                            <?php if ($_SESSION['role'] === 'doctor' || $is_doctor_viewing_as_patient): ?>
                                <form id="profilePicForm" method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="patient_id" value="<?php echo $patient_id; ?>">
                                    <div class="drop-zone" id="dropZone">
                                        <p>Drag & drop profile picture or click to select (JPEG, PNG, max 5MB)</p>
                                        <input type="file" name="profile_picture" id="fileInput" accept="image/jpeg,image/png" style="display: none;">
                                    </div>
                                    <button type="button" class="btn btn-primary mt-2" id="cropBtn" disabled>Crop & Upload</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-8">
                            <h3>Patient Details</h3>
                            <p><strong>Full Name:</strong> <?php echo htmlspecialchars($patient['full_name']); ?></p>
                            <p><strong>Gender:</strong> <?php echo htmlspecialchars($patient['gender']); ?></p>
                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($patient['phone']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($patient['email']); ?></p>
                            <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($patient['dob']); ?></p>
                            <p><strong>Blood Group:</strong> <?php echo htmlspecialchars($patient['blood_group'] ?: 'Not specified'); ?></p>
                            <p><strong>Address:</strong> <?php echo htmlspecialchars($patient['town'] . ', ' . $patient['werada'] . ', ' . $patient['home_no']); ?></p>
                            <p><strong>Additional Address:</strong> <?php echo htmlspecialchars($patient['additional_address'] ?: 'N/A'); ?></p>
                            <p><strong>Registration Date:</strong> <?php echo htmlspecialchars($patient['registration_date']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Medical Overview -->
            <div class="card mb-4">
                <div class="card-body">
                    <h3>Medical Overview</h3>
                    <p><strong>Summary:</strong> <?php echo htmlspecialchars($patient['summary'] ?: 'No summary available.'); ?></p>
                    <p><strong>Last Visit:</strong> <?php echo htmlspecialchars($patient['last_visit'] ?: 'No visits recorded.'); ?></p>
                    <p><strong>Critical Notes:</strong> <?php echo htmlspecialchars($patient['critical_notes'] ?: 'No critical notes.'); ?></p>
                    <p><strong>Diagnosis Status:</strong> <?php echo htmlspecialchars($current_status); ?></p>
                </div>
            </div>
            <!-- Additional Patient Details Form -->
            <?php if ($_SESSION['role'] === 'doctor' || $is_doctor_viewing_as_patient): ?>
                <div class="card mb-4">
                    <div class="card-body">
                        <h3>Additional Patient Information</h3>
                        <form method="POST" id="additionalInfoForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="allergies" class="form-label">Allergies</label>
                                    <textarea class="form-control" id="allergies" name="allergies" rows="3" placeholder="e.g., Penicillin, Peanuts"><?php echo htmlspecialchars($patient_details['allergies'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="chronic_conditions" class="form-label">Chronic Conditions</label>
                                    <textarea class="form-control" id="chronic_conditions" name="chronic_conditions" rows="3" placeholder="e.g., Diabetes, Hypertension"><?php echo htmlspecialchars($patient_details['chronic_conditions'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="emergency_contact_name" class="form-label">Emergency Contact Name</label>
                                    <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name" value="<?php echo htmlspecialchars($patient_details['emergency_contact_name'] ?? ''); ?>" placeholder="e.g., John Doe">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="emergency_contact_phone" class="form-label">Emergency Contact Phone</label>
                                    <input type="tel" class="form-control" id="emergency_contact_phone" name="emergency_contact_phone" value="<?php echo htmlspecialchars($patient_details['emergency_contact_phone'] ?? ''); ?>" placeholder="e.g., +251912345678">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Save Additional Information</button>
                        </form>
                    </div>
                </div>
                <!-- Diagnosis Status Form -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h3>Update Diagnosis Status</h3>
                        <form method="POST">
                            <div class="mb-3">
                                <label for="diagnosis_status" class="form-label">Status</label>
                                <select name="diagnosis_status" id="diagnosis_status" class="form-select" required>
                                    <option value="Pending" <?php echo $current_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Viewed" <?php echo $current_status === 'Viewed' ? 'selected' : ''; ?>>Viewed</option>
                                    <option value="Diagnosed" <?php echo $current_status === 'Diagnosed' ? 'selected' : ''; ?>>Diagnosed</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Update Status</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cropper Modal -->
    <div class="modal fade" id="cropModal" tabindex="-1" aria-labelledby="cropModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cropModalLabel">Crop Profile Picture</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="cropper-container">
                        <img id="cropper-image" src="" alt="Image to crop">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="cropBtn">Crop & Upload</button>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <p>© 2025 Yanet@123. All rights reserved.</p>
        <p>Hawassa, Ethiopia</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
    <script>
        // Sidebar Toggle
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const toggleSidebarBtn = document.getElementById('toggleSidebar');
        toggleSidebarBtn.addEventListener('click', () => {
            sidebar.classList.toggle('sidebar-hidden');
            mainContent.classList.toggle('full-width');
        });

        // Profile Picture Upload with Cropper.js
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const cropBtn = document.getElementById('cropBtn');
        const cropModal = new bootstrap.Modal(document.getElementById('cropModal'));
        let cropper;

        if (dropZone && fileInput) {
            dropZone.addEventListener('click', () => fileInput.click());
            dropZone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropZone.classList.add('dragover');
            });
            dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
            dropZone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropZone.classList.remove('dragover');
                fileInput.files = e.dataTransfer.files;
                handleFileSelect();
            });
            fileInput.addEventListener('change', handleFileSelect);
        }

        function handleFileSelect() {
            const file = fileInput.files[0];
            if (file) {
                if (!['image/jpeg', 'image/png'].includes(file.type)) {
                    alert('Please select a JPEG or PNG image.');
                    fileInput.value = '';
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size must be less than 5MB.');
                    fileInput.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => {
                    const img = document.getElementById('cropper-image');
                    img.src = e.target.result;
                    cropModal.show();
                    if (cropper) cropper.destroy();
                    cropper = new Cropper(img, {
                        aspectRatio: 1,
                        viewMode: 1,
                        autoCropArea: 0.8,
                        responsive: true,
                    });
                    cropBtn.disabled = false;
                };
                reader.readAsDataURL(file);
            }
        }

        document.getElementById('cropBtn').addEventListener('click', () => {
            if (cropper) {
                cropper.getCroppedCanvas({
                    width: 150,
                    height: 150,
                }).toBlob((blob) => {
                    const formData = new FormData();
                    formData.append('profile_picture', blob, `patient_${<?php echo $patient_id; ?>}.jpg`);
                    formData.append('patient_id', <?php echo $patient_id; ?>);
                    fetch(window.location.href, {
                        method: 'POST',
                        body: formData,
                    }).then(response => {
                        if (response.ok) {
                            window.location.reload();
                        } else {
                            alert('Error uploading image.');
                        }
                    }).catch(error => {
                        alert('Network error: ' + error.message);
                    });
                    cropModal.hide();
                }, 'image/jpeg');
            }
        });

        // Tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
    </script>
</body>

</html>