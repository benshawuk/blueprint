<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | <?= defined('ADMIN_SITENAME') ? ADMIN_SITENAME : 'Admin' ?></title>
    <?= TAILWIND_CSS ?>
    <?= FONTS ?>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">

    <div class="min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full mx-4">

        <!-- Logo/Brand -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-indigo-600">BluePrint</h1>
            <p class="text-gray-500 mt-2">Admin Panel</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white rounded-lg shadow-md p-8">

            <h2 class="text-xl font-semibold text-gray-800 mb-6">Sign In</h2>

            <?php if (!empty($data->loginAttempt)) : ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-4 text-sm">
                    <?= htmlspecialchars($data->loginAttempt) ?>
                </div>
            <?php endif; ?>

            <form action="/admin/login" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($data->csrfToken ?? '') ?>">

                <div class="mb-4">
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                    <input type="text" id="username" name="username" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                           placeholder="Enter your username">
                </div>

                <div class="mb-6">
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                           placeholder="Enter your password">
                </div>

                <button type="submit"
                        class="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 font-medium transition-colors">
                    Sign In
                </button>

            </form>
        </div>

        <p class="text-center text-gray-400 text-xs mt-6">
            Powered by BluePrint v<?= FW_VERS ?>
        </p>

    </div>
    </div>

</body>
</html>
