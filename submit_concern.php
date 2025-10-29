<?php
session_start();
// Include database connection
// IMPORTANT: Ensure your database connection file is named 'db_connect.php'
@include_once 'db_connect.php'; 

// --- 1. Security Check: Only allow logged-in users to submit detailed concerns ---
// We check for student_id as it is reliably set on login
if (!isset($_SESSION['student_id'])) {
    // If not logged in, redirect them back to the sign-in page
    header("Location: signin.php");
    exit();
}

// Check for required database connection and POST request
if (!isset($conn) || $conn->connect_error) {
    // Redirect with an error if database connection failed
    error_log("Detailed Concern: Database connection failed.");
    header("Location: index.php?error=db_error");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    // Only allow POST requests (direct URL access will redirect)
    header("Location: index.php");
    exit();
}

// --- 2. Data Collection and Validation ---
$concern_type = trim($_POST['concern-type'] ?? '');
$concern_detail = trim($_POST['concern-detail'] ?? '');
$preferred_contact = trim($_POST['preferred-contact'] ?? '');

// Simple validation
if (empty($concern_type) || empty($concern_detail) || empty($preferred_contact)) {
    // If validation fails, send back with an error flag
    header("Location: index.php?error=validation_failed");
    exit();
}

// Determine the author ID. We use student_id as the foreign key.
$author_id = $_SESSION['student_id']; 

// --- 3. Database Insertion (Using Prepared Statement) ---
// Note: We are using 'full_concerns' table name to match your dashboard.php
$sql = "
    INSERT INTO full_concerns 
        (author_id, concern_type, detail, preferred_contact, status) 
    VALUES 
        (?, ?, ?, ?, 'new')
";

if ($stmt = $conn->prepare($sql)) {
    // Bind parameters: 's' for strings
    $stmt->bind_param("ssss", $author_id, $concern_type, $concern_detail, $preferred_contact);

    if ($stmt->execute()) {
        // SUCCESS: Redirect back to index with a success message
        $stmt->close();
        
        // Close connection
        if (function_exists('close_db_connection')) {
            close_db_connection($conn);
        }
        
        // Redirect to the top of the dashboard/index
        header("Location: index.php?status=concern_submitted"); 
    } else {
        // Failure: Database execution error
        error_log("Detailed Concern submission failed: " . $stmt->error);
        $stmt->close();
        header("Location: index.php?error=db_insert_failed");
    }

} else {
    // Failure: SQL statement preparation error
    error_log("Detailed Concern SQL prepare error: " . $conn->error);
    header("Location: index.php?error=db_prepare_failed");
}

// Close connection if not closed already
if (isset($conn) && $conn->connect_error === null && function_exists('close_db_connection')) {
    close_db_connection($conn);
}
exit();
?>