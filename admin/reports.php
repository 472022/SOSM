<?php
session_start();
require_once '../db_config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Get date range for filtering
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Function to get user registration stats by date range
function getUserRegistrationStats($conn, $start_date, $end_date) {
    try {
        $stmt = $conn->prepare("SELECT DATE(created_at) as date, COUNT(*) as count 
                               FROM users 
                               WHERE created_at BETWEEN ? AND ? 
                               GROUP BY DATE(created_at) 
                               ORDER BY date");
        $stmt->execute([$start_date, $end_date . ' 23:59:59']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return [];
    }
}

// Function to get subscription stats by plan
function getSubscriptionStatsByPlan($conn) {
    try {
        $stmt = $conn->prepare("SELECT sp.name, COUNT(u.id) as count 
                               FROM users u 
                               JOIN subscription_plans sp ON u.subscription_id = sp.id 
                               GROUP BY sp.id, sp.name 
                               ORDER BY count DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return [];
    }
}

// Function to get stock calls stats by recommendation
function getStockCallsStatsByRecommendation($conn) {
    try {
        $stmt = $conn->prepare("SELECT recommendation, COUNT(*) as count 
                               FROM stock_calls 
                               GROUP BY recommendation");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return [];
    }
}

// Function to get stock calls stats by status
function getStockCallsStatsByStatus($conn) {
    try {
        $stmt = $conn->prepare("SELECT status, COUNT(*) as count 
                               FROM stock_calls 
                               GROUP BY status");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return [];
    }
}

// Function to get educational videos stats by category
function getVideoStatsByCategory($conn) {
    try {
        $stmt = $conn->prepare("SELECT category, COUNT(*) as count, SUM(views) as total_views 
                               FROM educational_videos 
                               GROUP BY category 
                               ORDER BY count DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return [];
    }
}

// Function to get top 5 most viewed videos
function getTopViewedVideos($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, title, views, likes, category 
                               FROM educational_videos 
                               ORDER BY views DESC 
                               LIMIT 5");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return [];
    }
}

// Get all stats
$user_registration_stats = getUserRegistrationStats($conn, $start_date, $end_date);
$subscription_stats = getSubscriptionStatsByPlan($conn);
$stock_calls_by_recommendation = getStockCallsStatsByRecommendation($conn);
$stock_calls_by_status = getStockCallsStatsByStatus($conn);
$video_stats_by_category = getVideoStatsByCategory($conn);
$top_viewed_videos = getTopViewedVideos($conn);

// Format data for charts
$registration_dates = [];
$registration_counts = [];

foreach ($user_registration_stats as $stat) {
    $registration_dates[] = date('M d', strtotime($stat['date']));
    $registration_counts[] = $stat['count'];
}

$subscription_labels = [];
$subscription_data = [];

foreach ($subscription_stats as $stat) {
    $subscription_labels[] = $stat['name'];
    $subscription_data[] = $stat['count'];
}

$recommendation_labels = [];
$recommendation_data = [];

foreach ($stock_calls_by_recommendation as $stat) {
    $recommendation_labels[] = $stat['recommendation'];
    $recommendation_data[] = $stat['count'];
}

$status_labels = [];
$status_data = [];

foreach ($stock_calls_by_status as $stat) {
    $status_labels[] = $stat['status'];
    $status_data[] = $stat['count'];
}

$video_category_labels = [];
$video_category_data = [];
$video_views_data = [];

foreach ($video_stats_by_category as $stat) {
    $video_category_labels[] = $stat['category'];
    $video_category_data[] = $stat['count'];
    $video_views_data[] = $stat['total_views'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Dashboard</title>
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <h1 class="text-2xl font-bold">Reports & Analytics</h1>
                    
                    <!-- Date Range Filter -->
                    <form action="" method="GET" class="flex items-center space-x-4">
                        <div>
                            <label for="start_date" class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                            <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>" class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                        </div>
                        <div>
                            <label for="end_date" class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                            <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>" class="px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-primary focus:border-primary">
                        </div>
                        <div class="mt-5">
                            <button type="submit" class="bg-primary text-white px-4 py-2 rounded-md hover:bg-blue-600">
                                <i class="ri-filter-line mr-2"></i> Apply Filter
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- User Registration Chart -->
                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <h2 class="text-lg font-semibold mb-4">User Registrations (<?php echo date('M d, Y', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?>)</h2>
                    <div class="h-80">
                        <canvas id="userRegistrationChart"></canvas>
                    </div>
                </div>
                
                <!-- Subscription and Stock Calls Stats -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Subscription Plans Distribution -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold mb-4">Subscription Plans Distribution</h2>
                        <div class="h-64">
                            <canvas id="subscriptionChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Stock Calls by Recommendation -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold mb-4">Stock Calls by Recommendation</h2>
                        <div class="h-64">
                            <canvas id="recommendationChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Stock Calls Status and Video Categories -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <!-- Stock Calls by Status -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold mb-4">Stock Calls by Status</h2>
                        <div class="h-64">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Videos by Category -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold mb-4">Videos by Category</h2>
                        <div class="h-64">
                            <canvas id="videoCategoryChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Top Viewed Videos -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-lg font-semibold mb-4">Top 5 Most Viewed Videos</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Views</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Likes</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($top_viewed_videos as $video): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($video['title']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($video['category']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo number_format($video['views']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo number_format($video['likes']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($top_viewed_videos)): ?>
                                <tr>
                                    <td colspan="4" class="px-6 py-4 text-center text-gray-500">No video data available</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // User Registration Chart
        const userRegistrationCtx = document.getElementById('userRegistrationChart').getContext('2d');
        new Chart(userRegistrationCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($registration_dates); ?>,
                datasets: [{
                    label: 'New Users',
                    data: <?php echo json_encode($registration_counts); ?>,
                    backgroundColor: 'rgba(59, 130, 246, 0.2)',
                    borderColor: 'rgba(59, 130, 246, 1)',
                    borderWidth: 2,
                    tension: 0.1,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
        
        // Subscription Plans Chart
        const subscriptionCtx = document.getElementById('subscriptionChart').getContext('2d');
        new Chart(subscriptionCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode($subscription_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($subscription_data); ?>,
                    backgroundColor: [
                        'rgba(59, 130, 246, 0.7)',
                        'rgba(16, 185, 129, 0.7)',
                        'rgba(245, 158, 11, 0.7)',
                        'rgba(239, 68, 68, 0.7)',
                        'rgba(139, 92, 246, 0.7)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
        
        // Stock Calls by Recommendation Chart
        const recommendationCtx = document.getElementById('recommendationChart').getContext('2d');
        new Chart(recommendationCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($recommendation_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($recommendation_data); ?>,
                    backgroundColor: [
                        'rgba(16, 185, 129, 0.7)',  // Buy - Green
                        'rgba(239, 68, 68, 0.7)',   // Sell - Red
                        'rgba(245, 158, 11, 0.7)'   // Hold - Yellow
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
        
        // Stock Calls by Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($status_labels); ?>,
                datasets: [{
                    label: 'Number of Calls',
                    data: <?php echo json_encode($status_data); ?>,
                    backgroundColor: [
                        'rgba(59, 130, 246, 0.7)',  // Active - Blue
                        'rgba(156, 163, 175, 0.7)', // Expired - Gray
                        'rgba(16, 185, 129, 0.7)'   // Achieved - Green
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
        
        // Videos by Category Chart
        const videoCategoryCtx = document.getElementById('videoCategoryChart').getContext('2d');
        new Chart(videoCategoryCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($video_category_labels); ?>,
                datasets: [{
                    label: 'Number of Videos',
                    data: <?php echo json_encode($video_category_data); ?>,
                    backgroundColor: 'rgba(59, 130, 246, 0.7)',
                    borderColor: 'rgba(59, 130, 246, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                }, {
                    label: 'Total Views',
                    data: <?php echo json_encode($video_views_data); ?>,
                    backgroundColor: 'rgba(16, 185, 129, 0.7)',
                    borderColor: 'rgba(16, 185, 129, 1)',
                    borderWidth: 1,
                    type: 'line',
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Number of Videos'
                        },
                        ticks: {
                            precision: 0
                        }
                    },
                    y1: {
                        beginAtZero: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Total Views'
                        },
                        grid: {
                            drawOnChartArea: false
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>