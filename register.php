<?php
session_start();
require_once 'db_config.php';

// Check if user has selected a plan
if (!isset($_SESSION['selected_plan'])) {
    header("Location: plans.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Comprehensive validation
    if (empty($email) || empty($full_name) || empty($phone) || empty($address) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($full_name) < 2 || strlen($full_name) > 100) {
        $error = "Full name must be between 2 and 100 characters.";
    } elseif (!preg_match('/^[a-zA-Z\s]+$/', $full_name)) {
        $error = "Full name should only contain letters and spaces.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Please enter a valid 10-digit phone number.";
    } elseif (strlen($address) < 10 || strlen($address) > 500) {
        $error = "Address must be between 10 and 500 characters.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        $error = "Password must contain at least one uppercase letter, one lowercase letter, and one number.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        try {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $error = "An account with this email already exists. Please use a different email or try logging in.";
            } else {
                // Generate unique username
                $base_username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $full_name));
                $username = $base_username;
                $counter = 1;
                
                // Ensure username is unique
                do {
                    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    
                    if ($stmt->rowCount() > 0) {
                        $username = $base_username . $counter;
                        $counter++;
                    }
                } while ($stmt->rowCount() > 0 && $counter < 1000);
                
                if ($counter >= 1000) {
                    $username = $base_username . rand(1000, 9999);
                }
                
                // Store registration data in session (don't hash password yet)
                $_SESSION['registration_data'] = [
                    'email' => $email,
                    'full_name' => $full_name,
                    'phone' => $phone,
                    'address' => $address,
                    'password' => $password,
                    'username' => $username
                ];
                
                // Redirect to payment since plan is already selected
                header("Location: payment.php");
                exit();
            }
        } catch (Exception $e) {
            $error = "Database error. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register - Share Market Platform</title>
<script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>tailwind.config={theme:{extend:{colors:{primary:'#1e40af',secondary:'#3b82f6'},borderRadius:{'none':'0px','sm':'4px',DEFAULT:'8px','md':'12px','lg':'16px','xl':'20px','2xl':'24px','3xl':'32px','full':'9999px','button':'8px'}}}}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">
<style>
:where([class^="ri-"])::before { content: "\f3c2"; }
.password-toggle { cursor: pointer; }
.form-input:focus { box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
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
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <div class="mb-4"><img src="images/sosmlogo.png" alt="SOSM Logo" class="h-16 mx-auto"></div>
            <h1 class="text-2xl font-bold text-gray-900 mb-2">Create Your Account</h1>
            <p class="text-gray-600 text-sm">Complete your registration for <?php echo htmlspecialchars($_SESSION['selected_plan']['name']); ?> plan</p>
        </div>
            
        <?php if (!empty($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                <span class="block sm:inline"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
                <span class="block sm:inline"><?php echo $success; ?></span>
            </div>
        <?php endif; ?>
            
        <form class="space-y-6" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <div class="w-5 h-5 flex items-center justify-center">
                            <i class="ri-mail-line text-gray-400"></i>
                        </div>
                    </div>
                    <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" class="form-input w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-primary transition-colors text-sm" placeholder="Enter your email" required>
                </div>
            </div>
            
            <div>
                <label for="full_name" class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <div class="w-5 h-5 flex items-center justify-center">
                            <i class="ri-user-line text-gray-400"></i>
                        </div>
                    </div>
                    <input type="text" id="full_name" name="full_name" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" class="form-input w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-primary transition-colors text-sm" placeholder="Enter your full name" required>
                </div>
            </div>
            
            <div>
                <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <div class="w-5 h-5 flex items-center justify-center">
                            <i class="ri-phone-line text-gray-400"></i>
                        </div>
                    </div>
                    <input type="tel" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" class="form-input w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-primary transition-colors text-sm" placeholder="Enter your phone number" required>
                </div>
            </div>
            
            <div>
                <label for="address" class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                <div class="relative">
                    <div class="absolute top-3 left-0 pl-3 flex items-start pointer-events-none">
                        <div class="w-5 h-5 flex items-center justify-center">
                            <i class="ri-map-pin-line text-gray-400"></i>
                        </div>
                    </div>
                    <textarea id="address" name="address" class="form-input w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-primary transition-colors text-sm h-24 resize-vertical" placeholder="Enter your complete address" required><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                </div>
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <div class="w-5 h-5 flex items-center justify-center">
                            <i class="ri-lock-line text-gray-400"></i>
                        </div>
                    </div>
                    <input type="password" id="password" name="password" class="form-input w-full pl-10 pr-12 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-primary transition-colors text-sm" placeholder="Create a password" required>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                        <div class="w-5 h-5 flex items-center justify-center password-toggle" onclick="togglePassword('password', 'password-toggle-icon')">
                            <i class="ri-eye-line text-gray-400" id="password-toggle-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div>
                <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">Confirm Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <div class="w-5 h-5 flex items-center justify-center">
                            <i class="ri-lock-2-line text-gray-400"></i>
                        </div>
                    </div>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input w-full pl-10 pr-12 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-primary transition-colors text-sm" placeholder="Confirm your password" required>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                        <div class="w-5 h-5 flex items-center justify-center password-toggle" onclick="togglePassword('confirm_password', 'confirm-password-toggle-icon')">
                            <i class="ri-eye-line text-gray-400" id="confirm-password-toggle-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="!rounded-button whitespace-nowrap w-full bg-primary text-white py-3 px-4 rounded-lg hover:bg-primary/90 transition-colors font-medium text-sm">
                Continue to Plan Selection
            </button>
        </form>
        
        <div class="mt-8 text-center">
            <p class="text-sm text-gray-600">
                Already have an account?
                <a href="login.php" class="text-primary hover:text-primary/80 transition-colors font-medium">Sign in here</a>
            </p>
        </div>
        
        <div class="mt-4 text-center">
            <a href="plans.php" class="text-primary hover:text-primary/80 transition-colors font-medium text-sm">
                <i class="ri-arrow-left-line mr-1"></i>Back to Plan Selection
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
function togglePassword(inputId, iconId) {
    const passwordInput = document.getElementById(inputId);
    const toggleIcon = document.getElementById(iconId);
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.className = 'ri-eye-off-line text-gray-400';
    } else {
        passwordInput.type = 'password';
        toggleIcon.className = 'ri-eye-line text-gray-400';
    }
}
</script>
<script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const inputs = form.querySelectorAll('input[required], textarea[required]');
            
            // Real-time validation
            inputs.forEach(input => {
                input.addEventListener('blur', validateField);
                input.addEventListener('input', clearError);
            });
            
            // Password confirmation validation
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            
            confirmPassword.addEventListener('input', function() {
                if (password.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Passwords do not match');
                } else {
                    confirmPassword.setCustomValidity('');
                }
            });
            
            function validateField(e) {
                const field = e.target;
                const value = field.value.trim();
                let isValid = true;
                let message = '';
                
                switch(field.name) {
                    case 'email':
                        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(value)) {
                            isValid = false;
                            message = 'Please enter a valid email address';
                        }
                        break;
                        
                    case 'full_name':
                        const nameRegex = /^[a-zA-Z\s]+$/;
                        if (value.length < 2 || value.length > 100) {
                            isValid = false;
                            message = 'Name must be between 2 and 100 characters';
                        } else if (!nameRegex.test(value)) {
                            isValid = false;
                            message = 'Name should only contain letters and spaces';
                        }
                        break;
                        
                    case 'phone':
                        const phoneRegex = /^[0-9]{10}$/;
                        if (!phoneRegex.test(value)) {
                            isValid = false;
                            message = 'Please enter a valid 10-digit phone number';
                        }
                        break;
                        
                    case 'address':
                        if (value.length < 10 || value.length > 500) {
                            isValid = false;
                            message = 'Address must be between 10 and 500 characters';
                        }
                        break;
                        
                    case 'password':
                        const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/;
                        if (value.length < 8) {
                            isValid = false;
                            message = 'Password must be at least 8 characters long';
                        } else if (!passwordRegex.test(value)) {
                            isValid = false;
                            message = 'Password must contain uppercase, lowercase, and number';
                        }
                        break;
                }
                
                showFieldError(field, isValid, message);
            }
            
            function clearError(e) {
                const field = e.target;
                const errorDiv = field.parentNode.querySelector('.field-error');
                if (errorDiv) {
                    errorDiv.remove();
                }
                field.classList.remove('border-red-500');
            }
            
            function showFieldError(field, isValid, message) {
                clearError({target: field});
                
                if (!isValid) {
                    field.classList.add('border-red-500');
                    const errorDiv = document.createElement('div');
                    errorDiv.className = 'field-error text-red-500 text-sm mt-1';
                    errorDiv.textContent = message;
                    field.parentNode.appendChild(errorDiv);
                }
            }
            
            // Form submission validation
            form.addEventListener('submit', function(e) {
                let isFormValid = true;
                
                inputs.forEach(input => {
                    validateField({target: input});
                    if (!input.checkValidity()) {
                        isFormValid = false;
                    }
                });
                
                if (!isFormValid) {
                    e.preventDefault();
                    document.querySelector('.field-error, .border-red-500')?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                }
            });
        });
    </script>
</body>
</html>