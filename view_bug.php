<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['reporter_logged_in']) && $_SESSION['reporter_logged_in'];

// Get bug ID from URL
$bugId = $_GET['id'] ?? null;

if (!$bugId || !is_numeric($bugId)) {
    header('Location: /tracker/index.php');
    exit;
}

$conn = getDBConnection();

// Get bug details
$sql = "SELECT b.*, c.name as category_name, c.color as category_color, 
               s.name as status_name, s.color as status_color
        FROM bugs b
        JOIN categories c ON b.category_id = c.id
        JOIN statuses s ON b.status_id = s.id
        WHERE b.id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $bugId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: /tracker/index.php');
    exit;
}

$bug = $result->fetch_assoc();

// Get vote counts
$upvotes = $conn->query("SELECT COUNT(*) as count FROM votes WHERE bug_id = $bugId AND vote_type = 'up'")->fetch_assoc()['count'];
$downvotes = $conn->query("SELECT COUNT(*) as count FROM votes WHERE bug_id = $bugId AND vote_type = 'down'")->fetch_assoc()['count'];

// Check user's vote (by reporter_id if logged in, otherwise by IP)
$userVote = null;
if ($isLoggedIn) {
    $voteCheck = $conn->prepare("SELECT vote_type FROM votes WHERE bug_id = ? AND reporter_id = ?");
    $voteCheck->bind_param("ii", $bugId, $_SESSION['reporter_id']);
} else {
    $userIp = $_SERVER['REMOTE_ADDR'];
    $voteCheck = $conn->prepare("SELECT vote_type FROM votes WHERE bug_id = ? AND voter_ip = ? AND reporter_id IS NULL");
    $voteCheck->bind_param("is", $bugId, $userIp);
}
$voteCheck->execute();
$userVoteResult = $voteCheck->get_result();
$userVote = $userVoteResult->num_rows > 0 ? $userVoteResult->fetch_assoc()['vote_type'] : null;

// Get comments with reporter details
$commentsResult = $conn->query("
    SELECT c.*, 
           r.full_name as reporter_name, 
           r.username as reporter_username,
           r.profile_img as reporter_profile_img,
           r.is_admin as reporter_is_admin,
           r.is_verified as reporter_is_verified,
           r.is_banned as reporter_is_banned
    FROM comments c 
    LEFT JOIN reporters r ON c.reporter_id = r.id 
    WHERE c.bug_id = $bugId 
    ORDER BY c.created_at ASC
");
$comments = $commentsResult->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Bug #$bugId - " . htmlspecialchars($bug['title']) . " - Neutron Bug Tracker";
include 'includes/header.php';
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Back Button -->
    <div class="mb-6">
        <a href="/tracker/index.php" class="inline-flex items-center text-slate-400 hover:text-white transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
        </a>
    </div>

    <!-- Bug Details Card -->
    <div class="bg-slate-800 rounded-xl border border-slate-700 shadow-sm overflow-hidden mb-6">
        <!-- Header -->
        <div class="p-6 border-b border-slate-700">
            <div class="flex items-start justify-between mb-4">
                <div class="flex-1">
                    <div class="flex items-center space-x-3 mb-3">
                        <span class="text-sm text-slate-400 font-medium">#<?php echo $bug['id']; ?></span>
                        <span class="px-3 py-1 text-xs font-medium rounded-full" 
                              style="background-color: <?php echo $bug['category_color']; ?>20; color: <?php echo $bug['category_color']; ?>">
                            <?php echo htmlspecialchars($bug['category_name']); ?>
                        </span>
                        <span class="px-3 py-1 text-xs font-medium rounded-full" 
                              style="background-color: <?php echo $bug['status_color']; ?>20; color: <?php echo $bug['status_color']; ?>">
                            <?php echo htmlspecialchars($bug['status_name']); ?>
                        </span>
                        <?php
                        $priorityColors = [
                            'Low' => 'bg-slate-700 text-slate-300',
                            'Medium' => 'bg-yellow-500/10 text-yellow-500',
                            'High' => 'bg-orange-500/10 text-orange-500',
                            'Critical' => 'bg-red-500/10 text-red-500'
                        ];
                        ?>
                        <span class="px-3 py-1 text-xs font-medium rounded-full <?php echo $priorityColors[$bug['priority']]; ?>">
                            <?php echo $bug['priority']; ?>
                        </span>
                    </div>
                    <h1 class="text-3xl font-bold text-white mb-2"><?php echo htmlspecialchars($bug['title']); ?></h1>
                </div>

                <!-- Voting Section -->
                <div class="flex flex-col items-center bg-slate-900 rounded-lg p-4 ml-4 border border-slate-700">
                    <button onclick="vote(<?php echo $bugId; ?>, 'up')" 
                            class="vote-btn px-4 py-2 rounded-lg transition-all transform hover:scale-110 <?php echo $userVote === 'up' ? 'bg-lime-500 text-slate-900 shadow-lg' : 'bg-slate-800 text-slate-400 hover:bg-slate-700 hover:text-lime-400'; ?>">
                        <i class="fas fa-chevron-up text-xl"></i>
                    </button>
                    <div class="my-2 text-center">
                        <div class="text-xs text-slate-500 mb-1">
                            <span id="upvote-count" class="font-semibold text-lime-500"><?php echo $upvotes; ?></span> 
                            / 
                            <span id="downvote-count" class="font-semibold text-red-500"><?php echo $downvotes; ?></span>
                        </div>
                        <span class="text-2xl font-bold <?php echo ($upvotes - $downvotes) > 0 ? 'text-lime-500' : (($upvotes - $downvotes) < 0 ? 'text-red-500' : 'text-slate-500'); ?>" 
                              id="vote-count">
                            <?php echo ($upvotes - $downvotes) >= 0 ? '+' : ''; ?><?php echo $upvotes - $downvotes; ?>
                        </span>
                    </div>
                    <button onclick="vote(<?php echo $bugId; ?>, 'down')" 
                            class="vote-btn px-4 py-2 rounded-lg transition-all transform hover:scale-110 <?php echo $userVote === 'down' ? 'bg-red-500 text-white shadow-lg' : 'bg-slate-800 text-slate-400 hover:bg-slate-700 hover:text-red-400'; ?>">
                        <i class="fas fa-chevron-down text-xl"></i>
                    </button>
                </div>
            </div>

            <!-- Reporter Info -->
            <div class="flex items-center space-x-4 text-sm text-slate-400 mb-4">
                <span><i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($bug['reporter_name']); ?></span>
                <span><i class="fas fa-clock mr-1"></i><?php echo date('F j, Y \a\t g:i A', strtotime($bug['created_at'])); ?></span>
            </div>

            <?php if ($bug['version'] || $bug['environment']): ?>
                <div class="flex items-center space-x-4 text-sm text-slate-400">
                    <?php if ($bug['version']): ?>
                        <span><i class="fas fa-code-branch mr-1"></i>Version <?php echo htmlspecialchars($bug['version']); ?></span>
                    <?php endif; ?>
                    <?php if ($bug['environment']): ?>
                        <span><i class="fas fa-desktop mr-1"></i><?php echo htmlspecialchars($bug['environment']); ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Description -->
        <div class="p-6">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-semibold text-white">Description</h2>
                <?php if ($isLoggedIn && $bug['reporter_id'] == $_SESSION['reporter_id']): ?>
                    <button onclick="toggleEditDescription()" class="text-sm text-lime-500 hover:text-lime-400 font-medium transition-colors">
                        <i class="fas fa-edit mr-1"></i>Edit
                    </button>
                <?php endif; ?>
            </div>
            
            <!-- View Mode -->
            <div id="description-view" class="prose prose-invert max-w-none text-slate-300">
                <div id="rendered-description"></div>
                <script type="application/json" id="raw-description-json"><?php echo json_encode($bug['description']); ?></script>
            </div>

            <!-- Edit Mode -->
            <div id="description-edit" class="hidden">
                <textarea id="edit-description-input" rows="10" class="w-full p-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 mb-3 font-mono text-sm text-slate-200 placeholder-slate-500"><?php echo htmlspecialchars($bug['description']); ?></textarea>
                <div class="flex justify-end gap-2">
                    <button onclick="toggleEditDescription()" class="px-4 py-2 text-slate-400 hover:bg-slate-700 rounded-lg font-medium transition-colors">Cancel</button>
                    <button onclick="saveDescription(<?php echo $bugId; ?>)" class="px-4 py-2 bg-lime-500 text-slate-900 rounded-lg font-bold hover:bg-lime-600 transition-colors">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Comments Section -->
    <div class="bg-slate-800 rounded-xl border border-slate-700 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-700">
            <h2 class="text-xl font-semibold text-white flex items-center">
                <i class="fas fa-comments mr-2 text-blue-500"></i>
                Discussion (<?php echo count($comments); ?>)
            </h2>
        </div>

        <!-- Comments List -->
        <div class="divide-y divide-slate-700" id="comments-list">
            <?php if (empty($comments)): ?>
                <div class="p-8 text-center text-slate-500">
                    <i class="fas fa-comment-slash text-4xl mb-3"></i>
                    <p>No comments yet. Be the first to comment!</p>
                </div>
            <?php else: ?>
                <?php 
                // Build comment tree
                function buildCommentTree($comments, $parentId = null) {
                    $branch = [];
                    foreach ($comments as $comment) {
                        if ($comment['parent_id'] == $parentId) {
                            $children = buildCommentTree($comments, $comment['id']);
                            if ($children) {
                                $comment['children'] = $children;
                            }
                            $branch[] = $comment;
                        }
                    }
                    return $branch;
                }
                
/**
 * Reddit-Style Comment Rendering Function
 * Replace the renderComment function in view_bug.php (around line 220-327)
 * with this improved version
 */

function renderComment($comment, $bugId, $isLoggedIn, $bugReporterId, $depth = 0) {
    $isBanned = !empty($comment['reporter_is_banned']);
    $name = $isBanned ? 'Deleted User' : ($comment['reporter_name'] ?? ($comment['commenter_name'] ?? 'Anonymous'));
    $username = $isBanned ? null : ($comment['reporter_username'] ?? null);
    $profileImg = $isBanned ? null : ($comment['reporter_profile_img'] ?? null);
    $isAdminFlag = $isBanned ? false : (!empty($comment['is_admin']) || !empty($comment['reporter_is_admin']));
    $isVerified = $isBanned ? false : (!empty($comment['is_verified']) || !empty($comment['reporter_is_verified']));
    
    // Get like count
    $conn = getDBConnection();
    $likeCount = $conn->query("SELECT COUNT(*) as count FROM comment_likes WHERE comment_id = {$comment['id']}")->fetch_assoc()['count'];
    
    // Container with left border for threading (Reddit-style)
    $marginLeft = $depth > 0 ? 'ml-6' : '';
    $borderLeft = $depth > 0 ? 'border-l-2 border-slate-700 pl-4' : '';
    
    echo "<div class='comment-block {$marginLeft} mb-4'>";
    
    // Card container
    echo "<div class='bg-slate-800/50 rounded-lg p-4 border border-slate-700/50 hover:border-slate-600 transition-colors'>";
        echo "<div class='flex gap-3'>";
            // Left side: Avatar
            echo "<div class='flex-shrink-0'>";
                if ($profileImg) {
                    $safeImg = htmlspecialchars($profileImg);
                    $safeAlt = htmlspecialchars($name);
                    echo "<img src='{$safeImg}' alt='{$safeAlt}' class='w-8 h-8 rounded-full object-cover'>";
                } else {
                    echo "<div class='w-8 h-8 rounded-full bg-slate-700 flex items-center justify-center text-slate-400 font-bold text-xs'>";
                    echo strtoupper(substr($name, 0, 1));
                    echo "</div>";
                }
            echo "</div>";

            // Right side: Content
            echo "<div class='flex-1 min-w-0'>";
                // Header
                echo "<div class='flex items-center flex-wrap gap-2 text-sm mb-2'>";
                    if ($comment['reporter_id']) {
                        echo "<a href='/tracker/user.php?id=" . $comment['reporter_id'] . "' class='font-semibold text-white hover:text-lime-400 transition-colors'>" . htmlspecialchars($name) . "</a>";
                    } else {
                        echo "<span class='font-semibold text-white'>" . htmlspecialchars($name) . "</span>";
                    }
                    
                    // Badges
                    if ($isAdminFlag) {
                        echo "<span class='bg-red-500/10 text-red-400 text-[10px] px-2 py-0.5 rounded-full font-bold border border-red-500/20'>MOD</span>";
                    }
                    
                    if ($comment['reporter_id'] == $bugReporterId) {
                        echo "<span class='bg-blue-500/10 text-blue-400 text-[10px] px-2 py-0.5 rounded-full font-bold border border-blue-500/20'>OP</span>"; 
                    }

                    if ($isVerified) {
                        echo "<i class='fas fa-check-circle text-blue-400 text-xs' title='Verified'></i>";
                    }
                    
                    echo "<span class='text-slate-600'>•</span>";
                    echo "<span class='text-xs text-slate-500'>" . date('M j, Y', strtotime($comment['created_at'])) . "</span>";
                echo "</div>";

                // Collapsible Content Wrapper
                echo "<div id='thread-content-{$comment['id']}'>";
                    // Body
                    echo "<div class='text-sm text-slate-300 leading-relaxed mb-3'>";
                        echo nl2br(htmlspecialchars($comment['comment']));
                    echo "</div>";

                    // Actions
                    echo "<div class='flex items-center gap-4 text-xs font-semibold'>";
                        // Vote/Like
                        echo "<button onclick='likeComment({$comment['id']})' class='flex items-center gap-1.5 text-slate-500 hover:text-orange-400 transition-colors'>";
                            echo "<i class='fas fa-arrow-up'></i>"; 
                            echo "<span id='like-count-{$comment['id']}'>{$likeCount}</span>";
                        echo "</button>";
                        
                        // Reply
                        echo "<button onclick='toggleReply({$comment['id']})' class='flex items-center gap-1.5 text-slate-500 hover:text-lime-400 transition-colors'>";
                            echo "<i class='fas fa-reply'></i>";
                            echo "Reply";
                        echo "</button>";

                    // Reply Form
                    echo "<div id='reply-form-{$comment['id']}' class='hidden mt-4'>";
                        echo "<div class='bg-slate-900 rounded-lg p-3 border border-slate-700'>";
                            echo "<textarea id='reply-text-{$comment['id']}' rows='3' class='w-full p-3 text-sm bg-slate-800 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 resize-none placeholder-slate-500' placeholder='Write a reply...'></textarea>";
                            echo "<div class='flex justify-end gap-2 mt-2'>";
                                echo "<button onclick='toggleReply({$comment['id']})' class='px-3 py-1.5 text-slate-400 font-medium hover:bg-slate-700 rounded-lg text-xs transition-colors'>Cancel</button>";
                                echo "<button onclick='submitReply({$comment['id']}, {$bugId})' class='px-4 py-1.5 bg-lime-500 hover:bg-lime-600 text-slate-900 rounded-lg font-bold text-xs transition-colors'>Reply</button>";
                            echo "</div>";
                        echo "</div>";
                    echo "</div>";
                echo "</div>"; // End Collapsible Wrapper
            echo "</div>"; // End Right side
        echo "</div>"; // End Flex
    echo "</div>"; // End Card
    
    // Children (Nested with left border)
    if (isset($comment['children']) && !empty($comment['children'])) {
        echo "<div class='mt-2 {$borderLeft}'>"; 
        foreach ($comment['children'] as $child) {
            renderComment($child, $bugId, $isLoggedIn, $bugReporterId, $depth + 1);
        }
        echo "</div>";
    }
    
    echo "</div>"; // End Comment Block
}
                
                $commentTree = buildCommentTree($comments);
                foreach ($commentTree as $comment) {
                    renderComment($comment, $bugId, $isLoggedIn, $bug['reporter_id']);
                }
                ?>
            <?php endif; ?>
        </div>

        <!-- Add Comment Form -->
        <div class="p-6 bg-slate-800 border-t border-slate-700">
            <div class="flex items-center justify-between mb-5">
                <div class="flex items-center gap-3">
                    <?php if ($isLoggedIn): ?>
                        <?php
                        $sessionProfileImg = $_SESSION['reporter_profile_img'] ?? null;
                        $sessionInitial = $_SESSION['reporter_initial'] ?? strtoupper(substr($_SESSION['reporter_name'] ?? ($_SESSION['reporter_username'] ?? 'U'), 0, 1));
                        ?>
                        <?php if ($sessionProfileImg): ?>
                            <img src="<?php echo htmlspecialchars($sessionProfileImg); ?>" alt="<?php echo htmlspecialchars($_SESSION['reporter_name']); ?>" class="w-12 h-12 rounded-full object-cover border border-slate-600 shadow-md">
                        <?php else: ?>
                            <div class="user-avatar w-12 h-12 rounded-full bg-gradient-to-br from-lime-400 to-blue-500 flex items-center justify-center text-slate-900 font-bold text-lg shadow-md">
                                <?php echo htmlspecialchars($sessionInitial); ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <p class="font-bold text-white"><?php echo htmlspecialchars($_SESSION['reporter_name']); ?></p>
                            <p class="text-xs text-slate-400">@<?php echo htmlspecialchars($_SESSION['reporter_username']); ?></p>
                        </div>
                    <?php else: ?>
                        <div class="w-12 h-12 rounded-full bg-slate-700 flex items-center justify-center text-slate-400 font-bold text-lg shadow-md">
                            <i class="fas fa-user-secret"></i>
                        </div>
                        <div>
                            <p class="font-bold text-slate-300">Anonymous</p>
                            <p class="text-xs text-slate-500">Commenting as guest</p>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if (!$isLoggedIn): ?>
                    <div class="flex gap-2">
                        <a href="/tracker/login.php" class="text-xs px-3 py-1.5 bg-slate-700 hover:bg-slate-600 text-slate-200 rounded-lg font-medium transition-all">
                            Sign In
                        </a>
                        <a href="/tracker/register.php" class="text-xs px-3 py-1.5 bg-lime-500 hover:bg-lime-600 text-slate-900 rounded-lg font-bold shadow-md transition-all">
                            Sign Up
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            
            <form id="comment-form" class="space-y-4">
                <input type="hidden" name="bug_id" value="<?php echo $bugId; ?>">

                <div class="relative">
                    <textarea id="comment" name="comment" required rows="4"
                              class="w-full px-4 py-3.5 text-sm bg-slate-900 border border-slate-700 rounded-xl focus:border-lime-500 focus:ring-1 focus:ring-lime-500 text-slate-200 resize-none transition-all placeholder-slate-500"
                              placeholder="<?php echo $isLoggedIn ? 'Share your thoughts...' : 'Comment anonymously...'; ?>"></textarea>
                </div>

                <div class="flex items-center justify-between">
                    <p class="text-xs text-slate-500">
                        <?php if (!$isLoggedIn): ?>
                            <i class="fas fa-info-circle mr-1"></i>Your comment will be posted anonymously
                        <?php endif; ?>
                    </p>
                    <button type="submit" class="flex items-center gap-2 bg-lime-500 hover:bg-lime-600 text-slate-900 px-6 py-3 rounded-xl font-bold text-sm shadow-lg transition-all transform hover:scale-105 hover:shadow-xl">
                        <i class="fas fa-paper-plane"></i>
                        Post Comment
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Share Section -->
    <div class="mt-6 bg-slate-800 rounded-xl border border-slate-700 shadow-sm p-6">
        <h3 class="text-lg font-semibold text-white mb-3">Share this Bug Report</h3>
        <div class="flex items-center space-x-3">
            <input type="text" readonly 
                   value="<?php echo 'http://' . $_SERVER['HTTP_HOST'] . '/tracker/view_bug.php?id=' . $bugId; ?>"
                   class="flex-1 px-4 py-2 border border-slate-700 rounded-lg bg-slate-900 text-slate-400 font-mono text-sm"
                   id="share-url">
            <button onclick="copyUrl()" class="bg-slate-700 hover:bg-slate-600 text-white px-6 py-2 rounded-lg font-medium transition-colors">
                <i class="fas fa-copy mr-2"></i>Copy Link
            </button>
        </div>
    </div>
</div>

<script>
function vote(bugId, voteType) {
    fetch('/tracker/api/vote.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({bug_id: bugId, vote_type: voteType})
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update vote counts dynamically
            document.getElementById('upvote-count').textContent = data.upvotes;
            document.getElementById('downvote-count').textContent = data.downvotes;
            
            // Update button states
            const upBtn = document.querySelector('[onclick*="vote"][onclick*="up"]');
            const downBtn = document.querySelector('[onclick*="vote"][onclick*="down"]');
            
            // Reset both buttons
            upBtn.className = 'vote-btn px-4 py-2 rounded-lg transition-all transform hover:scale-110 bg-slate-800 text-slate-400 hover:bg-slate-700 hover:text-lime-400';
            downBtn.className = 'vote-btn px-4 py-2 rounded-lg transition-all transform hover:scale-110 bg-slate-800 text-slate-400 hover:bg-slate-700 hover:text-red-400';
            
            // Apply active state
            if (data.userVote === 'up') {
                upBtn.className = 'vote-btn px-4 py-2 rounded-lg transition-all transform hover:scale-110 bg-lime-500 text-slate-900 shadow-lg';
            } else if (data.userVote === 'down') {
                downBtn.className = 'vote-btn px-4 py-2 rounded-lg transition-all transform hover:scale-110 bg-red-500 text-white shadow-lg';
            }
            
            // Update total vote count
            const netVotes = data.upvotes - data.downvotes;
            const voteCountEl = document.getElementById('vote-count');
            voteCountEl.textContent = (netVotes >= 0 ? '+' : '') + netVotes;
            
            // Update color based on net votes
            voteCountEl.className = 'text-2xl font-bold ' + 
                (netVotes > 0 ? 'text-lime-500' : (netVotes < 0 ? 'text-red-500' : 'text-slate-500'));
            
            showAlert(data.message, 'success');
        } else {
            showAlert(data.message || 'Failed to vote', 'error');
        }
    })
    .catch(error => {
        showAlert('An error occurred', 'error');
    });
}

document.getElementById('comment-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const comment = document.getElementById('comment').value;
    const bugId = document.querySelector('input[name="bug_id"]').value;
    
    const data = {
        bug_id: bugId,
        comment: comment,
        reporter_id: <?php echo $isLoggedIn ? $_SESSION['reporter_id'] : 'null'; ?>
    };
    
    fetch('api/add_comment.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('✓ Comment posted successfully!', 'success');
            document.getElementById('comment').value = '';
            setTimeout(() => location.reload(), 1500);
        } else {
            showAlert(data.message || 'Failed to post comment', 'error');
        }
    })
    .catch(error => {
        showAlert('An error occurred', 'error');
    });
});

function toggleThread(commentId) {
    const content = document.getElementById('thread-content-' + commentId);
    const button = document.querySelector(`button[onclick="toggleThread(${commentId})"]`);
    
    if (content.classList.contains('hidden')) {
        content.classList.remove('hidden');
        button.innerHTML = '<i class="fas fa-minus text-xs"></i>';
    } else {
        content.classList.add('hidden');
        button.innerHTML = '<i class="fas fa-plus text-xs"></i>';
    }
}

function toggleReply(commentId) {
    const replyForm = document.getElementById('reply-form-' + commentId);
    replyForm.classList.toggle('hidden');
}

function submitReply(commentId, bugId) {
    const replyText = document.getElementById('reply-text-' + commentId).value;
    if (!replyText.trim()) {
        showAlert('Please enter a reply', 'error');
        return;
    }
    
    const data = {
        bug_id: bugId,
        parent_id: commentId,
        comment: replyText,
        reporter_id: <?php echo $isLoggedIn ? $_SESSION['reporter_id'] : 'null'; ?>
    };
    
    fetch('api/add_comment.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('✓ Reply posted!', 'success');
            document.getElementById('reply-text-' + commentId).value = '';
            toggleReply(commentId);
            setTimeout(() => location.reload(), 1500);
        } else {
            showAlert(data.message || 'Failed to post reply', 'error');
        }
    })
    .catch(error => {
        showAlert('An error occurred', 'error');
    });
}

function likeComment(commentId) {
    fetch('api/like_comment.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            comment_id: commentId,
            reporter_id: <?php echo $isLoggedIn ? $_SESSION['reporter_id'] : 'null'; ?>
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('like-count-' + commentId).textContent = data.likeCount;
            showAlert(data.liked ? '❤️ Liked!' : '🤍 Unliked', 'success');
        } else {
            showAlert(data.message || 'Failed to like', 'error');
        }
    })
    .catch(error => {
        showAlert('An error occurred', 'error');
    });
}

function copyUrl() {
    const urlInput = document.getElementById('share-url');
    urlInput.select();
    document.execCommand('copy');
    showAlert('Link copied to clipboard!', 'success');
}

function showAlert(message, type) {
    const alertDiv = document.createElement('div');
    const bgColor = type === 'success' ? 'bg-lime-500 text-slate-900' : 'bg-red-500 text-white';
    alertDiv.className = `fixed top-4 right-4 ${bgColor} px-6 py-3 rounded-lg shadow-lg z-50 transition-opacity duration-500 font-medium`;
    alertDiv.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} mr-2"></i>
            <span>${message}</span>
        </div>
    `;
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.style.opacity = '0';
        setTimeout(() => alertDiv.remove(), 500);
    }, 3000);
}



// Edit Description Functions
function toggleEditDescription() {
    const viewMode = document.getElementById('description-view');
    const editMode = document.getElementById('description-edit');
    
    if (viewMode.classList.contains('hidden')) {
        viewMode.classList.remove('hidden');
        editMode.classList.add('hidden');
    } else {
        viewMode.classList.add('hidden');
        editMode.classList.remove('hidden');
    }
}

function saveDescription(bugId) {
    const newDescription = document.getElementById('edit-description-input').value;

    fetch('api/update_bug_description.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            bug_id: bugId,
            description: newDescription
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update raw and rendered description
            document.getElementById('rendered-description').innerHTML = DOMPurify.sanitize(marked.parse(newDescription));

            toggleEditDescription();
            showAlert('Description updated successfully!', 'success');
        } else {
            showAlert(data.message || 'Failed to update description', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('An error occurred while saving', 'error');
    });
}
</script>

<!-- Markdown Libraries -->
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.0.6/purify.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">

<script>
// Configure marked
marked.setOptions({
    breaks: true,
    gfm: true,
    highlight: function(code, lang) {
        if (lang && hljs.getLanguage(lang)) {
            try {
                return hljs.highlight(code, { language: lang }).value;
            } catch (err) {}
        }
        return hljs.highlightAuto(code).value;
    }
});

// Render markdown on page load
document.addEventListener('DOMContentLoaded', function() {
    const rawDescElement = document.getElementById('raw-description-json');
    if (rawDescElement) {
        const rawDesc = JSON.parse(rawDescElement.textContent);
        const renderedDesc = DOMPurify.sanitize(marked.parse(rawDesc));
        document.getElementById('rendered-description').innerHTML = renderedDesc;
    }
});
</script>
<?php
$conn->close();
include 'includes/footer.php';
?>
