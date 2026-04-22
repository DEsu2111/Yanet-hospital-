<?php
// File: admin/patient-management.php

require_once '../db_connect.php';

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'super_admin') {
    header("Location: ../login/access_denied.php");
    exit();
}

// Search functionality
$search = isset($_GET['search']) ? "%{$_GET['search']}%" : '%';
$stmt = $conn->prepare("SELECT p.*, b.branch_name, d.full_name AS doctor_name 
                       FROM patients p
                       LEFT JOIN branches b ON p.branch_id = b.branch_id
                       LEFT JOIN doctors d ON p.assigned_doctor_id = d.doctor_id
                       WHERE p.full_name LIKE ? OR p.phone LIKE ?
                       ORDER BY p.registration_date DESC");
$stmt->execute([$search, $search]);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch doctors for assignment
$doctors = $conn->query("SELECT doctor_id, full_name FROM doctors")->fetchAll();
$branches = $conn->query("SELECT * FROM branches")->fetchAll();
?>

<!DOCTYPE html>
<html>

<head>
    <title>Manage Patients</title>
    <!-- Include same headers as dashboard -->
</head>

<body>
    <!-- Include sidebar navigation -->

    <div class="col-md-9 p-4">
        <h3>Patient Management</h3>

        <!-- Search Bar -->
        <form class="mb-4">
            <div class="input-group">
                <input type="text" name="search" class="form-control"
                    placeholder="Search by name or phone"
                    value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                <button class="btn btn-primary">Search</button>
            </div>
        </form>

        <!-- Patient Table -->
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Branch</th>
                    <th>Assigned Doctor</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($patients as $patient): ?>
                    <tr>
                        <td><?= htmlspecialchars($patient['full_name']) ?></td>
                        <td>
                            <?= htmlspecialchars($patient['phone']) ?><br>
                            <?= htmlspecialchars($patient['email']) ?>
                        </td>
                        <td><?= htmlspecialchars($patient['branch_name']) ?></td>
                        <td><?= htmlspecialchars($patient['doctor_name'] ?? 'None') ?></td>
                        <td>
                            <button class="btn btn-sm btn-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#editModal<?= $patient['patient_id'] ?>">
                                Edit
                            </button>
                            <!-- Edit Modal -->
                            <div class="modal fade" id="editModal<?= $patient['patient_id'] ?>">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="update_patient.php">
                                            <input type="hidden" name="patient_id"
                                                value="<?= $patient['patient_id'] ?>">
                                            <div class="modal-header">
                                                <h5>Edit Patient</h5>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label>Assigned Doctor</label>
                                                    <select name="doctor_id" class="form-select">
                                                        <option value="">None</option>
                                                        <?php foreach ($doctors as $doc): ?>
                                                            <option value="<?= $doc['doctor_id'] ?>"
                                                                <?= $doc['doctor_id'] == $patient['assigned_doctor_id'] ? 'selected' : '' ?>>
                                                                <?= $doc['full_name'] ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label>Branch</label>
                                                    <select name="branch_id" class="form-select" required>
                                                        <?php foreach ($branches as $branch): ?>
                                                            <option value="<?= $branch['branch_id'] ?>"
                                                                <?= $branch['branch_id'] == $patient['branch_id'] ? 'selected' : '' ?>>
                                                                <?= $branch['branch_name'] ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="submit" class="btn btn-primary">Save</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>

</html>