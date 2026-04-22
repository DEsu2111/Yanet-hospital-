<?php
// File: admin/appointments.php

require_once '../db_connect.php';

// Verify admin role
// ...

// Filter parameters
$status = $_GET['status'] ?? 'all';
$date = $_GET['date'] ?? '';

// Base query
$sql = "SELECT a.*, p.full_name AS patient_name, d.full_name AS doctor_name, b.branch_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.patient_id
        JOIN doctors d ON a.doctor_id = d.doctor_id
        JOIN branches b ON a.branch_id = b.branch_id";

$params = [];
if ($status !== 'all') {
    $sql .= " WHERE a.status = ?";
    $params[] = $status;
}
if (!empty($date)) {
    $sql .= $status === 'all' ? " WHERE " : " AND ";
    $sql .= "a.appointment_date = ?";
    $params[] = $date;
}
$sql .= " ORDER BY a.appointment_date DESC";

$stmt = $conn->prepare($sql);
// $stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- HTML Structure similar to previous pages -->
<table class="table">
    <thead>
        <tr>
            <th>Date</th>
            <th>Patient</th>
            <th>Doctor</th>
            <th>Branch</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($appointments as $apt): ?>
            <tr>
                <td><?= date('M d, Y H:i', strtotime($apt['appointment_date'] . ' ' . $apt['appointment_time'])) ?></td>
                <td><?= htmlspecialchars($apt['patient_name']) ?></td>
                <td>Dr. <?= htmlspecialchars($apt['doctor_name']) ?></td>
                <td><?= htmlspecialchars($apt['branch_name']) ?></td>
                <td>
                    <span class="badge bg-<?=
                                            $apt['status'] === 'approved' ? 'success' : ($apt['status'] === 'pending' ? 'warning' : 'secondary')
                                            ?>">
                        <?= ucfirst($apt['status']) ?>
                    </span>
                </td>
                <td>
                    <form method="POST" action="update_appointment.php" class="d-inline">
                        <input type="hidden" name="appointment_id" value="<?= $apt['appointment_id'] ?>">
                        <select name="status" class="form-select-sm" onchange="this.form.submit()">
                            <?php foreach (['pending', 'approved', 'completed', 'canceled'] as $s): ?>
                                <option value="<?= $s ?>" <?= $s === $apt['status'] ? 'selected' : '' ?>>
                                    <?= ucfirst($s) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>