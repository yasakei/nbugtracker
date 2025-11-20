<?php 
if (!isset($_SESSION)) { 
    session_start(); 
}

// Check if logged-in user is banned (redirect to banned page)
if (isset($_SESSION['reporter_logged_in']) && $_SESSION['reporter_logged_in'] === true && 
    isset($_SESSION['reporter_id']) && 
    basename($_SERVER['PHP_SELF']) !== 'banned.php' && 
    basename($_SERVER['PHP_SELF']) !== 'logout.php') {
    require_once __DIR__ . '/../config/database.php';
    $conn = getDBConnection();
    $userId = (int)$_SESSION['reporter_id'];
    $result = $conn->query("SELECT is_banned FROM reporters WHERE id = $userId");
    if ($result && $row = $result->fetch_assoc()) {
        if ($row['is_banned']) {
            header('Location: /tracker/banned.php');
            exit;
        }
    }
}

// Fetch current admin status from database if user is logged in
$isUserAdmin = false;
if (isset($_SESSION['reporter_logged_in']) && $_SESSION['reporter_logged_in'] === true && isset($_SESSION['reporter_id'])) {
    require_once __DIR__ . '/../config/database.php';
    $conn = getDBConnection();
    $userId = (int)$_SESSION['reporter_id'];
    $result = $conn->query("SELECT is_admin FROM reporters WHERE id = $userId");
    if ($result && $row = $result->fetch_assoc()) {
        $isUserAdmin = (bool)$row['is_admin'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Neutron Bug Tracker'; ?></title>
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
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #475569; }
    </style>
</head>
<body class="bg-slate-900 text-slate-200 antialiased">

    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside class="w-64 bg-slate-900 border-r border-slate-800 flex-shrink-0 hidden md:flex flex-col">
            <!-- Logo -->
            <div class="h-16 flex items-center px-6 border-b border-slate-800">
                <a href="/tracker/index.php" class="flex items-center gap-2 text-white font-bold text-xl">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-lime-400 to-blue-500 flex items-center justify-center">
                        <i class="fas fa-atom text-slate-900 text-sm"></i>
                    </div>
                    <span>Neutron</span>
                </a>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 overflow-y-auto py-6 px-3 space-y-1">
                <a href="/tracker/index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors group">
                    <i class="fas fa-home w-5 text-center group-hover:text-lime-400 transition-colors"></i>
                    <span class="font-medium">Dashboard</span>
                </a>
                
                <a href="/tracker/submit_bug.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors group">
                    <i class="fas fa-plus-circle w-5 text-center group-hover:text-lime-400 transition-colors"></i>
                    <span class="font-medium">Report Bug</span>
                </a>
            </nav>

            <!-- User / Footer -->
            <div class="p-4 border-t border-slate-800">
                <?php if (isset($_SESSION['reporter_logged_in'])): ?>
                    <a href="/tracker/user.php?id=<?php echo $_SESSION['reporter_id']; ?>" class="flex items-center gap-3 hover:bg-slate-800 p-2 rounded-lg transition-colors group">
                        <?php
                            $img = $_SESSION['reporter_profile_img'] ?? null;
                            $initial = $_SESSION['reporter_initial'] ?? 'U';
                        ?>
                        <?php if ($img): ?>
                            <img src="<?php echo htmlspecialchars($img); ?>" class="w-9 h-9 rounded-full object-cover border border-slate-600">
                        <?php else: ?>
                            <div class="w-9 h-9 rounded-full bg-slate-700 flex items-center justify-center text-white font-bold text-sm">
                                <?php echo $initial; ?>
                            </div>
                        <?php endif; ?>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-white truncate group-hover:text-lime-400 transition-colors"><?php echo htmlspecialchars($_SESSION['reporter_username'] ?? 'User'); ?></p>
                            <p class="text-xs text-slate-500">View Profile</p>
                        </div>
                    </a>
                    </a>
                <?php else: ?>
                    <a href="/tracker/login.php" class="block w-full py-2 px-4 bg-lime-500 hover:bg-lime-600 text-slate-900 font-bold text-center rounded-lg transition-colors text-sm">
                        Login
                    </a>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="flex-1 flex flex-col overflow-hidden bg-slate-900">
            <!-- Top Header -->
            <header class="h-16 flex items-center justify-between px-6 border-b border-slate-800 bg-slate-900/50 backdrop-blur-sm z-10">
                <!-- Mobile Menu Button -->
                <button class="md:hidden text-slate-400 hover:text-white">
                    <i class="fas fa-bars text-xl"></i>
                </button>

                <!-- Breadcrumbs / Title -->
                <div class="hidden md:flex items-center gap-2 text-sm text-slate-400">
                    <a href="/tracker/index.php" class="hover:text-slate-200">Home</a>
                    <i class="fas fa-chevron-right text-xs text-slate-600"></i>
                    <span class="text-slate-200 font-medium">Dashboard</span>
                </div>

                <!-- Search Bar -->
                <div class="flex-1 max-w-lg mx-4">
                    <form action="/tracker/index.php" method="GET" class="relative group">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500 group-focus-within:text-lime-500 transition-colors"></i>
                        <input type="text" name="search" placeholder="Search bugs..." 
                               value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>"
                               class="w-full bg-slate-800 text-slate-200 text-sm rounded-lg pl-10 pr-4 py-2 border border-slate-700 focus:border-lime-500 focus:ring-1 focus:ring-lime-500 outline-none transition-all placeholder-slate-500">
                    </form>
                </div>

                <!-- Right Actions -->
                <div class="flex items-center gap-4">
                    <?php if ($isUserAdmin): ?>
                        <a href="/tracker/admin/dashboard.php" class="flex items-center gap-2 px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg transition-colors border border-slate-700">
                            <i class="fas fa-shield-alt text-red-400"></i>
                            <span class="text-sm font-medium hidden sm:inline">Admin Panel</span>
                        </a>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['reporter_logged_in'])): ?>
                        <a href="/tracker/logout.php" onclick="return confirm('Are you sure you want to logout?');" class="flex items-center gap-2 px-4 py-2 text-slate-400 hover:text-red-400 hover:bg-slate-800 rounded-lg transition-colors border border-slate-700" title="Logout">
                            <i class="fas fa-sign-out-alt"></i>
                            <span class="text-sm font-medium hidden sm:inline">Logout</span>
                        </a>
                    <?php else: ?>
                        <a href="/tracker/register.php" class="text-sm font-medium text-slate-300 hover:text-white">Sign Up</a>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Scrollable Main Content -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-900 p-6">
