    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

        <!-- Hero Section -->
        <div class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-900 mb-4">Welcome to BluePrint</h1>
            <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                A lightweight PHP MVC micro-framework. This is a demo application showcasing the framework's features including routing, models, views, and more.
            </p>
        </div>

        <!-- Items Section -->
        <div class="mb-8">
            <h2 class="text-2xl font-semibold text-gray-800 mb-6">Demo Items</h2>

            <?php if (!empty($data->items)) : ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($data->items as $item) : ?>
                        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
                            <div class="flex items-start justify-between mb-3">
                                <h3 class="text-lg font-semibold text-gray-900">
                                    <?= htmlspecialchars($item->title) ?>
                                </h3>
                                <?php
                                    $statusColors = [
                                        'active' => 'bg-green-100 text-green-800',
                                        'inactive' => 'bg-gray-100 text-gray-800',
                                        'draft' => 'bg-yellow-100 text-yellow-800',
                                    ];
                                    $statusClass = $statusColors[$item->status] ?? 'bg-gray-100 text-gray-800';
                                ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $statusClass ?>">
                                    <?= htmlspecialchars(ucfirst($item->status)) ?>
                                </span>
                            </div>
                            <p class="text-gray-600 text-sm">
                                <?= htmlspecialchars($item->description) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 text-center">
                    <p class="text-gray-500">No items found. Add some via the <a href="/admin" class="text-indigo-600 hover:text-indigo-700 font-medium">Admin Panel</a> or the API.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Info Section -->
        <div class="bg-indigo-50 rounded-lg p-8 mt-8">
            <h3 class="text-lg font-semibold text-indigo-900 mb-3">Getting Started</h3>
            <p class="text-indigo-700 mb-4">
                This demo app shows a simple CRUD workflow. Items can be managed through:
            </p>
            <ul class="list-disc list-inside text-indigo-700 space-y-1">
                <li>The <a href="/admin" class="font-medium underline">Admin Panel</a></li>
                <li>The <a href="/api" class="font-medium underline">REST API</a> at <code class="bg-indigo-100 px-1 rounded">/api/items</code></li>
            </ul>
        </div>

    </div>
