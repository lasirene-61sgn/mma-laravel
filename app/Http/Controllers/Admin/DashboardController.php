<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\CommitteePerson;
use App\Models\Customer;
use App\Models\Event;
use App\Models\EventProgramme;
use App\Models\GalleryItem;
use App\Models\News;
use App\Models\Notice;
use App\Models\Poll;
use App\Models\Staff;
use App\Models\Support;
use App\Models\Village;
use App\Support\AdminPanel;

class DashboardController extends Controller
{
    public function index()
    {
        $adminId = AdminPanel::adminId();

        if (!$adminId) {
            return redirect()->route('admin.login');
        }

        $isStaff = AdminPanel::isStaff();
        $staff = AdminPanel::staff();
        $canViewDashboard = AdminPanel::can('dashboard', 'view');
        $staffPermissions = $staff ? $staff->getPermissionsSummary() : [];

        // Respect parent admin's sidebar restrictions on staff permission summary
        if ($isStaff && !empty($staffPermissions)) {
            $staffPermissions = array_filter(
                $staffPermissions,
                fn (array $item, string $key): bool => AdminPanel::can($key, 'view'),
                ARRAY_FILTER_USE_BOTH
            );
        }

        $customersCount = 0;
        $villagesCount = 0;
        $committeeMembersCount = 0;
        $supportMembersCount = 0;
        $galleryItemsCount = 0;
        $bannersCount = 0;
        $noticesCount = 0;
        $eventsCount = 0;
        $staffCount = 0;
        $eventRegisterCount = 0;
        $newsCount = 0;
        $pollsCount = 0;
        $recentCustomers = collect();

        if (!$isStaff || $canViewDashboard) {
            $customersCount = Customer::primaryMembers()->where('admin_id', $adminId)->count();
            $villagesCount = Village::where('admin_id', $adminId)->count();
            $committeeMembersCount = CommitteePerson::where('admin_id', $adminId)->count();
            $supportMembersCount = Support::where('admin_id', $adminId)->count();
            $galleryItemsCount = GalleryItem::where('admin_id', $adminId)->count();
            $bannersCount = Banner::where('admin_id', $adminId)->count();
            $noticesCount = Notice::where('admin_id', $adminId)->count();
            $eventsCount = Event::where('admin_id', $adminId)->count();
            $staffCount = Staff::where('admin_id', $adminId)->count();
            $eventRegisterCount = EventProgramme::where('admin_id', $adminId)->count();
            $newsCount = News::where('admin_id', $adminId)->count();
            $pollsCount = Poll::where('admin_id', $adminId)->count();

            $recentCustomers = Customer::primaryMembers()->where('admin_id', $adminId)
                ->orderBy('created_at', 'desc')
                ->limit(8)
                ->get();
        }

        return view('admin.dashboard', compact(
            'customersCount',
            'villagesCount',
            'committeeMembersCount',
            'supportMembersCount',
            'galleryItemsCount',
            'bannersCount',
            'noticesCount',
            'eventsCount',
            'eventRegisterCount',
            'newsCount',
            'staffCount',
            'pollsCount',
            'recentCustomers',
            'isStaff',
            'staff',
            'canViewDashboard',
            'staffPermissions'
        ));
    }
}
