<?php
session_start();
require_once '../config/database.php';
$pageTitle = 'Admin Login - Neutron Bug Tracker';

// Check if any admin exists (users table or reporter admins)
$conn = getDBConnection();
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_admin = 1");
$adminExists = $result->fetch_assoc()['count'] > 0;

// If no super admin exists, redirect to setup
if (!$adminExists) {
    header('Location: setup.php');
    exit;
}

// Redirect if already logged in as admin
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

// Check if logged in as reporter with admin privileges
if (isset($_SESSION['reporter_logged_in']) && $_SESSION['reporter_logged_in'] === true && isset($_SESSION['reporter_id'])) {
    // Check if this reporter is an admin
    $reporterId = $_SESSION['reporter_id'];
    
    // Check if column exists first
    $columnCheck = $conn->query("SHOW COLUMNS FROM reporters LIKE 'is_admin'");
    if ($columnCheck && $columnCheck->num_rows > 0) {
        $stmt = $conn->prepare("SELECT is_admin, username, full_name FROM reporters WHERE id = ?");
        $stmt->bind_param("i", $reporterId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $reporter = $result->fetch_assoc();
            if ($reporter['is_admin'] == 1) {
                // Reporter is admin, log them into admin panel
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $reporterId;
                $_SESSION['admin_username'] = $reporter['username'];
                $_SESSION['admin_name'] = $reporter['full_name'];
                $_SESSION['admin_is_reporter'] = true;
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}

$error = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $conn = getDBConnection();
        $sql = "SELECT * FROM users WHERE username = ? AND is_admin = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_username'] = $user['username'];
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Invalid username or password.';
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
                <i class="fas fa-user-shield text-neutron-600 text-4xl"></i>
            </div>
            <h1 class="text-white text-3xl font-bold mb-2">Admin Panel</h1>
            <p class="text-neutron-100">Neutron Bug Tracker</p>
        </div>

        <!-- Login Form -->
        <div class="bg-white rounded-lg shadow-2xl p-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Sign In</h2>

            <?php if (!empty($error)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle text-red-500 mr-2"></i>
                        <p class="text-red-700"><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="mb-6">
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-1"></i>Username
                    </label>
                    <input type="text" id="username" name="username" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-neutron-500 focus:border-transparent"
                           placeholder="Enter your username"
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>

                <div class="mb-6">
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-1"></i>Password
                    </label>
                    <input type="password" id="password" name="password" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-neutron-500 focus:border-transparent"
                           placeholder="Enter your password">
                </div>

                <button type="submit" 
                        class="w-full bg-neutron-600 hover:bg-neutron-700 text-white font-medium py-3 rounded-lg transition-colors">
                    <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                </button>
            </form>

            <div class="mt-6 text-center">
                <a href="/tracker/index.php" class="text-neutron-600 hover:text-neutron-700 text-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Back to Dashboard
                </a>
            </div>
        </div>

    </div>
</body>
</html>
