<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Include database configuration
require_once '../db_config.php';

// Handle form submission for updating consultation status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // Update consultation status
        if ($_POST['action'] === 'update_status' && isset($_POST['id']) && isset($_POST['status'])) {
            $id = intval($_POST['id']);
            $status = $_POST['status'];
            $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
            $scheduled_date = !empty($_POST['scheduled_date']) ? $_POST['scheduled_date'] : null;
            
            try {
                $sql = "UPDATE consultations SET status = ?, notes = ?, scheduled_date = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$status, $notes, $scheduled_date, $id]);
                $success = "Consultation updated successfully!";
            } catch (PDOException $e) {
                $error = "Error updating consultation: " . $e->getMessage();
            }
        }
        
        // Delete consultation
        elseif ($_POST['action'] === 'delete' && isset($_POST['id'])) {
            $id = intval($_POST['id']);
            
            try {
                $stmt = $conn->prepare("DELETE FROM consultations WHERE id = ?");
                $stmt->execute([$id]);
                $success = "Consultation deleted successfully!";
            } catch (PDOException $e) {
                $error = "Error deleting consultation: " . $e->getMessage();
            }
        }
    }
}

// Get all consultations with pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search and filter functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(c.subject LIKE ? OR c.message LIKE ? OR u.username LIKE ? OR u.email LIKE ?)"; 
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $where_conditions[] = "c.status = ?";
    $params[] = $status_filter;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
}

// Count total consultations for pagination
try {
    $count_sql = "SELECT COUNT(*) FROM consultations c JOIN users u ON c.user_id = u.id $where_clause";
    $stmt = $conn->prepare($count_sql);
    $stmt->execute($params);
    $total_consultations = $stmt->fetchColumn();
} catch (PDOException $e) {
    $error = "Error counting consultations: " . $e->getMessage();
    $total_consultations = 0;
}

$total_pages = ceil($total_consultations / $limit);

// Get consultations for current page
try {
    $sql = "SELECT c.*, u.username, u.email, u.full_name 
            FROM consultations c 
            JOIN users u ON c.user_id = u.id 
            $where_clause 
            ORDER BY c.created_at DESC 
            LIMIT $limit OFFSET $offset";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $consultations = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error fetching consultations: " . $e->getMessage();
    $consultations = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Consultations - Admin Dashboard</title>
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
                    <h1 class="text-2xl font-semibold text-gray-800 mb-4">Manage Consultations</h1>
                    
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
                                <input type="text" name="search" placeholder="Search by subject, message, or user" value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            
                            <div class="w-full sm:w-auto mb-2 sm:mb-0">
                                <select name="status" class="block w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">All Statuses</option>
                                    <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="In Progress" <?php echo $status_filter === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="Completed" <?php echo $status_filter === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                </select>
                            </div>
                            
                            <div class="w-full sm:w-auto flex space-x-2">
                                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    <i class="ri-search-line mr-1"></i> Search
                                </button>
                                <a href="consultations.php" class="bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                                    <i class="ri-refresh-line mr-1"></i> Reset
                                </a>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Consultations Table -->
                    <div class="bg-white shadow-md rounded-lg overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subject</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Scheduled Date</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($consultations)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-4 text-center text-gray-500">No consultations found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($consultations as $consultation): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($consultation['username']); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($consultation['email']); ?></div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($consultation['subject']); ?></div>
                                                <div class="text-sm text-gray-500 truncate max-w-xs"><?php echo htmlspecialchars(substr($consultation['message'], 0, 50)) . (strlen($consultation['message']) > 50 ? '...' : ''); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    <?php 
                                                    if ($consultation['status'] === 'Pending') echo 'bg-yellow-100 text-yellow-800'; 
                                                    elseif ($consultation['status'] === 'In Progress') echo 'bg-blue-100 text-blue-800';
                                                    else echo 'bg-green-100 text-green-800';
                                                    ?>">
                                                    <?php echo htmlspecialchars($consultation['status']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-500">
                                                    <?php echo $consultation['scheduled_date'] ? date('M d, Y H:i', strtotime($consultation['scheduled_date'])) : 'Not scheduled'; ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-500"><?php echo date('M d, Y', strtotime($consultation['created_at'])); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <button onclick="viewDetails(<?php echo htmlspecialchars(json_encode($consultation)); ?>)" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                                    <i class="ri-eye-line"></i> View
                                                </button>
                                                <button onclick="confirmDelete(<?php echo $consultation['id']; ?>, '<?php echo htmlspecialchars($consultation['subject']); ?>')" class="text-red-600 hover:text-red-900">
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
                                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>" class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                        <span class="sr-only">Previous</span>
                                        <i class="ri-arrow-left-s-line"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium <?php echo $i === $page ? 'text-indigo-600 bg-indigo-50' : 'text-gray-700 hover:bg-gray-50'; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>" class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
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
    
    <!-- View/Update Consultation Modal -->
    <div id="viewModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-medium text-gray-900">Consultation Details</h3>
                <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-500">
                    <i class="ri-close-line text-2xl"></i>
                </button>
            </div>
            
            <div class="mb-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <h4 class="text-sm font-medium text-gray-500">User</h4>
                        <p id="view_user" class="text-base font-medium text-gray-900"></p>
                        <p id="view_email" class="text-sm text-gray-500"></p>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-gray-500">Created</h4>
                        <p id="view_created" class="text-base text-gray-900"></p>
                    </div>
                </div>
                
                <div class="mb-4">
                    <h4 class="text-sm font-medium text-gray-500">Subject</h4>
                    <p id="view_subject" class="text-base font-medium text-gray-900"></p>
                </div>
                
                <div class="mb-4">
                    <h4 class="text-sm font-medium text-gray-500">Message</h4>
                    <div id="view_message" class="text-base text-gray-900 p-3 bg-gray-50 rounded-md mt-1"></div>
                </div>
            </div>
            
            <form action="" method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="id" id="view_id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="view_status" class="block text-sm font-medium text-gray-700">Status</label>
                        <select name="status" id="view_status" class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Completed">Completed</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="view_scheduled_date" class="block text-sm font-medium text-gray-700">Scheduled Date (optional)</label>
                        <input type="datetime-local" name="scheduled_date" id="view_scheduled_date" class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="view_notes" class="block text-sm font-medium text-gray-700">Admin Notes</label>
                    <textarea name="notes" id="view_notes" rows="4" class="mt-1 focus:ring-indigo-500 focus:border-indigo-500 block w-full shadow-sm sm:text-sm border-gray-300 rounded-md"></textarea>
                </div>
                
                <div class="flex justify-end">
                    <button type="button" onclick="closeViewModal()" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 mr-2">
                        Cancel
                    </button>
                    <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        Update Consultation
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
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-2">Delete Consultation</h3>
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
        // View/Update Modal Functions
        function viewDetails(consultation) {
            document.getElementById('view_id').value = consultation.id;
            document.getElementById('view_user').textContent = consultation.full_name + ' (' + consultation.username + ')';
            document.getElementById('view_email').textContent = consultation.email;
            document.getElementById('view_subject').textContent = consultation.subject;
            document.getElementById('view_message').textContent = consultation.message;
            document.getElementById('view_created').textContent = new Date(consultation.created_at).toLocaleString();
            document.getElementById('view_status').value = consultation.status;
            document.getElementById('view_notes').value = consultation.notes || '';
            
            // Format datetime-local input
            if (consultation.scheduled_date) {
                const date = new Date(consultation.scheduled_date);
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                const hours = String(date.getHours()).padStart(2, '0');
                const minutes = String(date.getMinutes()).padStart(2, '0');
                
                document.getElementById('view_scheduled_date').value = `${year}-${month}-${day}T${hours}:${minutes}`;
            } else {
                document.getElementById('view_scheduled_date').value = '';
            }
            
            document.getElementById('viewModal').classList.remove('hidden');
        }
        
        function closeViewModal() {
            document.getElementById('viewModal').classList.add('hidden');
        }
        
        // Delete Modal Functions
        function confirmDelete(id, subject) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete-message').textContent = `Are you sure you want to delete the consultation "${subject}"? This action cannot be undone.`;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const viewModal = document.getElementById('viewModal');
            const deleteModal = document.getElementById('deleteModal');
            
            if (event.target === viewModal) {
                closeViewModal();
            } else if (event.target === deleteModal) {
                closeDeleteModal();
            }
        }
    </script>
</body>
</html>