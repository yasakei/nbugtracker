<?php
session_start();
require_once '../config/database.php';
$pageTitle = 'First Time Setup - Neutron Bug Tracker';

$conn = getDBConnection();

// Check if admin user already exists
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_admin = 1");
$adminExists = $result->fetch_assoc()['count'] > 0;

if ($adminExists) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = false;

// Handle setup form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($confirmPassword)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        // Create admin user
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, password, email, is_admin) VALUES (?, ?, ?, 1)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $username, $hashedPassword, $email);
        
        if ($stmt->execute()) {
            $success = true;
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $stmt->insert_id;
            $_SESSION['admin_username'] = $username;
            
            // Redirect after 2 seconds
            header("refresh:2;url=dashboard.php");
        } else {
            $error = 'Failed to create admin account. Please try again.';
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        neutron: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gradient-to-br from-neutron-500 via-neutron-600 to-neutron-700 min-h-screen flex items-center justify-center">
    <div class="w-full max-w-md">
        <!-- Logo/Header -->
        <div class="text-center mb-8">
            <div class="inline-block bg-white rounded-full p-4 mb-4">
                <i class="fas fa-rocket text-neutron-600 text-4xl"></i>
            </div>
            <h1 class="text-white text-3xl font-bold mb-2">Welcome to Neutron Bug Tracker</h1>
            <p class="text-neutron-100">Let's set up your admin account</p>
        </div>

        <!-- Setup Form -->
        <div class="bg-white rounded-lg shadow-2xl p-8">
            <?php if ($success): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-green-500 text-xl mr-3"></i>
                        <div>
                            <p class="text-green-700 font-semibold">Setup Complete!</p>
                            <p class="text-green-600 text-sm">Redirecting to dashboard...</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Create Admin Account</h2>
                <p class="text-gray-600 mb-6 text-sm">This will be your primary administrator account.</p>

                <?php if (!empty($error)): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle text-red-500 mr-2"></i>
                            <p class="text-red-700"><?php echo htmlspecialchars($error); ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="setup.php">
                    <div class="mb-4">
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-user mr-1"></i>Username *
                        </label>
                        <input type="text" id="username" name="username" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-neutron-500 focus:border-transparent"
                               placeholder="Choose a username"
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>

                    <div class="mb-4">
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-envelope mr-1"></i>Email Address *
                        </label>
                        <input type="email" id="email" name="email" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-neutron-500 focus:border-transparent"
                               placeholder="admin@example.com"
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="mb-4">
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-lock mr-1"></i>Password *
                        </label>
                        <input type="password" id="password" name="password" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-neutron-500 focus:border-transparent"
                               placeholder="Minimum 8 characters">
                        <p class="text-xs text-gray-500 mt-1">Use a strong password with letters, numbers, and symbols.</p>
                    </div>

                    <div class="mb-6">
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-lock mr-1"></i>Confirm Password *
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-neutron-500 focus:border-transparent"
                               placeholder="Re-enter your password">
                    </div>

                    <button type="submit" 
                            class="w-full bg-neutron-600 hover:bg-neutron-700 text-white font-medium py-3 rounded-lg transition-colors">
                        <i class="fas fa-rocket mr-2"></i>Complete Setup
                    </button>
                </form>
            <?php endif; ?>

            <div class="mt-6 text-center">
                <a href="/tracker/index.php" class="text-neutron-600 hover:text-neutron-700 text-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Security Note -->
        <div class="mt-6 bg-white bg-opacity-20 backdrop-blur-sm rounded-lg p-4 text-white text-sm">
            <p class="flex items-start">
                <i class="fas fa-shield-alt mr-2 mt-1"></i>
                <span>Your password will be securely hashed and stored. Make sure to remember your credentials!</span>
            </p>
        </div>
    </div>
</body>
</html>
