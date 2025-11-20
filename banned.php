<?php
session_start();

// Check if user is banned
if (!isset($_SESSION['reporter_is_banned']) || !$_SESSION['reporter_is_banned']) {
    header('Location: /tracker/index.php');
    exit;
}

$pageTitle = 'Account Suspended - Neutron Bug Tracker';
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
    <div class="max-w-md w-full text-center">
        <!-- Icon -->
        <div class="mb-8">
            <div class="w-24 h-24 bg-red-500/10 rounded-full flex items-center justify-center mx-auto mb-6 border-4 border-red-500/20">
                <i class="fas fa-user-slash text-red-500 text-5xl"></i>
            </div>
        </div>

        <!-- Message -->
        <div class="bg-slate-800 rounded-xl shadow-lg border border-slate-700 p-8">
            <h1 class="text-3xl font-bold text-white mb-4">Account Suspended</h1>
            <p class="text-slate-400 text-lg mb-6">
                Your account has been suspended by an administrator.
            </p>
            <p class="text-slate-500 text-sm mb-8">
                You no longer have access to submit bugs, post comments, or interact with the Neutron Bug Tracker.
            </p>
            
            <div class="bg-slate-900 rounded-lg p-4 border border-slate-700 mb-6">
                <p class="text-slate-400 text-sm">
                    <i class="fas fa-info-circle text-blue-400 mr-2"></i>
                    If you believe this is a mistake, please contact the administrators.
                </p>
            </div>

            <a href="/tracker/logout.php" class="inline-block w-full bg-red-500 hover:bg-red-600 text-white font-bold py-3 rounded-lg transition-all">
                <i class="fas fa-sign-out-alt mr-2"></i>Logout
            </a>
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
