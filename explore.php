<?php
session_start();

// Check if user is logged in, redirect to login page if not
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user information
$userId = $_SESSION['user_id'];
$userName = $_SESSION['username'] ?? 'User';
$isLoggedIn = true;

// Database connection
require_once 'db_config.php';

// Get category filter if set
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : '';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';

// Fetch all categories for filter
$stmt = $conn->prepare("SELECT DISTINCT category FROM educational_videos ORDER BY category");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Prepare base query
$query = "SELECT * FROM educational_videos";
$params = [];

// Add filters if set
if (!empty($categoryFilter) && !empty($searchQuery)) {
    $query .= " WHERE category = ? AND (title LIKE ? OR description LIKE ?)"; 
    $params = [$categoryFilter, "%$searchQuery%", "%$searchQuery%"];
} elseif (!empty($categoryFilter)) {
    $query .= " WHERE category = ?"; 
    $params = [$categoryFilter];
} elseif (!empty($searchQuery)) {
    $query .= " WHERE title LIKE ? OR description LIKE ?"; 
    $params = ["%$searchQuery%", "%$searchQuery%"];
}

// Add order by
$query .= " ORDER BY created_at DESC";

// Execute query
$stmt = $conn->prepare($query);
$stmt->execute($params);
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected video if any
$selectedVideo = null;
if (isset($_GET['video_id'])) {
    $videoId = $_GET['video_id'];
    $stmt = $conn->prepare("SELECT * FROM educational_videos WHERE id = ?");
    $stmt->execute([$videoId]);
    $selectedVideo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Update views count
    if ($selectedVideo) {
        $stmt = $conn->prepare("UPDATE educational_videos SET views = views + 1 WHERE id = ?");
        $stmt->execute([$videoId]);
        $selectedVideo['views']++; // Update the count in our local variable too
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Educational Videos - Learn Trading & Investing</title>
  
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
    .video-container {
      position: relative;
      padding-bottom: 56.25%; /* 16:9 aspect ratio */
      height: 0;
      overflow: hidden;
    }
    .video-container iframe {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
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
    <div class="flex flex-col md:flex-row gap-8">
      <!-- Left Column - Video Player and Details -->
      <div class="w-full md:w-2/3">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Educational Videos</h1>
        
        <?php if ($selectedVideo): ?>
          <!-- Video Player -->
          <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
            <div class="video-container">
              <iframe src="<?php echo htmlspecialchars($selectedVideo['youtube_link']); ?>" 
                      frameborder="0" 
                      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                      allowfullscreen></iframe>
            </div>
            <div class="p-6">
              <h2 class="text-xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($selectedVideo['title']); ?></h2>
              <div class="flex items-center text-sm text-gray-500 mb-4">
                <span class="flex items-center mr-4">
                  <i class="ri-time-line mr-1"></i> <?php echo htmlspecialchars($selectedVideo['duration']); ?>
                </span>
                <span class="flex items-center mr-4">
                  <i class="ri-eye-line mr-1"></i> <?php echo number_format($selectedVideo['views']); ?> views
                </span>
                <span class="flex items-center">
                  <i class="ri-thumb-up-line mr-1"></i> <?php echo number_format($selectedVideo['likes']); ?> likes
                </span>
              </div>
              <div class="mb-4">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                  <?php echo htmlspecialchars($selectedVideo['category']); ?>
                </span>
              </div>
              <p class="text-gray-700"><?php echo nl2br(htmlspecialchars($selectedVideo['description'])); ?></p>
            </div>
          </div>
        <?php else: ?>
          <!-- Welcome Message when no video is selected -->
          <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6 p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-2">Welcome to Educational Videos</h2>
            <p class="text-gray-700 mb-4">Explore our collection of educational videos to enhance your trading and investing knowledge. Select a video from the list to start learning.</p>
            <div class="flex flex-wrap gap-2">
              <?php foreach ($categories as $category): ?>
                <a href="?category=<?php echo urlencode($category); ?>" class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium bg-blue-100 text-blue-800 hover:bg-blue-200">
                  <?php echo htmlspecialchars($category); ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
        
        <!-- Related Videos -->
        <h3 class="text-lg font-semibold text-gray-900 mb-4">More Videos</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
          <?php 
          $count = 0;
          foreach ($videos as $video): 
            // Skip the currently selected video and limit to 6 videos
            if (($selectedVideo && $video['id'] == $selectedVideo['id']) || $count >= 6) continue;
            $count++;
          ?>
            <a href="?video_id=<?php echo $video['id']; ?><?php echo !empty($categoryFilter) ? '&category=' . urlencode($categoryFilter) : ''; ?><?php echo !empty($searchQuery) ? '&search=' . urlencode($searchQuery) : ''; ?>" 
               class="bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition-shadow duration-200">
              <div class="relative">
                <img src="<?php echo htmlspecialchars($video['thumbnail']); ?>" alt="<?php echo htmlspecialchars($video['title']); ?>" class="w-full h-40 object-cover">
                <div class="absolute bottom-2 right-2 bg-black bg-opacity-70 text-white text-xs px-1.5 py-0.5 rounded">
                  <?php echo htmlspecialchars($video['duration']); ?>
                </div>
              </div>
              <div class="p-4">
                <h4 class="text-sm font-medium text-gray-900 line-clamp-2 mb-1"><?php echo htmlspecialchars($video['title']); ?></h4>
                <div class="flex items-center text-xs text-gray-500">
                  <span class="flex items-center mr-2">
                    <i class="ri-eye-line mr-0.5"></i> <?php echo number_format($video['views']); ?>
                  </span>
                  <span class="flex items-center">
                    <i class="ri-thumb-up-line mr-0.5"></i> <?php echo number_format($video['likes']); ?>
                  </span>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      
      <!-- Right Column - Search and Video List -->
      <div class="w-full md:w-1/3">
        <!-- Search and Filter -->
        <div class="bg-white rounded-lg shadow-md p-4 mb-6">
          <form action="" method="GET" class="space-y-4">
            <?php if (isset($_GET['video_id'])): ?>
              <input type="hidden" name="video_id" value="<?php echo htmlspecialchars($_GET['video_id']); ?>">
            <?php endif; ?>
            
            <div>
              <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Search Videos</label>
              <div class="relative">
                <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($searchQuery); ?>" 
                       class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm pl-10" 
                       placeholder="Search by title or description">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <i class="ri-search-line text-gray-400"></i>
                </div>
              </div>
            </div>
            
            <div>
              <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Filter by Category</label>
              <select name="category" id="category" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm">
                <option value="">All Categories</option>
                <?php foreach ($categories as $category): ?>
                  <option value="<?php echo htmlspecialchars($category); ?>" <?php echo $categoryFilter === $category ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($category); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            
            <div class="flex space-x-2">
              <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                <i class="ri-filter-line mr-1"></i> Apply Filters
              </button>
              <a href="explore.php" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                <i class="ri-refresh-line mr-1"></i> Reset
              </a>
            </div>
          </form>
        </div>
        
        <!-- Video List -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
          <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">All Videos</h3>
          </div>
          <div class="divide-y divide-gray-200 max-h-[600px] overflow-y-auto custom-scrollbar">
            <?php if (empty($videos)): ?>
              <div class="p-4 text-center text-gray-500">
                No videos found matching your criteria.
              </div>
            <?php else: ?>
              <?php foreach ($videos as $video): ?>
                <a href="?video_id=<?php echo $video['id']; ?><?php echo !empty($categoryFilter) ? '&category=' . urlencode($categoryFilter) : ''; ?><?php echo !empty($searchQuery) ? '&search=' . urlencode($searchQuery) : ''; ?>" 
                   class="block hover:bg-gray-50 transition-colors duration-150 <?php echo ($selectedVideo && $video['id'] == $selectedVideo['id']) ? 'bg-blue-50' : ''; ?>">
                  <div class="p-4 flex">
                    <div class="flex-shrink-0 relative">
                      <img src="<?php echo htmlspecialchars($video['thumbnail']); ?>" alt="<?php echo htmlspecialchars($video['title']); ?>" class="w-24 h-16 object-cover rounded">
                      <div class="absolute bottom-1 right-1 bg-black bg-opacity-70 text-white text-xs px-1 py-0.5 rounded">
                        <?php echo htmlspecialchars($video['duration']); ?>
                      </div>
                    </div>
                    <div class="ml-3 flex-1 min-w-0">
                      <p class="text-sm font-medium text-gray-900 truncate"><?php echo htmlspecialchars($video['title']); ?></p>
                      <p class="text-xs text-gray-500 truncate mt-1"><?php echo htmlspecialchars($video['category']); ?></p>
                      <div class="flex items-center text-xs text-gray-500 mt-1">
                        <span class="flex items-center mr-2">
                          <i class="ri-eye-line mr-0.5"></i> <?php echo number_format($video['views']); ?>
                        </span>
                        <span class="flex items-center">
                          <i class="ri-thumb-up-line mr-0.5"></i> <?php echo number_format($video['likes']); ?>
                        </span>
                      </div>
                    </div>
                  </div>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Function to handle category filter changes
    document.getElementById('category').addEventListener('change', function() {
      const searchValue = document.getElementById('search').value;
      const videoId = <?php echo isset($_GET['video_id']) ? $_GET['video_id'] : 'null'; ?>;
      
      let url = 'explore.php?';
      if (this.value) url += 'category=' + encodeURIComponent(this.value);
      if (searchValue) url += (this.value ? '&' : '') + 'search=' + encodeURIComponent(searchValue);
      if (videoId) url += (this.value || searchValue ? '&' : '') + 'video_id=' + videoId;
      
      window.location.href = url;
    });
  </script>
</body>
</html>