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
$pageTitle = 'Admin Dashboard - Neutron Bug Tracker';

$conn = getDBConnection();

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Get filter parameters
$searchQuery = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$priorityFilter = $_GET['priority'] ?? '';

// Build SQL query
$sql = "SELECT b.*, c.name as category_name, c.color as category_color, 
               s.name as status_name, s.color as status_color
        FROM bugs b
        JOIN categories c ON b.category_id = c.id
        JOIN statuses s ON b.status_id = s.id
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($searchQuery)) {
    $sql .= " AND (b.title LIKE ? OR b.description LIKE ? OR b.reporter_name LIKE ?)";
    $searchParam = "%$searchQuery%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
    $types .= "sss";
}

if (!empty($categoryFilter)) {
    $sql .= " AND b.category_id = ?";
    $params[] = $categoryFilter;
    $types .= "i";
}

if (!empty($statusFilter)) {
    $sql .= " AND b.status_id = ?";
    $params[] = $statusFilter;
    $types .= "i";
}

if (!empty($priorityFilter)) {
    $sql .= " AND b.priority = ?";
    $params[] = $priorityFilter;
    $types .= "s";
}

$sql .= " ORDER BY b.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$bugs = $stmt->get_result();

// Get categories and statuses
$categoriesResult = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $categoriesResult->fetch_all(MYSQLI_ASSOC);

$statusesResult = $conn->query("SELECT * FROM statuses ORDER BY name");
$statuses = $statusesResult->fetch_all(MYSQLI_ASSOC);

// Get statistics
$totalBugs = $conn->query("SELECT COUNT(*) as count FROM bugs")->fetch_assoc()['count'];
$openBugs = $conn->query("SELECT COUNT(*) as count FROM bugs WHERE status_id = 1")->fetch_assoc()['count'];
$inProgressBugs = $conn->query("SELECT COUNT(*) as count FROM bugs WHERE status_id = 2")->fetch_assoc()['count'];
$resolvedBugs = $conn->query("SELECT COUNT(*) as count FROM bugs WHERE status_id = 3")->fetch_assoc()['count'];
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

    <!-- Admin Navigation -->
    <nav class="bg-slate-900 border-b border-slate-800 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-red-500 to-orange-500 flex items-center justify-center">
                            <i class="fas fa-shield-alt text-white text-sm"></i>
                        </div>
                        <span class="text-white text-xl font-bold">Admin Panel</span>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="/tracker/admin/users.php" class="text-slate-400 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors">
                        <i class="fas fa-users mr-1"></i>Users
                    </a>
                    <span class="text-slate-400 text-sm">
                        <i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($_SESSION['reporter_username']); ?>
                    </span>
                    <a href="/tracker/index.php" class="text-slate-400 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors">
                        <i class="fas fa-home mr-1"></i>Public View
                    </a>
                    <a href="?logout=1" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-bold transition-colors">
                        <i class="fas fa-sign-out-alt mr-1"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-white mb-2">Bug Management Dashboard</h1>
            <p class="text-slate-400">Manage and track all Neutron bug reports</p>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="bg-slate-800 rounded-xl shadow-sm border border-slate-700 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-sm font-medium">Total Bugs</p>
                        <p class="text-3xl font-bold text-white mt-1"><?php echo $totalBugs; ?></p>
                    </div>
                    <div class="bg-blue-500/10 rounded-full p-3">
                        <i class="fas fa-bug text-blue-400 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-slate-800 rounded-xl shadow-sm border border-slate-700 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-sm font-medium">Open</p>
                        <p class="text-3xl font-bold text-blue-400 mt-1"><?php echo $openBugs; ?></p>
                    </div>
                    <div class="bg-blue-500/10 rounded-full p-3">
                        <i class="fas fa-folder-open text-blue-400 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-slate-800 rounded-xl shadow-sm border border-slate-700 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-sm font-medium">In Progress</p>
                        <p class="text-3xl font-bold text-yellow-400 mt-1"><?php echo $inProgressBugs; ?></p>
                    </div>
                    <div class="bg-yellow-500/10 rounded-full p-3">
                        <i class="fas fa-spinner text-yellow-400 text-2xl"></i>
                    </div>
                </div>
            </div>

            <div class="bg-slate-800 rounded-xl shadow-sm border border-slate-700 p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-slate-400 text-sm font-medium">Resolved</p>
                        <p class="text-3xl font-bold text-lime-400 mt-1"><?php echo $resolvedBugs; ?></p>
                    </div>
                    <div class="bg-lime-500/10 rounded-full p-3">
                        <i class="fas fa-check-circle text-lime-400 text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search and Filters -->
        <div class="bg-slate-800 rounded-xl shadow-sm border border-slate-700 p-6 mb-6">
            <form method="GET" action="dashboard.php" class="space-y-4">
                <div class="relative">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>" 
                           placeholder="Search bugs..." 
                           class="w-full px-4 py-3 pl-12 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all">
                    <i class="fas fa-search absolute left-4 top-4 text-slate-500"></i>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <select name="category" class="px-4 py-2 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 text-slate-200">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $categoryFilter == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="status" class="px-4 py-2 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 text-slate-200">
                        <option value="">All Statuses</option>
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?php echo $status['id']; ?>" <?php echo $statusFilter == $status['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($status['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="priority" class="px-4 py-2 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 text-slate-200">
                        <option value="">All Priorities</option>
                        <option value="Low" <?php echo $priorityFilter == 'Low' ? 'selected' : ''; ?>>Low</option>
                        <option value="Medium" <?php echo $priorityFilter == 'Medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="High" <?php echo $priorityFilter == 'High' ? 'selected' : ''; ?>>High</option>
                        <option value="Critical" <?php echo $priorityFilter == 'Critical' ? 'selected' : ''; ?>>Critical</option>
                    </select>

                    <button type="submit" class="bg-lime-500 hover:bg-lime-600 text-slate-900 px-6 py-2 rounded-lg font-bold transition-colors">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Bugs Table -->
        <div class="bg-slate-800 rounded-xl shadow-sm border border-slate-700 overflow-hidden">
            <div class="p-6 border-b border-slate-700">
                <h2 class="text-xl font-bold text-white">Bug Reports</h2>
            </div>

            <?php if ($bugs->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-700">
                        <thead class="bg-slate-900">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Title</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Reporter</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Category</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Priority</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Created</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-slate-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-slate-800 divide-y divide-slate-700">
                            <?php while ($bug = $bugs->fetch_assoc()): ?>
                                <tr class="hover:bg-slate-750 transition-colors" id="bug-<?php echo $bug['id']; ?>">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-300">
                                        #<?php echo $bug['id']; ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-200">
                                        <div class="max-w-xs">
                                            <p class="font-medium truncate"><?php echo htmlspecialchars($bug['title']); ?></p>
                                            <p class="text-slate-500 text-xs mt-1"><?php echo htmlspecialchars(substr($bug['description'], 0, 60)); ?>...</p>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-200">
                                        <div>
                                            <p class="font-medium"><?php echo htmlspecialchars($bug['reporter_name']); ?></p>
                                            <p class="text-slate-500 text-xs"><?php echo htmlspecialchars($bug['reporter_email']); ?></p>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-3 py-1 text-xs font-medium rounded-full" 
                                              style="background-color: <?php echo $bug['category_color']; ?>20; color: <?php echo $bug['category_color']; ?>">
                                            <?php echo htmlspecialchars($bug['category_name']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $priorityColors = [
                                            'Low' => 'bg-slate-700 text-slate-300',
                                            'Medium' => 'bg-yellow-500/10 text-yellow-400 border-yellow-500/20',
                                            'High' => 'bg-orange-500/10 text-orange-400 border-orange-500/20',
                                            'Critical' => 'bg-red-500/10 text-red-400 border-red-500/20'
                                        ];
                                        $priorities = ['Low', 'Medium', 'High', 'Critical'];
                                        ?>
                                        <select onchange="updatePriority(<?php echo $bug['id']; ?>, this.value)" 
                                                class="text-xs px-3 py-1 rounded-full font-medium border focus:ring-2 focus:ring-lime-500 <?php echo $priorityColors[$bug['priority']]; ?> cursor-pointer bg-transparent">
                                            <?php foreach ($priorities as $priority): ?>
                                                <option value="<?php echo $priority; ?>" <?php echo $bug['priority'] == $priority ? 'selected' : ''; ?>>
                                                    <?php echo $priority; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <select onchange="updateStatus(<?php echo $bug['id']; ?>, this.value)" 
                                                class="text-xs px-3 py-1 rounded-full font-medium border-0 focus:ring-2 focus:ring-lime-500 cursor-pointer"
                                                style="background-color: <?php echo $bug['status_color']; ?>20; color: <?php echo $bug['status_color']; ?>">
                                            <?php foreach ($statuses as $status): ?>
                                                <option value="<?php echo $status['id']; ?>" <?php echo $bug['status_id'] == $status['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($status['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-400">
                                        <?php echo date('M d, Y', strtotime($bug['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                        <button onclick="viewBug(<?php echo $bug['id']; ?>)" class="text-blue-400 hover:text-blue-300 transition-colors">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button onclick="deleteBug(<?php echo $bug['id']; ?>)" class="text-red-400 hover:text-red-300 transition-colors">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-12 text-center">
                    <div class="w-16 h-16 bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-inbox text-slate-500 text-2xl"></i>
                    </div>
                    <p class="text-slate-400 text-lg">No bugs found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bug Details Modal -->
    <div id="bugModal" class="hidden fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50">
        <div class="bg-slate-800 rounded-xl shadow-xl max-w-3xl w-full mx-4 max-h-[90vh] overflow-y-auto border border-slate-700">
            <div class="p-6 border-b border-slate-700 flex justify-between items-center">
                <h3 class="text-xl font-bold text-white" id="modalTitle">Bug Details</h3>
                <button onclick="closeModal()" class="text-slate-400 hover:text-white transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div id="modalContent" class="p-6">
                <!-- Content loaded via JavaScript -->
            </div>
        </div>
    </div>

    <script>
        function updateStatus(bugId, statusId) {
            fetch('/tracker/api/update_status.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({bug_id: bugId, status_id: statusId})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Status updated successfully', 'success');
                } else {
                    showAlert('Failed to update status', 'error');
                }
            });
        }

        function updatePriority(bugId, priority) {
            fetch('/tracker/api/update_priority.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({bug_id: bugId, priority: priority})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Priority updated successfully', 'success');
                } else {
                    showAlert('Failed to update priority', 'error');
                }
            });
        }

        function viewBug(bugId) {
            fetch(`/tracker/api/get_bug.php?id=${bugId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const bug = data.bug;
                        document.getElementById('modalContent').innerHTML = `
                            <div class="space-y-4">
                                <div>
                                    <label class="text-sm font-medium text-slate-400">Title</label>
                                    <p class="text-white font-semibold mt-1">${bug.title}</p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-slate-400">Description</label>
                                    <p class="text-slate-300 whitespace-pre-wrap mt-1">${bug.description}</p>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="text-sm font-medium text-slate-400">Reporter</label>
                                        <p class="text-white mt-1">${bug.reporter_name}</p>
                                        <p class="text-slate-400 text-sm">${bug.reporter_email}</p>
                                    </div>
                                    <div>
                                        <label class="text-sm font-medium text-slate-400">Priority</label>
                                        <p class="text-white mt-1">${bug.priority}</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="text-sm font-medium text-slate-400">Version</label>
                                        <p class="text-white mt-1">${bug.version || 'N/A'}</p>
                                    </div>
                                    <div>
                                        <label class="text-sm font-medium text-slate-400">Environment</label>
                                        <p class="text-white mt-1">${bug.environment || 'N/A'}</p>
                                    </div>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-slate-400">Created</label>
                                    <p class="text-white mt-1">${new Date(bug.created_at).toLocaleString()}</p>
                                </div>
                            </div>
                        `;
                        document.getElementById('bugModal').classList.remove('hidden');
                    }
                });
        }

        function deleteBug(bugId) {
            if (!confirm('Are you sure you want to delete this bug report?')) return;
            
            fetch('/tracker/api/delete_bug.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({bug_id: bugId})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById(`bug-${bugId}`).remove();
                    showAlert('Bug deleted successfully', 'success');
                } else {
                    showAlert('Failed to delete bug', 'error');
                }
            });
        }

        function closeModal() {
            document.getElementById('bugModal').classList.add('hidden');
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

<?php $conn->close(); ?>
