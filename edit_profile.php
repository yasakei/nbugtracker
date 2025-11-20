<?php
session_start();
require_once 'config/database.php';

$conn = getDBConnection();

// Check if user is logged in as reporter
$currentReporterId = $_SESSION['reporter_id'] ?? null;
$isReporterLoggedIn = isset($_SESSION['reporter_logged_in']) && $_SESSION['reporter_logged_in'] === true && $currentReporterId !== null;

if (!$isReporterLoggedIn) {
    header('Location: /tracker/login.php');
    exit;
}

$userId = (int)$currentReporterId;

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM reporters WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header('Location: /tracker/index.php');
    exit;
}

$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $bio = trim($_POST['bio'] ?? '');

    if (empty($fullName)) {
        $errors[] = 'Full name is required';
    }

    if (empty($username)) {
        $errors[] = 'Username is required';
    } else {
        // Check if username already taken
        $stmt = $conn->prepare("SELECT id FROM reporters WHERE username = ? AND id != ?");
        $stmt->bind_param("si", $username, $userId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Username is already taken';
        }
    }

    if (empty($errors)) {
        $profileImg = $user['profile_img'];
        $bannerImg = $user['banner_img'];

        if (!empty($_FILES['profile_img']['name'])) {
            require_once 'includes/image_helper.php';
            $result = handleImageUpload($_FILES['profile_img'], 'uploads/profiles', 'profile', $userId, 400, 400, 90);
            if ($result) {
                $profileImg = $result;
            } else {
                $errors[] = 'Failed to upload profile image. Please use JPG, PNG, or GIF under 10MB.';
            }
        }

        if (!empty($_FILES['banner_img']['name'])) {
            require_once 'includes/image_helper.php';
            $result = handleImageUpload($_FILES['banner_img'], 'uploads/banners', 'banner', $userId, 1200, 400, 85);
            if ($result) {
                $bannerImg = $result;
            } else {
                $errors[] = 'Failed to upload banner image. Please use JPG, PNG, or GIF under 10MB.';
            }
        }

        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE reporters SET full_name = ?, username = ?, bio = ?, profile_img = ?, banner_img = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $fullName, $username, $bio, $profileImg, $bannerImg, $userId);

            if ($stmt->execute()) {
                $_SESSION['reporter_name'] = $fullName;
                $_SESSION['reporter_username'] = $username;
                $_SESSION['reporter_profile_img'] = $profileImg;
                $initialSource = !empty($fullName) ? $fullName : $username;
                $_SESSION['reporter_initial'] = strtoupper(substr($initialSource, 0, 1));
                $_SESSION['success'] = 'Profile updated successfully!';
                header('Location: /tracker/user.php?id=' . $userId);
                exit;
            } else {
                $errors[] = 'Failed to update profile. Please try again later.';
            }
        }
    }
}

$pageTitle = 'Edit Profile - Neutron Bug Tracker';
include 'includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="bg-slate-800 rounded-xl shadow-lg overflow-hidden border border-slate-700">
        <div class="p-6 border-b border-slate-700">
            <h1 class="text-2xl font-bold text-white">Edit Profile</h1>
            <p class="text-slate-400 text-sm mt-1">Update your personal details, profile picture, and banner.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="m-6 p-4 bg-red-500/10 border border-red-500/20 text-red-400 rounded-lg">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="m-6 p-4 bg-lime-500/10 border border-lime-500/20 text-lime-400 rounded-lg">
                <p><?php echo htmlspecialchars($_SESSION['success']); ?></p>
                <?php unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">Banner Image</label>
                <?php if (!empty($user['banner_img'])): ?>
                    <img src="<?php echo htmlspecialchars($user['banner_img']); ?>" alt="Current banner" class="w-full h-32 object-cover rounded-lg mb-2 border border-slate-700">
                <?php endif; ?>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-slate-700 border-dashed rounded-lg bg-slate-900/50">
                    <div class="space-y-1 text-center">
                        <div class="flex text-sm text-slate-400">
                            <label for="banner_img" class="relative cursor-pointer bg-slate-800 rounded-md font-medium text-lime-500 hover:text-lime-400 focus-within:outline-none px-3 py-1">
                                <span>Upload a file</span>
                                <input id="banner_img" name="banner_img" type="file" accept="image/*" class="sr-only">
                            </label>
                            <p class="pl-1">or drag and drop</p>
                        </div>
                        <p class="text-xs text-slate-500">Recommended: 1200x300px, Max 10MB. Animated GIFs supported!</p>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">Profile Image</label>
                <?php if (!empty($user['profile_img'])): ?>
                    <img src="<?php echo htmlspecialchars($user['profile_img']); ?>" alt="Current profile" class="w-24 h-24 rounded-full object-cover mb-2 border-2 border-slate-700">
                <?php endif; ?>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-slate-700 border-dashed rounded-lg bg-slate-900/50">
                    <div class="space-y-1 text-center">
                        <div class="flex text-sm text-slate-400">
                            <label for="profile_img" class="relative cursor-pointer bg-slate-800 rounded-md font-medium text-lime-500 hover:text-lime-400 focus-within:outline-none px-3 py-1">
                                <span>Upload a file</span>
                                <input id="profile_img" name="profile_img" type="file" accept="image/*" class="sr-only">
                            </label>
                            <p class="pl-1">or drag and drop</p>
                        </div>
                        <p class="text-xs text-slate-500">Recommended: 400x400px, Max 10MB. Animated GIFs supported!</p>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">Full Name</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required
                       class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required
                       class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">Bio</label>
                <textarea name="bio" rows="4" maxlength="500"
                          class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-lg focus:ring-2 focus:ring-lime-500 focus:border-lime-500 text-slate-200 placeholder-slate-500 transition-all resize-y"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                <p class="text-sm text-slate-500 mt-1">Maximum 500 characters</p>
            </div>

            <div class="flex flex-wrap gap-4 pt-4 border-t border-slate-700">
                <button type="submit" class="px-6 py-3 bg-lime-500 hover:bg-lime-600 text-slate-900 rounded-lg transition-all shadow-md font-bold">
                    <i class="fas fa-save mr-2"></i>Save Changes
                </button>
                <a href="/tracker/user.php?id=<?php echo $userId; ?>" class="px-6 py-3 bg-slate-700 hover:bg-slate-600 text-slate-200 rounded-lg transition-colors">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
