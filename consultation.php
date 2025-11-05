<?php
session_start();

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $userName = $_SESSION['username'] ?? 'User';
    $isLoggedIn = true;
} else {
    $isLoggedIn = false;
    $userName = 'Guest';
    // Redirect to login page if not logged in
    header("Location: login.php");
    exit();
}

// Database connection
require_once 'db_config.php';

// Process form submission
$formSubmitted = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate form inputs
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $investmentAmount = trim($_POST['investment_amount'] ?? '');
    $investmentHorizon = trim($_POST['investment_horizon'] ?? '');
    $riskTolerance = trim($_POST['risk_tolerance'] ?? '');
    $investmentGoals = trim($_POST['investment_goals'] ?? '');
    $preferredContactMethod = trim($_POST['preferred_contact_method'] ?? '');
    $preferredTime = trim($_POST['preferred_time'] ?? '');
    $additionalNotes = trim($_POST['additional_notes'] ?? '');
    
    // Validation
    if (empty($fullName)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }
    
    if (empty($investmentAmount)) {
        $errors[] = "Investment amount is required";
    } elseif (!is_numeric(str_replace([',', '$'], '', $investmentAmount))) {
        $errors[] = "Investment amount must be a number";
    }
    
    if (empty($investmentHorizon)) {
        $errors[] = "Investment horizon is required";
    }
    
    if (empty($riskTolerance)) {
        $errors[] = "Risk tolerance is required";
    }
    
    if (empty($investmentGoals)) {
        $errors[] = "Investment goals are required";
    }
    
    if (empty($preferredContactMethod)) {
        $errors[] = "Preferred contact method is required";
    }
    
    if (empty($preferredTime)) {
        $errors[] = "Preferred time is required";
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        try {
            // Clean investment amount
            $cleanAmount = str_replace([',', '$'], '', $investmentAmount);
            
            $stmt = $conn->prepare("INSERT INTO consultation_requests (user_id, full_name, email, phone, investment_amount, investment_horizon, risk_tolerance, investment_goals, preferred_contact_method, preferred_time, additional_notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $userId,
                $fullName,
                $email,
                $phone,
                $cleanAmount,
                $investmentHorizon,
                $riskTolerance,
                $investmentGoals,
                $preferredContactMethod,
                $preferredTime,
                $additionalNotes
            ]);
            
            $formSubmitted = true;
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Consultation Request - Research Analyst</title>
  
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
          },
        },
      },
    };
  </script>
  <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
  <style>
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
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-gray-900">Request a Consultation</h1>
      <p class="mt-2 text-gray-600">Schedule a personalized consultation with our expert research analysts to discuss your investment goals and strategies.</p>
    </div>

    <?php if ($formSubmitted): ?>
      <!-- Success Message -->
      <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-6">
        <div class="flex">
          <div class="flex-shrink-0">
            <i class="ri-check-line text-green-400"></i>
          </div>
          <div class="ml-3">
            <p class="text-sm text-green-700">
              Your consultation request has been submitted successfully. One of our research analysts will contact you shortly.
            </p>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <!-- Error Messages -->
      <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6">
        <div class="flex">
          <div class="flex-shrink-0">
            <i class="ri-error-warning-line text-red-400"></i>
          </div>
          <div class="ml-3">
            <h3 class="text-sm font-medium text-red-800">Please correct the following errors:</h3>
            <ul class="mt-1 text-sm text-red-700 list-disc list-inside">
              <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- Consultation Request Form -->
    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
      <div class="px-4 py-5 sm:p-6">
        <form method="POST" action="consultation.php">
          <div class="grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-2">
            <!-- Personal Information -->
            <div class="sm:col-span-2">
              <h2 class="text-xl font-medium text-gray-900 mb-4">Personal Information</h2>
            </div>

            <div>
              <label for="full_name" class="block text-sm font-medium text-gray-700">Full Name</label>
              <div class="mt-1">
                <input type="text" name="full_name" id="full_name" class="shadow-sm focus:ring-primary focus:border-primary block w-full sm:text-sm border-gray-300 rounded-md" value="<?php echo htmlspecialchars($fullName ?? ''); ?>" required>
              </div>
            </div>

            <div>
              <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
              <div class="mt-1">
                <input type="email" name="email" id="email" class="shadow-sm focus:ring-primary focus:border-primary block w-full sm:text-sm border-gray-300 rounded-md" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
              </div>
            </div>

            <div>
              <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
              <div class="mt-1">
                <input type="tel" name="phone" id="phone" class="shadow-sm focus:ring-primary focus:border-primary block w-full sm:text-sm border-gray-300 rounded-md" value="<?php echo htmlspecialchars($phone ?? ''); ?>" required>
              </div>
            </div>

            <!-- Investment Information -->
            <div class="sm:col-span-2 pt-4">
              <h2 class="text-xl font-medium text-gray-900 mb-4">Investment Information</h2>
            </div>

            <div>
              <label for="investment_amount" class="block text-sm font-medium text-gray-700">Investment Amount</label>
              <div class="mt-1 relative rounded-md shadow-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <span class="text-gray-500 sm:text-sm">$</span>
                </div>
                <input type="text" name="investment_amount" id="investment_amount" class="focus:ring-primary focus:border-primary block w-full pl-7 pr-12 sm:text-sm border-gray-300 rounded-md" placeholder="0.00" value="<?php echo htmlspecialchars($investmentAmount ?? ''); ?>" required>
              </div>
            </div>

            <div>
              <label for="investment_horizon" class="block text-sm font-medium text-gray-700">Investment Horizon</label>
              <div class="mt-1">
                <select name="investment_horizon" id="investment_horizon" class="shadow-sm focus:ring-primary focus:border-primary block w-full sm:text-sm border-gray-300 rounded-md" required>
                  <option value="" disabled <?php echo empty($investmentHorizon) ? 'selected' : ''; ?>>Select an option</option>
                  <option value="Short-term (< 1 year)" <?php echo ($investmentHorizon ?? '') === 'Short-term (< 1 year)' ? 'selected' : ''; ?>>Short-term (< 1 year)</option>
                  <option value="Medium-term (1-5 years)" <?php echo ($investmentHorizon ?? '') === 'Medium-term (1-5 years)' ? 'selected' : ''; ?>>Medium-term (1-5 years)</option>
                  <option value="Long-term (> 5 years)" <?php echo ($investmentHorizon ?? '') === 'Long-term (> 5 years)' ? 'selected' : ''; ?>>Long-term (> 5 years)</option>
                </select>
              </div>
            </div>

            <div>
              <label for="risk_tolerance" class="block text-sm font-medium text-gray-700">Risk Tolerance</label>
              <div class="mt-1">
                <select name="risk_tolerance" id="risk_tolerance" class="shadow-sm focus:ring-primary focus:border-primary block w-full sm:text-sm border-gray-300 rounded-md" required>
                  <option value="" disabled <?php echo empty($riskTolerance) ? 'selected' : ''; ?>>Select an option</option>
                  <option value="Conservative" <?php echo ($riskTolerance ?? '') === 'Conservative' ? 'selected' : ''; ?>>Conservative</option>
                  <option value="Moderate" <?php echo ($riskTolerance ?? '') === 'Moderate' ? 'selected' : ''; ?>>Moderate</option>
                  <option value="Aggressive" <?php echo ($riskTolerance ?? '') === 'Aggressive' ? 'selected' : ''; ?>>Aggressive</option>
                </select>
              </div>
            </div>

            <div class="sm:col-span-2">
              <label for="investment_goals" class="block text-sm font-medium text-gray-700">Investment Goals</label>
              <div class="mt-1">
                <textarea name="investment_goals" id="investment_goals" rows="3" class="shadow-sm focus:ring-primary focus:border-primary block w-full sm:text-sm border-gray-300 rounded-md" required><?php echo htmlspecialchars($investmentGoals ?? ''); ?></textarea>
                <p class="mt-2 text-sm text-gray-500">Briefly describe your investment goals and what you hope to achieve.</p>
              </div>
            </div>

            <!-- Contact Preferences -->
            <div class="sm:col-span-2 pt-4">
              <h2 class="text-xl font-medium text-gray-900 mb-4">Contact Preferences</h2>
            </div>

            <div>
              <label for="preferred_contact_method" class="block text-sm font-medium text-gray-700">Preferred Contact Method</label>
              <div class="mt-1">
                <select name="preferred_contact_method" id="preferred_contact_method" class="shadow-sm focus:ring-primary focus:border-primary block w-full sm:text-sm border-gray-300 rounded-md" required>
                  <option value="" disabled <?php echo empty($preferredContactMethod) ? 'selected' : ''; ?>>Select an option</option>
                  <option value="Email" <?php echo ($preferredContactMethod ?? '') === 'Email' ? 'selected' : ''; ?>>Email</option>
                  <option value="Phone" <?php echo ($preferredContactMethod ?? '') === 'Phone' ? 'selected' : ''; ?>>Phone</option>
                  <option value="Video Call" <?php echo ($preferredContactMethod ?? '') === 'Video Call' ? 'selected' : ''; ?>>Video Call</option>
                </select>
              </div>
            </div>

            <div>
              <label for="preferred_time" class="block text-sm font-medium text-gray-700">Preferred Time</label>
              <div class="mt-1">
                <select name="preferred_time" id="preferred_time" class="shadow-sm focus:ring-primary focus:border-primary block w-full sm:text-sm border-gray-300 rounded-md" required>
                  <option value="" disabled <?php echo empty($preferredTime) ? 'selected' : ''; ?>>Select an option</option>
                  <option value="Morning (9am-12pm)" <?php echo ($preferredTime ?? '') === 'Morning (9am-12pm)' ? 'selected' : ''; ?>>Morning (9am-12pm)</option>
                  <option value="Afternoon (12pm-5pm)" <?php echo ($preferredTime ?? '') === 'Afternoon (12pm-5pm)' ? 'selected' : ''; ?>>Afternoon (12pm-5pm)</option>
                  <option value="Evening (5pm-8pm)" <?php echo ($preferredTime ?? '') === 'Evening (5pm-8pm)' ? 'selected' : ''; ?>>Evening (5pm-8pm)</option>
                </select>
              </div>
            </div>

            <div class="sm:col-span-2">
              <label for="additional_notes" class="block text-sm font-medium text-gray-700">Additional Notes</label>
              <div class="mt-1">
                <textarea name="additional_notes" id="additional_notes" rows="3" class="shadow-sm focus:ring-primary focus:border-primary block w-full sm:text-sm border-gray-300 rounded-md"><?php echo htmlspecialchars($additionalNotes ?? ''); ?></textarea>
                <p class="mt-2 text-sm text-gray-500">Any additional information you'd like our analyst to know before the consultation.</p>
              </div>
            </div>
          </div>

          <div class="mt-8">
            <button type="submit" class="inline-flex justify-center py-3 px-6 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-primary hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary">
              Submit Request
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- What to Expect Section -->
    <div class="mt-10">
      <h2 class="text-2xl font-bold text-gray-900 mb-4">What to Expect</h2>
      <div class="bg-white shadow-sm rounded-lg overflow-hidden">
        <div class="px-4 py-5 sm:p-6">
          <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
            <div class="flex flex-col items-center text-center">
              <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center mb-4">
                <i class="ri-calendar-check-line text-xl text-primary"></i>
              </div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Scheduling</h3>
              <p class="text-sm text-gray-500">Within 24 hours of your request, our team will contact you to confirm your consultation appointment.</p>
            </div>
            <div class="flex flex-col items-center text-center">
              <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center mb-4">
                <i class="ri-discuss-line text-xl text-primary"></i>
              </div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Consultation</h3>
              <p class="text-sm text-gray-500">During your 45-minute session, our analyst will review your goals and provide personalized investment advice.</p>
            </div>
            <div class="flex flex-col items-center text-center">
              <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center mb-4">
                <i class="ri-file-list-3-line text-xl text-primary"></i>
              </div>
              <h3 class="text-lg font-medium text-gray-900 mb-2">Follow-up</h3>
              <p class="text-sm text-gray-500">You'll receive a detailed summary of recommendations and a personalized investment strategy.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Format currency input
    document.addEventListener('DOMContentLoaded', function() {
      const investmentAmountInput = document.getElementById('investment_amount');
      
      investmentAmountInput.addEventListener('input', function(e) {
        // Remove non-numeric characters except decimal point
        let value = this.value.replace(/[^\d.]/g, '');
        
        // Ensure only one decimal point
        const decimalPoints = value.match(/\./g);
        if (decimalPoints && decimalPoints.length > 1) {
          value = value.substring(0, value.lastIndexOf('.'));
        }
        
        // Format with commas for thousands
        if (value) {
          const parts = value.split('.');
          parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
          value = parts.join('.');
        }
        
        this.value = value;
      });
    });
  </script>
</body>
</html>