<?php
session_start();
require_once 'db_config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) && !isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit();
}

// 5nance API Configuration
define('PARTNER_ID', '24A41F39');
define('PARTNER_SECRET', '284723643BE84F96BC83');
define('API_BASE_URL', 'https://uat.5nance.in/partner/');

$error = '';
$success = '';
$api_data = null;
$access_token = '';
$registration_id = '';

// Function to generate access token
function generateAccessToken() {
    $url = API_BASE_URL . 'Generateconsent?PartnerID=' . PARTNER_ID . '&PartnerSecret=' . PARTNER_SECRET;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    // Debug information
    error_log("Token Generation - URL: $url");
    error_log("Token Generation - HTTP Code: $http_code");
    error_log("Token Generation - Response: $response");
    if ($curl_error) {
        error_log("Token Generation - cURL Error: $curl_error");
    }
    
    if ($http_code == 200 && $response) {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            // Check if response has the expected structure
            if (isset($data['ErrorState']) && $data['ErrorState'] === false && isset($data['Data'][0]['AccessToken'])) {
                return $data['Data'][0]['AccessToken'];
            }
            // Fallback to other possible token field names
            return $data['AccessToken'] ?? $data['accessToken'] ?? $data['access_token'] ?? null;
        }
    }
    
    return null;
}

// Function to register user with 5nance
function registerUser($username, $mobile, $firstName, $middleName, $lastName, $password, $accessToken) {
    $url = API_BASE_URL . 'ClientDetails?PartnerID=' . PARTNER_ID . '&AccessToken=' . $accessToken;
    
    $postData = [
        'UserName' => $username,
        'MobileNumber' => $mobile,
        'FirstName' => $firstName,
        'Middle Name' => $middleName,
        'LastName' => $lastName,
        'Password' => $password
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/x-www-form-urlencoded'
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    // Debug information
    error_log("User Registration - URL: $url");
    error_log("User Registration - HTTP Code: $http_code");
    error_log("User Registration - Response: $response");
    if ($curl_error) {
        error_log("User Registration - cURL Error: $curl_error");
    }
    
    if ($http_code == 200 && $response) {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            // Check if response has the expected structure
            if (isset($data['ErrorState']) && $data['ErrorState'] === false && isset($data['Data'][0]['RegistrationID'])) {
                return $data['Data'][0]['RegistrationID'];
            }
            // Fallback to other possible registration ID field names
            return $data['RegistrationID'] ?? $data['registrationId'] ?? $data['registration_id'] ?? null;
        }
    }
    
    return null;
}

// Function to perform SSO login
function ssoLogin($accessToken, $registrationId) {
    $url = API_BASE_URL . 'SSOLogin?APPKey=' . PARTNER_ID . '&AccessToken=' . urlencode($accessToken) . '&RegistrationID=' . urlencode($registrationId) . '&product=allrounder';
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    // Debug information
    error_log("SSO Login - URL: $url");
    error_log("SSO Login - HTTP Code: $http_code");
    error_log("SSO Login - Response: $response");
    if ($curl_error) {
        error_log("SSO Login - cURL Error: $curl_error");
    }
    
    if ($http_code == 200 && $response) {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $data;
        }
    }
    
    return null;
}

// Function to get All Rounder data
function getAllRounderData($access_token) {
    $url = API_BASE_URL . 'GetAllRounderSummary?PartnerID=' . PARTNER_ID . '&AccessToken=' . urlencode($access_token);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    // Debug information
    error_log("Get All Rounder Data - URL: $url");
    error_log("Get All Rounder Data - HTTP Code: $http_code");
    error_log("Get All Rounder Data - Response: $response");
    if ($curl_error) {
        error_log("Get All Rounder Data - cURL Error: $curl_error");
    }
    
    if ($http_code == 200 && $response) {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            // Check if response has the expected structure
            if (isset($data['ErrorState']) && $data['ErrorState'] === false && isset($data['Data'])) {
                return $data['Data'];
            }
            // Return the full response if structure is different
            return $data;
        }
    }
    
    return null;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $password = $_POST['api_password'] ?? '';
    
    // Validation
    if (empty($username) || empty($mobile) || empty($firstName) || empty($lastName) || empty($password)) {
        $error = "All required fields must be filled.";
    } elseif (!filter_var($username, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address for username.";
    } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
        $error = "Please enter a valid 10-digit mobile number.";
    } else {
        try {
            // Step 1: Generate access token
            $access_token = generateAccessToken();
            
            if (!$access_token) {
                $error = "Failed to generate access token. Please check the error logs for details. Ensure the Partner ID and Secret are correct.";
            } else {
                // Step 2: Register user
                $registration_id = registerUser($username, $mobile, $firstName, $middleName, $lastName, $password, $access_token);
                
                if (!$registration_id) {
                    $error = "Failed to register user with 5nance. Please check your details.";
                } else {
                    // Step 3: Perform SSO login
                    $sso_result = ssoLogin($access_token, $registration_id);
                    
                    if ($sso_result) {
                        // Step 4: Get portfolio data
                        $api_data = getAllRounderData($access_token);
                        
                        if ($api_data) {
                            $success = "Successfully connected to 5nance and retrieved portfolio data!";
                        } else {
                            $error = "Connected to 5nance but failed to retrieve portfolio data.";
                        }
                    } else {
                        $error = "Failed to perform SSO login. Please try again.";
                    }
                }
            }
        } catch (Exception $e) {
            $error = "An error occurred: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio - Share Market Platform</title>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>tailwind.config={theme:{extend:{colors:{primary:'#1e40af',secondary:'#3b82f6'}}}}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <img src="images/sosmlogo.png" alt="SOSM Logo" class="h-8 w-auto">
                    <span class="ml-2 text-xl font-bold text-gray-900">Portfolio</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-gray-600 hover:text-gray-900">Dashboard</a>
                    <a href="profile.php" class="text-gray-600 hover:text-gray-900">Profile</a>
                    <a href="logout.php" class="text-gray-600 hover:text-gray-900">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
            <h1 class="text-3xl font-bold text-gray-900 mb-8">5nance Portfolio Integration</h1>
            
            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                    <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
                    <span class="block sm:inline"><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <!-- Debug Information -->
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                <h3 class="text-lg font-medium text-yellow-800 mb-2">Debug Information</h3>
                <div class="text-sm text-yellow-700">
                    <p><strong>Partner ID:</strong> <?php echo PARTNER_ID; ?></p>
                    <p><strong>Partner Secret:</strong> <?php echo substr(PARTNER_SECRET, 0, 8) . '...'; ?></p>
                    <p><strong>API Base URL:</strong> <?php echo API_BASE_URL; ?></p>
                    <p><strong>Token Generation URL:</strong> <?php echo API_BASE_URL . 'Generateconsent?PartnerID=' . PARTNER_ID . '&PartnerSecret=' . PARTNER_SECRET; ?></p>
                </div>
            </div>

            <!-- API Integration Form -->
            <div class="bg-white shadow rounded-lg p-6 mb-8">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Connect to 5nance</h2>
                <p class="text-gray-600 mb-6">Enter your details to connect with 5nance and retrieve your portfolio data.</p>
                
                <form method="POST" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Username (Email) *</label>
                            <input type="email" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Enter your email" required>
                        </div>
                        
                        <div>
                            <label for="mobile" class="block text-sm font-medium text-gray-700 mb-2">Mobile Number *</label>
                            <input type="tel" id="mobile" name="mobile" value="<?php echo isset($_POST['mobile']) ? htmlspecialchars($_POST['mobile']) : ''; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="10-digit mobile number" required>
                        </div>
                        
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                            <input type="text" id="first_name" name="first_name" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Enter first name" required>
                        </div>
                        
                        <div>
                            <label for="middle_name" class="block text-sm font-medium text-gray-700 mb-2">Middle Name</label>
                            <input type="text" id="middle_name" name="middle_name" value="<?php echo isset($_POST['middle_name']) ? htmlspecialchars($_POST['middle_name']) : ''; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Enter middle name (optional)">
                        </div>
                        
                        <div>
                            <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Enter last name" required>
                        </div>
                        
                        <div>
                            <label for="api_password" class="block text-sm font-medium text-gray-700 mb-2">5nance Password *</label>
                            <input type="password" id="api_password" name="api_password" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Enter 5nance password" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="w-full md:w-auto bg-primary text-white py-2 px-6 rounded-md hover:bg-primary/90 transition-colors font-medium">
                        <i class="ri-refresh-line mr-2"></i>Connect & Retrieve Data
                    </button>
                </form>
            </div>

            <!-- Portfolio Data Display -->
            <?php if ($api_data): ?>
            <div class="bg-white shadow rounded-lg p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Portfolio Data from 5nance</h2>
                
                <div class="overflow-x-auto">
                    <pre class="bg-gray-100 p-4 rounded-md text-sm overflow-auto max-h-96"><?php echo json_encode($api_data, JSON_PRETTY_PRINT); ?></pre>
                </div>
                
                <!-- You can customize this section to display specific data fields -->
                <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <h3 class="text-lg font-medium text-blue-900">Total Portfolio Value</h3>
                        <p class="text-2xl font-bold text-blue-600">
                            <?php echo isset($api_data['TotalValue']) ? '₹' . number_format($api_data['TotalValue'], 2) : 'N/A'; ?>
                        </p>
                    </div>
                    
                    <div class="bg-green-50 p-4 rounded-lg">
                        <h3 class="text-lg font-medium text-green-900">Total Profit/Loss</h3>
                        <p class="text-2xl font-bold text-green-600">
                            <?php echo isset($api_data['PnL']) ? '₹' . number_format($api_data['PnL'], 2) : 'N/A'; ?>
                        </p>
                    </div>
                    
                    <div class="bg-purple-50 p-4 rounded-lg">
                        <h3 class="text-lg font-medium text-purple-900">Holdings Count</h3>
                        <p class="text-2xl font-bold text-purple-600">
                            <?php echo isset($api_data['Holdings']) ? count($api_data['Holdings']) : 'N/A'; ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const mobileInput = document.getElementById('mobile');
            
            mobileInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
            });
            
            form.addEventListener('submit', function(e) {
                const mobile = mobileInput.value;
                if (mobile.length !== 10) {
                    e.preventDefault();
                    alert('Please enter a valid 10-digit mobile number.');
                    mobileInput.focus();
                }
            });
        });
    </script>
</body>
</html>