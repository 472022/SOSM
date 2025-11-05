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

// Define default settings if not in database
$default_settings = [
    'site_name' => 'Shar Trading Platform',
    'site_description' => 'Stock market trading and educational platform',
    'contact_email' => 'contact@shartrading.com',
    'support_phone' => '+91 1234567890',
    'enable_registration' => '1',
    'enable_password_reset' => '1',
    'max_login_attempts' => '5',
    'session_timeout' => '120', // minutes
    'maintenance_mode' => '0',
    'maintenance_message' => 'The site is currently under maintenance. Please check back later.',
    'default_subscription_id' => '1',
    'enable_email_notifications' => '1',
    'stock_call_expiry_days' => '30',
    'pagination_limit' => '10',
    'currency_symbol' => '₹',
    'timezone' => 'Asia/Kolkata',
    'date_format' => 'Y-m-d',
    'time_format' => 'H:i:s',
];

// Create settings table if it doesn't exist
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS settings (
                    id INT(11) AUTO_INCREMENT PRIMARY KEY,
                    setting_key VARCHAR(100) NOT NULL UNIQUE,
                    setting_value TEXT NOT NULL,
                    setting_group VARCHAR(50) NOT NULL,
                    setting_description TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP
                )");
} catch(PDOException $e) {
    $error_message = "Error creating settings table: " . $e->getMessage();
}

// Define setting groups for default settings
$setting_groups = [
    'site_name' => 'general',
    'site_description' => 'general',
    'contact_email' => 'general',
    'support_phone' => 'general',
    'enable_registration' => 'security',
    'enable_password_reset' => 'security',
    'max_login_attempts' => 'security',
    'session_timeout' => 'security',
    'maintenance_mode' => 'maintenance',
    'maintenance_message' => 'maintenance',
    'default_subscription_id' => 'subscription',
    'enable_email_notifications' => 'notification',
    'stock_call_expiry_days' => 'trading',
    'pagination_limit' => 'display',
    'currency_symbol' => 'display',
    'timezone' => 'regional',
    'date_format' => 'regional',
    'time_format' => 'regional',
];

// Initialize settings with default values if they don't exist
foreach ($default_settings as $key => $value) {
    try {
        $group = isset($setting_groups[$key]) ? $setting_groups[$key] : 'general';
        $description = ucwords(str_replace('_', ' ', $key));
        
        $stmt = $conn->prepare("INSERT IGNORE INTO settings (setting_key, setting_value, setting_group, setting_description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$key, $value, $group, $description]);
    } catch(PDOException $e) {
        $error_message = "Error initializing settings: " . $e->getMessage();
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get all settings from the form
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $setting_key = substr($key, 8); // Remove 'setting_' prefix
            $setting_value = trim($value);
            
            try {
                // Get the current setting group and description
                $stmt = $conn->prepare("SELECT setting_group, setting_description FROM settings WHERE setting_key = ?");
                $stmt->execute([$setting_key]);
                $setting_data = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($setting_data) {
                    $setting_group = $setting_data['setting_group'];
                    $setting_description = $setting_data['setting_description'];
                    
                    // Update the setting
                    $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
                    $stmt->execute([$setting_value, $setting_key]);
                } else {
                    // If setting doesn't exist, insert it with default group
                    $group = isset($setting_groups[$setting_key]) ? $setting_groups[$setting_key] : 'general';
                    $description = ucwords(str_replace('_', ' ', $setting_key));
                    
                    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value, setting_group, setting_description) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$setting_key, $setting_value, $group, $description]);
                }
            } catch(PDOException $e) {
                $error_message = "Error updating settings: " . $e->getMessage();
                break;
            }
        }
    }
    
    if (empty($error_message)) {
        $success_message = "Settings updated successfully!";
    }
}

// Get all settings from database
try {
    $stmt = $conn->prepare("SELECT * FROM settings ORDER BY setting_key");
    $stmt->execute();
    $settings = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch(PDOException $e) {
    $error_message = "Error fetching settings: " . $e->getMessage();
    $settings = $default_settings;
}

// Group settings by category for better organization
$setting_groups = [
    'general' => [
        'title' => 'General Settings',
        'icon' => 'ri-settings-4-line',
        'settings' => ['site_name', 'site_description', 'contact_email', 'support_phone', 'timezone', 'date_format', 'time_format', 'currency_symbol']
    ],
    'security' => [
        'title' => 'Security Settings',
        'icon' => 'ri-shield-line',
        'settings' => ['enable_registration', 'enable_password_reset', 'max_login_attempts', 'session_timeout']
    ],
    'maintenance' => [
        'title' => 'Maintenance Settings',
        'icon' => 'ri-tools-line',
        'settings' => ['maintenance_mode', 'maintenance_message']
    ],
    'platform' => [
        'title' => 'Platform Settings',
        'icon' => 'ri-dashboard-line',
        'settings' => ['default_subscription_id', 'enable_email_notifications', 'stock_call_expiry_days', 'pagination_limit']
    ]
];

// Get all subscription plans for dropdown
try {
    $stmt = $conn->prepare("SELECT id, name FROM subscription_plans ORDER BY price");
    $stmt->execute();
    $subscription_plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $subscription_plans = [];
}

// Setting descriptions for tooltips
$setting_descriptions = [
    'site_name' => 'The name of your website that appears in the browser title and emails',
    'site_description' => 'A brief description of your website for SEO purposes',
    'contact_email' => 'The email address used for contact forms and system notifications',
    'support_phone' => 'Phone number for customer support',
    'enable_registration' => 'Allow new users to register on the platform',
    'enable_password_reset' => 'Allow users to reset their passwords via email',
    'max_login_attempts' => 'Maximum number of failed login attempts before account lockout',
    'session_timeout' => 'Number of minutes before an inactive session expires',
    'maintenance_mode' => 'Put the site in maintenance mode (only admins can access)',
    'maintenance_message' => 'Message displayed to users during maintenance mode',
    'default_subscription_id' => 'Default subscription plan for new users',
    'enable_email_notifications' => 'Send email notifications for important events',
    'stock_call_expiry_days' => 'Default number of days until a stock call expires',
    'pagination_limit' => 'Number of items to display per page in listings',
    'currency_symbol' => 'Symbol used for displaying prices',
    'timezone' => 'Default timezone for date and time display',
    'date_format' => 'Format for displaying dates (PHP date format)',
    'time_format' => 'Format for displaying times (PHP date format)',
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Admin Dashboard</title>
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
                    <h1 class="text-2xl font-bold">Platform Settings</h1>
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
                
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="p-6">
                        <form action="" method="POST">
                            <!-- Settings Tabs -->
                            <div class="mb-6 border-b border-gray-200">
                                <ul class="flex flex-wrap -mb-px text-sm font-medium text-center" id="settingsTabs" role="tablist">
                                    <?php $first = true; foreach ($setting_groups as $group_key => $group): ?>
                                        <li class="mr-2" role="presentation">
                                            <button type="button" class="inline-block p-4 border-b-2 rounded-t-lg <?php echo $first ? 'border-primary text-primary' : 'border-transparent hover:text-gray-600 hover:border-gray-300'; ?>" 
                                                    id="<?php echo $group_key; ?>-tab" 
                                                    data-tabs-target="#<?php echo $group_key; ?>" 
                                                    role="tab" 
                                                    aria-controls="<?php echo $group_key; ?>" 
                                                    aria-selected="<?php echo $first ? 'true' : 'false'; ?>">
                                                <i class="<?php echo $group['icon']; ?> mr-2"></i>
                                                <?php echo $group['title']; ?>
                                            </button>
                                        </li>
                                    <?php $first = false; endforeach; ?>
                                </ul>
                            </div>
                            
                            <!-- Settings Content -->
                            <div id="settingsTabContent">
                                <?php $first = true; foreach ($setting_groups as $group_key => $group): ?>
                                    <div class="<?php echo $first ? 'block' : 'hidden'; ?> space-y-6" id="<?php echo $group_key; ?>" role="tabpanel" aria-labelledby="<?php echo $group_key; ?>-tab">
                                        <h3 class="text-lg font-semibold text-gray-800"><?php echo $group['title']; ?></h3>
                                        
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <?php foreach ($group['settings'] as $setting_key): ?>
                                                <div class="space-y-2">
                                                    <div class="flex items-center">
                                                        <label for="setting_<?php echo $setting_key; ?>" class="block text-sm font-medium text-gray-700">
                                                            <?php echo ucwords(str_replace('_', ' ', $setting_key)); ?>
                                                        </label>
                                                        <?php if (isset($setting_descriptions[$setting_key])): ?>
                                                            <div class="group relative ml-2">
                                                                <i class="ri-question-line text-gray-400 hover:text-gray-600"></i>
                                                                <div class="absolute z-10 hidden group-hover:block bg-black text-white text-xs rounded py-1 px-2 right-0 bottom-full w-48">
                                                                    <?php echo $setting_descriptions[$setting_key]; ?>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <?php if ($setting_key == 'enable_registration' || $setting_key == 'enable_password_reset' || 
                                                              $setting_key == 'maintenance_mode' || $setting_key == 'enable_email_notifications'): ?>
                                                        <!-- Boolean settings (Yes/No) -->
                                                        <div class="flex items-center space-x-4">
                                                            <label class="inline-flex items-center">
                                                                <input type="radio" name="setting_<?php echo $setting_key; ?>" value="1" <?php echo ($settings[$setting_key] == '1') ? 'checked' : ''; ?> class="h-4 w-4 text-primary focus:ring-primary border-gray-300">
                                                                <span class="ml-2 text-sm text-gray-700">Yes</span>
                                                            </label>
                                                            <label class="inline-flex items-center">
                                                                <input type="radio" name="setting_<?php echo $setting_key; ?>" value="0" <?php echo ($settings[$setting_key] == '0') ? 'checked' : ''; ?> class="h-4 w-4 text-primary focus:ring-primary border-gray-300">
                                                                <span class="ml-2 text-sm text-gray-700">No</span>
                                                            </label>
                                                        </div>
                                                    <?php elseif ($setting_key == 'default_subscription_id'): ?>
                                                        <!-- Subscription plan dropdown -->
                                                        <select id="setting_<?php echo $setting_key; ?>" name="setting_<?php echo $setting_key; ?>" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-primary focus:border-primary rounded-md">
                                                            <?php foreach ($subscription_plans as $plan): ?>
                                                                <option value="<?php echo $plan['id']; ?>" <?php echo ($settings[$setting_key] == $plan['id']) ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars($plan['name']); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php elseif ($setting_key == 'timezone'): ?>
                                                        <!-- Timezone dropdown -->
                                                        <select id="setting_<?php echo $setting_key; ?>" name="setting_<?php echo $setting_key; ?>" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-primary focus:border-primary rounded-md">
                                                            <?php $timezones = DateTimeZone::listIdentifiers(); ?>
                                                            <?php foreach ($timezones as $tz): ?>
                                                                <option value="<?php echo $tz; ?>" <?php echo ($settings[$setting_key] == $tz) ? 'selected' : ''; ?>>
                                                                    <?php echo $tz; ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php elseif ($setting_key == 'maintenance_message'): ?>
                                                        <!-- Textarea for longer text -->
                                                        <textarea id="setting_<?php echo $setting_key; ?>" name="setting_<?php echo $setting_key; ?>" rows="3" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary focus:border-primary"><?php echo htmlspecialchars($settings[$setting_key]); ?></textarea>
                                                    <?php elseif ($setting_key == 'max_login_attempts' || $setting_key == 'session_timeout' || 
                                                                $setting_key == 'stock_call_expiry_days' || $setting_key == 'pagination_limit'): ?>
                                                        <!-- Number inputs -->
                                                        <input type="number" id="setting_<?php echo $setting_key; ?>" name="setting_<?php echo $setting_key; ?>" value="<?php echo htmlspecialchars($settings[$setting_key]); ?>" min="1" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary focus:border-primary">
                                                    <?php else: ?>
                                                        <!-- Default text input -->
                                                        <input type="text" id="setting_<?php echo $setting_key; ?>" name="setting_<?php echo $setting_key; ?>" value="<?php echo htmlspecialchars($settings[$setting_key]); ?>" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary focus:border-primary">
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php $first = false; endforeach; ?>
                            </div>
                            
                            <div class="mt-8 flex justify-end">
                                <button type="submit" class="bg-primary text-white px-4 py-2 rounded-md hover:bg-blue-600">
                                    <i class="ri-save-line mr-2"></i> Save Settings
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Simple tabs functionality
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = document.querySelectorAll('[data-tabs-target]');
            const tabContents = document.querySelectorAll('#settingsTabContent > div');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    const target = document.querySelector(tab.dataset.tabsTarget);
                    
                    tabContents.forEach(tabContent => {
                        tabContent.classList.add('hidden');
                    });
                    
                    tabs.forEach(t => {
                        t.classList.remove('border-primary', 'text-primary');
                        t.classList.add('border-transparent', 'hover:text-gray-600', 'hover:border-gray-300');
                        t.setAttribute('aria-selected', false);
                    });
                    
                    tab.classList.remove('border-transparent', 'hover:text-gray-600', 'hover:border-gray-300');
                    tab.classList.add('border-primary', 'text-primary');
                    tab.setAttribute('aria-selected', true);
                    
                    target.classList.remove('hidden');
                });
            });
        });
    </script>
</body>
</html>