<?php require_once APPROOT . '/Views/admin/components/navbar.php'; ?>

<div class="max-w-7xl mx-auto px-6 lg:px-8 py-8">

    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
        <p class="text-sm text-gray-500 mt-1">Overview of your application data</p>
    </div>

    <!-- Stats Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8" id="statsRow">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5 hover:-translate-y-0.5 transition-transform">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center mr-3">
                    <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">Total Items</p>
                    <p class="text-2xl font-bold text-gray-900" id="statTotal">-</p>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5 hover:-translate-y-0.5 transition-transform">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center mr-3">
                    <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">Active</p>
                    <p class="text-2xl font-bold text-gray-900" id="statActive">-</p>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5 hover:-translate-y-0.5 transition-transform">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-amber-50 rounded-lg flex items-center justify-center mr-3">
                    <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">Draft</p>
                    <p class="text-2xl font-bold text-gray-900" id="statDraft">-</p>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5 hover:-translate-y-0.5 transition-transform">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-red-50 rounded-lg flex items-center justify-center mr-3">
                    <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">Inactive</p>
                    <p class="text-2xl font-bold text-gray-900" id="statInactive">-</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-base font-semibold text-gray-900">Items</h2>
        </div>
        <div class="p-6">
            <table id="itemsTable" class="display" style="width:100%">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Status</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

</div>

<script>
$(document).ready(function() {

    function escapeHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    $('#itemsTable').DataTable({
        ajax: {
            url: '/api/items',
            dataSrc: 'data'
        },
        columns: [
            { data: 'id', width: '60px', render: $.fn.dataTable.render.text() },
            { data: 'title', render: $.fn.dataTable.render.text() },
            { data: 'description', render: $.fn.dataTable.render.text() },
            {
                data: 'status',
                width: '100px',
                render: function(data) {
                    var safe = escapeHtml(data);
                    var colors = {
                        'active': 'bg-green-100 text-green-700',
                        'inactive': 'bg-gray-100 text-gray-600',
                        'draft': 'bg-amber-100 text-amber-700'
                    };
                    var cls = colors[data] || 'bg-gray-100 text-gray-600';
                    return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ' + cls + '">' +
                           safe.charAt(0).toUpperCase() + safe.slice(1) + '</span>';
                }
            }
        ],
        select: true,
        language: {
            emptyTable: 'No items found',
            search: '',
            searchPlaceholder: 'Search items...'
        },
        initComplete: function() {
            var data = this.api().data();
            var total = data.length;
            var active = data.filter(function(row) { return row.status === 'active'; }).length;
            var draft = data.filter(function(row) { return row.status === 'draft'; }).length;
            var inactive = data.filter(function(row) { return row.status === 'inactive'; }).length;

            $('#statTotal').text(total);
            $('#statActive').text(active);
            $('#statDraft').text(draft);
            $('#statInactive').text(inactive);
        }
    });

});
</script>
