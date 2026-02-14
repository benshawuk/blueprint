<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($data->title) ? htmlspecialchars($data->title) . ' | ' : '' ?><?= defined('ADMIN_SITENAME') ? ADMIN_SITENAME : 'Admin' ?></title>
    <?= TAILWIND_CSS ?>
    <?= FONTS ?>
    <?= ADMIN_CSS ?>
    <?= ADMIN_JS ?>
    <style>
        body { font-family: 'Inter', sans-serif; }
        /* DataTables Tailwind overrides */
        .dataTables_wrapper { font-size: 0.875rem; }
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.375rem 0.75rem;
            font-size: 0.875rem; outline: none;
        }
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #6366f1; box-shadow: 0 0 0 2px rgba(99,102,241,0.2);
        }
        .dataTables_wrapper .dataTables_length select {
            border: 1px solid #d1d5db; border-radius: 0.375rem; padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        .dataTables_wrapper .dataTables_info { color: #6b7280; font-size: 0.8rem; }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 0.375rem !important; border: 1px solid #d1d5db !important;
            padding: 0.25rem 0.6rem !important; margin: 0 2px !important; font-size: 0.8rem;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #4f46e5 !important; color: white !important;
            border-color: #4f46e5 !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #f3f4f6 !important; color: #111827 !important;
            border-color: #d1d5db !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: #4338ca !important; color: white !important;
            border-color: #4338ca !important;
        }
        table.dataTable thead th { border-bottom: 2px solid #e5e7eb; }
        table.dataTable tbody td { border-bottom: 1px solid #f3f4f6; }
        table.dataTable tbody tr:hover { background-color: #f9fafb !important; }
        table.dataTable tbody tr.selected { background-color: #eef2ff !important; }
    </style>
</head>
<body class="bg-gray-50" style="font-family: 'Inter', sans-serif;">
