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

// Handle stock call deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $call_id = $_GET['delete'];
    
    try {
        $stmt = $conn->prepare("DELETE FROM stock_calls WHERE id = ?");
        $stmt->execute([$call_id]);
        $success_message = "Stock call deleted successfully!";
    } catch(PDOException $e) {
        $error_message = "Error deleting stock call: " . $e->getMessage();
    }
}

// Handle stock call creation/update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $symbol = strtoupper(trim($_POST['symbol']));
    $current_price = (float)$_POST['current_price'];
    $target_price = (float)$_POST['target_price'];
    $stop_loss = (float)$_POST['stop_loss'];
    $time_frame = $_POST['time_frame'];
    $recommendation = $_POST['recommendation'];
    $analysis = trim($_POST['analysis']);
    $expiry_date = $_POST['expiry_date'];
    $status = $_POST['status'];
    
    // Validate input
    if (empty($symbol) || $current_price <= 0 || $target_price <= 0 || $stop_loss <= 0 || empty($time_frame) || empty($recommendation) || empty($analysis) || empty($expiry_date)) {
        $error_message = "Please fill all required fields with valid values.";
    } else {
        try {
            if (isset($_POST['id']) && !empty($_POST['id'])) {
                // Update existing call
                $id = $_POST['id'];
                $stmt = $conn->prepare("UPDATE stock_calls SET 
                                       symbol = ?, 
                                       current_price = ?, 
                                       target_price = ?, 
                                       stop_loss = ?, 
                                       time_frame = ?, 
                                       recommendation = ?, 
                                       analysis = ?, 
                                       expiry_date = ?, 
                                       status = ? 
                                       WHERE id = ?");
                $stmt->execute([$symbol, $current_price, $target_price, $stop_loss, $time_frame, $recommendation, $analysis, $expiry_date, $status, $id]);
                $success_message = "Stock call updated successfully!";
            } else {
                // Create new call
                $stmt = $conn->prepare("INSERT INTO stock_calls 
                                       (symbol, current_price, target_price, stop_loss, time_frame, recommendation, analysis, expiry_date, status) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$symbol, $current_price, $target_price, $stop_loss, $time_frame, $recommendation, $analysis, $expiry_date, $status]);
                $success_message = "Stock call created successfully!";
            }
        } catch(PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}

// Get all stock calls with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Filter options
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_recommendation = isset($_GET['recommendation']) ? $_GET['recommendation'] : '';
$search_term = isset($_GET['search']) ? $_GET['search'] : '';

// Build query based on filters
$query = "SELECT * FROM stock_calls";
$count_query = "SELECT COUNT(*) FROM stock_calls";

$where_clauses = [];
$params = [];

if (!empty($search_term)) {
    $where_clauses[] = "symbol LIKE ?"; 
    $params[] = "%$search_term%";
}

if (!empty($filter_status)) {
    $where_clauses[] = "status = ?";
    $params[] = $filter_status;
}

if (!empty($filter_recommendation)) {
    $where_clauses[] = "recommendation = ?";
    $params[] = $filter_recommendation;
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
    $count_query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY created_at DESC LIMIT :offset, :records_per_page";

try {
    // Get total number of calls
    $stmt = $conn->prepare($count_query);
    if (!empty($params)) {
        foreach ($params as $i => $param) {
            $stmt->bindValue($i + 1, $param);
        }
    }
    $stmt->execute();
    $total_calls = $stmt->fetchColumn();
    $total_pages = ceil($total_calls / $records_per_page);
    
    // Get calls for current page
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        foreach ($params as $i => $param) {
            $stmt->bindValue($i + 1, $param);
        }
    }
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindParam(':records_per_page', $records_per_page, PDO::PARAM_INT);
    $stmt->execute();
    $calls = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Get call for editing if ID is provided
$edit_call = null;
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    try {
        $stmt = $conn->prepare("SELECT * FROM stock_calls WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $edit_call = $stmt->fetch();
    } catch(PDOException $e) {
        $error_message = "Error fetching call: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Calls - Admin Dashboard</title>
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
                    <h1 class="text-2xl font-bold">Stock Calls</h1>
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
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Call Form -->
                    <div class="lg:col-span-1">
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold mb-4"><?php echo $edit_call ? 'Edit Stock Call' : 'Add New Stock Call'; ?></h2>
                            <form action="" method="POST">
                                <?php if ($edit_call): ?>
                                    <input type="hidden" name="id" value="<?php echo $edit_call['id']; ?>">
                                <?php endif; ?>
                                
                                <div class="mb-4">
                                    <label for="symbol" class="block text-sm font-medium text-gray-700 mb-1">Stock Symbol</label>
                                    <input type="text" id="symbol" name="symbol" value="<?php echo $edit_call ? htmlspecialchars($edit_call['symbol']) : ''; ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label for="current_price" class="block text-sm font-medium text-gray-700 mb-1">Current Price</label>
                                        <input type="number" id="current_price" name="current_price" value="<?php echo $edit_call ? htmlspecialchars($edit_call['current_price']) : ''; ?>" step="0.01" min="0" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                    </div>
                                    <div>
                                        <label for="target_price" class="block text-sm font-medium text-gray-700 mb-1">Target Price</label>
                                        <input type="number" id="target_price" name="target_price" value="<?php echo $edit_call ? htmlspecialchars($edit_call['target_price']) : ''; ?>" step="0.01" min="0" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="stop_loss" class="block text-sm font-medium text-gray-700 mb-1">Stop Loss</label>
                                    <input type="number" id="stop_loss" name="stop_loss" value="<?php echo $edit_call ? htmlspecialchars($edit_call['stop_loss']) : ''; ?>" step="0.01" min="0" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label for="time_frame" class="block text-sm font-medium text-gray-700 mb-1">Time Frame</label>
                                        <select id="time_frame" name="time_frame" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                            <option value="Short Term" <?php echo ($edit_call && $edit_call['time_frame'] == 'Short Term') ? 'selected' : ''; ?>>Short Term</option>
                                            <option value="Medium Term" <?php echo ($edit_call && $edit_call['time_frame'] == 'Medium Term') ? 'selected' : ''; ?>>Medium Term</option>
                                            <option value="Long Term" <?php echo ($edit_call && $edit_call['time_frame'] == 'Long Term') ? 'selected' : ''; ?>>Long Term</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="recommendation" class="block text-sm font-medium text-gray-700 mb-1">Recommendation</label>
                                        <select id="recommendation" name="recommendation" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                            <option value="Buy" <?php echo ($edit_call && $edit_call['recommendation'] == 'Buy') ? 'selected' : ''; ?>>Buy</option>
                                            <option value="Sell" <?php echo ($edit_call && $edit_call['recommendation'] == 'Sell') ? 'selected' : ''; ?>>Sell</option>
                                            <option value="Hold" <?php echo ($edit_call && $edit_call['recommendation'] == 'Hold') ? 'selected' : ''; ?>>Hold</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="expiry_date" class="block text-sm font-medium text-gray-700 mb-1">Expiry Date</label>
                                    <input type="date" id="expiry_date" name="expiry_date" value="<?php echo $edit_call ? htmlspecialchars($edit_call['expiry_date']) : ''; ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                </div>
                                
                                <div class="mb-4">
                                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                                    <select id="status" name="status" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                        <option value="Active" <?php echo ($edit_call && $edit_call['status'] == 'Active') ? 'selected' : ''; ?>>Active</option>
                                        <option value="Expired" <?php echo ($edit_call && $edit_call['status'] == 'Expired') ? 'selected' : ''; ?>>Expired</option>
                                        <option value="Achieved" <?php echo ($edit_call && $edit_call['status'] == 'Achieved') ? 'selected' : ''; ?>>Achieved</option>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="analysis" class="block text-sm font-medium text-gray-700 mb-1">Analysis</label>
                                    <textarea id="analysis" name="analysis" rows="5" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary"><?php echo $edit_call ? htmlspecialchars($edit_call['analysis']) : ''; ?></textarea>
                                </div>
                                
                                <div class="flex justify-end">
                                    <?php if ($edit_call): ?>
                                        <a href="stock_calls.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400 mr-2">Cancel</a>
                                    <?php endif; ?>
                                    <button type="submit" class="bg-primary text-white px-4 py-2 rounded-md hover:bg-blue-600">
                                        <?php echo $edit_call ? 'Update Call' : 'Add Call'; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Calls List -->
                    <div class="lg:col-span-2">
                        <!-- Search and Filter -->
                        <div class="bg-white p-4 rounded-lg shadow mb-6">
                            <form action="" method="GET" class="flex flex-wrap gap-4">
                                <div class="flex-1 min-w-[150px]">
                                    <input type="text" name="search" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Search by symbol" class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                                </div>
                                <div class="w-full sm:w-auto">
                                    <select name="status" class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                                        <option value="" <?php echo $filter_status == '' ? 'selected' : ''; ?>>All Status</option>
                                        <option value="Active" <?php echo $filter_status == 'Active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="Expired" <?php echo $filter_status == 'Expired' ? 'selected' : ''; ?>>Expired</option>
                                        <option value="Achieved" <?php echo $filter_status == 'Achieved' ? 'selected' : ''; ?>>Achieved</option>
                                    </select>
                                </div>
                                <div class="w-full sm:w-auto">
                                    <select name="recommendation" class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                                        <option value="" <?php echo $filter_recommendation == '' ? 'selected' : ''; ?>>All Recommendations</option>
                                        <option value="Buy" <?php echo $filter_recommendation == 'Buy' ? 'selected' : ''; ?>>Buy</option>
                                        <option value="Sell" <?php echo $filter_recommendation == 'Sell' ? 'selected' : ''; ?>>Sell</option>
                                        <option value="Hold" <?php echo $filter_recommendation == 'Hold' ? 'selected' : ''; ?>>Hold</option>
                                    </select>
                                </div>
                                <div class="w-full sm:w-auto">
                                    <button type="submit" class="w-full bg-primary text-white px-4 py-2 rounded-md hover:bg-blue-600">
                                        <i class="ri-filter-line mr-2"></i> Filter
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <div class="bg-white rounded-lg shadow overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Symbol</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price Info</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Recommendation</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($calls as $call): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($call['symbol']); ?></div>
                                            <div class="text-xs text-gray-500"><?php echo htmlspecialchars($call['time_frame']); ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900">Current: ₹<?php echo number_format($call['current_price'], 2); ?></div>
                                            <div class="text-xs text-gray-500">
                                                Target: ₹<?php echo number_format($call['target_price'], 2); ?> | 
                                                SL: ₹<?php echo number_format($call['stop_loss'], 2); ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php if ($call['recommendation'] == 'Buy'): ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Buy</span>
                                            <?php elseif ($call['recommendation'] == 'Sell'): ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Sell</span>
                                            <?php else: ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Hold</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php if ($call['status'] == 'Active'): ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Active</span>
                                            <?php elseif ($call['status'] == 'Expired'): ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Expired</span>
                                            <?php else: ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Achieved</span>
                                            <?php endif; ?>
                                            <div class="text-xs text-gray-500 mt-1">Expires: <?php echo date('M d, Y', strtotime($call['expiry_date'])); ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <a href="stock_calls.php?edit=<?php echo $call['id']; ?>" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</a>
                                            <a href="stock_calls.php?delete=<?php echo $call['id']; ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Are you sure you want to delete this call?')">Delete</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($calls)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">
                                            No stock calls found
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
                                <a href="?page=<?php echo $page - 1; ?>&status=<?php echo $filter_status; ?>&recommendation=<?php echo $filter_recommendation; ?>&search=<?php echo urlencode($search_term); ?>" class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                    <span class="sr-only">Previous</span>
                                    <i class="ri-arrow-left-s-line"></i>
                                </a>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?page=<?php echo $i; ?>&status=<?php echo $filter_status; ?>&recommendation=<?php echo $filter_recommendation; ?>&search=<?php echo urlencode($search_term); ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium <?php echo $page == $i ? 'text-primary bg-blue-50' : 'text-gray-700 hover:bg-gray-50'; ?>">
                                    <?php echo $i; ?>
                                </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&status=<?php echo $filter_status; ?>&recommendation=<?php echo $filter_recommendation; ?>&search=<?php echo urlencode($search_term); ?>" class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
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
        </div>
    </div>
</body>
</html>