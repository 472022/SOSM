<?php
session_start();

// Check if user is logged in and is admin (user_id = 1)
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != 1) {
    header("Location: login.php");
    exit();
}

// Get user information
$userId = $_SESSION['user_id'];
$userName = $_SESSION['username'] ?? 'Admin';
$isLoggedIn = true;

// Database connection
require_once 'db_config.php';

// Handle form submissions
$message = '';
$messageType = '';

// Add new video
if (isset($_POST['add_video'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $youtube_link = trim($_POST['youtube_link']);
    $thumbnail = trim($_POST['thumbnail']);
    $category = trim($_POST['category']);
    $duration = trim($_POST['duration']);
    
    // Validate inputs
    if (empty($title) || empty($description) || empty($youtube_link) || empty($thumbnail) || empty($category) || empty($duration)) {
        $message = "All fields are required";
        $messageType = "error";
    } else {
        // Convert YouTube watch URL to embed URL if needed
        if (strpos($youtube_link, 'watch?v=') !== false) {
            $youtube_link = str_replace('watch?v=', 'embed/', $youtube_link);
        }
        
        // Insert new video
        $stmt = $conn->prepare("INSERT INTO educational_videos (title, description, youtube_link, thumbnail, category, duration) VALUES (?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([$title, $description, $youtube_link, $thumbnail, $category, $duration]);
        
        if ($result) {
            $message = "Video added successfully";
            $messageType = "success";
        } else {
            $message = "Error adding video";
            $messageType = "error";
        }
    }
}

// Update video
if (isset($_POST['update_video'])) {
    $id = $_POST['id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $youtube_link = trim($_POST['youtube_link']);
    $thumbnail = trim($_POST['thumbnail']);
    $category = trim($_POST['category']);
    $duration = trim($_POST['duration']);
    
    // Validate inputs
    if (empty($title) || empty($description) || empty($youtube_link) || empty($thumbnail) || empty($category) || empty($duration)) {
        $message = "All fields are required";
        $messageType = "error";
    } else {
        // Convert YouTube watch URL to embed URL if needed
        if (strpos($youtube_link, 'watch?v=') !== false) {
            $youtube_link = str_replace('watch?v=', 'embed/', $youtube_link);
        }
        
        // Update video
        $stmt = $conn->prepare("UPDATE educational_videos SET title = ?, description = ?, youtube_link = ?, thumbnail = ?, category = ?, duration = ? WHERE id = ?");
        $result = $stmt->execute([$title, $description, $youtube_link, $thumbnail, $category, $duration, $id]);
        
        if ($result) {
            $message = "Video updated successfully";
            $messageType = "success";
        } else {
            $message = "Error updating video";
            $messageType = "error";
        }
    }
}

// Delete video
if (isset($_POST['delete_video'])) {
    $id = $_POST['id'];
    
    // Delete video
    $stmt = $conn->prepare("DELETE FROM educational_videos WHERE id = ?");
    $result = $stmt->execute([$id]);
    
    if ($result) {
        $message = "Video deleted successfully";
        $messageType = "success";
    } else {
        $message = "Error deleting video";
        $messageType = "error";
    }
}

// Fetch all videos
$stmt = $conn->prepare("SELECT * FROM educational_videos ORDER BY created_at DESC");
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all categories for dropdown
$stmt = $conn->prepare("SELECT DISTINCT category FROM educational_videos ORDER BY category");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin - Manage Educational Videos</title>
  
  <script src="https://cdn.tailwindcss.com/3.4.16"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: { primary: "#3B82F6", secondary: "#10B981" },
          borderRadius: {
            none: "0px",
            sm: "4px",
            DEFAULT: "8px",
            md: "12px",
            lg: "16px",
            xl: "20px",
            "2xl": "24px",
            "3xl": "32px",
            full: "9999px",
            button: "8px",
          },
        },
      },
    };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet" />
  <style>
    :where([class^="ri-"])::before {
      content: "\f3c2";
    }
    .custom-scrollbar::-webkit-scrollbar {
      width: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
      background: #f1f5f9;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 2px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
    }
  </style>
</head>
<body class="bg-gray-50 font-sans">
  <!-- Main Navigation Header -->
  <!-- Main Navigation Header -->
<header class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-50">
  <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between h-16">
      <!-- Logo and Navigation Links -->
      <div class="flex">
        <div class="flex-shrink-0 flex items-center">
          <a href="index.php" class="flex items-center">
            <img src="sosmlogo.png" alt="Logo" class="h-8 w-auto mr-2">
            
          </a>
        </div>
        <nav class="ml-6 flex space-x-8">
          <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Market
          </a>
          <a href="calls.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'calls.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Calls
          </a>
          <a href="screeners.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'screeners.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Screeners
          </a>
          <a href="explore.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'explore.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Explore
          </a>
          <a href="portfolio.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'portfolio.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Portfolio
          </a>
          <a href="calculators.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'calculators.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Calculators
          </a>
          <a href="cry.html" class="<?php echo basename($_SERVER['PHP_SELF']) == 'cry.html' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Crypto
          </a>
          <a href="bonds.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'bonds.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Bonds
          </a>
          <a href="consultation.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'consultation.php' ? 'border-primary text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'; ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">
            Consultation
          </a>
        </nav>
      </div>
      
      <!-- User Profile Section -->
      <div class="flex items-center">
        <?php if ($isLoggedIn): ?>
          <div class="ml-3 relative group">
            <div>
              <button type="button" class="max-w-xs bg-white flex items-center text-sm rounded-full focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary" id="user-menu-button">
                <span class="sr-only">Open user menu</span>
                <div class="h-8 w-8 rounded-full bg-primary text-white flex items-center justify-center">
                  <?php echo substr($userName, 0, 1); ?>
                </div>
                <span class="ml-2 text-gray-700"><?php echo htmlspecialchars($userName); ?></span>
                <i class="ri-arrow-down-s-line ml-1 text-gray-400"></i>
              </button>
            </div>
            <div class="hidden group-hover:block absolute right-0 mt-2 w-48 rounded-md shadow-lg py-1 bg-white ring-1 ring-black ring-opacity-5 focus:outline-none" role="menu">
              <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">Your Profile</a>
              <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">Settings</a>
              <a href="logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100" role="menuitem">Sign out</a>
            </div>
          </div>
        <?php else: ?>
          <a href="login.php" class="text-gray-500 hover:text-gray-700 px-3 py-2 rounded-md text-sm font-medium">Login</a>
          <a href="register.php" class="ml-2 bg-primary text-white px-3 py-2 rounded-md text-sm font-medium hover:bg-blue-700">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>

  <!-- Main Content -->
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">Manage Educational Videos</h1>
    
    <!-- Status Message -->
    <?php if (!empty($message)): ?>
      <div class="mb-6 p-4 rounded-md <?php echo $messageType === 'success' ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800'; ?>">
        <?php echo htmlspecialchars($message); ?>
      </div>
    <?php endif; ?>
    
    <!-- Add New Video Form -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden mb-8">
      <div class="p-4 bg-gray-50 border-b border-gray-200">
        <h2 class="text-lg font-medium text-gray-900">Add New Educational Video</h2>
      </div>
      <div class="p-6">
        <form action="" method="POST" class="space-y-6">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Title</label>
              <input type="text" name="title" id="title" required 
                     class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                     placeholder="Video title">
            </div>
            
            <div>
              <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
              <div class="flex">
                <input type="text" name="category" id="category" required list="category-list"
                       class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                       placeholder="Video category">
                <datalist id="category-list">
                  <?php foreach ($categories as $category): ?>
                    <option value="<?php echo htmlspecialchars($category); ?>">
                  <?php endforeach; ?>
                </datalist>
              </div>
            </div>
            
            <div>
              <label for="youtube_link" class="block text-sm font-medium text-gray-700 mb-1">YouTube Link</label>
              <input type="url" name="youtube_link" id="youtube_link" required 
                     class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                     placeholder="https://www.youtube.com/watch?v=...">
              <p class="mt-1 text-xs text-gray-500">Regular YouTube watch URL or embed URL</p>
            </div>
            
            <div>
              <label for="thumbnail" class="block text-sm font-medium text-gray-700 mb-1">Thumbnail URL</label>
              <input type="url" name="thumbnail" id="thumbnail" required 
                     class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                     placeholder="https://img.youtube.com/vi/VIDEO_ID/maxresdefault.jpg">
              <p class="mt-1 text-xs text-gray-500">YouTube thumbnail URL (maxresdefault.jpg)</p>
            </div>
            
            <div>
              <label for="duration" class="block text-sm font-medium text-gray-700 mb-1">Duration</label>
              <input type="text" name="duration" id="duration" required 
                     class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                     placeholder="10:15">
              <p class="mt-1 text-xs text-gray-500">Format: MM:SS</p>
            </div>
          </div>
          
          <div>
            <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <textarea name="description" id="description" rows="4" required 
                      class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                      placeholder="Video description"></textarea>
          </div>
          
          <div class="flex justify-end">
            <button type="submit" name="add_video" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
              <i class="ri-add-line mr-2"></i> Add Video
            </button>
          </div>
        </form>
      </div>
    </div>
    
    <!-- Videos Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
      <div class="p-4 bg-gray-50 border-b border-gray-200">
        <h2 class="text-lg font-medium text-gray-900">Manage Existing Videos</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Video</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Views</th>
              <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date Added</th>
              <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <?php if (empty($videos)): ?>
              <tr>
                <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">No videos found</td>
              </tr>
            <?php else: ?>
              <?php foreach ($videos as $video): ?>
                <tr>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                      <div class="flex-shrink-0 h-10 w-16 relative">
                        <img class="h-10 w-16 object-cover rounded" src="<?php echo htmlspecialchars($video['thumbnail']); ?>" alt="">
                      </div>
                      <div class="ml-4">
                        <div class="text-sm font-medium text-gray-900 max-w-xs truncate"><?php echo htmlspecialchars($video['title']); ?></div>
                        <div class="text-sm text-gray-500 max-w-xs truncate"><?php echo htmlspecialchars(substr($video['description'], 0, 50)) . (strlen($video['description']) > 50 ? '...' : ''); ?></div>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                      <?php echo htmlspecialchars($video['category']); ?>
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <?php echo htmlspecialchars($video['duration']); ?>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <?php echo number_format($video['views']); ?>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <?php echo date('M d, Y', strtotime($video['created_at'])); ?>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <button type="button" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($video)); ?>)" class="text-primary hover:text-blue-700 mr-3">
                      Edit
                    </button>
                    <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this video?');">
                      <input type="hidden" name="id" value="<?php echo $video['id']; ?>">
                      <button type="submit" name="delete_video" class="text-red-600 hover:text-red-800">
                        Delete
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  
  <!-- Edit Video Modal -->
  <div id="editModal" class="fixed inset-0 bg-gray-500 bg-opacity-75 flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-lg shadow-xl max-w-3xl w-full max-h-screen overflow-y-auto">
      <div class="p-4 bg-gray-50 border-b border-gray-200 flex justify-between items-center">
        <h3 class="text-lg font-medium text-gray-900">Edit Video</h3>
        <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-500">
          <i class="ri-close-line text-xl"></i>
        </button>
      </div>
      <div class="p-6">
        <form id="editForm" action="" method="POST" class="space-y-6">
          <input type="hidden" name="id" id="edit_id">
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label for="edit_title" class="block text-sm font-medium text-gray-700 mb-1">Title</label>
              <input type="text" name="title" id="edit_title" required 
                     class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                     placeholder="Video title">
            </div>
            
            <div>
              <label for="edit_category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
              <div class="flex">
                <input type="text" name="category" id="edit_category" required list="category-list"
                       class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                       placeholder="Video category">
              </div>
            </div>
            
            <div>
              <label for="edit_youtube_link" class="block text-sm font-medium text-gray-700 mb-1">YouTube Link</label>
              <input type="url" name="youtube_link" id="edit_youtube_link" required 
                     class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                     placeholder="https://www.youtube.com/watch?v=...">
              <p class="mt-1 text-xs text-gray-500">Regular YouTube watch URL or embed URL</p>
            </div>
            
            <div>
              <label for="edit_thumbnail" class="block text-sm font-medium text-gray-700 mb-1">Thumbnail URL</label>
              <input type="url" name="thumbnail" id="edit_thumbnail" required 
                     class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                     placeholder="https://img.youtube.com/vi/VIDEO_ID/maxresdefault.jpg">
              <p class="mt-1 text-xs text-gray-500">YouTube thumbnail URL (maxresdefault.jpg)</p>
            </div>
            
            <div>
              <label for="edit_duration" class="block text-sm font-medium text-gray-700 mb-1">Duration</label>
              <input type="text" name="duration" id="edit_duration" required 
                     class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                     placeholder="10:15">
              <p class="mt-1 text-xs text-gray-500">Format: MM:SS</p>
            </div>
          </div>
          
          <div>
            <label for="edit_description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <textarea name="description" id="edit_description" rows="4" required 
                      class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm" 
                      placeholder="Video description"></textarea>
          </div>
          
          <div class="flex justify-end">
            <button type="button" onclick="closeEditModal()" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary mr-3">
              Cancel
            </button>
            <button type="submit" name="update_video" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
              <i class="ri-save-line mr-2"></i> Save Changes
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    // Function to open edit modal and populate form
    function openEditModal(video) {
      document.getElementById('edit_id').value = video.id;
      document.getElementById('edit_title').value = video.title;
      document.getElementById('edit_description').value = video.description;
      document.getElementById('edit_youtube_link').value = video.youtube_link;
      document.getElementById('edit_thumbnail').value = video.thumbnail;
      document.getElementById('edit_category').value = video.category;
      document.getElementById('edit_duration').value = video.duration;
      
      document.getElementById('editModal').classList.remove('hidden');
    }
    
    // Function to close edit modal
    function closeEditModal() {
      document.getElementById('editModal').classList.add('hidden');
    }
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
      const modal = document.getElementById('editModal');
      if (event.target === modal) {
        closeEditModal();
      }
    });
    
    // Helper function to extract YouTube video ID
    function getYoutubeId(url) {
      const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/;
      const match = url.match(regExp);
      return (match && match[2].length === 11) ? match[2] : null;
    }
    
    // Auto-generate thumbnail URL from YouTube link
    document.getElementById('youtube_link').addEventListener('blur', function() {
      const thumbnailField = document.getElementById('thumbnail');
      if (thumbnailField.value === '') {
        const videoId = getYoutubeId(this.value);
        if (videoId) {
          thumbnailField.value = `https://img.youtube.com/vi/${videoId}/maxresdefault.jpg`;
        }
      }
    });
    
    // Same for edit form
    document.getElementById('edit_youtube_link').addEventListener('blur', function() {
      const thumbnailField = document.getElementById('edit_thumbnail');
      const videoId = getYoutubeId(this.value);
      if (videoId) {
        thumbnailField.value = `https://img.youtube.com/vi/${videoId}/maxresdefault.jpg`;
      }
    });
  </script>
</body>
</html>