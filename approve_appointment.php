<?php
// approve_appointment.php

require_once 'db_connect.php'; 

if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST['appointment_id'])) {
    header("Location: dashboard.php");
    exit();
}

$appointment_id = filter_var($_POST['appointment_id'], FILTER_VALIDATE_INT);

if (!$appointment_id) {
    header("Location: dashboard.php?status=error&msg=Invalid appointment ID.");
    exit();
}

// Prepare the update statement
$sql = "UPDATE appointments SET status = 'confirmed' WHERE id = ?";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $appointment_id);

    if ($stmt->execute()) {
        // Success
        $stmt->close();
        if (function_exists('close_db_connection')) {
            close_db_connection($conn);
        }
        header("Location: dashboard.php?status=appointment_approved");
        exit();
    } else {
        // Execution error
        $error_msg = $stmt->error;
        $stmt->close();
        if (function_exists('close_db_connection')) {
            close_db_connection($conn);
        }
        header("Location: dashboard.php?status=error&msg=Database execution failed: " . urlencode($error_msg));
        exit();
    }
} else {
    // Preparation error
    $error_msg = $conn->error;
    if (function_exists('close_db_connection')) {
        close_db_connection($conn);
    }
    header("Location: dashboard.php?status=error&msg=SQL statement failed: " . urlencode($error_msg));
    exit();
}
?>