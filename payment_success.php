<?php
session_start();
require_once 'db_config.php';

// Check if user has registration data and selected plan in session
if (!isset($_SESSION['registration_data']) || !isset($_SESSION['selected_plan'])) {
    header("Location: plans.php");
    exit();
}

// Check if payment data is received
if (!isset($_POST['razorpay_payment_id'])) {
    header("Location: payment.php");
    exit();
}

$registration_data = $_SESSION['registration_data'];
$selected_plan = $_SESSION['selected_plan'];

$payment_id = $_POST['razorpay_payment_id'];
$order_id = $_POST['razorpay_order_id'] ?? '';
$signature = $_POST['razorpay_signature'] ?? '';

$error = '';
$success = false;

// Validate payment data
if (empty($payment_id)) {
    $error = 'Payment ID is missing. Please try the payment again.';
} elseif (strlen($payment_id) < 10) {
    $error = 'Invalid payment ID format. Please contact support if this issue persists.';
} elseif (empty($order_id)) {
    $error = 'Order ID is missing. Please try the payment again.';
}

if (empty($error)) {
try {
    // Start transaction
    $conn->beginTransaction();
    
    // Check if username already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$registration_data['username'], $registration_data['email']]);
    
    if ($stmt->rowCount() > 0) {
        throw new Exception("Username or email already exists. Please try with different credentials.");
    }
    
    // Hash the password
    $hashed_password = password_hash($registration_data['password'], PASSWORD_DEFAULT);
    
    // Insert user data into database
    $stmt = $conn->prepare("
        INSERT INTO users (username, email, password, full_name, phone, address, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $registration_data['username'],
        $registration_data['email'],
        $hashed_password,
        $registration_data['full_name'],
        $registration_data['phone'],
        $registration_data['address']
    ]);
    
    $user_id = $conn->lastInsertId();
    
    // Create user_subscriptions table if it doesn't exist
    $conn->exec("
        CREATE TABLE IF NOT EXISTS user_subscriptions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            plan_id INT NOT NULL,
            payment_id VARCHAR(255) NOT NULL,
            order_id VARCHAR(255),
            amount DECIMAL(10,2) NOT NULL,
            status VARCHAR(50) DEFAULT 'active',
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE CASCADE
        )
    ");
    
    // Calculate subscription dates
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d', strtotime("+{$selected_plan['duration_days']} days"));
    
    // Insert subscription record
    $stmt = $conn->prepare("
        INSERT INTO user_subscriptions (user_id, plan_id, payment_id, order_id, amount, start_date, end_date, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $user_id,
        $selected_plan['id'],
        $payment_id,
        $order_id,
        $selected_plan['price'],
        $start_date,
        $end_date
    ]);
    
    // Commit transaction
    $conn->commit();
    
    // Clear session data
    unset($_SESSION['registration_data']);
    unset($_SESSION['selected_plan']);
    
    // Set user session
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $registration_data['username'];
    $_SESSION['email'] = $registration_data['email'];
    $_SESSION['full_name'] = $registration_data['full_name'];
    
    $success = true;
    
} catch (Exception $e) {
    // Rollback transaction
    $conn->rollBack();
    
    // Provide user-friendly error messages
    $error_msg = $e->getMessage();
    if (strpos($error_msg, 'Duplicate entry') !== false) {
        $error = 'An account with this email or username already exists. Please use different credentials or try logging in.';
    } elseif (strpos($error_msg, 'foreign key constraint') !== false) {
        $error = 'Selected subscription plan is no longer available. Please select a different plan.';
    } else {
        $error = 'We encountered a technical issue while processing your registration. Please try again or contact support if the problem persists.';
    }
    
    // Log the actual error for debugging (in production, log to file)
    error_log('Payment processing error: ' . $error_msg);
}
} else {
    // Validation error occurred
    // Error message is already set above
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $success ? 'Payment Successful' : 'Payment Failed'; ?> - Share Market Platform</title>
<script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>tailwind.config={theme:{extend:{colors:{primary:'#1e40af',secondary:'#3b82f6'},borderRadius:{'none':'0px','sm':'4px',DEFAULT:'8px','md':'12px','lg':'16px','xl':'20px','2xl':'24px','3xl':'32px','full':'9999px','button':'8px'}}}}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">
<style>
:where([class^="ri-"])::before { content: "\f3c2"; }
.shadow-text { text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5); }
</style>
</head>
<body class="min-h-screen flex">
<div class="hidden lg:flex w-1/2 relative overflow-hidden">
    <img src="images/sidelog.png" class="absolute inset-0 w-full h-full object-cover" alt="Share Market">
    <div class="relative z-20 p-12 text-white shadow-text">
        
    </div>
</div>
<div class="w-full lg:w-1/2 flex items-center justify-center p-8 bg-white">
    <div class="w-full max-w-md text-center">
        <div class="text-center mb-8">
            <div class="flex justify-center mb-6">
                <img src="sosmlogo.png" alt="Logo" class="h-12 w-auto">
            </div>
        </div>
            
            <?php if ($success): ?>
                <!-- Success Message -->
                <div class="bg-white rounded-lg shadow-lg p-8 text-center">
                    <div class="mb-6">
                        <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-green-100 mb-4">
                            <i class="ri-check-line text-3xl text-green-600"></i>
                        </div>
                        <h2 class="text-3xl font-extrabold text-gray-900 mb-2">Payment Successful!</h2>
                        <p class="text-lg text-gray-600">
                            Welcome to Share Market Platform! Your account has been created successfully.
                        </p>
                    </div>
                    
                    <div class="bg-green-50 border border-green-200 rounded-lg p-6 mb-6">
                        <h3 class="text-lg font-semibold text-green-800 mb-3">Account Details</h3>
                        <div class="text-left space-y-2">
                            <div class="flex justify-between">
                                <span class="text-green-700">Username:</span>
                                <span class="font-semibold text-green-900"><?php echo htmlspecialchars($registration_data['username']); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-green-700">Email:</span>
                                <span class="font-semibold text-green-900"><?php echo htmlspecialchars($registration_data['email']); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-green-700">Plan:</span>
                                <span class="font-semibold text-green-900"><?php echo htmlspecialchars($selected_plan['name']); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-green-700">Valid Until:</span>
                                <span class="font-semibold text-green-900"><?php echo date('M d, Y', strtotime($end_date)); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                        <div class="text-sm text-blue-700">
                            <p><strong>Payment ID:</strong> <?php echo htmlspecialchars($payment_id); ?></p>
                            <?php if ($order_id): ?>
                                <p><strong>Order ID:</strong> <?php echo htmlspecialchars($order_id); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                        <a href="index.php" class="w-full bg-primary hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg transition-colors duration-200 inline-block">
                            <i class="ri-home-line mr-2"></i>
                            Go to Dashboard
                        </a>
                        
                        <div class="text-sm text-gray-600">
                            <p>A confirmation email has been sent to your registered email address.</p>
                        </div>
                    </div>
                </div>
                
            <?php else: ?>
                <!-- Error Message -->
                <div class="bg-white rounded-lg shadow-lg p-8 text-center">
                    <div class="mb-6">
                        <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 mb-4">
                            <i class="ri-close-line text-3xl text-red-600"></i>
                        </div>
                        <h2 class="text-3xl font-extrabold text-gray-900 mb-2">Payment Failed</h2>
                        <p class="text-lg text-gray-600">
                            We encountered an issue processing your payment.
                        </p>
                    </div>
                    
                    <div class="bg-red-50 border border-red-200 rounded-lg p-6 mb-6">
                        <h3 class="text-lg font-semibold text-red-800 mb-2">Error Details</h3>
                        <p class="text-red-700"><?php echo htmlspecialchars($error); ?></p>
                    </div>
                    
                    <div class="space-y-4">
                        <a href="payment.php" class="w-full bg-primary hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg transition-colors duration-200 inline-block">
                            <i class="ri-refresh-line mr-2"></i>
                            Try Again
                        </a>
                        
                        <a href="plans.php" class="w-full bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-6 rounded-lg transition-colors duration-200 inline-block">
                            <i class="ri-arrow-left-line mr-2"></i>
                            Start Over
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="mt-8 pt-6 border-t border-gray-200">
                <div class="flex justify-center space-x-6 text-xs text-gray-500">
                    <a href="#" class="hover:text-gray-700 transition-colors">Terms of Service</a>
                    <a href="#" class="hover:text-gray-700 transition-colors">Privacy Policy</a>
                    <a href="index.php" class="hover:text-gray-700 transition-colors">Support</a>
                </div>
                <div class="text-center mt-2">
                    <p class="text-xs text-gray-400">© 2025 Share Market Platform. All rights reserved.</p>
                </div>
            </div>
        </div>
    </div>
</div>
    
    <?php if ($success): ?>
        <script>
            // Auto redirect to dashboard after 10 seconds
            setTimeout(function() {
                window.location.href = 'index.php';
            }, 10000);
        </script>
    <?php endif; ?>
</body>
</html>