<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($data->title) ? htmlspecialchars($data->title) . ' | ' : '' ?><?= SITENAME ?></title>
    <?= TAILWIND_CSS ?>
    <?= HTMX ?>
    <?= FONTS ?>
    <link rel="stylesheet" href="/css/app.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col"<?= HTMX_BOOST ? ' hx-boost="true"' : '' ?>>

    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="/" class="text-xl font-bold text-indigo-600 hover:text-indigo-700">
                        BluePrint
                    </a>
                </div>
                <div class="flex items-center space-x-8">
                    <a href="/" class="text-gray-600 hover:text-gray-900 text-sm font-medium">Home</a>
                    <a href="/home/about" class="text-gray-600 hover:text-gray-900 text-sm font-medium">About</a>
                    <a href="/api" hx-boost="false" class="text-gray-600 hover:text-gray-900 text-sm font-medium">API</a>
                    <a href="/admin" hx-boost="false" class="text-gray-600 hover:text-gray-900 text-sm font-medium">Admin</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-grow">
