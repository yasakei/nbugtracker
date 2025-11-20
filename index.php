<?php
require_once 'config/database.php';
$pageTitle = 'Bug Dashboard - Neutron Bug Tracker';

$conn = getDBConnection();

// Get filter parameters
$searchQuery = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$priorityFilter = $_GET['priority'] ?? '';

// Build SQL query
$sql = "SELECT b.*, c.name as category_name, c.color as category_color, 
               s.name as status_name, s.color as status_color,
               (SELECT COUNT(*) FROM votes WHERE bug_id = b.id AND vote_type = 'up') as upvotes,
               (SELECT COUNT(*) FROM votes WHERE bug_id = b.id AND vote_type = 'down') as downvotes,
               (SELECT COUNT(*) FROM comments WHERE bug_id = b.id) as comment_count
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

// Get categories for filter
$categoriesResult = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $categoriesResult->fetch_all(MYSQLI_ASSOC);

// Get statuses for filter
$statusesResult = $conn->query("SELECT * FROM statuses ORDER BY name");
$statuses = $statusesResult->fetch_all(MYSQLI_ASSOC);

include 'includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <!-- Hero Section -->
    <div class="bg-slate-800 rounded-2xl p-8 mb-8 relative overflow-hidden shadow-lg border border-slate-700">
        <div class="relative z-10 max-w-2xl">
            <h1 class="text-3xl md:text-4xl font-bold text-white mb-4">
                Join our Discord Community
            </h1>
            <p class="text-slate-400 text-lg mb-8 leading-relaxed">
                Connect with other developers, get real-time support, and contribute to the Neutron ecosystem. 
            </p>
            <div class="flex gap-4">
                <a href="https://discord.gg/bCTxqjv7aH" target="_blank" class="bg-lime-500 hover:bg-lime-600 text-slate-900 font-bold px-6 py-3 rounded-lg transition-all flex items-center gap-2">
                    <i class="fab fa-discord"></i> Join Server
                </a>
                <a href="/tracker/submit_bug.php" class="bg-slate-700 hover:bg-slate-600 text-white font-semibold px-6 py-3 rounded-lg transition-all flex items-center gap-2">
                    <i class="fas fa-bug"></i> Report Bug
                </a>
            </div>
        </div>
        <!-- Decorative Element -->
        <div class="absolute right-0 top-0 h-full w-1/3 bg-gradient-to-l from-lime-500/10 to-transparent pointer-events-none"></div>
        <i class="fab fa-discord absolute -right-12 -bottom-12 text-[200px] text-slate-700/30 rotate-12"></i>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <?php
        $totalBugs = $conn->query("SELECT COUNT(*) as count FROM bugs")->fetch_assoc()['count'];
        $openBugs = $conn->query("SELECT COUNT(*) as count FROM bugs WHERE status_id = 1")->fetch_assoc()['count'];
        $inProgressBugs = $conn->query("SELECT COUNT(*) as count FROM bugs WHERE status_id = 2")->fetch_assoc()['count'];
        $resolvedBugs = $conn->query("SELECT COUNT(*) as count FROM bugs WHERE status_id = 3")->fetch_assoc()['count'];
        ?>
        
        <div class="bg-slate-800 rounded-xl p-6 border border-slate-700 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-sm font-medium">Total Reports</p>
                    <p class="text-2xl font-bold text-white mt-1"><?php echo $totalBugs; ?></p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-slate-700 flex items-center justify-center text-slate-300">
                    <i class="fas fa-database"></i>
                </div>
            </div>
        </div>

        <div class="bg-slate-800 rounded-xl p-6 border border-slate-700 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-sm font-medium">Open Issues</p>
                    <p class="text-2xl font-bold text-blue-400 mt-1"><?php echo $openBugs; ?></p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-blue-500/10 flex items-center justify-center text-blue-400">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
            </div>
        </div>

        <div class="bg-slate-800 rounded-xl p-6 border border-slate-700 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-sm font-medium">In Progress</p>
                    <p class="text-2xl font-bold text-yellow-400 mt-1"><?php echo $inProgressBugs; ?></p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-yellow-500/10 flex items-center justify-center text-yellow-400">
                    <i class="fas fa-spinner"></i>
                </div>
            </div>
        </div>

        <div class="bg-slate-800 rounded-xl p-6 border border-slate-700 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-sm font-medium">Resolved</p>
                    <p class="text-2xl font-bold text-lime-400 mt-1"><?php echo $resolvedBugs; ?></p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-lime-500/10 flex items-center justify-center text-lime-400">
                    <i class="fas fa-check"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="bg-slate-800 rounded-xl border border-slate-700 shadow-sm overflow-hidden">
        <!-- Filters Header -->
        <div class="p-6 border-b border-slate-700">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <h2 class="text-xl font-bold text-white flex items-center gap-2">
                    <i class="fas fa-list-ul text-lime-500"></i> Bug Reports
                </h2>
                
                <form method="GET" action="index.php" class="flex flex-wrap gap-3">
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-500"></i>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>" 
                               placeholder="Search..." 
                               class="bg-slate-900 text-slate-200 text-sm rounded-lg pl-9 pr-4 py-2 border border-slate-700 focus:border-lime-500 focus:ring-1 focus:ring-lime-500 outline-none w-48">
                    </div>

                    <select name="category" class="bg-slate-900 text-slate-200 text-sm rounded-lg px-3 py-2 border border-slate-700 focus:border-lime-500 outline-none">
                        <option value="">Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $categoryFilter == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="status" class="bg-slate-900 text-slate-200 text-sm rounded-lg px-3 py-2 border border-slate-700 focus:border-lime-500 outline-none">
                        <option value="">Status</option>
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?php echo $status['id']; ?>" <?php echo $statusFilter == $status['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($status['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="bg-slate-700 hover:bg-slate-600 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                        Filter
                    </button>
                    
                    <?php if (!empty($searchQuery) || !empty($categoryFilter) || !empty($statusFilter) || !empty($priorityFilter)): ?>
                        <a href="index.php" class="text-slate-400 hover:text-white px-2 py-2 transition-colors" title="Clear Filters">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Bug List -->
        <?php if ($bugs->num_rows > 0): ?>
            <div class="divide-y divide-slate-700">
                <?php while ($bug = $bugs->fetch_assoc()): ?>
                    <div class="p-6 hover:bg-slate-750 transition-colors group">
                        <div class="flex items-start gap-4">
                            <!-- Status Icon -->
                            <div class="mt-1">
                                <?php
                                $statusIcon = match($bug['status_name']) {
                                    'Open' => 'fa-exclamation-circle text-blue-400',
                                    'In Progress' => 'fa-spinner fa-spin text-yellow-400',
                                    'Resolved' => 'fa-check-circle text-lime-400',
                                    'Closed' => 'fa-archive text-slate-500',
                                    default => 'fa-circle text-slate-400'
                                };
                                ?>
                                <i class="fas <?php echo $statusIcon; ?> text-lg"></i>
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-center flex-wrap gap-2 mb-1">
                                    <a href="/tracker/view_bug.php?id=<?php echo $bug['id']; ?>" class="text-lg font-semibold text-slate-200 group-hover:text-lime-400 transition-colors truncate">
                                        <?php echo htmlspecialchars($bug['title']); ?>
                                    </a>
                                    
                                    <!-- Tags -->
                                    <span class="px-2 py-0.5 text-xs font-medium rounded border border-slate-600 text-slate-400">
                                        #<?php echo $bug['id']; ?>
                                    </span>
                                    <span class="px-2 py-0.5 text-xs font-medium rounded" 
                                          style="background-color: <?php echo $bug['category_color']; ?>20; color: <?php echo $bug['category_color']; ?>">
                                        <?php echo htmlspecialchars($bug['category_name']); ?>
                                    </span>
                                </div>

                                <p class="text-slate-400 text-sm mb-3 line-clamp-2">
                                    <?php echo htmlspecialchars(substr($bug['description'], 0, 200)) . (strlen($bug['description']) > 200 ? '...' : ''); ?>
                                </p>

                                <div class="flex items-center gap-4 text-xs text-slate-500">
                                    <span class="flex items-center gap-1">
                                        <i class="fas fa-user"></i>
                                        <?php echo htmlspecialchars($bug['reporter_name']); ?>
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <i class="fas fa-clock"></i>
                                        <?php echo date('M d', strtotime($bug['created_at'])); ?>
                                    </span>
                                    <span class="flex items-center gap-1 <?php echo ($bug['upvotes'] - $bug['downvotes']) > 0 ? 'text-lime-500' : ''; ?>">
                                        <i class="fas fa-arrow-up"></i>
                                        <?php echo $bug['upvotes'] - $bug['downvotes']; ?>
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <i class="fas fa-comment"></i>
                                        <?php echo $bug['comment_count']; ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Action Arrow -->
                            <div class="self-center">
                                <a href="/tracker/view_bug.php?id=<?php echo $bug['id']; ?>" class="w-8 h-8 rounded-full bg-slate-700 flex items-center justify-center text-slate-400 group-hover:bg-lime-500 group-hover:text-slate-900 transition-all">
                                    <i class="fas fa-chevron-right text-xs"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="p-12 text-center">
                <div class="w-16 h-16 bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-search text-slate-500 text-2xl"></i>
                </div>
                <h3 class="text-lg font-medium text-white mb-1">No bugs found</h3>
                <p class="text-slate-400">Try adjusting your search or filters</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>
