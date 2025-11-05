<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Include database configuration
require_once '../db_config.php';

// Handle form submission for adding/editing bonds
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // Add new bond
        if ($_POST['action'] === 'add') {
            $name = trim($_POST['name']);
            $issuer = trim($_POST['issuer']);
            $interest_rate = floatval($_POST['interest_rate']);
            $maturity_date = $_POST['maturity_date'];
            $minimum_investment = floatval($_POST['minimum_investment']);
            $bond_type = $_POST['bond_type'];
            $description = trim($_POST['description']);
            $status = $_POST['status'];
            
            // Validate input
            if (empty($name) || empty($issuer) || $interest_rate <= 0 || empty($maturity_date) || $minimum_investment <= 0 || empty($description)) {
                $error = "All fields are required and numeric values must be greater than zero.";
            } else {
                try {
                    $stmt = $conn->prepare("INSERT INTO bonds (name, issuer, interest_rate, maturity_date, minimum_investment, bond_type, description, status) 
                                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $issuer, $interest_rate, $maturity_date, $minimum_investment, $bond_type, $description, $status]);
                    $success = "Bond added successfully!";
                } catch (PDOException $e) {
                    $error = "Error adding bond: " . $e->getMessage();
                }
            }
        }
        
        // Edit existing bond
        elseif ($_POST['action'] === 'edit' && isset($_POST['id'])) {
            $id = intval($_POST['id']);
            $name = trim($_POST['name']);
            $issuer = trim($_POST['issuer']);
            $interest_rate = floatval($_POST['interest_rate']);
            $maturity_date = $_POST['maturity_date'];
            $minimum_investment = floatval($_POST['minimum_investment']);
            $bond_type = $_POST['bond_type'];
            $description = trim($_POST['description']);
            $status = $_POST['status'];
            
            // Validate input
            if (empty($name) || empty($issuer) || $interest_rate <= 0 || empty($maturity_date) || $minimum_investment <= 0 || empty($description)) {
                $error = "All fields are required and numeric values must be greater than zero.";
            } else {
                try {
                    $stmt = $conn->prepare("UPDATE bonds SET name = ?, issuer = ?, interest_rate = ?, maturity_date = ?, 
                                           minimum_investment = ?, bond_type = ?, description = ?, status = ? WHERE id = ?");
                    $stmt->execute([$name, $issuer, $interest_rate, $maturity_date, $minimum_investment, $bond_type, $description, $status, $id]);
                    $success = "Bond updated successfully!";
                } catch (PDOException $e) {
                    $error = "Error updating bond: " . $e->getMessage();
                }
            }
        }
        
        // Delete bond
        elseif ($_POST['action'] === 'delete' && isset($_POST['id'])) {
            $id = intval($_POST['id']);
            
            try {
                $stmt = $conn->prepare("DELETE FROM bonds WHERE id = ?");
                $stmt->execute([$id]);
                $success = "Bond deleted successfully!";
            } catch (PDOException $e) {
                $error = "Error deleting bond: " . $e->getMessage();
            }
        }
    }
}

// Get all bonds with pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search and filter functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR issuer LIKE ?)"; 
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

if (!empty($type_filter)) {
    $where_conditions[] = "bond_type = ?";
    $params[] = $type_filter;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
}

// Count total bonds for pagination
try {
    $count_sql = "SELECT COUNT(*) FROM bonds $where_clause";
    $stmt = $conn->prepare($count_sql);
    $stmt->execute($params);
    $total_bonds = $stmt->fetchColumn();
} catch (PDOException $e) {
    $error = "Error counting bonds: " . $e->getMessage();
    $total_bonds = 0;
}

$total_pages = ceil($total_bonds / $limit);

// Get bonds for current page
try {
    $sql = "SELECT * FROM bonds $where_clause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $bonds = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error fetching bonds: " . $e->getMessage();
    $bonds = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bonds - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <div class="flex">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <?php include 'includes/header.php'; ?>
            
            <!-- Main content -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 p-6">
                <div class="container mx-auto px-4">
                    <h1 class="text-2xl font-semibold text-gray-800 mb-4">Manage Bonds</h1>
                    
                    <!-- Success/Error Messages -->
                    <?php if (isset($success)): ?>
                        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
                            <p><?php echo $success; ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($error)): ?>
                        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4" role="alert">
                            <p><?php echo $error; ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Search and Filter -->
                    <div class="bg-white shadow-md rounded-lg p-4 mb-6">
                        <form action="" method="GET" class="flex flex-wrap items-center space-x-2">
                            <div class="flex-1 min-w-[200px] mb-2 sm:mb-0">
                                <input type="text" name="search" placeholder="Search by name or issuer" value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            
                            <div class="w-full sm:w-auto mb-2 sm:mb-0">
                                <select name="status" class="block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">All Statuses</option>
                                    <option value="Available" <?php echo $status_filter === 'Available' ? 'selected' : ''; ?>>Available</option>
                                    <option value="Sold Out" <?php echo $status_filter === 'Sold Out' ? 'selected' : ''; ?>>Sold Out</option>
                                    <option value="Expired" <?php echo $status_filter === 'Expired' ? 'selected' : ''; ?>>Expired</option>
                                </select>
                            </div>
                            
                            <div class="w-full sm:w-auto mb-2 sm:mb-0">
                                <select name="type" class="block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">All Types</option>
                                    <option value="Government" <?php echo $type_filter === 'Government' ? 'selected' : ''; ?>>Government</option>
                                    <option value="Corporate" <?php echo $type_filter === 'Corporate' ? 'selected' : ''; ?>>Corporate</option>
                                    <option value="Municipal" <?php echo $type_filter === 'Municipal' ? 'selected' : ''; ?>>Municipal</option>
                                </select>
                            </div>
                            
                            <div class="w-full sm:w-auto flex space-x-2">
                                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    <i class="ri-search-line mr-1"></i> Search
                                </button>
                                <a href="bonds.php" class="bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                                    <i class="ri-refresh-line mr-1"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Add Bond Button -->
                    <div class="flex justify-end mb-4">
                        <button onclick="openAddModal()" class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                            <i class="ri-add-line mr-1"></i> Add New Bond
                        </button>
                    </div>
                    
                    <!-- Bonds Table -->
                    <div class="bg-white shadow-md rounded-lg overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Issuer</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Interest Rate</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Maturity Date</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Min. Investment</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($bonds)): ?>
                                    <tr>
                                        <td colspan="8" class="px-6 py-4 text-center text-gray-500">No bonds found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($bonds as $bond): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($bond['name']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($bond['issuer']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($bond['interest_rate']); ?>%</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-500"><?php echo date('M d, Y', strtotime($bond['maturity_date'])); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-500">₹<?php echo number_format($bond['minimum_investment'], 2); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($bond['bond_type']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    <?php 
                                                    if ($bond['status'] === 'Available') echo 'bg-green-100 text-green-800'; 
                                                    elseif ($bond['status'] === 'Sold Out') echo 'bg-yellow-100 text-yellow-800';
                                                    else echo 'bg-red-100 text-red-800';
                                                    ?>">
                                                    <?php echo htmlspecialchars($bond['status']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($bond)); ?>)" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                                    <i class="ri-edit-line"></i> Edit
                                                </button>
                                                <button onclick="confirmDelete(<?php echo $bond['id']; ?>, '<?php echo htmlspecialchars($bond['name']); ?>')" class="text-red-600 hover:text-red-900">
                                                    <i class="ri-delete-bin-line"></i> Delete
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="flex justify-center mt-6">
                            <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&type=<?php echo urlencode($type_filter); ?>" class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                        <span class="sr-only">Previous</span>
                                        <i class="ri-arrow-left-s-line"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&type=<?php echo urlencode($type_filter); ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium <?php echo $i === $page ? 'text-indigo-600 bg-indigo-50' : 'text-gray-700 hover:bg-gray-50'; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&type=<?php echo urlencode($type_filter); ?>" class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                        <span class="sr-only">Next</span>
                                        <i class="ri-arrow-right-s-line"></i>
                                    </a>
                                <?php endif; ?>
                            </nav>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Add Bond Modal -->
    <div id="addModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-medium text-gray-900">Add New Bond</h3>
                <button onclick="closeAddModal()" class="text-gray-400 hover:text-gray-500">
                    <i class="ri-close-line text-2xl"></i>
                </button>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">Bond Name</label>
                        <input type="text" name="name" id="name" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    
                    <div>
                        <label for="issuer" class="block text-sm font-medium text-gray-700">Issuer</label>
                        <input type="text" name="issuer" id="issuer" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    
                    <div>
                        <label for="interest_rate" class="block text-sm font-medium text-gray-700">Interest Rate (%)</label>
                        <input type="number" name="interest_rate" id="interest_rate" step="0.01" min="0" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    
                    <div>
                        <label for="maturity_date" class="block text-sm font-medium text-gray-700">Maturity Date</label>
                        <input type="date" name="maturity_date" id="maturity_date" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    
                    <div>
                        <label for="minimum_investment" class="block text-sm font-medium text-gray-700">Minimum Investment (₹)</label>
                        <input type="number" name="minimum_investment" id="minimum_investment" step="0.01" min="0" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    
                    <div>
                        <label for="bond_type" class="block text-sm font-medium text-gray-700">Bond Type</label>
                        <select name="bond_type" id="bond_type" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                            <option value="Government">Government</option>
                            <option value="Corporate">Corporate</option>
                            <option value="Municipal">Municipal</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                        <select name="status" id="status" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                            <option value="Available">Available</option>
                            <option value="Sold Out">Sold Out</option>
                            <option value="Expired">Expired</option>
                        </select>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea name="description" id="description" rows="4" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md"></textarea>
                </div>
                
                <div class="flex justify-end">
                    <button type="button" onclick="closeAddModal()" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 mr-2">
                        Cancel
                    </button>
                    <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        Add Bond
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Bond Modal -->
    <div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-medium text-gray-900">Edit Bond</h3>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-500">
                    <i class="ri-close-line text-2xl"></i>
                </button>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="edit_name" class="block text-sm font-medium text-gray-700">Bond Name</label>
                        <input type="text" name="name" id="edit_name" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    
                    <div>
                        <label for="edit_issuer" class="block text-sm font-medium text-gray-700">Issuer</label>
                        <input type="text" name="issuer" id="edit_issuer" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    
                    <div>
                        <label for="edit_interest_rate" class="block text-sm font-medium text-gray-700">Interest Rate (%)</label>
                        <input type="number" name="interest_rate" id="edit_interest_rate" step="0.01" min="0" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    
                    <div>
                        <label for="edit_maturity_date" class="block text-sm font-medium text-gray-700">Maturity Date</label>
                        <input type="date" name="maturity_date" id="edit_maturity_date" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    
                    <div>
                        <label for="edit_minimum_investment" class="block text-sm font-medium text-gray-700">Minimum Investment (₹)</label>
                        <input type="number" name="minimum_investment" id="edit_minimum_investment" step="0.01" min="0" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                    
                    <div>
                        <label for="edit_bond_type" class="block text-sm font-medium text-gray-700">Bond Type</label>
                        <select name="bond_type" id="edit_bond_type" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                            <option value="Government">Government</option>
                            <option value="Corporate">Corporate</option>
                            <option value="Municipal">Municipal</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="edit_status" class="block text-sm font-medium text-gray-700">Status</label>
                        <select name="status" id="edit_status" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                            <option value="Available">Available</option>
                            <option value="Sold Out">Sold Out</option>
                            <option value="Expired">Expired</option>
                        </select>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="edit_description" class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea name="description" id="edit_description" rows="4" required class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md"></textarea>
                </div>
                
                <div class="flex justify-end">
                    <button type="button" onclick="closeEditModal()" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 mr-2">
                        Cancel
                    </button>
                    <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        Update Bond
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                    <i class="ri-error-warning-line text-red-600 text-xl"></i>
                </div>
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-2">Delete Bond</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500" id="delete-message"></p>
                </div>
                <form action="" method="POST">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_id">
                    <div class="flex justify-center mt-4 px-4 py-3">
                        <button type="button" onclick="closeDeleteModal()" class="bg-white mr-2 px-4 py-2 text-sm font-medium text-gray-700 border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-md shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                            Delete
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Add Modal Functions
        function openAddModal() {
            document.getElementById('addModal').classList.remove('hidden');
        }
        
        function closeAddModal() {
            document.getElementById('addModal').classList.add('hidden');
        }
        
        // Edit Modal Functions
        function openEditModal(bond) {
            document.getElementById('edit_id').value = bond.id;
            document.getElementById('edit_name').value = bond.name;
            document.getElementById('edit_issuer').value = bond.issuer;
            document.getElementById('edit_interest_rate').value = bond.interest_rate;
            document.getElementById('edit_maturity_date').value = bond.maturity_date;
            document.getElementById('edit_minimum_investment').value = bond.minimum_investment;
            document.getElementById('edit_bond_type').value = bond.bond_type;
            document.getElementById('edit_status').value = bond.status;
            document.getElementById('edit_description').value = bond.description;
            
            document.getElementById('editModal').classList.remove('hidden');
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }
        
        // Delete Modal Functions
        function confirmDelete(id, name) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete-message').textContent = `Are you sure you want to delete the bond "${name}"? This action cannot be undone.`;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');
            const deleteModal = document.getElementById('deleteModal');
            
            if (event.target === addModal) {
                closeAddModal();
            } else if (event.target === editModal) {
                closeEditModal();
            } else if (event.target === deleteModal) {
                closeDeleteModal();
            }
        }
    </script>
</body>
</html>