<?php
session_start();
require_once 'db_config.php';

// Check if user has registration data and selected plan in session
if (!isset($_SESSION['registration_data']) || !isset($_SESSION['selected_plan'])) {
    header("Location: register.php");
    exit();
}

$registration_data = $_SESSION['registration_data'];
$selected_plan = $_SESSION['selected_plan'];

// Razorpay test credentials
$razorpay_key_id = 'rzp_test_RGdIG9mSd3Kvgm'; // Test key
$razorpay_key_secret = '8LD1C45PpPqR3B1t1pBCzVRJ'; // Test secret

$error = '';
$success = '';
$order_id = '';

// Calculate amount in paise (Razorpay uses paise)
$amount_in_paise = $selected_plan['price'] * 100;

// Create Razorpay order via API
try {
    $order_data = [
        'receipt' => 'rcpt_' . time() . '_' . rand(1000, 9999),
        'amount' => $amount_in_paise,
        'currency' => 'INR',
        'notes' => [
            'plan_name' => $selected_plan['name'],
            'customer_email' => $registration_data['email']
        ]
    ];
    
    // Create order using Razorpay API
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($order_data));
    curl_setopt($ch, CURLOPT_USERPWD, $razorpay_key_id . ':' . $razorpay_key_secret);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code === 200) {
        $order_response = json_decode($response, true);
        $order_id = $order_response['id'];
    } else {
        // Fallback to local order ID for test mode
        $order_id = 'order_' . time() . '_' . rand(100000, 999999);
        error_log('Razorpay order creation failed: ' . $response);
    }
    
} catch (Exception $e) {
    $error = 'Unable to create payment order. Please try again.';
    $order_id = 'order_' . time() . '_' . rand(100000, 999999);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payment - Share Market Platform</title>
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
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body class="min-h-screen flex">
<div class="hidden lg:flex w-1/2 relative overflow-hidden">
    <img src="images/sidelog.png" class="absolute inset-0 w-full h-full object-cover" alt="Share Market">
    <div class="relative z-20 p-12 text-white shadow-text">
        
    </div>
</div>
<div class="w-full lg:w-1/2 flex items-center justify-center p-8 bg-white">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <div class="mb-4"><img src="images/sosmlogo.png" alt="SOSM Logo" class="h-16 mx-auto"></div>
            <h1 class="text-2xl font-bold text-gray-900 mb-2">Complete Payment</h1>
            <p class="text-gray-600 text-sm">Secure payment powered by Razorpay</p>
        </div>
            
            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                    <span class="block sm:inline"><?php echo $error; ?></span>
                </div>
            <?php endif; ?>
            
        <div class="bg-gray-50 border border-gray-200 rounded-lg p-6 mb-8">
            <div class="flex items-center mb-4">
                <div class="w-10 h-10 bg-primary/10 rounded-full flex items-center justify-center mr-3">
                    <i class="ri-vip-crown-line text-primary text-lg"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($selected_plan['name']); ?></h3>
                    <p class="text-sm text-gray-600"><?php echo $selected_plan['duration_days']; ?> days</p>
                </div>
            </div>
            <div class="border-t border-gray-200 pt-4">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm text-gray-600">Plan Price:</span>
                    <span class="text-2xl font-bold text-primary">₹<?php echo number_format($selected_plan['price'], 2); ?></span>
                </div>
                <p class="text-sm text-gray-600 leading-relaxed"><?php echo htmlspecialchars($selected_plan['description']); ?></p>
            </div>
        </div>
            
        <div class="space-y-4">
            <button id="pay-button" class="!rounded-button whitespace-nowrap w-full bg-primary text-white py-3 px-4 rounded-lg hover:bg-primary/90 transition-colors font-medium text-sm flex items-center justify-center">
                <i class="ri-secure-payment-line mr-2"></i>
                Pay ₹<?php echo number_format($selected_plan['price'], 2); ?> Securely
            </button>
            <div class="flex items-center justify-center space-x-4 text-xs text-gray-500">
                <div class="flex items-center">
                    <i class="ri-shield-check-line mr-1"></i>
                    <span>Secure</span>
                </div>
                <div class="flex items-center">
                    <i class="ri-lock-line mr-1"></i>
                    <span>Encrypted</span>
                </div>
                <div class="flex items-center">
                    <i class="ri-bank-card-line mr-1"></i>
                    <span>All Cards</span>
                </div>
            </div>
        </div>
        
        <div class="mt-8 text-center">
            <a href="register.php" class="text-primary hover:text-primary/80 transition-colors font-medium text-sm">
                <i class="ri-arrow-left-line mr-1"></i>Back to Registration
            </a>
        </div>
        <div class="mt-8 pt-6 border-t border-gray-200">
            <div class="flex justify-center space-x-6 text-xs text-gray-500">
                <a href="#" class="hover:text-gray-700 transition-colors">Terms of Service</a>
                <a href="#" class="hover:text-gray-700 transition-colors">Privacy Policy</a>
                <a href="index.php" class="hover:text-gray-700 transition-colors">Back to Home</a>
            </div>
            <div class="text-center mt-2">
                <p class="text-xs text-gray-400">© 2025 Share Market Platform. All rights reserved.</p>
            </div>
        </div>
    </div>
</div>
    
    <script>
        document.getElementById('pay-button').onclick = function(e) {
            e.preventDefault();
            
            // Check if order ID exists
            var orderId = "<?php echo $order_id; ?>";
            if (!orderId) {
                alert('Payment order could not be created. Please refresh the page and try again.');
                return;
            }
            
            // Disable button to prevent multiple clicks
            var button = document.getElementById('pay-button');
            button.disabled = true;
            button.innerHTML = '<i class="ri-loader-4-line animate-spin mr-2"></i>Processing...';
            
            var options = {
                "key": "<?php echo $razorpay_key_id; ?>",
                "amount": "<?php echo $amount_in_paise; ?>",
                "currency": "INR",
                "name": "Share Market Platform",
                "description": "<?php echo htmlspecialchars($selected_plan['name']); ?> Subscription",
                "order_id": orderId,
                "handler": function (response) {
                    // Payment successful
                    console.log('Payment successful:', response);
                    
                    // Validate response
                    if (!response.razorpay_payment_id) {
                        alert('Payment response is invalid. Please contact support.');
                        resetButton();
                        return;
                    }
                    
                    var form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'payment_success.php';
                    
                    var fields = {
                        'razorpay_payment_id': response.razorpay_payment_id,
                        'razorpay_order_id': response.razorpay_order_id || orderId,
                        'razorpay_signature': response.razorpay_signature || 'test_signature'
                    };
                    
                    for (var key in fields) {
                        var input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = key;
                        input.value = fields[key];
                        form.appendChild(input);
                    }
                    
                    document.body.appendChild(form);
                    form.submit();
                },
                "prefill": {
                    "name": "<?php echo htmlspecialchars($registration_data['full_name']); ?>",
                    "email": "<?php echo htmlspecialchars($registration_data['email']); ?>",
                    "contact": "<?php echo htmlspecialchars($registration_data['phone']); ?>"
                },
                "notes": {
                    "address": "<?php echo htmlspecialchars($registration_data['address']); ?>"
                },
                "theme": {
                    "color": "#3B82F6"
                },
                "modal": {
                    "ondismiss": function() {
                        console.log('Payment modal closed by user');
                        resetButton();
                    }
                }
            };
            
            function resetButton() {
                button.disabled = false;
                button.innerHTML = '<i class="ri-secure-payment-line mr-2"></i>Pay ₹<?php echo number_format($selected_plan['price'], 2); ?> Securely';
            }
            
            try {
                var rzp1 = new Razorpay(options);
                
                rzp1.on('payment.failed', function (response) {
                    console.error('Payment failed:', response.error);
                    var errorMsg = 'Payment failed';
                    if (response.error && response.error.description) {
                        errorMsg += ': ' + response.error.description;
                    }
                    alert(errorMsg + '. Please try again or contact support if the issue persists.');
                    resetButton();
                });
                
                rzp1.open();
            } catch (error) {
                console.error('Razorpay initialization error:', error);
                alert('Payment system could not be initialized. Please refresh the page and try again.');
                resetButton();
            }
        }
    </script>
</body>
</html>