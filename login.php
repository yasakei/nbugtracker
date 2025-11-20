<?php
session_start();
require_once 'config/database.php';
$pageTitle = 'Login - Neutron Bug Tracker';

// Redirect if already logged in
if (isset($_SESSION['reporter_logged_in']) && $_SESSION['reporter_logged_in'] === true) {
    header('Location: /tracker/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $conn = getDBConnection();
        $sql = "SELECT * FROM reporters WHERE username = ? OR email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $reporter = $result->fetch_assoc();
            
            if (password_verify($password, $reporter['password'])) {
                // Check if user is banned
                if ($reporter['is_banned']) {
                    $_SESSION['reporter_logged_in'] = true;
                    $_SESSION['reporter_id'] = $reporter['id'];
                    $_SESSION['reporter_is_banned'] = true;
                    header('Location: /tracker/banned.php');
                    exit;
                }
                
                $_SESSION['reporter_logged_in'] = true;
                $_SESSION['reporter_id'] = $reporter['id'];
                $_SESSION['reporter_is_admin'] = $reporter['is_admin'];
                $_SESSION['reporter_is_banned'] = false;
                $_SESSION['reporter_username'] = $reporter['username'];
                $_SESSION['reporter_name'] = $reporter['full_name'];
                $_SESSION['reporter_profile_img'] = $reporter['profile_img'] ?? null;
                $initialSource = !empty($reporter['full_name']) ? $reporter['full_name'] : $reporter['username'];
                $_SESSION['reporter_initial'] = strtoupper(substr($initialSource, 0, 1));
                
                // Update last login
                $conn->query("UPDATE reporters SET last_login = NOW() WHERE id = " . $reporter['id']);
                
                header('Location: /tracker/index.php');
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

        <!-- Login Card -->
        <div class="bg-slate-800 rounded-xl shadow-lg border border-slate-700 p-8">
            <div class="text-center mb-6">
                <h1 class="text-2xl font-bold text-white mb-2">Welcome Back</h1>
                <p class="text-slate-400 text-sm">Sign in to your account</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-400 p-4 rounded-lg mb-6">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <p class="text-sm"><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="/tracker/login.php" class="space-y-5">
                <div>
                    <label for="username" class="block text-sm font-medium text-slate-300 mb-2">
                        Username or Email
                    </label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500"></i>
                        <input type="text" id="username" name="username" required
                               class="w-full pl-10 pr-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                               placeholder="Enter your username or email"
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-300 mb-2">
                        Password
                    </label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500"></i>
                        <input type="password" id="password" name="password" required
                               class="w-full pl-10 pr-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                               placeholder="Enter your password">
                    </div>
                </div>

                <button type="submit" 
                        class="w-full bg-lime-500 hover:bg-lime-600 text-slate-900 font-bold py-3 rounded-lg transition-all shadow-lg hover:shadow-lime-500/20">
                    <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-slate-400 text-sm">
                    Don't have an account? 
                    <a href="/tracker/register.php" class="text-lime-500 hover:text-lime-400 font-medium transition-colors">Sign Up</a>
                </p>
            </div>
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
