<?php
session_start();
require_once 'config/database.php';
$pageTitle = 'Register - Neutron Bug Tracker';

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if (empty($username) || empty($email) || empty($fullName) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $conn = getDBConnection();
        
        // Check if username or email exists
        $checkSql = "SELECT id FROM reporters WHERE username = ? OR email = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("ss", $username, $email);
        $checkStmt->execute();
        
        if ($checkStmt->get_result()->num_rows > 0) {
            $error = 'Username or email already exists.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO reporters (username, email, full_name, password) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $username, $email, $fullName, $hashedPassword);
            
            if ($stmt->execute()) {
                $success = true;
                $_SESSION['reporter_logged_in'] = true;
                $_SESSION['reporter_id'] = $stmt->insert_id;
                $_SESSION['reporter_username'] = $username;
                $_SESSION['reporter_name'] = $fullName;
                $_SESSION['reporter_profile_img'] = null;
                $initialSource = !empty($fullName) ? $fullName : $username;
                $_SESSION['reporter_initial'] = strtoupper(substr($initialSource, 0, 1));
                header("refresh:2;url=/tracker/index.php");
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
        
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        slate: {
                            850: '#1e293b',
                            900: '#0f172a',
                        },
                        lime: {
                            400: '#a3e635',
                            500: '#84cc16',
                            600: '#65a30d',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-900 text-slate-200 antialiased">

<div class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="max-w-md w-full">
        <!-- Logo -->
        <div class="text-center mb-8">
            <a href="/tracker/index.php" class="inline-flex items-center gap-2 text-white font-bold text-2xl mb-2">
                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-lime-400 to-blue-500 flex items-center justify-center">
                    <i class="fas fa-atom text-slate-900"></i>
                </div>
                <span>Neutron</span>
            </a>
            <p class="text-slate-400 text-sm mt-2">Bug Tracker</p>
        </div>

        <!-- Register Card -->
        <div class="bg-slate-800 rounded-xl shadow-lg border border-slate-700 p-8">
            <div class="text-center mb-6">
                <h1 class="text-2xl font-bold text-white mb-2">Create Account</h1>
                <p class="text-slate-400 text-sm">Join the Neutron community</p>
            </div>

            <?php if ($success): ?>
                <div class="bg-lime-500/10 border border-lime-500/20 text-lime-400 p-4 rounded-lg mb-6">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-xl mr-3"></i>
                        <div>
                            <p class="font-semibold">Registration Successful!</p>
                            <p class="text-sm">Redirecting to dashboard...</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php if (!empty($error)): ?>
                    <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-4 rounded-lg mb-6">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <p class="text-sm"><?php echo htmlspecialchars($error); ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/tracker/register.php" class="space-y-4">
                    <div>
                        <label for="full_name" class="block text-sm font-medium text-slate-300 mb-2">
                            Full Name *
                        </label>
                        <div class="relative">
                            <i class="fas fa-id-card absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500"></i>
                            <input type="text" id="full_name" name="full_name" required
                                   class="w-full pl-10 pr-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                                   placeholder="John Doe"
                                   value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                        </div>
                    </div>

                    <div>
                        <label for="username" class="block text-sm font-medium text-slate-300 mb-2">
                            Username *
                        </label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500"></i>
                            <input type="text" id="username" name="username" required
                                   class="w-full pl-10 pr-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                                   placeholder="johndoe"
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                        </div>
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-300 mb-2">
                            Email Address *
                        </label>
                        <div class="relative">
                            <i class="fas fa-envelope absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500"></i>
                            <input type="email" id="email" name="email" required
                                   class="w-full pl-10 pr-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                                   placeholder="john@example.com"
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-300 mb-2">
                            Password *
                        </label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500"></i>
                            <input type="password" id="password" name="password" required
                                   class="w-full pl-10 pr-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                                   placeholder="Minimum 8 characters">
                        </div>
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-sm font-medium text-slate-300 mb-2">
                            Confirm Password *
                        </label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500"></i>
                            <input type="password" id="confirm_password" name="confirm_password" required
                                   class="w-full pl-10 pr-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                                   placeholder="Re-enter password">
                        </div>
                    </div>

                    <button type="submit" 
                            class="w-full bg-lime-500 hover:bg-lime-600 text-slate-900 font-bold py-3 rounded-lg transition-all shadow-lg hover:shadow-lime-500/20 mt-6">
                        <i class="fas fa-user-plus mr-2"></i>Create Account
                    </button>
                </form>

                <div class="mt-6 text-center">
                    <p class="text-slate-400 text-sm">
                        Already have an account? 
                        <a href="/tracker/login.php" class="text-lime-500 hover:text-lime-400 font-medium transition-colors">Sign In</a>
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Back to Home -->
        <div class="text-center mt-6">
            <a href="/tracker/index.php" class="text-slate-500 hover:text-slate-300 text-sm transition-colors">
                <i class="fas fa-arrow-left mr-1"></i>Back to Dashboard
            </a>
        </div>
    </div>
</div>

</body>
</html>
