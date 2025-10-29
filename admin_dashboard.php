<?php
// admin_dashboard.php

// NOTE: In a real application, you MUST add strong authentication/session checking here 
// to prevent unauthorized access.
@include_once 'db_connect.php'; 

$appointments = [];
$message = '';
$message_class = '';

// Handle messages from the approval script
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'success') {
        $message = "Appointment successfully approved!";
        $message_class = "bg-green-100 text-green-700 border-green-200";
    } elseif ($_GET['status'] === 'error' && isset($_GET['msg'])) {
        $message = "Error approving appointment: " . htmlspecialchars($_GET['msg']);
        $message_class = "bg-red-100 text-red-700 border-red-200";
    }
}

// Check if the connection was successful before querying
if (isset($conn) && $conn->connect_error === null) {
    
    // Fetch all appointments, ordering by status (pending first) and then by date
    $sql = "
        SELECT 
            id, counselor, datetime, author_id, status, booking_date 
        FROM 
            appointments 
        ORDER BY 
            FIELD(status, 'pending', 'confirmed', 'rejected'), datetime ASC
    ";
    
    $result = $conn->query($sql);
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $appointments[] = $row;
        }
        $result->free();
    } else {
        $message = "Database Query Error: " . $conn->error;
        $message_class = "bg-red-100 text-red-700 border-red-200";
    }

    close_db_connection($conn);
} else {
    $message = "Error: Could not connect to database.";
    $message_class = "bg-red-100 text-red-700 border-red-200";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Appointments</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 p-6">

    <div class="max-w-7xl mx-auto bg-white p-8 rounded-xl shadow-2xl">
        <h1 class="text-3xl font-bold text-gray-800 mb-6 border-b pb-2">Appointment Administration Dashboard</h1>

        <?php if ($message): ?>
            <div class="p-4 rounded-md mb-6 border font-medium <?php echo $message_class; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($appointments)): ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date/Time</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Counselor</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Client ID</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($appointment['id']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date("M d, Y h:i A", strtotime($appointment['datetime'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($appointment['counselor']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-400">
                                    <?php echo htmlspecialchars($appointment['author_id']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                        $status = htmlspecialchars($appointment['status']);
                                        $color = match ($status) {
                                            'confirmed' => 'bg-green-100 text-green-800',
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            default => 'bg-gray-100 text-gray-800',
                                        };
                                    ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $color; ?>">
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <?php if ($appointment['status'] === 'pending'): ?>
                                        <a href="approve_appointment.php?id=<?php echo $appointment['id']; ?>" 
                                           class="text-indigo-600 hover:text-indigo-900 font-semibold transition duration-150 ease-in-out"
                                           onclick="return confirm('Are you sure you want to approve appointment ID <?php echo $appointment['id']; ?>?');">
                                            **Approve**
                                        </a>
                                    <?php else: ?>
                                        <span class="text-gray-400">No Action</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-gray-500 p-8 border rounded-lg">No appointments found.</p>
        <?php endif; ?>
    </div>

</body>
</html>
