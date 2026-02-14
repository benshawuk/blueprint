<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Server Error</title>
    <?= TAILWIND_CSS ?>
    <?= FONTS ?>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center">

    <div class="text-center px-4">
        <h1 class="text-8xl font-bold text-red-500 mb-4">500</h1>
        <h2 class="text-2xl font-semibold text-gray-800 mb-4">Something Went Wrong</h2>
        <p class="text-gray-500 mb-8 max-w-md mx-auto">
            An unexpected error has occurred. Please try again later.
        </p>
        <a href="/" class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white font-medium rounded-md hover:bg-indigo-700 transition-colors">
            Back to Home
        </a>
    </div>

</body>
</html>
