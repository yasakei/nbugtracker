<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

$userId = $_GET['id'] ?? null;

if (!$userId || !is_numeric($userId)) {
    header('Location: /tracker/index.php');
    exit;
}

$conn = getDBConnection();

// Get user details
$sql = "SELECT * FROM reporters WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: /tracker/index.php');
    exit;
}

$user = $result->fetch_assoc();

// Check if user is banned
if ($user['is_banned']) {
    // Show deleted user page
    $pageTitle = "Deleted User - Neutron Bug Tracker";
    include 'includes/header.php';
    ?>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="text-center py-16">
            <div class="w-24 h-24 bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-user-slash text-slate-500 text-4xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-white mb-2">Deleted User</h1>
            <p class="text-slate-400">This user account has been removed.</p>
        </div>
    </div>
    <?php
    include 'includes/footer.php';
    exit;
}

$profileImg = $user['profile_img'] ?? null;
$bannerImg = $user['banner_img'] ?? null;
$userBio = $user['bio'] ?? '';

$currentReporterId = $_SESSION['reporter_id'] ?? null;
$isLoggedIn = isset($_SESSION['reporter_logged_in']) && $_SESSION['reporter_logged_in'] === true && $currentReporterId !== null;
$isOwnProfile = $isLoggedIn && (int)$currentReporterId === (int)$userId;

// Get user's bugs
$bugsSql = "SELECT b.*, c.name as category_name, c.color as category_color,
            s.name as status_name, s.color as status_color,
            (SELECT COUNT(*) FROM votes WHERE bug_id = b.id AND vote_type = 'up') as upvotes,
            (SELECT COUNT(*) FROM votes WHERE bug_id = b.id AND vote_type = 'down') as downvotes,
            (SELECT COUNT(*) FROM comments WHERE bug_id = b.id) as comment_count
            FROM bugs b
            JOIN categories c ON b.category_id = c.id
            JOIN statuses s ON b.status_id = s.id
            WHERE b.reporter_id = ? AND b.is_anonymous = 0
            ORDER BY b.created_at DESC";
$bugsStmt = $conn->prepare($bugsSql);
$bugsStmt->bind_param("i", $userId);
$bugsStmt->execute();
$bugs = $bugsStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get user's comment count
$commentCount = $conn->query("SELECT COUNT(*) as count FROM comments WHERE reporter_id = $userId")->fetch_assoc()['count'];

// Leveling System Logic
$fixedBugsCount = 0;
foreach ($bugs as $bug) {
    if ($bug['status_id'] == 3 || $bug['status_id'] == 4) { // Resolved or Closed
        $fixedBugsCount++;
    }
}

$level = 0;
$levelTitle = "Novice";
$nextLevel = 1;
$progress = 0;

if ($fixedBugsCount >= 20) {
    $level = 5;
    $levelTitle = "Neutron Star";
    $nextLevel = 20; // Max level
    $progress = 100;
} elseif ($fixedBugsCount >= 15) {
    $level = 4;
    $levelTitle = "System Saver";
    $nextLevel = 20;
    $progress = (($fixedBugsCount - 15) / (20 - 15)) * 100;
} elseif ($fixedBugsCount >= 10) {
    $level = 3;
    $levelTitle = "Glitch Hunter";
    $nextLevel = 15;
    $progress = (($fixedBugsCount - 10) / (15 - 10)) * 100;
} elseif ($fixedBugsCount >= 5) {
    $level = 2;
    $levelTitle = "Code Cleaner";
    $nextLevel = 10;
    $progress = (($fixedBugsCount - 5) / (10 - 5)) * 100;
} elseif ($fixedBugsCount >= 1) {
    $level = 1;
    $levelTitle = "Bug Cadet";
    $nextLevel = 5;
    $progress = (($fixedBugsCount - 1) / (5 - 1)) * 100;
} else {
    $nextLevel = 1;
    $progress = ($fixedBugsCount / 1) * 100;
}

$statusNote = $user['status_note'] ?? '';

$pageTitle = htmlspecialchars($user['full_name']) . "'s Profile - Neutron Bug Tracker";
include 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6">
        <a href="/tracker/index.php" class="inline-flex items-center text-slate-400 hover:text-white transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
        </a>
    </div>

    <div class="bg-slate-800 rounded-xl shadow-sm border border-slate-700 overflow-hidden mb-8">
        <!-- Banner -->
        <div class="relative h-48 sm:h-56 bg-slate-700 overflow-hidden group">
            <?php if (!empty($bannerImg)): ?>
                <img src="<?php echo htmlspecialchars($bannerImg); ?>" alt="Banner" class="w-full h-full object-cover opacity-75">
            <?php else: ?>
                <div class="w-full h-full bg-gradient-to-r from-slate-700 to-slate-600"></div>
            <?php endif; ?>
        </div>

        <!-- Profile Header Content -->
        <div class="px-6 pb-8 relative">
            <!-- Profile Picture & Status -->
            <div class="relative -mt-24 mb-4 inline-block group">
                <div class="w-40 h-40 rounded-full bg-slate-800 p-1.5 shadow-lg relative z-10">
                    <div class="w-full h-full rounded-full bg-slate-700 flex items-center justify-center overflow-hidden relative">
                        <?php if (!empty($profileImg)): ?>
                            <img src="<?php echo htmlspecialchars($profileImg); ?>" alt="<?php echo htmlspecialchars($user['full_name']); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <span class="text-4xl font-bold text-slate-500"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Status Note Bubble -->
                <?php if ($isOwnProfile || !empty($statusNote)): ?>
                    <div class="absolute top-8 left-full ml-4 z-20 w-max max-w-xs">
                        <div class="bg-slate-800 border border-slate-600 text-slate-300 px-4 py-2 rounded-2xl rounded-tl-none shadow-lg relative">
                            <?php if ($isOwnProfile): ?>
                                <div id="status-display" class="cursor-pointer hover:text-white transition-colors flex items-center gap-2" onclick="toggleStatusEdit()">
                                    <span id="status-text"><?php echo !empty($statusNote) ? htmlspecialchars($statusNote) : 'Set a status...'; ?></span>
                                    <i class="fas fa-pencil-alt text-xs text-slate-500 opacity-0 group-hover:opacity-100 transition-opacity"></i>
                                </div>
                                <div id="status-edit" class="hidden">
                                    <input type="text" id="status-input" 
                                           class="bg-slate-900 border border-slate-600 text-white text-sm rounded px-2 py-1 w-full focus:ring-1 focus:ring-lime-500 outline-none"
                                           value="<?php echo htmlspecialchars($statusNote); ?>"
                                           placeholder="What's on your mind?"
                                           maxlength="255"
                                           onblur="saveStatus()"
                                           onkeydown="if(event.key === 'Enter') saveStatus()">
                                </div>
                            <?php else: ?>
                                <span class="text-sm"><?php echo htmlspecialchars($statusNote); ?></span>
                            <?php endif; ?>
                            
                            <!-- Bubble Tail -->
                            <div class="absolute top-3 -left-2 w-4 h-4 bg-slate-800 border-b border-l border-slate-600 transform rotate-45"></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($isOwnProfile): ?>
            <script>
                function toggleStatusEdit() {
                    document.getElementById('status-display').classList.add('hidden');
                    const editDiv = document.getElementById('status-edit');
                    editDiv.classList.remove('hidden');
                    const input = document.getElementById('status-input');
                    input.focus();
                }

                function saveStatus() {
                    const input = document.getElementById('status-input');
                    const newStatus = input.value.trim();
                    
                    // Optimistic update
                    document.getElementById('status-text').textContent = newStatus || 'Set a status...';
                    document.getElementById('status-display').classList.remove('hidden');
                    document.getElementById('status-edit').classList.add('hidden');

                    fetch('/tracker/api/update_user_status.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'status=' + encodeURIComponent(newStatus)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            alert('Failed to update status');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                    });
                }
            </script>
            <?php endif; ?>

            <!-- User Info & Actions -->
            <div class="flex flex-col items-start gap-4">
                <div class="w-full">
                    <div class="flex items-center gap-2 mb-1">
                        <h1 class="text-2xl sm:text-3xl font-bold text-white truncate">
                            <?php echo htmlspecialchars($user['full_name']); ?>
                        </h1>
                        <?php if ($user['is_verified']): ?>
                            <i class="fas fa-check-circle text-blue-500 text-lg" title="Verified"></i>
                        <?php endif; ?>
                    </div>
                    
                    <p class="text-slate-400 font-medium mb-2">@<?php echo htmlspecialchars($user['username']); ?> 
                        <?php if ($user['is_admin']): ?>
                            <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-500/10 text-red-500 border border-red-500/20">
                                Admin
                            </span>
                        <?php endif; ?>
                        <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-lime-500/10 text-lime-500 border border-lime-500/20">
                            <?php echo $levelTitle; ?>
                        </span>
                    </p>

                    <!-- Level Progress Bar -->
                    <div class="w-full max-w-md mb-4">
                        <div class="flex justify-between text-xs text-slate-400 mb-1">
                            <span>Level <?php echo $level; ?></span>
                            <span><?php echo $fixedBugsCount; ?> / <?php echo $nextLevel; ?> Bugs</span>
                        </div>
                        <div class="w-full bg-slate-700 rounded-full h-2">
                            <div class="bg-lime-500 h-2 rounded-full transition-all duration-500" style="width: <?php echo $progress; ?>%"></div>
                        </div>
                    </div>

                    <?php if (!empty($userBio)): ?>
                        <p class="text-slate-300 text-sm mb-4 max-w-2xl leading-relaxed">
                            <?php echo nl2br(htmlspecialchars($userBio)); ?>
                        </p>
                    <?php endif; ?>

                    <!-- Stats Row (Small Cards) -->
                    <div class="flex flex-wrap gap-3 mb-4">
                        <div class="flex items-center gap-2 px-3 py-1.5 bg-slate-900/50 rounded-lg border border-slate-700">
                            <i class="fas fa-bug text-lime-500 text-sm"></i>
                            <span class="font-bold text-white text-sm"><?php echo count($bugs); ?></span>
                            <span class="text-xs text-slate-500 font-medium uppercase">Bugs</span>
                        </div>
                        <div class="flex items-center gap-2 px-3 py-1.5 bg-slate-900/50 rounded-lg border border-slate-700">
                            <i class="fas fa-comments text-blue-400 text-sm"></i>
                            <span class="font-bold text-white text-sm"><?php echo $commentCount; ?></span>
                            <span class="text-xs text-slate-500 font-medium uppercase">Comments</span>
                        </div>
                        <div class="flex items-center gap-2 px-3 py-1.5 bg-slate-900/50 rounded-lg border border-slate-700">
                            <i class="fas fa-heart text-pink-500 text-sm"></i>
                            <span class="font-bold text-white text-sm">
                                <?php
                                $totalVotes = 0;
                                foreach ($bugs as $bug) {
                                    $totalVotes += $bug['upvotes'] + $bug['downvotes'];
                                }
                                echo $totalVotes;
                                ?>
                            </span>
                            <span class="text-xs text-slate-500 font-medium uppercase">Votes</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 text-sm text-slate-500 mb-6">
                        <span class="flex items-center gap-1.5">
                            <i class="far fa-calendar-alt text-slate-600"></i> Joined <?php echo date('F Y', strtotime($user['created_at'])); ?>
                        </span>
                        <?php if ($user['last_login']): ?>
                            <span class="flex items-center gap-1.5">
                                <i class="far fa-clock text-slate-600"></i> Last seen <?php echo date('M j', strtotime($user['last_login'])); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap gap-3">
                        <?php if ($isOwnProfile): ?>
                            <a href="/tracker/edit_profile.php" class="inline-flex items-center px-6 py-2 bg-lime-500 text-slate-900 text-sm font-bold rounded-lg hover:bg-lime-600 transition-colors shadow-sm">
                                <i class="fas fa-edit mr-2"></i> Edit profile
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-slate-800 rounded-xl shadow-sm border border-slate-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-700">
            <h2 class="text-xl font-bold text-white">
                <i class="fas fa-bug mr-2 text-lime-500"></i>Bug Reports (<?php echo count($bugs); ?>)
            </h2>
        </div>

        <?php if (empty($bugs)): ?>
            <div class="p-12 text-center text-slate-500">
                <div class="w-16 h-16 bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-bug text-slate-500 text-2xl"></i>
                </div>
                <p>No public bug reports yet.</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-slate-700">
                <?php foreach ($bugs as $bug): ?>
                    <a href="/tracker/view_bug.php?id=<?php echo $bug['id']; ?>"
                       class="block px-6 py-4 hover:bg-slate-750 transition-colors group">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-2 mb-2">
                                    <span class="text-sm text-slate-400 font-medium">#<?php echo $bug['id']; ?></span>
                                    <span class="px-2 py-0.5 text-xs font-medium rounded"
                                          style="background-color: <?php echo $bug['category_color']; ?>20; color: <?php echo $bug['category_color']; ?>">
                                        <?php echo htmlspecialchars($bug['category_name']); ?>
                                    </span>
                                    <span class="px-2 py-0.5 text-xs font-medium rounded"
                                          style="background-color: <?php echo $bug['status_color']; ?>20; color: <?php echo $bug['status_color']; ?>">
                                        <?php echo htmlspecialchars($bug['status_name']); ?>
                                    </span>
                                </div>
                                <h3 class="text-lg font-semibold text-slate-200 group-hover:text-lime-400 transition-colors mb-1"><?php echo htmlspecialchars($bug['title']); ?></h3>
                                <p class="text-slate-400 text-sm line-clamp-2"><?php echo htmlspecialchars(substr($bug['description'], 0, 150)); ?>...</p>
                                <div class="flex items-center space-x-4 mt-2 text-sm text-slate-500">
                                    <span><i class="fas fa-clock mr-1"></i><?php echo date('M j, Y', strtotime($bug['created_at'])); ?></span>
                                    <span><i class="fas fa-comment mr-1"></i><?php echo $bug['comment_count']; ?> comments</span>
                                </div>
                            </div>
                            <div class="ml-4 flex flex-col items-center bg-slate-900 rounded-lg px-3 py-2 border border-slate-700">
                                <i class="fas fa-arrow-up text-lime-500 text-xs"></i>
                                <span class="font-bold text-lg text-white"><?php echo $bug['upvotes'] - $bug['downvotes']; ?></span>
                                <i class="fas fa-arrow-down text-red-500 text-xs"></i>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
