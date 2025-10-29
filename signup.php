// --- START OF signup.php (New File) ---

<?php
session_start();
// Include database connection (Ensure db_connect.php is in the same directory)
@include_once 'db_connect.php'; 

$error_message = '';
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = trim($_POST['student_id'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // --- Validation ---
    if (empty($student_id) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error_message = "Password must be at least 8 characters long.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with(strtolower($email), '@edu.ph')) {
        $error_message = "Email must be a valid student email ending in '@edu.ph'.";
    } elseif (!isset($conn) || $conn->connect_error) {
        $error_message = "Database connection failed. Cannot register.";
    } else {
        // --- Database Logic ---
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $user_id = uniqid('user_'); // Generate a unique user ID for Firebase/Cookie reference

        // Check if email or student ID already exists
        $check_sql = "SELECT user_id FROM users WHERE email = ? OR student_id = ?";
        if ($check_stmt = $conn->prepare($check_sql)) {
            $check_stmt->bind_param("ss", $email, $student_id);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $error_message = "A user with this email or student ID already exists.";
                $check_stmt->close();
            } else {
                $check_stmt->close();
                
                // Insert new user
                $insert_sql = "INSERT INTO users (user_id, student_id, email, password_hash) VALUES (?, ?, ?, ?)";
                if ($insert_stmt = $conn->prepare($insert_sql)) {
                    $insert_stmt->bind_param("ssss", $user_id, $student_id, $email, $password_hash);
                    if ($insert_stmt->execute()) {
                        $success_message = "Account created successfully. You can now sign in.";
                        // Redirect to signin.php after a brief success display or immediately
                        // header("Location: signin.php?signup_success=1");
                        // exit();
                    } else {
                        $error_message = "Registration failed: " . $conn->error;
                    }
                    $insert_stmt->close();
                } else {
                    $error_message = "A database error occurred during registration.";
                }
            }
        }
        close_db_connection($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - SafeSpace Counseling</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Function to toggle password visibility
        function togglePassword(id) {
            const input = document.getElementById(id);
            if (input.type === "password") {
                input.type = "text";
            } else {
                input.type = "password";
            }
        }
    </script>
</head>
<body class="font-sans antialiased bg-muted/30 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-lg bg-white p-8 rounded-xl shadow-2xl border">
        <div class="text-center mb-8">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-8 w-8 text-secondary mx-auto mb-2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <h2 class="text-2xl font-bold">Create Your Account</h2>
            <p class="text-muted-foreground text-sm">Confidential access for students.</p>
        </div>

        <?php if ($error_message): ?>
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4 border border-red-200 font-medium">
                ⚠️ <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="bg-green-100 text-green-700 p-3 rounded-lg mb-4 border border-green-200 font-medium">
                ✅ <?php echo htmlspecialchars($success_message); ?>
                <p class="mt-2">Redirecting to <a href="signin.php" class="font-bold underline">Sign In</a>...</p>
                <script>
                    // Wait 3 seconds then redirect to signin.php
                    setTimeout(() => {
                        window.location.href = "signin.php";
                    }, 3000); 
                </script>
            </div>
        <?php endif; ?>

        <form action="signup.php" method="POST" class="space-y-4">
            <div>
                <label for="student_id" class="text-sm font-medium leading-none mb-2 block">Student ID Number</label>
                <input type="text" id="student_id" name="student_id" required placeholder="e.g., 2023-00123" class="flex h-10 w-full rounded-lg border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary" value="<?php echo htmlspecialchars($_POST['student_id'] ?? ''); ?>">
            </div>
            <div>
                <label for="email" class="text-sm font-medium leading-none mb-2 block">Email</label>
                <input type="email" id="email" name="email" required placeholder="your.name@edu.ph" pattern=".*@edu\.ph$" title="Email must end with @edu.ph" class="flex h-10 w-full rounded-lg border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            
            <div>
                <label for="password" class="text-sm font-medium leading-none mb-2 block">Password</label>
                <div class="relative">
                    <input type="password" id="password" name="password" required placeholder="Minimum 8 characters" class="flex h-10 w-full rounded-lg border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
                    <button type="button" onclick="togglePassword('password')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-sm leading-5 text-gray-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>
            
            <div>
                <label for="confirm_password" class="text-sm font-medium leading-none mb-2 block">Confirm Password</label>
                <div class="relative">
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm your password" class="flex h-10 w-full rounded-lg border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary">
                    <button type="button" onclick="togglePassword('confirm_password')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-sm leading-5 text-gray-600">
                         <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>
            
            <button type="submit" class="mt-6 inline-flex items-center justify-center rounded-lg text-sm font-medium bg-secondary text-secondary-foreground hover:bg-secondary/90 h-10 px-4 w-full">
                Sign Up
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-muted-foreground">
            Already have an account? 
            <a href="signin.php" class="text-secondary font-medium hover:underline">Sign In</a>
        </div>
    </div>
</body>
</html>