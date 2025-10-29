<?php
// index.php - TOP BLOCK (Before <!DOCTYPE html>)

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- Authentication Check ---
// If the user is not logged in, redirect them to the sign-in page.
if (!isset($_SESSION['student_id'])) {
    header("Location: signin.php");
    exit();
}
// --- End Authentication Check ---

// Include database connection (Ensure db_connect.php is in the same directory)
@include_once 'db_connect.php'; 

// Daily Appointment Limit
const DAILY_APPOINTMENT_LIMIT = 5;

// Initialize counts and user status variables
$today_confirmed_count = 0;
$remaining_slots = DAILY_APPOINTMENT_LIMIT;
$db_connected = false;
$user_appointment_status = null;
$user_appointment_date = null;

// Check if the connection was successful before querying
if (isset($conn) && $conn->connect_error === null) {
    $db_connected = true;
    
    // --- 1. Fetch Daily Slot Count ---
    $today_date = date('Y-m-d'); 
    $count_sql = "
        SELECT COUNT(*) as total_confirmed 
        FROM appointments 
        WHERE DATE(datetime) = ? AND status = 'confirmed'
    ";
    
    
    if ($stmt = $conn->prepare($count_sql)) {
        $stmt->bind_param("s", $today_date);
        $stmt->execute();
        $count_result = $stmt->get_result();
        $count_row = $count_result->fetch_assoc();
        $today_confirmed_count = $count_row['total_confirmed'];
        $stmt->close();
    }
    
    // Calculate remaining slots
    $remaining_slots = DAILY_APPOINTMENT_LIMIT - $today_confirmed_count;


    // --- 2. Fetch User Appointment Status (Requires Login) ---
    $authorId = $_SESSION['student_id'] ?? null;

    if ($authorId) {
        $status_sql = "
            SELECT status, datetime 
            FROM appointments 
            WHERE author_id = ? 
            ORDER BY booking_date DESC 
            LIMIT 1
        ";
        
        if ($status_stmt = $conn->prepare($status_sql)) {
            $status_stmt->bind_param("s", $authorId);
            $status_stmt->execute();
            $status_result = $status_stmt->get_result();
            
            if ($status_row = $status_result->fetch_assoc()) {
                $user_appointment_status = $status_row['status'];
                $user_appointment_date = date("M d, Y h:i A", strtotime($status_row['datetime']));
            }
            
            $status_stmt->close();
        }
    }

    // Close connection after all fetching
    if (function_exists('close_db_connection')) {
        close_db_connection($conn);
    }
} 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeSpace Counseling - Bullying Support & Mental Health</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: "hsl(210 40% 98%)",    // Soft Primary (light blue/cyan)
                        'primary-foreground': "hsl(222.2 47.4% 11.2%)", // Dark text
                        secondary: "hsl(270 90% 60%)", // Calming Secondary (lavender/purple)
                        'secondary-foreground': "hsl(0 0% 100%)",
                        muted: "hsl(210 40% 96.1%)",
                        'muted-foreground': "hsl(215.4 16.3% 46.9%)",
                        background: "hsl(0 0% 100%)",
                        card: "hsl(0 0% 100%)",
                        'card-foreground': "hsl(222.2 47.4% 11.2%)",
                        border: "hsl(214.3 31.8% 91.4%)",
                        input: "hsl(214.3 31.8% 91.4%)",
                        ring: "hsl(222.2 84% 4.9%)",
                        accent: "hsl(210 40% 96.1%)",
                    },
                    borderRadius: {
                        'xl': '1rem',
                        'lg': '0.5rem',
                        'md': '0.375rem',
                    },
                },
                fontFamily: {
                    sans: ['Inter', 'sans-serif'],
                },
            },
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        html { scroll-behavior: smooth; }
        h1, h2, h3 { font-weight: 700; }
        .icon { width: 1.5rem; height: 1.5rem; display: inline-block; }
    </style>

    <script type="module">
        // --- Placeholder for necessary global functions ---
        window.showToast = (title, message, type = 'success') => {
            const toaster = document.getElementById('toaster-container');
            const toast = document.createElement('div');
            toast.className = `p-4 rounded-lg shadow-lg mb-2 flex items-start space-x-3 transition-opacity duration-300 ${
                type === 'error' ? 'bg-red-500 text-white' : 'bg-primary text-primary-foreground'
            }`;
            toast.innerHTML = `
                <div class="flex-shrink-0 mt-0.5">
                    ${type === 'error' ? '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>' : '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>'}
                </div>
                <div>
                    <div class="font-medium">${title}</div>
                    <div class="text-sm">${message}</div>
                </div>
            `;
            toaster.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('opacity-0');
                toast.addEventListener('transitionend', () => toast.remove());
            }, 5000);
        };
        // End Placeholder
        
    </script>
</head>
<body class="font-sans antialiased bg-background text-card-foreground">

    <div class="min-h-screen">
        <header class="bg-white shadow-sm border-b sticky top-0 z-40">
            <div class="container mx-auto px-4 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-8 w-8 text-secondary"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                        <div>
                            <h1 class="font-bold text-lg">SafeSpace Counseling</h1>
                            <p class="text-xs text-muted-foreground">Bullying Support & Mental Health</p>
                        </div>
                    </div>
                    <nav class="hidden md:flex items-center space-x-6">
                        <a href="#services" class="text-sm font-medium hover:text-secondary transition-colors">Services</a>
                        <a href="#concern-box" class="text-sm font-medium hover:text-secondary transition-colors">Share Concern</a>
                        <a href="#book-appointment" class="text-sm font-medium hover:text-secondary transition-colors">Book Appointment</a>
                        <a href="#contact" class="text-sm font-medium hover:text-secondary transition-colors">Contact</a>
                        <button onclick="showToast('Crisis Line', 'Calling 988...', 'success')" class="inline-flex items-center justify-center rounded-lg text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-9 px-3">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 mr-2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-3.67-2.94 19.5 19.5 0 0 1-2.94-3.67A19.79 19.79 0 0 1 2 4.18 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            Crisis: 988
                        </button>
                    </nav>
                    <div id="user-info" class="text-xs text-muted-foreground ml-4 hidden sm:block">
                        User ID: <span id="user-id-display" class="font-mono"><?php echo htmlspecialchars($_SESSION['student_id'] ?? 'N/A'); ?></span>
                        <a href="logout.php" class="text-red-500 hover:underline ml-2">Logout</a>
                    </div>
                </div>
            </div>
        </header>

        <section class="py-16 bg-gradient-to-br from-secondary/5 to-primary/5">
            <div class="container mx-auto px-4">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                    <div>
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold transition-colors focus:outline-none focus:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 border-transparent bg-secondary text-secondary-foreground hover:bg-secondary/80 mb-4">Available 24/7</span>
                        <h1 class="text-4xl lg:text-5xl mb-6 leading-tight text-gray-900">
                            You're Not Alone in This Journey
                        </h1>
                        <p class="text-lg text-muted-foreground mb-8">
                            Professional counseling and support for bullying situations. Our licensed therapists 
                            provide confidential, compassionate care to help you heal and move forward.
                        </p>
                        <div class="flex flex-col sm:flex-row gap-4">
                            <a href="#book-appointment" class="inline-flex items-center justify-center rounded-lg text-lg font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-secondary text-secondary-foreground hover:bg-secondary/90 h-12 px-6">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 mr-2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                Get Support Now
                            </a>
                            <button onclick="showToast('Calling...', 'Dialing (555) 123-4567...', 'success')" class="inline-flex items-center justify-center rounded-lg text-lg font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-12 px-6">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5 mr-2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-3.67-2.94 19.5 19.5 0 0 1-2.94-3.67A19.79 19.79 0 0 1 2 4.18 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                Call (555) 123-4567
                            </button>
                        </div>
                    </div>
                    <div class="relative">
                        <img
                            src="ChatGPT.png"
                        />
                    </div>
                </div>
            </div>
        </section>

        <section id="services" class="py-16">
            <div class="container mx-auto px-4">
                <div class="text-center mb-12">
                    <h2 class="text-3xl mb-4">How We Can Help You</h2>
                    <p class="text-muted-foreground max-w-2xl mx-auto">
                        Our comprehensive approach addresses all forms of bullying and provides 
                        the support you need to heal and thrive.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <div class="rounded-xl border bg-card text-card-foreground shadow-lg text-center p-6">
                        <div class="p-6">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-12 w-12 text-secondary mx-auto mb-4"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <h3 class="text-xl font-medium mb-2">Individual Counseling</h3>
                            <p class="text-sm text-muted-foreground">
                                One-on-one sessions with licensed therapists specializing in bullying trauma and recovery.
                            </p>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card text-card-foreground shadow-lg text-center p-6">
                        <div class="p-6">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-12 w-12 text-secondary mx-auto mb-4"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <h3 class="text-xl font-medium mb-2">Crisis Intervention</h3>
                            <p class="text-sm text-muted-foreground">
                                Immediate support for urgent situations with 24/7 crisis hotline and emergency resources.
                            </p>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card text-card-foreground shadow-lg text-center p-6">
                        <div class="p-6">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-12 w-12 text-secondary mx-auto mb-4"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                            <h3 class="text-xl font-medium mb-2">Support Groups</h3>
                            <p class="text-sm text-muted-foreground">
                                Connect with others who understand your experience in a safe, supportive environment.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

       

        <section class="py-12 bg-muted/30">
            <div class="container mx-auto px-4">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
                    <div>
                        <div class="text-4xl font-extrabold text-secondary mb-2">10</div>
                        <p class="text-sm text-muted-foreground">People Helped</p>
                    </div>
                    <div>
                        <div class="text-4xl font-extrabold text-secondary mb-2">24/7</div>
                        <p class="text-sm text-muted-foreground">Crisis Support</p>
                    </div>
                    <div>
                        <div class="text-4xl font-extrabold text-secondary mb-2">95%</div>
                        <p class="text-sm text-muted-foreground">Satisfaction Rate</p>
                    </div>
                    <div>
                        <div class="text-4xl font-extrabold text-secondary mb-2">10+</div>
                        <p class="text-sm text-muted-foreground">Years Experience</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-16">
            <div class="container mx-auto px-4">
                <div class="flex justify-center">
                    
                    <div id="book-appointment" class="w-full max-w-4xl rounded-xl border bg-card text-card-foreground shadow-xl p-6 md:p-8">
                        <div class="text-center mb-8">
                            <h2 class="text-2xl font-bold mb-2">Book an Appointment & Submit Your Concern</h2>
                            <p class="text-muted-foreground text-sm">
                                Schedule a session and confidentially share details to help us prepare.
                            </p>
                        </div>
                        
                        <?php if ($user_appointment_status): ?>
                            <div class="p-4 rounded-md mb-4 border font-semibold 
                                <?php 
                                    if ($user_appointment_status === 'confirmed') {
                                        echo 'bg-green-100 text-green-700 border-green-200';
                                    } elseif ($user_appointment_status === 'pending') {
                                        echo 'bg-yellow-100 text-yellow-700 border-yellow-200';
                                    } else {
                                        echo 'bg-gray-100 text-gray-700 border-gray-200';
                                    }
                                ?>
                            ">
                                <?php if ($user_appointment_status === 'confirmed'): ?>
                                    ✅ **Appointment Confirmed!** Your session on **<?php echo $user_appointment_date; ?>** has been approved by the administrator.
                                <?php elseif ($user_appointment_status === 'pending'): ?>
                                    ⏳ **Appointment Pending.** Your request for **<?php echo $user_appointment_date; ?>** is awaiting administrator approval.
                                <?php else: ?>
                                    📝 **Appointment Status:** Your last request is marked as '<?php echo ucfirst($user_appointment_status); ?>'.
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_GET['status'])): ?>
                            <?php if ($_GET['status'] === 'appointment_success_and_concern_logged'): ?>
                                <div class="bg-green-100 text-green-700 p-3 rounded-md mb-4 border border-green-200 font-semibold">
                                    ✅ Appointment successfully submitted AND your confidential concern has been logged. Status tracking activated.
                                </div>
                            <?php elseif ($_GET['status'] === 'appointment_limit_reached'): ?>
                                <div class="bg-red-100 text-red-700 p-3 rounded-md mb-4 border border-red-200 font-semibold">
                                    ⚠️ **Limit Reached!** There are no more available slots for today. Please try another day.
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if (isset($_GET['error'])): ?>
                            <?php if ($_GET['error'] === 'db_insert_failed_dual'): ?>
                                <div class="bg-red-100 text-red-700 p-3 rounded-md mb-4 border border-red-200 font-semibold">
                                    ⚠️ **Error!** Failed to log both the appointment and the concern. Please try again later.
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <div class="bg-muted p-3 rounded-md mb-4 text-center">
                            <?php if ($db_connected): ?>
                                <?php if ($remaining_slots > 0): ?>
                                    <span class="text-xl font-bold text-secondary"><?php echo $remaining_slots; ?></span> slots remaining today (Limit: <?php echo DAILY_APPOINTMENT_LIMIT; ?>).
                                <?php else: ?>
                                    <span class="text-xl font-bold text-red-600">FULLY BOOKED</span> for today (<?php echo DAILY_APPOINTMENT_LIMIT; ?>/5 approved).
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-md font-semibold text-gray-500">Could not connect to database to check slots.</span>
                            <?php endif; ?>
                        </div>

                        <form action="book_appointment.php" method="POST">
                            <input type="hidden" name="counselor" value="Assigned Counselor">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                
                                <div class="space-y-4">
                                    <div>
                                        <label for="datetime" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70 mb-2 block">1. Appointment Date and Time</label>
                                        <input 
                                            type="datetime-local" 
                                            id="datetime" 
                                            name="datetime" 
                                            required 
                                            class="flex h-10 w-full rounded-lg border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                            <?php echo ($remaining_slots <= 0) ? 'disabled' : ''; ?>
                                        >
                                    </div>
                                     <div>
                                        <label for="preferred-contact" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70 mb-2 block">2. Preferred Contact Method (Email/Phone)</label>
                                        <input type="text" id="preferred-contact" name="preferred-contact" required placeholder="e.g., email@example.com or (555) 555-5555" class="flex h-10 w-full rounded-lg border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50" value="<?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?>">
                                    </div>
                                    <div>
                                        <label for="concern-type" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70 mb-2 block">3. Primary Concern Type</label>
                                        <select id="concern-type" name="concern-type" required class="flex h-10 w-full rounded-lg border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
                                            <option value="">Select a Category</option>
                                            <option value="school-bullying">School Bullying</option>
                                            <option value="cyber-bullying">Cyber Bullying</option>
                                            <option value="workplace-harassment">Workplace Harassment</option>
                                            <option value="emotional-distress">Emotional Distress</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label for="concern-detail" class="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70 mb-2 block">4. Describe the Situation (Confidential)</label>
                                    <textarea id="concern-detail" name="concern-detail" rows="10" required placeholder="Provide details about the situation. This will be shared with your counselor." class="flex w-full rounded-lg border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"></textarea>
                                </div>
                            </div>
                            
                            <button 
                                type="submit" 
                                class="mt-6 inline-flex items-center justify-center rounded-lg text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-secondary text-secondary-foreground hover:bg-secondary/90 h-10 px-4 py-2 w-full"
                                <?php echo ($remaining_slots <= 0) ? 'disabled' : ''; ?>
                            >
                                Confirm Appointment & Submit Concern
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
        <section class="py-16 bg-muted/30">
            <div class="container mx-auto px-4">
                <div class="text-center mb-12">
                    <h2 class="text-3xl mb-4">Stories of Hope</h2>
                    <p class="text-muted-foreground">
                        Hear from people who found healing and strength through our support.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <div class="rounded-xl border bg-card text-card-foreground shadow-md p-6">
                        <div class="pt-0">
                            <div class="flex items-center mb-4">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                            </div>
                            <p class="text-sm text-muted-foreground mb-4 italic">
                                "The counselors here really understand what it's like to be bullied. 
                                They helped me rebuild my confidence and find my voice again."
                            </p>
                            <p class="font-medium">- Sarah, Age 16</p>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card text-card-foreground shadow-md p-6">
                        <div class="pt-0">
                            <div class="flex items-center mb-4">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                            </div>
                            <p class="text-sm text-muted-foreground mb-4 italic">
                                "Professional, compassionate, and effective. The workplace bullying 
                                support helped me navigate a difficult situation at work."
                            </p>
                            <p class="font-medium">- Michael, Age 34</p>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card text-card-foreground shadow-md p-6">
                        <div class="pt-0">
                            <div class="flex items-center mb-4">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-yellow-400 fill-current"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                            </div>
                            <p class="text-sm text-muted-foreground mb-4 italic">
                                "The 24/7 support saved my life during my darkest moment. 
                                I'm forever grateful for the care and understanding I received."
                            </p>
                            <p class="font-medium">- Anonymous</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-12 bg-secondary text-secondary-foreground text-center">
            <div class="container mx-auto px-4">
                <p class="text-2xl font-bold">Need Immediate Help?</p>
                <p class="text-lg mt-2">Call our 24/7 crisis line now: (+63) 9913794951</p>
            </div>
        </section>

        <section id="contact" class="py-16">
            <div class="container mx-auto px-4">
                <div class="text-center mb-12">
                    <h2 class="text-3xl mb-4">Get in Touch</h2>
                    <p class="text-muted-foreground">
                        Multiple ways to reach us - we're here whenever you need support.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                    <div class="rounded-xl border bg-card text-card-foreground shadow-sm text-center p-6">
                        <div class="pt-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-8 w-8 text-secondary mx-auto mb-4"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-3.67-2.94 19.5 19.5 0 0 1-2.94-3.67A19.79 19.79 0 0 1 2 4.18 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            <h3 class="text-lg font-medium mb-2">Call Us</h3>
                            <p class="text-sm text-muted-foreground mb-2">(+63) 9913794951</p>
                            <p class="text-xs text-secondary font-semibold">24/7 Crisis Line</p>
                        </div>
                    </div>
                    
                    <div class="rounded-xl border bg-card text-card-foreground shadow-sm text-center p-6">
                        <div class="pt-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-8 w-8 text-secondary mx-auto mb-4"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                            <h3 class="text-lg font-medium mb-2">Email Us</h3>
                            <p class="text-sm text-muted-foreground mb-2">LyceumOfSanPedro.edu.ph</p>
                            <p class="text-xs text-secondary font-semibold">Response within 4 hours</p>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card text-card-foreground shadow-sm text-center p-6">
                        <div class="pt-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-8 w-8 text-secondary mx-auto mb-4"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            <h3 class="text-lg font-medium mb-2">Visit Us</h3>
                            <p class="text-sm text-muted-foreground mb-2">123 Hope Street<br />Phase 1A, Pacita Complex, 1, San Pedro, 4023 Laguna, Philippines</p>
                            <p class="text-xs text-secondary font-semibold">By appointment only</p>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card text-card-foreground shadow-sm text-center p-6">
                        <div class="pt-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-8 w-8 text-secondary mx-auto mb-4"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <h3 class="text-lg font-medium mb-2">Hours</h3>
                            <p class="text-sm text-muted-foreground mb-2">Mon-Fri: 8am-5pm</p>
                            <p class="text-xs text-secondary font-semibold">Crisis support 24/7</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <footer class="bg-secondary text-secondary-foreground py-12">
            <div class="container mx-auto px-4">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                    <div class="col-span-2 md:col-span-1">
                        <div class="flex items-center space-x-2 mb-4">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                            <span class="font-bold text-lg">SafeSpace Counseling</span>
                        </div>
                        <p class="text-sm text-secondary-foreground/80">
                            Professional bullying support and mental health counseling. 
                            Your healing journey starts here.
                        </p>
                    </div>

                    <div>
                        <h4 class="font-bold mb-4">Services</h4>
                        <ul class="space-y-2 text-sm text-secondary-foreground/80">
                            <li><a href="#services" class="hover:underline">Individual Counseling</a></li>
                            <li><a href="#services" class="hover:underline">Crisis Intervention</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="font-bold mb-4">Resources</h4>
                        <ul class="space-y-2 text-sm text-secondary-foreground/80">
                            <li>Crisis Hotlines</li>
                            <li>Self-Help Tools</li>
                            <li>Educational Materials</li>
                          
                        </ul>
                    </div>

                    <div>
                        <h4 class="font-bold mb-4">Emergency</h4>
                        <div class="space-y-2 text-sm text-secondary-foreground/80">
                            <p>Crisis Line: <span class="font-bold">+639913794951</span></p>
                            <p>National Suicide Prevention: <span class="font-bold">0</span></p>
                            <p>Emergency: 911</p>
                            <div class="flex items-center space-x-1 mt-4 text-xs font-semibold">
                                </div>
                        </div>
                    </div>
                </div>

                <div class="border-t border-secondary-foreground/20 mt-8 pt-8 text-center text-sm text-secondary-foreground/60">
                    <p>@2025 SafeSpace Counseling. All rights reserved. School Facility.</p>
                </p>
            </div>
        </footer>


      <script src="https://www.gstatic.com/dialogflow-console/fast/messenger/bootstrap.js?v=1"></script>
<df-messenger
  chat-title="ChatBot_Ai"
  agent-id="d4d09a6b-a697-488d-b3b4-02b06c5ea636"
  language-code="en"></df-messenger>
</df-messenger>
</body>
</html>
