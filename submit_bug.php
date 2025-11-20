<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';
$pageTitle = 'Report a Bug - Neutron Bug Tracker';

$conn = getDBConnection();
$success = false;
$error = '';

// Get categories (needed for both form display and webhook)
$categoriesResult = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $categoriesResult->fetch_all(MYSQLI_ASSOC);

// Check if user is logged in
$isLoggedIn = isset($_SESSION['reporter_logged_in']) && $_SESSION['reporter_logged_in'];
$reporterId = $isLoggedIn ? $_SESSION['reporter_id'] : null;
$submissionType = $_POST['submission_type'] ?? ($isLoggedIn ? 'authenticated' : 'anonymous');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = $_POST['category_id'] ?? '';
    $priority = $_POST['priority'] ?? 'Medium';
    $version = trim($_POST['version'] ?? '');
    $environment = trim($_POST['environment'] ?? '');
    
    $reporter_name = '';
    $reporter_email = '';
    $is_anonymous = 0;
    
    if ($submissionType === 'authenticated' && $isLoggedIn) {
        // Use logged-in user info
        $reporter_name = $_SESSION['reporter_name'];
        $reporter_email = $conn->query("SELECT email FROM reporters WHERE id = $reporterId")->fetch_assoc()['email'];
    } else {
        // Anonymous or not logged in
        $reporter_name = trim($_POST['reporter_name'] ?? 'Anonymous');
        $reporter_email = trim($_POST['reporter_email'] ?? 'anonymous@bugtracker.local');
        $is_anonymous = 1;
        $reporterId = null;
    }

    // Validation
    if (empty($title) || empty($description) || empty($category_id)) {
        $error = 'Please fill in all required fields.';
    } elseif (!$is_anonymous && !filter_var($reporter_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $sql = "INSERT INTO bugs (reporter_id, title, description, reporter_name, reporter_email, is_anonymous, category_id, priority, version, environment) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssssisss", $reporterId, $title, $description, $reporter_name, $reporter_email, $is_anonymous, $category_id, $priority, $version, $environment);
        
        
        if ($stmt->execute()) {
            $success = true;
            $bugId = $stmt->insert_id;
            
            // Get category name for the webhook
            $categoryName = '';
            foreach ($categories as $cat) {
                if ($cat['id'] == $category_id) {
                    $categoryName = $cat['name'];
                    break;
                }
            }
            
            // Store webhook data in session for client-side sending
            $_SESSION['pending_webhook'] = [
                'bugId' => $bugId,
                'title' => $title,
                'description' => $description,
                'reporterName' => $reporter_name,
                'reporterId' => $reporterId,
                'category' => $categoryName,
                'priority' => $priority,
                'version' => $version,
                'environment' => $environment,
                'isAnonymous' => $is_anonymous
            ];
        } else {
            $error = 'Failed to submit bug report. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">Report a Bug</h1>
        <p class="text-slate-400">Help us improve Neutron by reporting issues you encounter</p>
    </div>

    <?php if ($success): ?>
        <!-- Success Message -->
        <div class="bg-lime-500/10 border-l-4 border-lime-500 p-6 mb-6 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-lime-500 text-2xl mr-3"></i>
                <div>
                    <h3 class="text-lg font-semibold text-lime-500">Bug Report Submitted Successfully!</h3>
                    <p class="text-slate-300 mt-1">Your bug report #<?php echo $bugId; ?> has been recorded. We'll review it soon.</p>
                    <div class="mt-4 space-x-3">
                        <a href="/tracker/index.php" class="text-lime-500 hover:text-lime-400 font-medium transition-colors">
                            <i class="fas fa-arrow-left mr-1"></i>Back to Dashboard
                        </a>
                        <a href="/tracker/submit_bug.php" class="text-lime-500 hover:text-lime-400 font-medium transition-colors">
                            <i class="fas fa-plus mr-1"></i>Submit Another Bug
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Client-side Discord Webhook -->
        <?php if (isset($_SESSION['pending_webhook'])): ?>
        <script>
        (function() {
            const webhookData = <?php echo json_encode($_SESSION['pending_webhook']); ?>;
            <?php unset($_SESSION['pending_webhook']); ?>
            
            // Priority colors
            const priorityColors = {
                'Critical': 15158332,
                'High': 15105570,
                'Medium': 15844367,
                'Low': 9807270
            };
            
            // Truncate description
            let description = webhookData.description;
            if (description.length > 500) {
                description = description.substring(0, 497) + '...';
            }
            
            
            // Build URLs
            const bugUrl = window.location.origin + '/tracker/view_bug.php?id=' + webhookData.bugId;
            const userUrl = webhookData.reporterId ? window.location.origin + '/tracker/user.php?id=' + webhookData.reporterId : null;
            
            // Build embed
            const fields = [
                { 
                    name: '👤 Reporter', 
                    value: userUrl 
                        ? `[${webhookData.reporterName}](${userUrl})${webhookData.isAnonymous ? ' (Anonymous)' : ''}` 
                        : webhookData.reporterName + (webhookData.isAnonymous ? ' (Anonymous)' : ''), 
                    inline: true 
                },
                { 
                    name: '🆔 User ID', 
                    value: webhookData.reporterId ? '#' + webhookData.reporterId : 'Anonymous', 
                    inline: true 
                },
                { name: '📁 Category', value: webhookData.category, inline: true },
                { name: '⚠️ Priority', value: webhookData.priority, inline: true },
                { name: '🔗 Bug Link', value: `[View Bug #${webhookData.bugId}](${bugUrl})`, inline: false }
            ];
            
            if (webhookData.version) {
                fields.push({ name: '🔢 Version', value: webhookData.version, inline: true });
            }
            
            if (webhookData.environment) {
                fields.push({ name: '💻 Environment', value: webhookData.environment, inline: true });
            }
            
            const embed = {
                title: '🐛 New Bug Report #' + webhookData.bugId,
                description: '**' + webhookData.title + '**\n\n' + description,
                url: window.location.origin + '/tracker/view_bug.php?id=' + webhookData.bugId,
                color: priorityColors[webhookData.priority] || 3447003,
                fields: fields,
                footer: { text: 'Neutron Bug Tracker' },
                timestamp: new Date().toISOString()
            };
            
            // Send to Discord
            fetch('https://discord.com/api/webhooks/1419978348519493703/5KEPraXNDnkGc7dyQ8j_buq6Y26Kk288rQSZD2GHWwMvVgWdzTOBwswr21Aisw56nsDg', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ embeds: [embed] })
            }).catch(err => console.log('Discord webhook sent (or failed silently)'));
        })();
        </script>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <!-- Error Message -->
        <div class="bg-red-500/10 border-l-4 border-red-500 p-6 mb-6 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle text-red-500 text-2xl mr-3"></i>
                <div>
                    <h3 class="text-lg font-semibold text-red-500">Error</h3>
                    <p class="text-red-400 mt-1"><?php echo htmlspecialchars($error); ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Bug Report Form -->
    <div class="bg-slate-800 rounded-xl shadow-sm border border-slate-700 p-6 md:p-8">
        <?php if ($isLoggedIn): ?>
            <div class="mb-6 p-4 bg-slate-900 border border-slate-700 rounded-lg">
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-lime-500 text-slate-900 flex items-center justify-center font-bold mr-3">
                        <?php echo strtoupper(substr($_SESSION['reporter_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <p class="font-medium text-white">Reporting as <?php echo htmlspecialchars($_SESSION['reporter_name']); ?></p>
                        <p class="text-sm text-slate-400">Your bug report will be linked to your account</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="mb-6 p-4 bg-blue-500/10 border border-blue-500/20 rounded-lg">
                <p class="text-sm text-blue-400">
                    <i class="fas fa-info-circle mr-2"></i>
                    You're submitting anonymously. No account required!
                    <a href="/tracker/login.php" class="font-medium text-blue-300 hover:text-blue-200 underline">Login</a> or 
                    <a href="/tracker/register.php" class="font-medium text-blue-300 hover:text-blue-200 underline">Register</a> 
                    to track your bug reports.
                </p>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="submit_bug.php" class="space-y-4 md:space-y-6">
            <!-- Title -->
            <div>
                <label for="title" class="block text-sm font-medium text-slate-300 mb-2">
                    Bug Title <span class="text-red-500">*</span>
                </label>
                <input type="text" id="title" name="title" required
                       placeholder="Brief description of the issue"
                       class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                       value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
            </div>

            <!-- Description -->
            <div>
                <label for="description" class="block text-sm font-medium text-slate-300 mb-2">
                    Detailed Description <span class="text-red-500">*</span>
                </label>
                <textarea id="description" name="description" required rows="6"
                          placeholder="Provide detailed information about the bug, including steps to reproduce..."
                          class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all resize-y"
                ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                <p class="text-sm text-slate-500 mt-1">Please include steps to reproduce, expected behavior, and actual behavior.</p>
            </div>

            <!-- Reporter Information (optional for anonymous) -->
            <div id="reporter-info" class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6" <?php if ($isLoggedIn): ?>style="display:none;"<?php endif; ?>>
                <div>
                    <label for="reporter_name" class="block text-sm font-medium text-slate-300 mb-2">
                        Your Name <span class="text-slate-500 text-xs">(optional)</span>
                    </label>
                    <input type="text" id="reporter_name" name="reporter_name"
                           placeholder="Anonymous (leave blank for anonymous)"
                           class="w-full px-4 py-2 md:py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                           value="<?php echo htmlspecialchars($_POST['reporter_name'] ?? ''); ?>">
                </div>

                <div>
                    <label for="reporter_email" class="block text-sm font-medium text-slate-300 mb-2">
                        Your Email <span class="text-slate-500 text-xs">(optional)</span>
                    </label>
                    <input type="email" id="reporter_email" name="reporter_email"
                           placeholder="Leave blank for anonymous"
                           class="w-full px-4 py-2 md:py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                           value="<?php echo htmlspecialchars($_POST['reporter_email'] ?? ''); ?>">
                </div>
            </div>
            


            <!-- Category and Priority -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="category_id" class="block text-sm font-medium text-slate-300 mb-2">
                        Category <span class="text-red-500">*</span>
                    </label>
                    <select id="category_id" name="category_id" required
                            class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 transition-all">
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?> - <?php echo htmlspecialchars($cat['description']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="priority" class="block text-sm font-medium text-slate-300 mb-2">
                        Priority <span class="text-red-500">*</span>
                    </label>
                    <select id="priority" name="priority" required
                            class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 transition-all">
                        <option value="Low" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'Low') ? 'selected' : ''; ?>>Low</option>
                        <option value="Medium" <?php echo (!isset($_POST['priority']) || $_POST['priority'] == 'Medium') ? 'selected' : ''; ?>>Medium</option>
                        <option value="High" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'High') ? 'selected' : ''; ?>>High</option>
                        <option value="Critical" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'Critical') ? 'selected' : ''; ?>>Critical</option>
                    </select>
                </div>
            </div>

            <!-- Version and Environment -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="version" class="block text-sm font-medium text-slate-300 mb-2">
                        Neutron Version
                    </label>
                    <input type="text" id="version" name="version"
                           placeholder="e.g., 1.0.0"
                           class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                           value="<?php echo htmlspecialchars($_POST['version'] ?? ''); ?>">
                </div>

                <div>
                    <label for="environment" class="block text-sm font-medium text-slate-300 mb-2">
                        Environment
                    </label>
                    <input type="text" id="environment" name="environment"
                           placeholder="e.g., Windows 11, Ubuntu 22.04"
                           class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all"
                           value="<?php echo htmlspecialchars($_POST['environment'] ?? ''); ?>">
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex items-center justify-between pt-4">
                <a href="/tracker/index.php" class="text-slate-400 hover:text-white transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                </a>
                <button type="submit" class="bg-lime-500 hover:bg-lime-600 text-slate-900 px-8 py-3 rounded-lg font-bold transition-colors shadow-lg hover:shadow-lime-500/20">
                    <i class="fas fa-paper-plane mr-2"></i>Submit Bug Report
                </button>
            </div>
        </form>
    </div>

    <!-- Tips -->
    <div class="mt-8 bg-slate-800 border-l-4 border-blue-500 p-6 rounded-lg shadow-sm">
        <h3 class="text-lg font-semibold text-blue-400 mb-2">
            <i class="fas fa-lightbulb mr-2"></i>Tips for Reporting Bugs
        </h3>
        <ul class="list-disc list-inside text-slate-400 space-y-1">
            <li>Be specific and clear in your bug title</li>
            <li>Include steps to reproduce the issue</li>
            <li>Describe the expected vs. actual behavior</li>
            <li>Mention your Neutron version and operating system</li>
            <li>Include error messages or code snippets if applicable</li>
        </ul>
    </div>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>
