<?php
session_start();
require_once 'db_config.php';

$error = '';
$success_message = '';

// Check if user just registered successfully
if (isset($_GET['registered']) && $_GET['registered'] == 1) {
    $success_message = "Registration successful! Your account has been created. Please login with your credentials.";
}

// Check if payment was successful
if (isset($_SESSION['payment_success']) && $_SESSION['payment_success'] === true) {
    $success_message = "Payment successful! Your account has been created. Please login with your credentials.";
    unset($_SESSION['payment_success']);
}

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Process login form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    // Validate input
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password";
    } else {
        // Prepare a select statement
        $sql = "SELECT id, username, password, full_name FROM users WHERE username = ?";
        
        if ($stmt = $conn->prepare($sql)) {
            // Bind variables to the prepared statement as parameters
            $stmt->bindParam(1, $username, PDO::PARAM_STR);
            
            // Attempt to execute the prepared statement
            if ($stmt->execute()) {
                // Check if username exists, if yes then verify password
                if ($row = $stmt->fetch()) {
                    $id = $row['id'];
                    $username = $row['username'];
                    $hashed_password = $row['password'];
                    $full_name = $row['full_name'];
                    
                        if ($password) {
                            // Password is correct, start a new session
                            session_start();
                            
                            // Store data in session variables
                            $_SESSION["loggedin"] = true;
                            $_SESSION["user_id"] = $id;
                            $_SESSION["username"] = $username;
                            $_SESSION["full_name"] = $full_name;
                            
                            // Redirect user to welcome page
                            header("location: index.php");
                            exit();
                        } else {
                            // Password is not valid
                            $error = "Invalid username or password";
                        }
                    }
                } else {
                    // Username doesn't exist
                    $error = "Invalid username or password";
                }
            } else {
                $error = "Oops! Something went wrong. Please try again later.";
            }

            // Statement is automatically closed when it goes out of scope
        }
    }
    
    // No need to explicitly close connection with PDO
    // It will be closed automatically when the script ends

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Share Market Platform</title>
<script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>tailwind.config={theme:{extend:{colors:{primary:'#1e40af',secondary:'#3b82f6'},borderRadius:{'none':'0px','sm':'4px',DEFAULT:'8px','md':'12px','lg':'16px','xl':'20px','2xl':'24px','3xl':'32px','full':'9999px','button':'8px'}}}}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">
<style>
:where([class^="ri-"])::before { content: "\f3c2"; }
.password-toggle { cursor: pointer; }
.social-btn:hover { transform: translateY(-1px); }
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
            <h1 class="text-2xl font-bold text-gray-900 mb-2">Welcome Back</h1>
            <p class="text-gray-600 text-sm">Sign in to your Share Market account</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                <span class="block sm:inline"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
                <span class="block sm:inline"><?php echo $success_message; ?></span>
            </div>
        <?php endif; ?>
        
        <form class="space-y-6" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <div class="w-5 h-5 flex items-center justify-center">
                            <i class="ri-user-line text-gray-400"></i>
                        </div>
                    </div>
                    <input type="text" id="username" name="username" class="form-input w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-primary transition-colors text-sm" placeholder="Enter your username" required>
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
                    <input type="password" id="password" name="password" class="form-input w-full pl-10 pr-12 py-3 border border-gray-300 rounded-lg focus:outline-none focus:border-primary transition-colors text-sm" placeholder="Enter your password" required>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                        <div class="w-5 h-5 flex items-center justify-center password-toggle" onclick="togglePassword()">
                            <i class="ri-eye-line text-gray-400" id="password-toggle-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div class="relative">
                        <input type="checkbox" id="remember" name="remember-me" class="sr-only">
                        <div class="w-4 h-4 border-2 border-gray-300 rounded cursor-pointer flex items-center justify-center remember-checkbox" onclick="toggleRemember()">
                            <i class="ri-check-line text-white text-xs hidden check-icon"></i>
                        </div>
                    </div>
                    <label for="remember" class="ml-2 text-sm text-gray-600 cursor-pointer">Remember me</label>
                </div>
                <a href="#" class="text-sm text-primary hover:text-primary/80 transition-colors">Forgot password?</a>
            </div>
            <button type="submit" class="!rounded-button whitespace-nowrap w-full bg-primary text-white py-3 px-4 rounded-lg hover:bg-primary/90 transition-colors font-medium text-sm">
                Sign In
            </button>
        </form>
      
        <div class="mt-8 text-center">
            <p class="text-sm text-gray-600">
                Don't have an account?
                <a href="register.php" class="text-primary hover:text-primary/80 transition-colors font-medium">Sign up now</a>
            </p>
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
<script>
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('password-toggle-icon');
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.className = 'ri-eye-off-line text-gray-400';
    } else {
        passwordInput.type = 'password';
        toggleIcon.className = 'ri-eye-line text-gray-400';
    }
}

function toggleRemember() {
    const checkbox = document.getElementById('remember');
    const checkboxDiv = document.querySelector('.remember-checkbox');
    const checkIcon = document.querySelector('.check-icon');
    checkbox.checked = !checkbox.checked;
    if (checkbox.checked) {
        checkboxDiv.classList.add('bg-primary', 'border-primary');
        checkboxDiv.classList.remove('border-gray-300');
        checkIcon.classList.remove('hidden');
    } else {
        checkboxDiv.classList.remove('bg-primary', 'border-primary');
        checkboxDiv.classList.add('border-gray-300');
        checkIcon.classList.add('hidden');
    }
}
</script>
</body>
</html>