<?php
session_start();
// Include database connection (Ensure db_connect.php is in the same directory)
@include_once 'db_connect.php'; 

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // The input can be EITHER email or student ID
    $identifier = trim($_POST['email_or_id'] ?? ''); 
    $password = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $error_message = "Email/Student ID and password are required.";
    } elseif (!isset($conn) || $conn->connect_error) {
        $error_message = "Database connection failed. Cannot log in.";
    } else {
        // --- NEW LOGIC: Check if identifier is an email or student ID ---
        $is_email = filter_var($identifier, FILTER_VALIDATE_EMAIL);

        if ($is_email) {
            // Identifier is an Email
            $sql = "SELECT user_id, student_id, password_hash FROM users WHERE email = ?";
            $param_type = "s";
            $param_value = $identifier;
        } else {
            // Identifier is assumed to be a Student ID
            $sql = "SELECT user_id, student_id, password_hash FROM users WHERE student_id = ?";
            $param_type = "s";
            $param_value = $identifier;
        }

        // --- Database Query Execution ---
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param($param_type, $param_value);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                // Verify password
                if (password_verify($password, $row['password_hash'])) {
                    // Success: Set session variables
                    $_SESSION['user_id'] = $row['user_id'];
                    $_SESSION['student_id'] = $row['student_id'];
                    $_SESSION['email'] = $row['email']; // Store the retrieved email

                    $stmt->close();
                    if (function_exists('close_db_connection')) {
                        close_db_connection($conn);
                    }
                    
                    // Redirect straight back to index
                    header("Location: index.php");
                    exit();
                } else {
                    $error_message = "Invalid ID/email or password.";
                }
            } else {
                $error_message = "Invalid ID/email or password.";
            }
            $stmt->close();
        } else {
            $error_message = "A database error occurred during login.";
        }
        
        if (isset($conn) && $conn->connect_error === null && function_exists('close_db_connection')) {
            close_db_connection($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - SafeSpace Counseling</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Placeholder for shared styles from index.php */
        body { font-family: 'Inter', sans-serif; }
        .bg-muted\/30 { background-color: hsl(210 40% 96.1% / 0.3); }
        .bg-secondary { background-color: hsl(270 90% 60%); }
        .text-secondary { color: hsl(270 90% 60%); }
        .text-secondary-foreground { color: hsl(0 0% 100%); }
    </style>
</head>
<body class="font-sans antialiased bg-muted/30 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md bg-white p-8 rounded-xl shadow-2xl border">
        <div class="text-center mb-8">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-8 w-8 text-secondary mx-auto mb-2"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            <h2 class="text-2xl font-bold">Welcome Back</h2>
            <p class="text-muted-foreground text-sm">Sign in to access your counseling tools.</p>
        </div>

        <?php if ($error_message): ?>
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4 border border-red-200 font-medium">
                ⚠️ <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form action="signin.php" method="POST" class="space-y-6">
            <div>
                <label for="email_or_id" class="text-sm font-medium leading-none mb-2 block">Student ID Number or Email Address</label>
                <input type="text" id="email_or_id" name="email_or_id" required placeholder="Enter ID number or @edu.ph email" class="flex h-10 w-full rounded-lg border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary" value="<?php echo htmlspecialchars($_POST['email_or_id'] ?? ''); ?>">
            </div>
            <div>
                <label for="password" class="text-sm font-medium leading-none mb-2 block">Password</label>
                <div class="relative">
                    <input type="password" id="password" name="password" required placeholder="••••••••" class="flex h-10 w-full rounded-lg border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
                </div>
            </div>
            
            <button type="submit" class="inline-flex items-center justify-center rounded-lg text-sm font-medium bg-secondary text-secondary-foreground hover:bg-secondary/90 h-10 px-4 w-full">
                Sign In
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-muted-foreground">
            Don't have an account? 
            <a href="signup.php" class="text-secondary font-medium hover:underline">Sign Up</a>
        </div>
    </div>
</body>
</html>