<?php
// book_appointment.php - Dual Insertion for Appointment and Concern

session_start();
@include_once 'db_connect.php'; 

const DAILY_APPOINTMENT_LIMIT = 5;

// --- 1. Security Check ---
if (!isset($_SESSION['student_id'])) {
    header("Location: signin.php");
    exit();
}
$author_id = $_SESSION['student_id']; 

if (!isset($conn) || $conn->connect_error) {
    error_log("DB CONNECTION ERROR: " . ($conn->connect_error ?? 'Connection object failed to instantiate'));
    header("Location: index.php?error=db_error");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit();
}

// --- 2. Data Collection and Validation for BOTH ---
// Appointment Data
$datetime_str = trim($_POST['datetime'] ?? '');
$counselor = trim($_POST['counselor'] ?? 'Assigned Counselor');
$appointment_status = 'pending';

// Concern Data (Now included in the same form post)
$concern_type = trim($_POST['concern-type'] ?? '');
$concern_detail = trim($_POST['concern-detail'] ?? '');
$preferred_contact = trim($_POST['preferred-contact'] ?? '');
$concern_status = 'new';

// Combined Validation
if (empty($datetime_str) || empty($concern_type) || empty($concern_detail) || empty($preferred_contact)) {
    header("Location: index.php?error=validation_failed");
    exit();
}

$appointment_date = date('Y-m-d', strtotime($datetime_str));

// --- 3. Slot Check Logic (Appointment) ---
$count_sql = "
    SELECT COUNT(*) as total_confirmed 
    FROM appointments 
    WHERE DATE(datetime) = ? AND status = 'confirmed'
";

$total_confirmed = 0;
if ($stmt = $conn->prepare($count_sql)) {
    $stmt->bind_param("s", $appointment_date);
    $stmt->execute();
    $count_result = $stmt->get_result();
    $count_row = $count_result->fetch_assoc();
    $total_confirmed = $count_row['total_confirmed'];
    $stmt->close();
}

if ($total_confirmed >= DAILY_APPOINTMENT_LIMIT) {
    // Limit reached for confirmed appointments on this day
    header("Location: index.php?status=appointment_limit_reached");
    exit();
}

// --- 4. TRANSACTION START ---
// Begin a transaction to ensure both inserts succeed or fail together
$conn->begin_transaction();
$success = true;

// --- 5. Insertion 1: Insert Appointment ---
$insert_appt_sql = "
    INSERT INTO appointments 
        (author_id, counselor, datetime, status) 
    VALUES 
        (?, ?, ?, ?)
";

if ($stmt_appt = $conn->prepare($insert_appt_sql)) {
    $stmt_appt->bind_param("ssss", $author_id, $counselor, $datetime_str, $appointment_status);

    if (!$stmt_appt->execute()) {
        error_log("Appointment submission failed: " . $stmt_appt->error);
        $success = false;
    }
    $stmt_appt->close();
} else {
    error_log("Appointment SQL prepare error: " . $conn->error);
    $success = false;
}

// --- 6. Insertion 2: Insert Detailed Concern (Only if Appointment succeeded so far) ---
if ($success) {
    $insert_concern_sql = "
        INSERT INTO full_concerns 
            (author_id, concern_type, detail, preferred_contact, status) 
        VALUES 
            (?, ?, ?, ?, ?)
    ";

    if ($stmt_concern = $conn->prepare($insert_concern_sql)) {
        $stmt_concern->bind_param("sssss", $author_id, $concern_type, $concern_detail, $preferred_contact, $concern_status);

        if (!$stmt_concern->execute()) {
            error_log("Detailed Concern submission failed: " . $stmt_concern->error);
            $success = false;
        }
        $stmt_concern->close();
    } else {
        error_log("Detailed Concern SQL prepare error: " . $conn->error);
        $success = false;
    }
}


// --- 7. Final Commit/Rollback and Redirect ---
if ($success) {
    $conn->commit(); // Save both changes
    if (function_exists('close_db_connection')) {
        close_db_connection($conn);
    }
    // Redirect with success flag
    header("Location: index.php?status=appointment_success_and_concern_logged");
} else {
    $conn->rollback(); // Revert both changes
    if (function_exists('close_db_connection')) {
        close_db_connection($conn);
    }
    // Redirect with error flag
    header("Location: index.php?error=db_insert_failed_dual");
}
exit();
?>