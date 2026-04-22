<?php
require '../includes/auth_check.php';
require '../../db_connect.php';

// Verify admin role
if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'super_admin') {
    header("Location: ../login/access_denied.php");
    exit();
}

// Handle doctor creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_doctor'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $fullName = $_POST['full_name'];
    $specialty = $_POST['specialty'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $branchId = $_POST['branch_id'];

    try {
        $conn->beginTransaction();

        // Create user first
        $stmt = $conn->prepare("INSERT INTO users (username, password, role, email) 
                               VALUES (?, ?, 'doctor', ?)");
        $stmt->execute([$username, $password, $email]);
        $userId = $conn->lastInsertId();

        // Create doctor profile
        $stmt = $conn->prepare("INSERT INTO doctors (user_id, full_name, specialty, email, phone, branch_id)
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $fullName, $specialty, $email, $phone, $branchId]);

        $conn->commit();
        $_SESSION['success'] = "Doctor added successfully!";
    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Error adding doctor: " . $e->getMessage();
    }
}

// Fetch all doctors
$stmt = $conn->prepare("SELECT d.*, b.branch_name 
                       FROM doctors d
                       JOIN branches b ON d.branch_id = b.branch_id");
$stmt->execute();
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch branches for dropdown
$branches = $conn->query("SELECT * FROM branches")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Doctors</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <div class="container mt-5">
        <h2>Manage Doctors</h2>

        <?php include '../../includes/messages.php'; ?>

        <!-- Add Doctor Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h4>Add New Doctor</h4>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <input type="text" name="full_name" class="form-control mb-3" placeholder="Full Name" required>
                        </div>
                        <div class="col-md-6">
                            <input type="text" name="username" class="form-control mb-3" placeholder="Username" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
                        </div>
                        <div class="col-md-6">
                            <select name="specialty" class="form-select mb-3" required>
                                <option value="">Select Specialty</option>
                                <option value="Cardiology">Cardiology</option>
                                <option value="Pediatrics">Pediatrics</option>
                                <!-- Add more specialties -->
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <input type="email" name="email" class="form-control mb-3" placeholder="Email" required>
                        </div>
                        <div class="col-md-6">
                            <select name="branch_id" class="form-select mb-3" required>
                                <option value="">Select Branch</option>
                                <?php foreach ($branches as $branch): ?>
                                    <option value="<?= $branch['branch_id'] ?>"><?= $branch['branch_name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="add_doctor" class="btn btn-primary">Add Doctor</button>
                </form>
            </div>
        </div>

        <!-- Doctors List -->
        <div class="card">
            <div class="card-header">
                <h4>Doctor List</h4>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Specialty</th>
                            <th>Branch</th>
                            <th>Contact</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($doctors as $doctor): ?>
                            <tr>
                                <td><?= htmlspecialchars($doctor['full_name']) ?></td>
                                <td><?= htmlspecialchars($doctor['specialty']) ?></td>
                                <td><?= htmlspecialchars($doctor['branch_name']) ?></td>
                                <td>
                                    <?= htmlspecialchars($doctor['email']) ?><br>
                                    <?= htmlspecialchars($doctor['phone']) ?>
                                </td>
                                <td>
                                    <a href="edit-doctor.php?id=<?= $doctor['doctor_id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?= $doctor['doctor_id'] ?>)">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        function confirmDelete(doctorId) {
            if (confirm("Are you sure you want to delete this doctor?")) {
                window.location.href = `delete-doctor.php?id=${doctorId}`;
            }
        }
    </script>
</body>

</html>