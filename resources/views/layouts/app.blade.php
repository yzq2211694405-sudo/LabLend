@php
    $user = auth()->user();
    $canManageApprovals = \Illuminate\Support\Facades\Gate::allows('manage-approvals');
    $canManageMaintenance = \Illuminate\Support\Facades\Gate::allows('manage-maintenance');

    $lablendConfig = [
        'user' => $user ? [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => (bool) $user->is_active,
        ] : null,
        'permissions' => [
            'manageApprovals' => $canManageApprovals,
            'manageMaintenance' => $canManageMaintenance,
        ],
        'routes' => [
            'availability' => url('/availability'),
            'bookingsStore' => url('/bookings'),
            'loansIndex' => url('/loans'),
            'loansStore' => url('/loans'),
            'bookingApprove' => url('/admin/bookings/__ID__/approve'),
            'bookingReject' => url('/admin/bookings/__ID__/reject'),
            'loanApprove' => url('/admin/loans/__ID__/approve'),
            'loanReject' => url('/admin/loans/__ID__/reject'),
            'itemReturn' => url('/admin/items/__ID__/return'),
            'repairStore' => url('/admin/equipment/__ID__/repairs'),
            'equipmentClearHold' => url('/admin/equipment/__ID__/clear-hold'),
            'repairStart' => url('/admin/repairs/__ID__/start'),
            'repairInspect' => url('/admin/repairs/__ID__/inspect'),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LabLend — FSKTM Lab & Equipment Portal')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-800">
    @include('partials.navbar', [
        'canManageApprovals' => $canManageApprovals,
        'canManageMaintenance' => $canManageMaintenance,
    ])

    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        @include('partials.alerts')
        @yield('content')
    </main>

    <footer class="border-t border-slate-200/80 bg-white mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <p class="font-medium text-slate-600">LabLend &middot; FSKTM Lab Room &amp; Equipment Booking System</p>
            <p>CCS3402 Database Application Development</p>
        </div>
    </footer>

    <script>
        window.LABLEND_CONFIG = @json($lablendConfig);
    </script>
</body>
</html>