<?php
session_start();

// Check if logged in as reporter
if (!isset($_SESSION['reporter_logged_in']) || $_SESSION['reporter_logged_in'] !== true || !isset($_SESSION['reporter_id'])) {
    header('Location: /tracker/login.php');
    exit;
}

// Fetch current admin status from database
require_once '../config/database.php';
$conn = getDBConnection();
$userId = (int)$_SESSION['reporter_id'];
$result = $conn->query("SELECT is_admin FROM reporters WHERE id = $userId");
$isAdmin = false;
if ($result && $row = $result->fetch_assoc()) {
    $isAdmin = (bool)$row['is_admin'];
}

if (!$isAdmin) {
    header('Location: /tracker/index.php');
    exit;
}

require_once '../config/database.php';

$conn = getDBConnection();

// Get all reporters with their bug count
$sql = "SELECT r.*, 
        COUNT(DISTINCT b.id) as bug_count,
        COUNT(DISTINCT c.id) as comment_count
        FROM reporters r
        LEFT JOIN bugs b ON r.id = b.reporter_id
        LEFT JOIN comments c ON r.id = c.reporter_id
        GROUP BY r.id
        ORDER BY r.created_at DESC";
$result = $conn->query($sql);
$reporters = $result->fetch_all(MYSQLI_ASSOC);

$pageTitle = "User Management - Admin Panel";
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
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #475569; }
    </style>
</head>
<body class="bg-slate-900 text-slate-200 antialiased">
    <!-- Navigation -->
    <nav class="bg-slate-900 border-b border-slate-800 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="/tracker/admin/dashboard.php" class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-red-500 to-orange-500 flex items-center justify-center">
                            <i class="fas fa-shield-alt text-white text-sm"></i>
                        </div>
                        <span class="text-white text-xl font-bold">Admin Panel</span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="/tracker/admin/dashboard.php" class="text-slate-400 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors">
                        <i class="fas fa-tachometer-alt mr-1"></i>Dashboard
                    </a>
                    <a href="/tracker/admin/users.php" class="bg-slate-800 text-white px-4 py-2 rounded-lg text-sm font-medium border border-slate-700">
                        <i class="fas fa-users mr-1"></i>Users
                    </a>
                    <a href="/tracker/index.php" class="text-slate-400 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors">
                        <i class="fas fa-home mr-1"></i>Public View
                    </a>
                    <a href="/tracker/admin/dashboard.php?logout=1" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-bold transition-colors">
                        <i class="fas fa-sign-out-alt mr-1"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-white">
                <i class="fas fa-users mr-2 text-lime-500"></i>User Management
            </h1>
            <p class="text-slate-400 mt-2">Manage user accounts, permissions, and view user activity</p>
        </div>

        <!-- Users Table -->
        <div class="bg-slate-800 rounded-xl shadow-sm border border-slate-700 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-700">
                    <thead class="bg-slate-900">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Activity</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Roles</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Joined</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-slate-800 divide-y divide-slate-700">
                        <?php foreach ($reporters as $reporter): ?>
                            <tr class="hover:bg-slate-750 transition-colors" id="user-<?php echo $reporter['id']; ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-purple-400 to-pink-500 flex items-center justify-center text-white font-bold">
                                            <?php echo strtoupper(substr($reporter['full_name'], 0, 1)); ?>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-slate-200">
                                                <a href="/tracker/user.php?id=<?php echo $reporter['id']; ?>" class="hover:text-lime-400 transition-colors">
                                                    <?php echo htmlspecialchars($reporter['full_name']); ?>
                                                </a>
                                            </div>
                                            <div class="text-sm text-slate-500">@<?php echo htmlspecialchars($reporter['username']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-400">
                                    <?php echo htmlspecialchars($reporter['email']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-400">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-lime-500/10 text-lime-400 border border-lime-500/20">
                                            <i class="fas fa-bug mr-1"></i><?php echo $reporter['bug_count']; ?> bugs
                                        </span>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-500/10 text-blue-400 border border-blue-500/20">
                                            <i class="fas fa-comments mr-1"></i><?php echo $reporter['comment_count']; ?> comments
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <?php if ($reporter['is_banned']): ?>
                                            <span class="px-2 py-1 text-xs font-bold bg-red-500/10 text-red-500 rounded border border-red-500/20">
                                                <i class="fas fa-ban"></i> Banned
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($reporter['is_verified']): ?>
                                            <span class="px-2 py-1 text-xs font-medium bg-blue-500/10 text-blue-400 rounded border border-blue-500/20">
                                                <i class="fas fa-check-circle"></i> Verified
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($reporter['is_admin']): ?>
                                            <span class="px-2 py-1 text-xs font-bold bg-gradient-to-r from-red-500 to-orange-500 text-white rounded">
                                                <i class="fas fa-crown"></i> Admin
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-400">
                                    <?php echo date('M j, Y', strtotime($reporter['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex items-center gap-2">
                                        <?php 
                                        // Only yasakei can manage admin roles and modify other admins
                                        $currentUsername = $_SESSION['reporter_username'] ?? '';
                                        $canManageAdmins = ($currentUsername === 'yasakei');
                                        $isSuperAdmin = ($reporter['username'] === 'yasakei');
                                        $isTargetAdmin = ($reporter['is_admin'] == 1);
                                        $canModifyThisUser = $canManageAdmins || !$isTargetAdmin; // Can modify if super admin OR target is not admin
                                        ?>
                                        
                                        <?php if ($isSuperAdmin): ?>
                                            <!-- Super admin - show lock for all actions -->
                                            <span class="text-xs text-slate-600" title="Super Admin - Protected">
                                                <i class="fas fa-lock"></i>
                                            </span>
                                            <span class="text-xs text-slate-600" title="Super Admin - Protected">
                                                <i class="fas fa-lock"></i>
                                            </span>
                                            <span class="text-xs text-slate-600" title="Super Admin - Protected">
                                                <i class="fas fa-lock"></i>
                                            </span>
                                        <?php else: ?>
                                            <!-- Verify button -->
                                            <?php if ($canModifyThisUser): ?>
                                                <?php if (!$reporter['is_verified']): ?>
                                                    <button onclick="toggleVerified(<?php echo $reporter['id']; ?>, true)" 
                                                            class="text-blue-400 hover:text-blue-300 transition-colors" title="Verify User">
                                                        <i class="fas fa-check-circle"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button onclick="toggleVerified(<?php echo $reporter['id']; ?>, false)" 
                                                            class="text-slate-500 hover:text-slate-400 transition-colors" title="Unverify User">
                                                        <i class="fas fa-times-circle"></i>
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-xs text-slate-600" title="Only super admin can modify admins">
                                                    <i class="fas fa-shield-alt"></i>
                                                </span>
                                            <?php endif; ?>
                                            
                                            <!-- Admin button -->
                                            <?php if ($canManageAdmins): ?>
                                                <?php if (!$reporter['is_admin']): ?>
                                                    <button onclick="toggleAdmin(<?php echo $reporter['id']; ?>, true)" 
                                                            class="text-orange-400 hover:text-orange-300 transition-colors" title="Make Admin">
                                                        <i class="fas fa-crown"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button onclick="toggleAdmin(<?php echo $reporter['id']; ?>, false)" 
                                                            class="text-slate-500 hover:text-slate-400 transition-colors" title="Remove Admin">
                                                        <i class="fas fa-user"></i>
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-xs text-slate-600" title="Only super admin can manage admins">
                                                    <i class="fas fa-shield-alt"></i>
                                                </span>
                                            <?php endif; ?>

                                            <!-- Ban button -->
                                            <?php if ($canModifyThisUser): ?>
                                                <?php if (!$reporter['is_banned']): ?>
                                                    <button onclick="toggleBan(<?php echo $reporter['id']; ?>, true)" 
                                                            class="text-red-400 hover:text-red-300 transition-colors" title="Ban User">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button onclick="toggleBan(<?php echo $reporter['id']; ?>, false)" 
                                                            class="text-lime-400 hover:text-lime-300 transition-colors" title="Unban User">
                                                        <i class="fas fa-undo"></i>
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-xs text-slate-600" title="Only super admin can modify admins">
                                                    <i class="fas fa-shield-alt"></i>
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        function toggleVerified(userId, value) {
            fetch('/tracker/api/update_user_role.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({user_id: userId, field: 'is_verified', value: value})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    showAlert(data.message || 'Failed to update user', 'error');
                }
            });
        }

        function toggleAdmin(userId, value) {
            if (value && !confirm('Are you sure you want to make this user an admin?')) {
                return;
            }
            fetch('/tracker/api/update_user_role.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({user_id: userId, field: 'is_admin', value: value})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    showAlert(data.message || 'Failed to update user', 'error');
                }
            });
        }

        function toggleBan(userId, value) {
            const action = value ? 'ban' : 'unban';
            if (!confirm(`Are you sure you want to ${action} this user? ${value ? 'They will appear as "Deleted User" in discussions.' : ''}`)) {
                return;
            }
            fetch('/tracker/api/update_user_role.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({user_id: userId, field: 'is_banned', value: value})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    showAlert(data.message || 'Failed to update user', 'error');
                }
            });
        }

        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            const bgColor = type === 'success' ? 'bg-lime-500' : 'bg-red-500';
            const textColor = type === 'success' ? 'text-slate-900' : 'text-white';
            alertDiv.className = `fixed top-4 right-4 ${bgColor} ${textColor} px-6 py-3 rounded-lg shadow-lg z-50 font-bold`;
            alertDiv.innerHTML = `<i class="fas fa-${type === 'success' ? 'check' : 'times'}-circle mr-2"></i>${message}`;
            document.body.appendChild(alertDiv);
            setTimeout(() => alertDiv.remove(), 3000);
        }
    </script>
</body>
</html>
