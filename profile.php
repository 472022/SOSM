<?php
session_start();
require_once 'db_config.php';

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Fetch user data
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bindParam(1, $user_id, PDO::PARAM_INT);
$stmt->execute();
$user = $stmt->fetch();

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Update profile information
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        $bank_account = trim($_POST['bank_account']);
        $ifsc_code = trim($_POST['ifsc_code']);
        
        // Validate input
        if (empty($full_name) || empty($email) || empty($phone) || empty($address) || empty($bank_account) || empty($ifsc_code)) {
            $error_message = "Please fill all required fields";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address";
        } else {
            // Check if email already exists for another user
            $check_sql = "SELECT id FROM users WHERE email = ? AND id != ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bindParam(1, $email, PDO::PARAM_STR);
            $check_stmt->bindParam(2, $user_id, PDO::PARAM_INT);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() > 0) {
                $error_message = "This email is already registered to another account";
            } else {
                // Update user data with all fields from register.php
                $update_sql = "UPDATE users SET 
                    full_name = ?, 
                    email = ?, 
                    phone = ?, 
                    address = ?, 
                    bank_account = ?, 
                    ifsc_code = ? 
                    WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bindParam(1, $full_name, PDO::PARAM_STR);
                $update_stmt->bindParam(2, $email, PDO::PARAM_STR);
                $update_stmt->bindParam(3, $phone, PDO::PARAM_STR);
                $update_stmt->bindParam(4, $address, PDO::PARAM_STR);
                $update_stmt->bindParam(5, $bank_account, PDO::PARAM_STR);
                $update_stmt->bindParam(6, $ifsc_code, PDO::PARAM_STR);
                $update_stmt->bindParam(7, $user_id, PDO::PARAM_INT);
                
                if ($update_stmt->execute()) {
                    $success_message = "Profile updated successfully!";
                    // Update session data
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['email'] = $email;
                    
                    // Refresh user data
                    $stmt->execute();
                    $user = $stmt->fetch();
                } else {
                    $error_message = "Something went wrong. Please try again later.";
                }
                
                // No need to close statements with PDO
            }
            
            // No need to close statements with PDO
        }
    }
    
    // Change password
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate input
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_message = "Please fill all password fields";
        } elseif (strlen($new_password) < 6) {
            $error_message = "New password must have at least 6 characters";
        } elseif ($new_password != $confirm_password) {
            $error_message = "New passwords do not match";
        } else {
            // Verify current password
            if ($current_password == $user['password']) {
                // Update password without hashing
                $update_sql = "UPDATE users SET password = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bindParam(1, $new_password, PDO::PARAM_STR);
                $update_stmt->bindParam(2, $user_id, PDO::PARAM_INT);
                
                if ($update_stmt->execute()) {
                    $success_message = "Password changed successfully!";
                } else {
                    $error_message = "Something went wrong. Please try again later.";
                }
            } else {
                $error_message = "Current password is incorrect";
            }
        }
    }
}

// No need to close statements with PDO
// Don't close the connection here as it's needed later for subscription data
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - Stock Trading Platform</title>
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
</head>
<body class="bg-gray-50 font-sans">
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

    <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">
        <div class="md:grid md:grid-cols-3 md:gap-6">
            <div class="md:col-span-1">
                <div class="px-4 sm:px-0">
                    <h3 class="text-lg font-medium leading-6 text-gray-900">Profile</h3>
                    <p class="mt-1 text-sm text-gray-600">This information will be used for your demat account.</p>
                </div>
            </div>
            
            <div class="mt-5 md:mt-0 md:col-span-2">
                <?php if (!empty($success_message)): ?>
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                        <span class="block sm:inline"><?php echo $success_message; ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                        <span class="block sm:inline"><?php echo $error_message; ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="shadow sm:rounded-md sm:overflow-hidden">
                    <div class="px-4 py-5 bg-white space-y-6 sm:p-6">
                        <!-- Subscription Status -->
                        <?php if (!empty($user['subscription_id'])): ?>
                        <div class="bg-blue-50 border border-blue-200 rounded-md p-4 mb-6">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="ri-vip-crown-line text-blue-400 text-xl"></i>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">Active Subscription</h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <p>Your subscription is active until <?php echo date('F j, Y', strtotime($user['subscription_end_date'])); ?></p>
                                    </div>
                                    <div class="mt-4">
                                        <div class="-mx-2 -my-1.5 flex">
                                            <a href="plans.php" class="bg-blue-100 px-2 py-1.5 rounded-md text-sm font-medium text-blue-800 hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Upgrade Plan</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4 mb-6">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="ri-information-line text-yellow-400 text-xl"></i>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-yellow-800">No Active Subscription</h3>
                                    <div class="mt-2 text-sm text-yellow-700">
                                        <p>You don't have an active subscription. Subscribe to access premium features.</p>
                                    </div>
                                    <div class="mt-4">
                                        <div class="-mx-2 -my-1.5 flex">
                                            <a href="plans.php" class="bg-yellow-100 px-2 py-1.5 rounded-md text-sm font-medium text-yellow-800 hover:bg-yellow-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">View Plans</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="grid grid-cols-6 gap-6">
                            <div class="col-span-6 sm:col-span-3">
                                <div class="text-sm font-medium text-gray-500">Username</div>
                                <div class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($user['username']); ?></div>
                            </div>
                            
                            <div class="col-span-6 sm:col-span-3">
                                <div class="text-sm font-medium text-gray-500">Member Since</div>
                                <div class="mt-1 text-sm text-gray-900"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></div>
                            </div>
                        </div>
                        
                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                            <div class="grid grid-cols-6 gap-6">
                                <!-- Account Information -->
                                <div class="col-span-6">
                                    <h3 class="text-lg font-medium text-gray-900 border-b pb-2">Account Information</h3>
                                </div>
                                
                                <div class="col-span-6 sm:col-span-3">
                                    <div class="text-sm font-medium text-gray-500">Username</div>
                                    <div class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($user['username']); ?></div>
                                </div>
                                
                                <div class="col-span-6 sm:col-span-3">
                                    <label for="email" class="block text-sm font-medium text-gray-700">Email address</label>
                                    <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" class="mt-1 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md p-2 border">
                                </div>
                                
                                <!-- Personal Information -->
                                <div class="col-span-6 mt-4">
                                    <h3 class="text-lg font-medium text-gray-900 border-b pb-2">Personal Information</h3>
                                </div>
                                
                                <div class="col-span-6 sm:col-span-3">
                                    <label for="full_name" class="block text-sm font-medium text-gray-700">Full Name</label>
                                    <input type="text" name="full_name" id="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" class="mt-1 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md p-2 border">
                                </div>
                                
                                <div class="col-span-6 sm:col-span-3">
                                    <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
                                    <input type="text" name="phone" id="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" class="mt-1 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md p-2 border">
                                </div>
                                
                                <div class="col-span-6">
                                    <label for="address" class="block text-sm font-medium text-gray-700">Address</label>
                                    <textarea name="address" id="address" rows="3" class="mt-1 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md p-2 border"><?php echo htmlspecialchars($user['address']); ?></textarea>
                                </div>
                                
                                <!-- KYC Information -->
                                <div class="col-span-6 mt-4">
                                    <h3 class="text-lg font-medium text-gray-900 border-b pb-2">KYC Information</h3>
                                </div>
                                
                                <div class="col-span-6 sm:col-span-3">
                                    <div class="text-sm font-medium text-gray-500">PAN Number</div>
                                    <div class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($user['pan_number']); ?></div>
                                </div>
                                
                                <div class="col-span-6 sm:col-span-3">
                                    <div class="text-sm font-medium text-gray-500">Aadhar Number</div>
                                    <div class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($user['aadhar_number']); ?></div>
                                </div>
                                
                                <!-- Bank Information -->
                                <div class="col-span-6 mt-4">
                                    <h3 class="text-lg font-medium text-gray-900 border-b pb-2">Bank Information</h3>
                                </div>
                                
                                <div class="col-span-6 sm:col-span-3">
                                    <label for="bank_account" class="block text-sm font-medium text-gray-700">Bank Account Number</label>
                                    <input type="text" name="bank_account" id="bank_account" value="<?php echo htmlspecialchars($user['bank_account']); ?>" class="mt-1 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md p-2 border">
                                </div>
                                
                                <div class="col-span-6 sm:col-span-3">
                                    <label for="ifsc_code" class="block text-sm font-medium text-gray-700">IFSC Code</label>
                                    <input type="text" name="ifsc_code" id="ifsc_code" value="<?php echo htmlspecialchars($user['ifsc_code']); ?>" class="mt-1 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md p-2 border">
                                </div>
                            </div>
                            
                            <div class="mt-6">
                                <button type="submit" name="update_profile" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-primary hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Subscription History Section -->
                <div class="shadow sm:rounded-md sm:overflow-hidden mt-6">
                    <div class="px-4 py-5 bg-white space-y-6 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900">Subscription History</h3>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plan</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Start Date</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">End Date</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php
                                    // In a real implementation, you would fetch subscription history from the database
                                    // For now, we'll just show the current subscription if it exists
                                    if (!empty($user['subscription_id'])) {
                                        // Get subscription plan name
                                        $plan_query = "SELECT name FROM subscription_plans WHERE id = ?";
                                        $plan_stmt = $conn->prepare($plan_query);
                                        $plan_stmt->bindParam(1, $user['subscription_id'], PDO::PARAM_INT);
                                        $plan_stmt->execute();
                                        $plan = $plan_stmt->fetch();
                                        $plan_name = $plan ? $plan['name'] : 'Unknown Plan';
                                        
                                        // Determine status
                                        $now = new DateTime();
                                        $end_date = new DateTime($user['subscription_end_date']);
                                        $status = ($now < $end_date) ? 'Active' : 'Expired';
                                        $status_class = ($status == 'Active') ? 'text-green-800 bg-green-100' : 'text-red-800 bg-red-100';
                                    ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($plan_name); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('M d, Y', strtotime($user['subscription_start_date'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo date('M d, Y', strtotime($user['subscription_end_date'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_class; ?>">
                                                <?php echo $status; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php
                                        // No need to close statements with PDO
                                    } else {
                                    ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">No subscription history found</td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="shadow sm:rounded-md sm:overflow-hidden mt-6">
                    <div class="px-4 py-5 bg-white space-y-6 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900">Change Password</h3>
                        
                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                            <div class="grid grid-cols-6 gap-6">
                                <div class="col-span-6 sm:col-span-4">
                                    <label for="current_password" class="block text-sm font-medium text-gray-700">Current Password</label>
                                    <input type="password" name="current_password" id="current_password" class="mt-1 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md p-2 border">
                                </div>
                                
                                <div class="col-span-6 sm:col-span-4">
                                    <label for="new_password" class="block text-sm font-medium text-gray-700">New Password</label>
                                    <input type="password" name="new_password" id="new_password" class="mt-1 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md p-2 border">
                                </div>
                                
                                <div class="col-span-6 sm:col-span-4">
                                    <label for="confirm_password" class="block text-sm font-medium text-gray-700">Confirm New Password</label>
                                    <input type="password" name="confirm_password" id="confirm_password" class="mt-1 focus:ring-primary focus:border-primary block w-full shadow-sm sm:text-sm border-gray-300 rounded-md p-2 border">
                                </div>
                            </div>
                            
                            <div class="mt-6">
                                <button type="submit" name="change_password" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-primary hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
                                    Change Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    // No need to close the connection with PDO
    ?>
</body>
</html>