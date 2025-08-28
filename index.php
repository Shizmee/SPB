<?php
session_start();
require_once 'config/database.php';

// Debug: Check session status
if (isset($_GET['debug']) && $_GET['debug'] == 'session') {
    echo "<pre>Session data: ";
    print_r($_SESSION);
    echo "</pre>";
    exit();
}

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // Debug: Log the redirect
    error_log("User already logged in, redirecting to dashboard. User ID: " . $_SESSION['user_id']);
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

// Handle logout message
if (isset($_GET['logout'])) {
    if ($_GET['logout'] == 'success') {
        $success = 'You have been successfully logged out.';
    } elseif ($_GET['logout'] == 'forced') {
        $success = 'Session cleared. Please log in again.';
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($username) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT id, username, password, role, email FROM users WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];
            
            // Update last login time
            $stmt = $pdo->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Invalid username or password. Please try again.';
        }
    } else {
        $error = 'Please enter both username and password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transport System - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #1e40af 100%);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .glass-card {
            background: rgba(30, 58, 138, 0.15);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(59, 130, 246, 0.3);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }
        .glass-card:hover {
            border-color: rgba(59, 130, 246, 0.5);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.4);
        }
        .input-field {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }
        .input-field:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3);
        }
        .login-btn {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            transition: all 0.3s ease;
        }
        .login-btn:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            transform: translateY(-1px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
        }
        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: -1;
        }
        .shape {
            position: absolute;
            background: rgba(59, 130, 246, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }
        .shape:nth-child(1) {
            width: 80px;
            height: 80px;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }
        .shape:nth-child(2) {
            width: 120px;
            height: 120px;
            top: 60%;
            right: 10%;
            animation-delay: 2s;
        }
        .shape:nth-child(3) {
            width: 60px;
            height: 60px;
            bottom: 20%;
            left: 20%;
            animation-delay: 4s;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        .error-shake {
            animation: shake 0.5s ease-in-out;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen relative">
    <!-- Floating Background Shapes -->
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>

    <div class="glass-card rounded-3xl p-8 w-full max-w-md mx-4 relative z-10">
        <!-- Logo and Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full mb-4">
                <i class="fas fa-water text-2xl text-white"></i>
            </div>
            <h1 class="text-3xl font-bold text-white mb-2">Transport System</h1>
            <p class="text-blue-200 text-sm">Reading System Management</p>
        </div>
        
        <!-- Success Message -->
        <?php if ($success): ?>
            <div class="bg-green-500 bg-opacity-20 border border-green-400 text-green-200 p-4 rounded-xl mb-6 text-center">
                <i class="fas fa-check-circle mr-2"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <!-- Error Message -->
        <?php if ($error): ?>
            <div id="error-message" class="bg-red-500 bg-opacity-20 border border-red-400 text-red-200 p-4 rounded-xl mb-6 text-center error-shake">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Login Form -->
        <form method="POST" class="space-y-6" id="loginForm">
            <div>
                <label for="username" class="block text-sm font-medium text-white mb-3">
                    <i class="fas fa-user mr-2 text-blue-300"></i>Username
                </label>
                <div class="relative">
                    <input type="text" id="username" name="username" required
                           class="input-field w-full px-4 py-3 rounded-xl text-white placeholder-gray-300 focus:outline-none"
                           placeholder="Enter your username"
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                        <i class="fas fa-user text-gray-400"></i>
                    </div>
                </div>
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-white mb-3">
                    <i class="fas fa-lock mr-2 text-blue-300"></i>Password
                </label>
                <div class="relative">
                    <input type="password" id="password" name="password" required
                           class="input-field w-full px-4 py-3 rounded-xl text-white placeholder-gray-300 focus:outline-none pr-12"
                           placeholder="Enter your password">
                    <button type="button" id="togglePassword" 
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-white transition-colors">
                        <i class="fas fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            
            <button type="submit" id="loginBtn"
                    class="login-btn w-full text-white font-semibold py-3 px-4 rounded-xl transition-all duration-200 flex items-center justify-center">
                <i class="fas fa-sign-in-alt mr-2"></i>
                <span id="loginText">Sign In</span>
                <i class="fas fa-spinner fa-spin ml-2 hidden" id="spinner"></i>
            </button>
        </form>
        

        
        <!-- Footer -->
        <div class="text-center mt-6">
            <p class="text-gray-400 text-xs">
                <i class="fas fa-shield-alt mr-1"></i>
                Secure login system with role-based access control
            </p>
            <div class="mt-4 space-x-4">
                <a href="force_logout.php" class="text-blue-300 hover:text-blue-200 text-xs underline">
                    <i class="fas fa-sign-out-alt mr-1"></i>Force Logout
                </a>
                <a href="index.php?debug=session" class="text-yellow-300 hover:text-yellow-200 text-xs underline">
                    <i class="fas fa-bug mr-1"></i>Debug Session
                </a>
            </div>
        </div>
    </div>

    <script>
        // Password visibility toggle
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        });

        // Form submission with loading state
        document.getElementById('loginForm').addEventListener('submit', function() {
            const loginBtn = document.getElementById('loginBtn');
            const loginText = document.getElementById('loginText');
            const spinner = document.getElementById('spinner');
            
            // Show loading state
            loginBtn.disabled = true;
            loginText.textContent = 'Signing In...';
            spinner.classList.remove('hidden');
            
            // Remove error shake animation
            const errorMessage = document.getElementById('error-message');
            if (errorMessage) {
                errorMessage.classList.remove('error-shake');
            }
        });

        // Auto-focus username field
        document.getElementById('username').focus();

        // Enter key to submit form
        document.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('loginForm').submit();
            }
        });

        // Input field animations
        const inputs = document.querySelectorAll('.input-field');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('scale-105');
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.classList.remove('scale-105');
            });
        });
    </script>
</body>
</html>
