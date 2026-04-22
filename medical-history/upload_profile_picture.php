<?php
require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {
    $patient_id = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT);
    $file = $_FILES['profile_picture'];

    if ($file['error'] === 0) {
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $newName = 'uploads/patient_' . $patient_id . '.' . $ext;

        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }

        move_uploaded_file($file['tmp_name'], $newName);

        $stmt = $conn->prepare("UPDATE patients SET profile_picture = :pic WHERE patient_id = :pid");
        $stmt->execute(['pic' => $newName, 'pid' => $patient_id]);

        header("Location: patient-overview.php?patient_id=$patient_id");
        exit;
    } else {
        echo "Error uploading file.";
    }
}
