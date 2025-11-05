<?php
session_start();
require_once '../db_config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$success_message = '';
$error_message = '';

// Handle subscription update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update_subscription') {
    $user_id = $_POST['user_id'];
    $subscription_id = $_POST['subscription_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $payment_status = $_POST['payment_status'];
    
    try {
        $stmt = $conn->prepare("UPDATE users SET 
                               subscription_id = ?, 
                               subscription_start_date = ?, 
                               subscription_end_date = ?, 
                               payment_status = ? 
                               WHERE id = ?");
        $stmt->execute([$subscription_id, $start_date, $end_date, $payment_status, $user_id]);
        $success_message = "Subscription updated successfully!";
    } catch(PDOException $e) {
        $error_message = "Error updating subscription: " . $e->getMessage();
    }
}

// Handle subscription cancellation
if (isset($_GET['cancel']) && !empty($_GET['cancel'])) {
    $user_id = $_GET['cancel'];
    
    try {
        $stmt = $conn->prepare("UPDATE users SET 
                               subscription_end_date = CURRENT_TIMESTAMP 
                               WHERE id = ?");
        $stmt->execute([$user_id]);
        $success_message = "Subscription cancelled successfully!";
    } catch(PDOException $e) {
        $error_message = "Error cancelling subscription: " . $e->getMessage();
    }
}

// Get all subscription plans for dropdown
try {
    $stmt = $conn->query("SELECT * FROM subscription_plans ORDER BY price ASC");
    $plans = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Get all subscriptions with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Filter options
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$search_term = isset($_GET['search']) ? $_GET['search'] : '';

// Build query based on filters
$query = "SELECT u.id, u.username, u.email, u.full_name, u.subscription_id, 
                 u.subscription_start_date, u.subscription_end_date, u.payment_status, 
                 s.name as plan_name, s.price 
          FROM users u 
          LEFT JOIN subscription_plans s ON u.subscription_id = s.id";

$count_query = "SELECT COUNT(*) FROM users u LEFT JOIN subscription_plans s ON u.subscription_id = s.id";

$where_clauses = [];
$params = [];

if (!empty($search_term)) {
    $where_clauses[] = "(u.username LIKE ? OR u.email LIKE ? OR u.full_name LIKE ?)"; 
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
}

if ($filter_status == 'active') {
    $where_clauses[] = "u.subscription_end_date > NOW() AND u.payment_status = 'completed'";
} elseif ($filter_status == 'expired') {
    $where_clauses[] = "u.subscription_end_date < NOW() AND u.subscription_id IS NOT NULL";
} elseif ($filter_status == 'pending') {
    $where_clauses[] = "u.payment_status = 'pending'";
} elseif ($filter_status == 'none') {
    $where_clauses[] = "u.subscription_id IS NULL";
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
    $count_query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY 
          CASE 
              WHEN u.subscription_end_date > NOW() AND u.payment_status = 'completed' THEN 1
              WHEN u.payment_status = 'pending' THEN 2
              WHEN u.subscription_id IS NOT NULL THEN 3
              ELSE 4
          END, 
          u.subscription_end_date DESC 
          LIMIT :offset, :records_per_page";

try {
    // Get total number of subscriptions
    $stmt = $conn->prepare($count_query);
    if (!empty($params)) {
        foreach ($params as $i => $param) {
            $stmt->bindValue($i + 1, $param);
        }
    }
    $stmt->execute();
    $total_subscriptions = $stmt->fetchColumn();
    $total_pages = ceil($total_subscriptions / $records_per_page);
    
    // Get subscriptions for current page
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        foreach ($params as $i => $param) {
            $stmt->bindValue($i + 1, $param);
        }
    }
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindParam(':records_per_page', $records_per_page, PDO::PARAM_INT);
    $stmt->execute();
    $subscriptions = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subscriptions - Admin Dashboard</title>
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
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold">Manage Subscriptions</h1>
                    <a href="subscription_plans.php" class="bg-primary text-white px-4 py-2 rounded-md hover:bg-blue-600 flex items-center">
                        <i class="ri-price-tag-3-line mr-2"></i> Manage Plans
                    </a>
                </div>
                
                <?php if (!empty($success_message)): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                        <span class="block sm:inline"><?php echo $success_message; ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                        <span class="block sm:inline"><?php echo $error_message; ?></span>
                    </div>
                <?php endif; ?>
                
                <!-- Search and Filter -->
                <div class="bg-white p-4 rounded-lg shadow mb-6">
                    <form action="" method="GET" class="flex flex-wrap gap-4">
                        <div class="flex-1 min-w-[200px]">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Search by name, email or username" class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>
                        <div class="w-full sm:w-auto">
                            <select name="status" class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                                <option value="" <?php echo $filter_status == '' ? 'selected' : ''; ?>>All Subscriptions</option>
                                <option value="active" <?php echo $filter_status == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="expired" <?php echo $filter_status == 'expired' ? 'selected' : ''; ?>>Expired</option>
                                <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending Payment</option>
                                <option value="none" <?php echo $filter_status == 'none' ? 'selected' : ''; ?>>No Subscription</option>
                            </select>
                        </div>
                        <div class="w-full sm:w-auto">
                            <button type="submit" class="w-full bg-primary text-white px-4 py-2 rounded-md hover:bg-blue-600">
                                <i class="ri-search-line mr-2"></i> Filter
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Subscriptions Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Start Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">End Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($subscriptions as $sub): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($sub['full_name']); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($sub['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if (!empty($sub['subscription_id'])): ?>
                                        <div class="text-sm text-gray-900"><?php echo htmlspecialchars($sub['plan_name'] ?? 'Unknown Plan'); ?></div>
                                        <div class="text-sm text-gray-500">₹<?php echo number_format($sub['price'], 2); ?></div>
                                    <?php else: ?>
                                        <span class="text-sm text-gray-500">No subscription</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo !empty($sub['subscription_start_date']) ? date('M d, Y', strtotime($sub['subscription_start_date'])) : '-'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo !empty($sub['subscription_end_date']) ? date('M d, Y', strtotime($sub['subscription_end_date'])) : '-'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if (!empty($sub['subscription_id']) && strtotime($sub['subscription_end_date']) > time() && $sub['payment_status'] == 'completed'): ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                    <?php elseif (!empty($sub['subscription_id']) && $sub['payment_status'] == 'pending'): ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                                    <?php elseif (!empty($sub['subscription_id']) && strtotime($sub['subscription_end_date']) < time()): ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Expired</span>
                                    <?php else: ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">None</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button onclick="openEditModal(<?php echo $sub['id']; ?>, '<?php echo addslashes($sub['full_name']); ?>')" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                                    
                                    <?php if (!empty($sub['subscription_id']) && strtotime($sub['subscription_end_date']) > time() && $sub['payment_status'] == 'completed'): ?>
                                        <a href="subscriptions.php?cancel=<?php echo $sub['id']; ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Are you sure you want to cancel this subscription?')">Cancel</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($subscriptions)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                                    No subscriptions found
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="flex justify-center mt-6">
                    <nav class="inline-flex rounded-md shadow">
                        <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&status=<?php echo $filter_status; ?>&search=<?php echo urlencode($search_term); ?>" class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                            <span class="sr-only">Previous</span>
                            <i class="ri-arrow-left-s-line"></i>
                        </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&status=<?php echo $filter_status; ?>&search=<?php echo urlencode($search_term); ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium <?php echo $page == $i ? 'text-primary bg-blue-50' : 'text-gray-700 hover:bg-gray-50'; ?>">
                            <?php echo $i; ?>
                        </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&status=<?php echo $filter_status; ?>&search=<?php echo urlencode($search_term); ?>" class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                            <span class="sr-only">Next</span>
                            <i class="ri-arrow-right-s-line"></i>
                        </a>
                        <?php endif; ?>
                    </nav>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Edit Subscription Modal -->
    <div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-medium" id="modalTitle">Edit Subscription</h3>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-500">
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>
            
            <form action="" method="POST">
                <input type="hidden" name="action" value="update_subscription">
                <input type="hidden" name="user_id" id="editUserId">
                
                <div class="mb-4">
                    <label for="subscription_id" class="block text-sm font-medium text-gray-700 mb-1">Subscription Plan</label>
                    <select id="subscription_id" name="subscription_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                        <option value="">No Subscription</option>
                        <?php foreach ($plans as $plan): ?>
                            <option value="<?php echo $plan['id']; ?>">
                                <?php echo htmlspecialchars($plan['name']); ?> - ₹<?php echo number_format($plan['price'], 2); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label for="start_date" class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                    <input type="date" id="start_date" name="start_date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                </div>
                
                <div class="mb-4">
                    <label for="end_date" class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                    <input type="date" id="end_date" name="end_date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                </div>
                
                <div class="mb-4">
                    <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    <select id="payment_status" name="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>
                
                <div class="flex justify-end">
                    <button type="button" onclick="closeEditModal()" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400 mr-2">Cancel</button>
                    <button type="submit" class="bg-primary text-white px-4 py-2 rounded-md hover:bg-blue-600">Update Subscription</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openEditModal(userId, userName) {
            document.getElementById('editUserId').value = userId;
            document.getElementById('modalTitle').textContent = 'Edit Subscription for ' + userName;
            document.getElementById('editModal').classList.remove('hidden');
            
            // You can add AJAX to fetch current subscription details and populate the form
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }
        
        // Close modal when clicking outside
        document.getElementById('editModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeEditModal();
            }
        });
    </script>
</body>
</html>