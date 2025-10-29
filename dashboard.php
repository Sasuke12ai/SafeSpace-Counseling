<?php
// dashboard.php

// Include the database connection file
require_once 'db_connect.php'; 

// --- 1. Fetch Detailed Concerns (Now including author_id) ---
$concerns_sql = "SELECT id, author_id, concern_type, LEFT(detail, 100) AS detail_snippet, preferred_contact, status, submission_date FROM full_concerns ORDER BY submission_date DESC";
$concerns_result = $conn->query($concerns_sql);
$concerns = [];
if ($concerns_result && $concerns_result->num_rows > 0) {
    while($row = $concerns_result->fetch_assoc()) {
        $concerns[] = $row;
    }
}

// --- 2. Fetch Appointments (Now including author_id) ---
$appointments_sql = "SELECT id, author_id, counselor, datetime, status, booking_date FROM appointments ORDER BY datetime ASC";
$appointments_result = $conn->query($appointments_sql);
$appointments = [];
if ($appointments_result && $appointments_result->num_rows > 0) {
    while($row = $appointments_result->fetch_assoc()) {
        $appointments[] = $row;
    }
}

// Close connection
if (function_exists('close_db_connection')) {
    close_db_connection($conn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeSpace Admin Dashboard</title>
    <style>
        body { font-family: sans-serif; margin: 20px; background-color: #f4f7f9; color: #333; }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { color: #5B4F83; border-bottom: 2px solid #ccc; padding-bottom: 10px; }
        h2 { color: #8A6FC2; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; background-color: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        /* Status styling */
        .status-new, .status-submitted, .status-pending { color: #cc0000; font-weight: bold; }
        .status-in-progress, .status-reviewed, .status-confirmed { color: #008000; font-weight: bold; }
        .status-closed, .status-cancelled { color: #666; }
        /* Action button styling */
        .approve-btn { 
            background-color: #008000; 
            color: white; 
            padding: 5px 10px; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            font-size: 12px;
            transition: background-color 0.3s;
        }
        .approve-btn:hover {
            background-color: #006400;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>SafeSpace Counseling Admin Dashboard</h1>

        <?php
        // Success/Error Message Display
        if (isset($_GET['status'])) {
            $status = htmlspecialchars($_GET['status']);
            if ($status === 'appointment_approved') {
                echo '<div style="background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; margin-bottom: 20px; border-radius: 5px;">✅ Appointment successfully confirmed!</div>';
            } elseif ($status === 'error') {
                $msg = htmlspecialchars($_GET['msg'] ?? 'An unknown error occurred.');
                echo '<div style="background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 10px; margin-bottom: 20px; border-radius: 5px;">❌ Error: ' . $msg . '</div>';
            }
        }
        ?>

        <h2>Detailed Confidential Reports</h2>
        <?php if (empty($concerns)): ?>
            <p>No detailed concerns submitted yet.</p>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Author ID</th> <th>Concern Type</th>
                    <th>Detail Snippet</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th>Submission Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($concerns as $concern): ?>
                <tr>
                    <td><?php echo htmlspecialchars($concern['id']); ?></td>
                    <td><?php echo htmlspecialchars($concern['author_id']); ?></td> <td><?php echo htmlspecialchars(ucwords(str_replace('-', ' ', $concern['concern_type']))); ?></td>
                    <td><?php echo htmlspecialchars($concern['detail_snippet']); ?>...</td>
                    <td><?php echo htmlspecialchars($concern['preferred_contact']); ?></td>
                    <td class="status-<?php echo htmlspecialchars($concern['status']); ?>"><?php echo htmlspecialchars(ucfirst($concern['status'])); ?></td>
                    <td><?php echo date("Y-m-d H:i", strtotime($concern['submission_date'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <h2>Booked Appointments</h2>
        <?php if (empty($appointments)): ?>
            <p>No appointments booked yet.</p>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Author ID</th> <th>Counselor</th>
                    <th>Date & Time</th>
                    <th>Status</th>
                    <th>Booking Date</th>
                    <th>Actions</th> 
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $appointment): ?>
                <tr>
                    <td><?php echo htmlspecialchars($appointment['id']); ?></td>
                    <td><?php echo htmlspecialchars($appointment['author_id']); ?></td> <td><?php echo htmlspecialchars($appointment['counselor']); ?></td>
                    <td><?php echo date("Y-m-d H:i", strtotime($appointment['datetime'])); ?></td>
                    <td class="status-<?php echo htmlspecialchars($appointment['status']); ?>"><?php echo htmlspecialchars(ucfirst($appointment['status'])); ?></td>
                    <td><?php echo date("Y-m-d H:i", strtotime($appointment['booking_date'])); ?></td>
                    
                    <td>
                        <?php if ($appointment['status'] === 'pending'): ?>
                            <form action="approve_appointment.php" method="POST" style="display:inline;">
                                <input type="hidden" name="appointment_id" value="<?php echo htmlspecialchars($appointment['id']); ?>">
                                <button type="submit" 
                                        onclick="return confirm('Confirm appointment?');"
                                        class="approve-btn">
                                    Approve
                                </button>
                            </form>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</body>
</html> 