<?php
// Database credentials (REPLACE WITH YOUR ACTUAL DETAILS)
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "safespace_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to safely close the connection
function close_db_connection($conn) {
    $conn->close();
}
?>