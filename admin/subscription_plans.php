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

// Handle plan deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $plan_id = $_GET['delete'];
    
    try {
        // Check if any users are using this plan
        $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE subscription_id = ?");
        $stmt->execute([$plan_id]);
        $user_count = $stmt->fetchColumn();
        
        if ($user_count > 0) {
            $error_message = "Cannot delete this plan because it is assigned to {$user_count} users. Please reassign these users first.";
        } else {
            $stmt = $conn->prepare("DELETE FROM subscription_plans WHERE id = ?");
            $stmt->execute([$plan_id]);
            $success_message = "Subscription plan deleted successfully!";
        }
    } catch(PDOException $e) {
        $error_message = "Error deleting plan: " . $e->getMessage();
    }
}

// Handle plan creation/update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $duration_days = (int)$_POST['duration_days'];
    $features = trim($_POST['features']);
    
    // Validate input
    if (empty($name) || empty($description) || $price <= 0 || $duration_days <= 0) {
        $error_message = "Please fill all required fields with valid values.";
    } else {
        try {
            if (isset($_POST['id']) && !empty($_POST['id'])) {
                // Update existing plan
                $id = $_POST['id'];
                $stmt = $conn->prepare("UPDATE subscription_plans SET name = ?, description = ?, price = ?, duration_days = ?, features = ? WHERE id = ?");
                $stmt->execute([$name, $description, $price, $duration_days, $features, $id]);
                $success_message = "Subscription plan updated successfully!";
            } else {
                // Create new plan
                $stmt = $conn->prepare("INSERT INTO subscription_plans (name, description, price, duration_days, features) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $description, $price, $duration_days, $features]);
                $success_message = "Subscription plan created successfully!";
            }
        } catch(PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}

// Get all subscription plans
try {
    $stmt = $conn->query("SELECT * FROM subscription_plans ORDER BY price ASC");
    $plans = $stmt->fetchAll();
} catch(PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Get plan for editing if ID is provided
$edit_plan = null;
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    try {
        $stmt = $conn->prepare("SELECT * FROM subscription_plans WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $edit_plan = $stmt->fetch();
    } catch(PDOException $e) {
        $error_message = "Error fetching plan: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Plans - Admin Dashboard</title>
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
                    <h1 class="text-2xl font-bold">Subscription Plans</h1>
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
                    <!-- Plan Form -->
                    <div class="lg:col-span-1">
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold mb-4"><?php echo $edit_plan ? 'Edit Plan' : 'Add New Plan'; ?></h2>
                            <form action="" method="POST">
                                <?php if ($edit_plan): ?>
                                    <input type="hidden" name="id" value="<?php echo $edit_plan['id']; ?>">
                                <?php endif; ?>
                                
                                <div class="mb-4">
                                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Plan Name</label>
                                    <input type="text" id="name" name="name" value="<?php echo $edit_plan ? htmlspecialchars($edit_plan['name']) : ''; ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                </div>
                                
                                <div class="mb-4">
                                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                                    <textarea id="description" name="description" rows="3" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary"><?php echo $edit_plan ? htmlspecialchars($edit_plan['description']) : ''; ?></textarea>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="price" class="block text-sm font-medium text-gray-700 mb-1">Price (₹)</label>
                                    <input type="number" id="price" name="price" value="<?php echo $edit_plan ? htmlspecialchars($edit_plan['price']) : ''; ?>" step="0.01" min="0" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                </div>
                                
                                <div class="mb-4">
                                    <label for="duration_days" class="block text-sm font-medium text-gray-700 mb-1">Duration (days)</label>
                                    <input type="number" id="duration_days" name="duration_days" value="<?php echo $edit_plan ? htmlspecialchars($edit_plan['duration_days']) : ''; ?>" min="1" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                </div>
                                
                                <div class="mb-4">
                                    <label for="features" class="block text-sm font-medium text-gray-700 mb-1">Features (one per line)</label>
                                    <textarea id="features" name="features" rows="5" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary"><?php echo $edit_plan ? htmlspecialchars($edit_plan['features']) : ''; ?></textarea>
                                </div>
                                
                                <div class="flex justify-end">
                                    <?php if ($edit_plan): ?>
                                        <a href="subscription_plans.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400 mr-2">Cancel</a>
                                    <?php endif; ?>
                                    <button type="submit" class="bg-primary text-white px-4 py-2 rounded-md hover:bg-blue-600">
                                        <?php echo $edit_plan ? 'Update Plan' : 'Add Plan'; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Plans List -->
                    <div class="lg:col-span-2">
                        <div class="bg-white rounded-lg shadow overflow-hidden">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plan</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($plans as $plan): ?>
                                    <tr>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($plan['name']); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars(substr($plan['description'], 0, 50)) . (strlen($plan['description']) > 50 ? '...' : ''); ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900">₹<?php echo number_format($plan['price'], 2); ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900">
                                                <?php 
                                                    if ($plan['duration_days'] >= 365) {
                                                        $years = floor($plan['duration_days'] / 365);
                                                        echo $years . ' ' . ($years == 1 ? 'year' : 'years');
                                                    } elseif ($plan['duration_days'] >= 30) {
                                                        $months = floor($plan['duration_days'] / 30);
                                                        echo $months . ' ' . ($months == 1 ? 'month' : 'months');
                                                    } else {
                                                        echo $plan['duration_days'] . ' days';
                                                    }
                                                ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <a href="subscription_plans.php?edit=<?php echo $plan['id']; ?>" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</a>
                                            <a href="subscription_plans.php?delete=<?php echo $plan['id']; ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Are you sure you want to delete this plan?')">Delete</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($plans)): ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-4 text-center text-gray-500">
                                            No subscription plans found
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>