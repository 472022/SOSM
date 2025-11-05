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

// Handle video deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $video_id = $_GET['delete'];
    
    try {
        $stmt = $conn->prepare("DELETE FROM educational_videos WHERE id = ?");
        $stmt->execute([$video_id]);
        $success_message = "Video deleted successfully!";
    } catch(PDOException $e) {
        $error_message = "Error deleting video: " . $e->getMessage();
    }
}

// Handle video creation/update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $youtube_link = trim($_POST['youtube_link']);
    $thumbnail = trim($_POST['thumbnail']);
    $category = trim($_POST['category']);
    $duration = trim($_POST['duration']);
    
    // Validate input
    if (empty($title) || empty($description) || empty($youtube_link) || empty($category)) {
        $error_message = "Please fill all required fields.";
    } else {
        try {
            if (isset($_POST['id']) && !empty($_POST['id'])) {
                // Update existing video
                $id = $_POST['id'];
                $stmt = $conn->prepare("UPDATE educational_videos SET 
                                       title = ?, 
                                       description = ?, 
                                       youtube_link = ?, 
                                       thumbnail = ?, 
                                       category = ?, 
                                       duration = ? 
                                       WHERE id = ?");
                $stmt->execute([$title, $description, $youtube_link, $thumbnail, $category, $duration, $id]);
                $success_message = "Video updated successfully!";
            } else {
                // Create new video
                $stmt = $conn->prepare("INSERT INTO educational_videos 
                                       (title, description, youtube_link, thumbnail, category, duration, views, likes) 
                                       VALUES (?, ?, ?, ?, ?, ?, 0, 0)");
                $stmt->execute([$title, $description, $youtube_link, $thumbnail, $category, $duration]);
                $success_message = "Video added successfully!";
            }
        } catch(PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}

// Get all videos with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Filter options
$filter_category = isset($_GET['category']) ? $_GET['category'] : '';
$search_term = isset($_GET['search']) ? $_GET['search'] : '';

// Build query based on filters
$query = "SELECT * FROM educational_videos";
$count_query = "SELECT COUNT(*) FROM educational_videos";

$where_clauses = [];
$params = [];

if (!empty($search_term)) {
    $where_clauses[] = "(title LIKE ? OR description LIKE ?)"; 
    $params[] = "%$search_term%";
    $params[] = "%$search_term%";
}

if (!empty($filter_category)) {
    $where_clauses[] = "category = ?";
    $params[] = $filter_category;
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
    $count_query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY created_at DESC LIMIT :offset, :records_per_page";

try {
    // Get total number of videos
    $stmt = $conn->prepare($count_query);
    if (!empty($params)) {
        foreach ($params as $i => $param) {
            $stmt->bindValue($i + 1, $param);
        }
    }
    $stmt->execute();
    $total_videos = $stmt->fetchColumn();
    $total_pages = ceil($total_videos / $records_per_page);
    
    // Get videos for current page
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        foreach ($params as $i => $param) {
            $stmt->bindValue($i + 1, $param);
        }
    }
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindParam(':records_per_page', $records_per_page, PDO::PARAM_INT);
    $stmt->execute();
    $videos = $stmt->fetchAll();
    
    // Get all categories for filter dropdown
    $stmt = $conn->prepare("SELECT DISTINCT category FROM educational_videos ORDER BY category");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Get video for editing if ID is provided
$edit_video = null;
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    try {
        $stmt = $conn->prepare("SELECT * FROM educational_videos WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $edit_video = $stmt->fetch();
    } catch(PDOException $e) {
        $error_message = "Error fetching video: " . $e->getMessage();
    }
}

// Helper function to extract YouTube video ID
function getYoutubeVideoId($url) {
    $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i';
    if (preg_match($pattern, $url, $match)) {
        return $match[1];
    }
    return false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Educational Videos - Admin Dashboard</title>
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
                    <h1 class="text-2xl font-bold">Educational Videos</h1>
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
                    <!-- Video Form -->
                    <div class="lg:col-span-1">
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold mb-4"><?php echo $edit_video ? 'Edit Video' : 'Add New Video'; ?></h2>
                            <form action="" method="POST">
                                <?php if ($edit_video): ?>
                                    <input type="hidden" name="id" value="<?php echo $edit_video['id']; ?>">
                                <?php endif; ?>
                                
                                <div class="mb-4">
                                    <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                                    <input type="text" id="title" name="title" value="<?php echo $edit_video ? htmlspecialchars($edit_video['title']) : ''; ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                </div>
                                
                                <div class="mb-4">
                                    <label for="youtube_link" class="block text-sm font-medium text-gray-700 mb-1">YouTube Link</label>
                                    <input type="url" id="youtube_link" name="youtube_link" value="<?php echo $edit_video ? htmlspecialchars($edit_video['youtube_link']) : ''; ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                    <p class="text-xs text-gray-500 mt-1">Enter full YouTube URL (e.g., https://www.youtube.com/watch?v=XXXXXXXXXXX)</p>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="thumbnail" class="block text-sm font-medium text-gray-700 mb-1">Thumbnail URL</label>
                                    <input type="url" id="thumbnail" name="thumbnail" value="<?php echo $edit_video ? htmlspecialchars($edit_video['thumbnail']) : ''; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                    <p class="text-xs text-gray-500 mt-1">Leave empty to use YouTube's default thumbnail</p>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                                        <input type="text" id="category" name="category" value="<?php echo $edit_video ? htmlspecialchars($edit_video['category']) : ''; ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary" list="category-list">
                                        <datalist id="category-list">
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo htmlspecialchars($cat); ?>">
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>
                                    <div>
                                        <label for="duration" class="block text-sm font-medium text-gray-700 mb-1">Duration (minutes)</label>
                                        <input type="number" id="duration" name="duration" value="<?php echo $edit_video ? htmlspecialchars($edit_video['duration']) : ''; ?>" min="1" step="1" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                                    <textarea id="description" name="description" rows="5" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary"><?php echo $edit_video ? htmlspecialchars($edit_video['description']) : ''; ?></textarea>
                                </div>
                                
                                <div class="flex justify-end">
                                    <?php if ($edit_video): ?>
                                        <a href="educational_videos.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400 mr-2">Cancel</a>
                                    <?php endif; ?>
                                    <button type="submit" class="bg-primary text-white px-4 py-2 rounded-md hover:bg-blue-600">
                                        <?php echo $edit_video ? 'Update Video' : 'Add Video'; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <?php if ($edit_video && !empty($edit_video['youtube_link'])): ?>
                        <div class="bg-white rounded-lg shadow p-6 mt-6">
                            <h3 class="text-md font-semibold mb-3">Video Preview</h3>
                            <?php $video_id = getYoutubeVideoId($edit_video['youtube_link']); ?>
                            <?php if ($video_id): ?>
                            <div class="aspect-w-16 aspect-h-9">
                                <iframe class="w-full h-48 rounded" src="https://www.youtube.com/embed/<?php echo $video_id; ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                            </div>
                            <?php else: ?>
                            <p class="text-sm text-gray-500">Invalid YouTube URL</p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Videos List -->
                    <div class="lg:col-span-2">
                        <!-- Search and Filter -->
                        <div class="bg-white p-4 rounded-lg shadow mb-6">
                            <form action="" method="GET" class="flex flex-wrap gap-4">
                                <div class="flex-1 min-w-[150px]">
                                    <input type="text" name="search" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Search by title or description" class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                                </div>
                                <div class="w-full sm:w-auto">
                                    <select name="category" class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-primary">
                                        <option value="">All Categories</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $filter_category == $cat ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($cat); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="w-full sm:w-auto">
                                    <button type="submit" class="w-full bg-primary text-white px-4 py-2 rounded-md hover:bg-blue-600">
                                        <i class="ri-filter-line mr-2"></i> Filter
                                    </button>
                                </div>
                            </form>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <?php if (empty($videos)): ?>
                                <div class="md:col-span-2 bg-white p-6 rounded-lg shadow text-center text-gray-500">
                                    No videos found
                                </div>
                            <?php else: ?>
                                <?php foreach ($videos as $video): ?>
                                <div class="bg-white rounded-lg shadow overflow-hidden">
                                    <div class="relative">
                                        <?php 
                                        $thumbnail = !empty($video['thumbnail']) ? $video['thumbnail'] : 'https://i.ytimg.com/vi/' . getYoutubeVideoId($video['youtube_link']) . '/mqdefault.jpg';
                                        ?>
                                        <img src="<?php echo htmlspecialchars($thumbnail); ?>" alt="<?php echo htmlspecialchars($video['title']); ?>" class="w-full h-40 object-cover">
                                        <div class="absolute inset-0 bg-black bg-opacity-30 flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity">
                                            <a href="<?php echo htmlspecialchars($video['youtube_link']); ?>" target="_blank" class="bg-red-600 text-white p-2 rounded-full">
                                                <i class="ri-play-fill text-xl"></i>
                                            </a>
                                        </div>
                                        <?php if (!empty($video['duration'])): ?>
                                        <div class="absolute bottom-2 right-2 bg-black bg-opacity-70 text-white text-xs px-2 py-1 rounded">
                                            <?php echo (int)$video['duration']; ?> min
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="p-4">
                                        <div class="flex justify-between items-start mb-2">
                                            <h3 class="text-md font-semibold line-clamp-2"><?php echo htmlspecialchars($video['title']); ?></h3>
                                            <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded"><?php echo htmlspecialchars($video['category']); ?></span>
                                        </div>
                                        <p class="text-sm text-gray-600 line-clamp-2 mb-3"><?php echo htmlspecialchars($video['description']); ?></p>
                                        <div class="flex justify-between items-center text-xs text-gray-500">
                                            <div>
                                                <span><i class="ri-eye-line mr-1"></i><?php echo number_format($video['views']); ?> views</span>
                                                <span class="ml-3"><i class="ri-thumb-up-line mr-1"></i><?php echo number_format($video['likes']); ?> likes</span>
                                            </div>
                                            <span><?php echo date('M d, Y', strtotime($video['created_at'])); ?></span>
                                        </div>
                                        <div class="mt-4 flex justify-end space-x-2">
                                            <a href="educational_videos.php?edit=<?php echo $video['id']; ?>" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                            <a href="educational_videos.php?delete=<?php echo $video['id']; ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Are you sure you want to delete this video?')">Delete</a>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                        <div class="flex justify-center mt-6">
                            <nav class="inline-flex rounded-md shadow">
                                <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&category=<?php echo urlencode($filter_category); ?>&search=<?php echo urlencode($search_term); ?>" class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                    <span class="sr-only">Previous</span>
                                    <i class="ri-arrow-left-s-line"></i>
                                </a>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?page=<?php echo $i; ?>&category=<?php echo urlencode($filter_category); ?>&search=<?php echo urlencode($search_term); ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium <?php echo $page == $i ? 'text-primary bg-blue-50' : 'text-gray-700 hover:bg-gray-50'; ?>">
                                    <?php echo $i; ?>
                                </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&category=<?php echo urlencode($filter_category); ?>&search=<?php echo urlencode($search_term); ?>" class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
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