@extends('admin.layout.app')

@section('title', 'Dashboard')

@section('content')
@if(!empty($isStaff))

<div class="card mb-6 border-0 shadow-sm rounded-4 overflow-hidden">

    <!-- Header -->
    <div class="card-header bg-white border-bottom p-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h2 class="text-xl fw-bold text-dark mb-1">
                    Welcome, {{ $staff->name ?? 'Staff' }}
                </h2>
                <p class="text-sm text-muted mb-0">
                    Manage your assigned modules and permissions.
                </p>
            </div>

            <span class="badge bg-primary rounded-pill px-3 py-2">
                <i class="fas fa-user-shield me-1"></i> Staff Panel
            </span>
        </div>
    </div>

    <!-- Body -->
    <div class="card-body p-4">

        @if(!empty($staffPermissions))

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold text-dark mb-0">
                <i class="fas fa-th-large text-primary me-2"></i>
                Assigned Modules
            </h5>

            <span class="badge bg-light text-dark border px-3 py-2">
                {{ count($staffPermissions) }} Modules
            </span>
        </div>

        <div class="row g-3">

            @foreach($staffPermissions as $moduleKey => $perm)

            <div class="col-12 col-md-6 col-xl-4">

                <div class="h-100 border rounded-3 p-3 bg-white shadow-sm"
                    style="transition: all .2s ease;">

                    <div class="d-flex justify-content-between align-items-start mb-3">

                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center"
                                style="width:42px;height:42px;">
                                <i class="fas fa-layer-group"></i>
                            </div>

                            <div>
                                <h6 class="fw-bold text-dark mb-0">
                                    {{ $perm['label'] }}
                                </h6>
                                <small class="text-muted">Module Access</small>
                            </div>
                        </div>

                        <i class="fas fa-check-circle text-success"></i>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted fw-semibold d-block mb-2">
                            ALLOWED PERMISSIONS
                        </small>

                        <div class="d-flex flex-wrap gap-2">
                            @foreach($perm['actions'] as $act)
                            <span class="badge rounded-pill px-3 py-2
                                            {{ $act === 'view'
                                                ? 'bg-info bg-opacity-10 text-info'
                                                : ($act === 'create'
                                                    ? 'bg-success bg-opacity-10 text-success'
                                                    : 'bg-warning bg-opacity-10 text-dark') }}">
                                {{ ucfirst($act) }}
                            </span>
                            @endforeach
                        </div>
                    </div>

                    <div class="border-top pt-3">
                        <a href="{{ route($perm['route']) }}"
                            class="btn btn-outline-primary btn-sm w-100 fw-semibold rounded-2">
                            Open {{ $perm['label'] }}
                            <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>

                </div>
            </div>

            @endforeach

        </div>

        @else

        <div class="text-center py-5">
            <div class="mb-3">
                <i class="fas fa-lock text-warning" style="font-size:42px;"></i>
            </div>

            <h5 class="fw-bold text-dark">No Modules Assigned</h5>

            <p class="text-muted mb-0">
                No module permissions have been assigned to your account yet.
                Please contact your administrator.
            </p>
        </div>

        @endif

    </div>
</div>

@endif

@if(empty($isStaff) || !empty($canViewDashboard))
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
    <!-- Customers Count -->
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Members</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $customersCount }}</p>
                </div>
                <div class="bg-blue-100 p-3 rounded-full">
                    <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Villages Count -->


    <!-- Committee Members Count -->
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Team Members</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $committeeMembersCount }}</p>
                </div>
                <div class="bg-yellow-100 p-3 rounded-full">
                    <svg class="w-6 h-6 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Gallery Items</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $galleryItemsCount }}</p>
                </div>
                <div class="bg-indigo-100 p-3 rounded-full">
                    <svg class="w-6 h-6 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Support Members Count -->
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Support Members</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $supportMembersCount }}</p>
                </div>
                <div class="bg-purple-100 p-3 rounded-full">
                    <svg class="w-6 h-6 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Additional Counts -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
    <!-- Gallery Items Count -->


    <!-- Banners Count -->
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Banners</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $bannersCount }}</p>
                </div>
                <div class="bg-pink-100 p-3 rounded-full">
                    <svg class="w-6 h-6 text-pink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Notices Count -->
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Notices</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $noticesCount }}</p>
                </div>
                <div class="bg-red-100 p-3 rounded-full">
                    <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Events Count -->
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Events</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $eventRegisterCount }}</p>
                </div>
                <div class="bg-teal-100 p-3 rounded-full">
                    <svg class="w-6 h-6 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-gray-500 text-sm font-medium">Staffs</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $staffCount }}</p>
                </div>

                <div class="bg-teal-100 p-3 rounded-full">
                    <svg class="w-6 h-6 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Recently Added Customers -->
<div class="card">
    <div class="card-header">
        <h2 class="text-xl font-semibold text-gray-800">Recently Added Customers</h2>
    </div>
    <div class="card-body">
        @if($recentCustomers->count() > 0)
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Mobile</th>
                        <th>Gotra</th>
                        <th>Date Added</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentCustomers as $customer)
                    <tr>
                        <td>{{ $customer->name }}</td>
                        <td>{{ $customer->mobile ?? 'N/A' }}</td>
                        <td>{{ $customer->gotra ?? 'N/A' }}</td>
                        <td>{{ $customer->created_at->format('M d, Y') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <p class="text-gray-600">No customers found.</p>
        @endif
    </div>
</div>
@endif
@endsection