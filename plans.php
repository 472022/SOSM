<?php
session_start();
require_once 'db_config.php';

$error = '';
$success = '';

// Fetch subscription plans from database
try {
    $sql = "SELECT * FROM subscription_plans ORDER BY price ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $plans = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error fetching plans: " . $e->getMessage();
    $plans = [];
}

// Process plan selection
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['selected_plan'])) {
    $selected_plan_id = (int)$_POST['selected_plan'];
    
    // Validate selected plan
    $plan_found = false;
    foreach ($plans as $plan) {
        if ($plan['id'] == $selected_plan_id) {
            $_SESSION['selected_plan'] = $plan;
            $plan_found = true;
            break;
        }
    }
    
    if ($plan_found) {
        // Redirect to registration page
        header("Location: register.php");
        exit();
    } else {
        $error = "Invalid plan selected";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Choose Your Plan - Share Market Platform</title>
<script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>tailwind.config={theme:{extend:{colors:{primary:'#1e40af',secondary:'#3b82f6'},borderRadius:{'none':'0px','sm':'4px',DEFAULT:'8px','md':'12px','lg':'16px','xl':'20px','2xl':'24px','3xl':'32px','full':'9999px','button':'8px'}}}}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">
<style>
:where([class^="ri-"])::before { content: "\f3c2"; }
.plan-card:hover { transform: translateY(-2px); }
.shadow-text { text-shadow: 0 2px 4px rgba(0, 0, 0, 0.5); }
.hero-gradient { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); }
</style>
</head>
<body class="min-h-screen bg-gray-50">
<!-- Hero Section -->
<div class="hero-gradient text-white py-16">
    <div class="max-w-6xl mx-auto px-4 text-center">
        <div class="mb-6">
            <img src="images/sosmlogo.png" alt="SOSM Logo" class="h-20 mx-auto mb-4">
        </div>
        <h1 class="text-4xl md:text-6xl font-bold mb-6 shadow-text">Welcome to Share Market Platform</h1>
        <p class="text-xl md:text-2xl mb-8 shadow-text">Choose the perfect plan to start your investment journey</p>
        <div class="flex justify-center space-x-8 text-sm">
            <div class="flex items-center">
                <i class="ri-check-line text-green-300 mr-2"></i>
                <span>Real-time Market Data</span>
            </div>
            <div class="flex items-center">
                <i class="ri-check-line text-green-300 mr-2"></i>
                <span>Expert Analysis</span>
            </div>
            <div class="flex items-center">
                <i class="ri-check-line text-green-300 mr-2"></i>
                <span>Portfolio Management</span>
            </div>
        </div>
    </div>
</div>

<!-- Plans Section -->
<div class="max-w-6xl mx-auto px-4 py-16">
    <div class="text-center mb-12">
        <h2 class="text-3xl font-bold text-gray-900 mb-4">Choose Your Subscription Plan</h2>
        <p class="text-gray-600 text-lg">Select the plan that best fits your investment needs</p>
    </div>
        
    <?php if (!empty($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6 max-w-2xl mx-auto" role="alert">
            <span class="block sm:inline"><?php echo $error; ?></span>
        </div>
    <?php endif; ?>
    
    <?php if (empty($plans)): ?>
        <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded relative mb-6 max-w-2xl mx-auto" role="alert">
            <span class="block sm:inline">No subscription plans available at the moment.</span>
        </div>
    <?php else: ?>
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-12">
                <?php foreach ($plans as $index => $plan): ?>
                    <div class="plan-card bg-white border-2 border-gray-200 rounded-xl p-8 text-center cursor-pointer transition-all duration-300 hover:border-primary hover:shadow-xl" onclick="selectPlan(<?php echo $plan['id']; ?>)">
                        <div class="mb-6">
                            <div class="w-16 h-16 bg-primary/10 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="ri-vip-crown-line text-primary text-2xl"></i>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($plan['name']); ?></h3>
                            <div class="text-4xl font-bold text-primary mb-2">₹<?php echo number_format($plan['price'], 0); ?></div>
                            <div class="text-gray-600 mb-6">for <?php echo $plan['duration_days']; ?> days</div>
                        </div>
                        <div class="text-gray-600 leading-relaxed mb-8"><?php echo htmlspecialchars($plan['description']); ?></div>
                        <div class="flex items-center justify-center">
                            <div class="w-6 h-6 border-2 border-gray-300 rounded-full flex items-center justify-center plan-radio" id="radio_<?php echo $plan['id']; ?>">
                                <div class="w-4 h-4 bg-primary rounded-full hidden selected-dot"></div>
                            </div>
                            <span class="ml-3 text-gray-600">Select this plan</span>
                        </div>
                        <input type="radio" name="selected_plan" value="<?php echo $plan['id']; ?>" class="hidden" id="plan_<?php echo $plan['id']; ?>">
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center">
                <button type="submit" class="!rounded-button whitespace-nowrap bg-gray-400 text-white py-4 px-8 rounded-lg transition-colors font-medium text-lg cursor-not-allowed" id="continueBtn" disabled>
                    Continue to Registration
                </button>
            </div>
        </form>
    <?php endif; ?>
    
    <!-- Features Section -->
    <div class="mt-20 grid grid-cols-1 md:grid-cols-3 gap-8">
        <div class="text-center">
            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="ri-line-chart-line text-blue-600 text-2xl"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-900 mb-2">Real-time Data</h3>
            <p class="text-gray-600">Get live market data and price updates for informed trading decisions.</p>
        </div>
        <div class="text-center">
            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="ri-shield-check-line text-green-600 text-2xl"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-900 mb-2">Secure Platform</h3>
            <p class="text-gray-600">Your investments and data are protected with bank-level security.</p>
        </div>
        <div class="text-center">
            <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="ri-customer-service-line text-purple-600 text-2xl"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-900 mb-2">Expert Support</h3>
            <p class="text-gray-600">Get guidance from our team of experienced market analysts.</p>
        </div>
    </div>
    
    <!-- Footer -->
    <div class="mt-16 pt-8 border-t border-gray-200">
        <div class="flex justify-center space-x-6 text-sm text-gray-500">
            <a href="#" class="hover:text-gray-700 transition-colors">Terms of Service</a>
            <a href="#" class="hover:text-gray-700 transition-colors">Privacy Policy</a>
            <a href="login.php" class="hover:text-gray-700 transition-colors">Already have an account? Login</a>
        </div>
        <div class="text-center mt-4">
            <p class="text-sm text-gray-400">© 2025 Share Market Platform. All rights reserved.</p>
        </div>
    </div>
</div>

<script>
let selectedPlan = null;

function selectPlan(planId) {
    // Remove selection from all cards
    const cards = document.querySelectorAll('.plan-card');
    const radios = document.querySelectorAll('.plan-radio');
    const dots = document.querySelectorAll('.selected-dot');
    
    cards.forEach(card => card.classList.remove('border-primary', 'bg-blue-50'));
    cards.forEach(card => card.classList.add('border-gray-200'));
    dots.forEach(dot => dot.classList.add('hidden'));
    
    // Add selection to clicked card
    const selectedCard = event.currentTarget;
    selectedCard.classList.remove('border-gray-200');
    selectedCard.classList.add('border-primary', 'bg-blue-50');
    
    // Show selected dot
    const selectedDot = document.querySelector('#radio_' + planId + ' .selected-dot');
    selectedDot.classList.remove('hidden');
    
    // Update radio button
    document.getElementById('plan_' + planId).checked = true;
    
    // Enable continue button
    const continueBtn = document.getElementById('continueBtn');
    continueBtn.disabled = false;
    continueBtn.classList.remove('bg-gray-400', 'cursor-not-allowed');
    continueBtn.classList.add('bg-primary', 'hover:bg-primary/90', 'cursor-pointer');
    
    selectedPlan = planId;
}
</script>
</body>
</html>