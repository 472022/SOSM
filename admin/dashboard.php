<?php
session_start();
require_once '../db_config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Get admin information
$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'];
$admin_role = $_SESSION['admin_role'];

// Initialize variables with default values
$total_users = 0;
$active_subscriptions = 0;
$total_stock_calls = 0;
$total_videos = 0;
$recent_users = [];
$recent_subscriptions = [];
$error = '';

// Get statistics for dashboard
try {
    // Total users
    $stmt = $conn->query("SELECT COUNT(*) as total_users FROM users");
    $total_users = $stmt->fetch()['total_users'];
    
    // Active subscriptions
    $stmt = $conn->query("SELECT COUNT(*) as active_subs FROM users WHERE subscription_end_date > NOW() AND payment_status = 'completed'");
    $active_subscriptions = $stmt->fetch()['active_subs'];
    
    // Total stock calls
    $stmt = $conn->query("SELECT COUNT(*) as total_calls FROM stock_calls");
    $total_stock_calls = $stmt->fetch()['total_calls'];
    
    // Total educational videos
    $stmt = $conn->query("SELECT COUNT(*) as total_videos FROM educational_videos");
    $total_videos = $stmt->fetch()['total_videos'];
    
    // Recent users
    $stmt = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
    $recent_users = $stmt->fetchAll();
    
    // Recent subscriptions
    $stmt = $conn->query("SELECT u.username, u.email, u.subscription_start_date, u.subscription_end_date, s.name as plan_name, s.price 
                         FROM users u 
                         JOIN subscription_plans s ON u.subscription_id = s.id 
                         WHERE u.payment_status = 'completed' 
                         ORDER BY u.subscription_start_date DESC LIMIT 5");
    $recent_subscriptions = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    // Ensure variables are initialized even if database query fails
    $total_users = 0;
    $active_subscriptions = 0;
    $total_stock_calls = 0;
    $total_videos = 0;
    $recent_users = [];
    $recent_subscriptions = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Stock Trading Platform</title>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: "#3B82F6", secondary: "#10B981" },
                },
            },
        };
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">
</head>
<body class="bg-gray-100 font-sans">
    <div class="min-h-screen flex flex-col">
        <!-- Top Navigation -->
        <?php include 'includes/header.php'; ?>
        
        <div class="flex flex-1">
            <!-- Sidebar Navigation -->
            <?php include 'includes/sidebar.php'; ?>
            
            <!-- Main Content -->
            <div class="flex-1 p-8">
                <h1 class="text-2xl font-bold mb-6">Dashboard</h1>
                
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Users Card -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 text-blue-500">
                                <i class="ri-user-line text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-500 font-medium">Total Users</p>
                                <p class="text-2xl font-semibold"><?php echo $total_users; ?></p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <a href="users.php" class="text-sm text-blue-500 hover:text-blue-700">View all users →</a>
                        </div>
                    </div>
                    
                    <!-- Subscriptions Card -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 text-green-500">
                                <i class="ri-vip-crown-line text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-500 font-medium">Active Subscriptions</p>
                                <p class="text-2xl font-semibold"><?php echo $active_subscriptions; ?></p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <a href="subscriptions.php" class="text-sm text-green-500 hover:text-green-700">Manage subscriptions →</a>
                        </div>
                    </div>
                    
                    <!-- Stock Calls Card -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-purple-100 text-purple-500">
                                <i class="ri-stock-line text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-500 font-medium">Stock Calls</p>
                                <p class="text-2xl font-semibold"><?php echo $total_stock_calls; ?></p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <a href="stock_calls.php" class="text-sm text-purple-500 hover:text-purple-700">Manage stock calls →</a>
                        </div>
                    </div>
                    
                    <!-- Videos Card -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-red-100 text-red-500">
                                <i class="ri-video-line text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-sm text-gray-500 font-medium">Educational Videos</p>
                                <p class="text-2xl font-semibold"><?php echo $total_videos; ?></p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <a href="educational_videos.php" class="text-sm text-red-500 hover:text-red-700">Manage videos →</a>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activity Section -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Recent Users -->
                    <div class="bg-white rounded-lg shadow overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h2 class="font-bold text-lg">Recent Users</h2>
                        </div>
                        <div class="p-4">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Full Name</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Joined</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php foreach ($recent_users as $user): ?>
                                        <tr>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user['username']); ?></div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($user['email']); ?></div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($user['phone']); ?></div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Subscriptions -->
                    <div class="bg-white rounded-lg shadow overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h2 class="font-bold text-lg">Recent Subscriptions</h2>
                        </div>
                        <div class="p-4">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plan</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expires</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php foreach ($recent_subscriptions as $sub): ?>
                                        <tr>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($sub['username']); ?></div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($sub['plan_name']); ?></div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="text-sm text-gray-500">₹<?php echo number_format($sub['price'], 2); ?></div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('M d, Y', strtotime($sub['subscription_end_date'])); ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Detailed User Information Section -->
                <div class="mt-8 bg-white rounded-lg shadow overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="font-bold text-lg">User Details</h2>
                        <p class="text-sm text-gray-500">Click on a user to view their complete information</p>
                    </div>
                    <div class="p-4">
                        <div id="user-details-container" class="hidden">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Account Information -->
                                <div class="col-span-2">
                                    <h3 class="text-lg font-medium text-gray-900 border-b pb-2">Account Information</h3>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Username</p>
                                    <p id="detail-username" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Email</p>
                                    <p id="detail-email" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <!-- Personal Information -->
                                <div class="col-span-2 mt-4">
                                    <h3 class="text-lg font-medium text-gray-900 border-b pb-2">Personal Information</h3>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Full Name</p>
                                    <p id="detail-full-name" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Phone Number</p>
                                    <p id="detail-phone" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <div class="col-span-2">
                                    <p class="text-sm font-medium text-gray-500">Address</p>
                                    <p id="detail-address" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <!-- KYC Information -->
                                <div class="col-span-2 mt-4">
                                    <h3 class="text-lg font-medium text-gray-900 border-b pb-2">KYC Information</h3>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">PAN Number</p>
                                    <p id="detail-pan" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Aadhar Number</p>
                                    <p id="detail-aadhar" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <!-- Bank Information -->
                                <div class="col-span-2 mt-4">
                                    <h3 class="text-lg font-medium text-gray-900 border-b pb-2">Bank Information</h3>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Bank Account Number</p>
                                    <p id="detail-bank" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">IFSC Code</p>
                                    <p id="detail-ifsc" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <!-- Subscription Information -->
                                <div class="col-span-2 mt-4">
                                    <h3 class="text-lg font-medium text-gray-900 border-b pb-2">Subscription Information</h3>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Subscription Plan</p>
                                    <p id="detail-plan" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Subscription Status</p>
                                    <p id="detail-status" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">Start Date</p>
                                    <p id="detail-start-date" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm font-medium text-gray-500">End Date</p>
                                    <p id="detail-end-date" class="mt-1 text-sm text-gray-900"></p>
                                </div>
                            </div>
                        </div>
                        <div id="user-details-placeholder" class="text-center py-8 text-gray-500">
                            <p>Select a user from the table above to view their details</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Dashboard JavaScript for user details functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Add click event to user rows
            const userRows = document.querySelectorAll('table tbody tr');
            userRows.forEach(row => {
                row.addEventListener('click', function() {
                    // Highlight selected row
                    userRows.forEach(r => r.classList.remove('bg-blue-50'));
                    this.classList.add('bg-blue-50');
                    
                    // Show user details container and hide placeholder
                    document.getElementById('user-details-container').classList.remove('hidden');
                    document.getElementById('user-details-placeholder').classList.add('hidden');
                    
                    // In a real implementation, you would fetch user details via AJAX
                    // For demo purposes, we'll just populate with the visible data
                    const cells = this.querySelectorAll('td');
                    document.getElementById('detail-username').textContent = cells[0].textContent.trim();
                    document.getElementById('detail-full-name').textContent = cells[1].textContent.trim();
                    document.getElementById('detail-email').textContent = cells[2].textContent.trim();
                    document.getElementById('detail-phone').textContent = cells[3].textContent.trim();
                    
                    // Other fields would be populated from AJAX response
                    // This is just a placeholder implementation
                });
            });
        });
    </script>
</body>
</html>