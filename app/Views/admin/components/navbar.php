<nav class="bg-gray-900">
    <div class="max-w-7xl mx-auto px-6 lg:px-8">
        <div class="flex justify-between h-14">
            <div class="flex items-center space-x-6">
                <a href="/admin/dashboard" class="flex items-center space-x-2">
                    <span class="text-white font-bold text-lg tracking-tight">BluePrint</span>
                    <span class="bg-indigo-500 text-white text-xs font-medium px-2 py-0.5 rounded">ADMIN</span>
                </a>
                <a href="/admin/dashboard" class="text-gray-300 hover:text-white text-sm font-medium transition-colors">Dashboard</a>
            </div>
            <div class="flex items-center space-x-4">
                <a href="/" target="_blank" class="text-gray-500 hover:text-gray-300 text-sm transition-colors">View Site &nearr;</a>
                <form method="post" action="/admin/logout" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($data->csrfToken ?? '') ?>">
                    <button type="submit" class="text-red-400 hover:text-red-300 text-sm font-medium transition-colors bg-transparent border-0 cursor-pointer p-0">Logout</button>
                </form>
            </div>
        </div>
    </div>
</nav>
