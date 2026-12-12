<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\Staff;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class AdminPanel
{
    /**
     * Module definitions shared across staff permission assignment, sidebar, and authorization.
     */
    public static function modules(): array
    {
        return [
            'dashboard' => [
                'label' => 'Dashboard',
                'route' => 'admin.dashboard',
                'actions' => ['view'],
            ],
            'gallery' => [
                'label' => 'Gallery',
                'route' => 'admin.gallery.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'banner' => [
                'label' => 'Banner',
                'route' => 'admin.banner.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'notice' => [
                'label' => 'Notice',
                'route' => 'admin.notice.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'village' => [
                'label' => 'Village',
                'route' => 'admin.village.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'event' => [
                'label' => 'Event',
                'route' => 'admin.event.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'event_registrations' => [
                'label' => 'Event Registration',
                'route' => 'admin.event-programmes.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'news' => [
                'label' => 'News',
                'route' => 'admin.news.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'support' => [
                'label' => 'Support',
                'route' => 'admin.supports.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'committee' => [
                'label' => 'Committee',
                'route' => 'admin.committee.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'customer' => [
                'label' => 'Customers',
                'route' => 'admin.customer.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'customer_plan' => [
                'label' => 'Customers Plans',
                'route' => 'admin.customer-plan.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'bills' => [
                'label' => 'Bills',
                'route' => 'admin.bills.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'about_us' => [
                'label' => 'About Us',
                'route' => 'admin.about-us.index',
                'actions' => ['view', 'edit'],
            ],
            'polls' => [
                'label' => 'Polls',
                'route' => 'admin.polls.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'links' => [
                'label' => 'Links',
                'route' => 'admin.links.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'qrcode' => [
                'label' => 'Qrcode',
                'route' => 'admin.qr-codes.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'helpline' => [
                'label' => 'Helpline',
                'route' => 'admin.helpline.index',
                'actions' => ['view', 'create', 'edit'],
            ],
            'greeting_templates' => [
                'label' => 'Wish Templates',
                'route' => 'admin.greeting-templates.index',
                'actions' => ['view', 'create', 'edit'],
            ],
        ];
    }

    public static function moduleLabels(): array
    {
        $labels = [];
        foreach (self::modules() as $key => $config) {
            $labels[$key] = $config['label'];
        }

        return $labels;
    }

    public static function isAdmin(): bool
    {
        return Auth::guard('admin')->check();
    }

    public static function isCommitteeMember(): bool
    {
        return !self::isAdmin() && Session::has('committee_member');
    }

    public static function isStaff(): bool
    {
        return !self::isAdmin() && !self::isCommitteeMember() && Auth::guard('staff')->check();
    }

    public static function staff(): ?Staff
    {
        return self::isStaff() ? Auth::guard('staff')->user() : null;
    }

    public static function adminId(): ?int
    {
        if (Auth::guard('admin')->check()) {
            return (int) Auth::guard('admin')->id();
        }

        if (Session::has('committee_member')) {
            $committee = Session::get('committee_member');

            return $committee ? (int) $committee->admin_id : null;
        }

        if (Auth::guard('staff')->check()) {
            $staff = Auth::guard('staff')->user();

            return $staff && $staff->admin_id ? (int) $staff->admin_id : null;
        }

        return null;
    }

    public static function admin(): ?Admin
    {
        if (Auth::guard('admin')->check()) {
            return Auth::guard('admin')->user();
        }

        $adminId = self::adminId();

        return $adminId ? Admin::find($adminId) : null;
    }

    /**
     * Check whether the currently authenticated panel user can perform an action on a module.
     */
    public static function can(string $module, string $action = 'view'): bool
    {
        if (self::isAdmin() || self::isCommitteeMember()) {
            $admin = self::admin();
            if ($admin && !empty($admin->sidebar_permissions)) {
                if ($module === 'event_registrations' && in_array('event', $admin->sidebar_permissions, true)) {
                    return true;
                }

                return in_array($module, $admin->sidebar_permissions, true);
            }

            return true;
        }

        if (self::isStaff()) {
            if ($module === 'staff' || $action === 'delete') {
                return false;
            }

            $staff = self::staff();
            if (!$staff) {
                return false;
            }

            // Respect parent admin's own sidebar permissions if restricted
            $admin = $staff->admin;
            if ($admin && !empty($admin->sidebar_permissions)) {
                $adminAllowed = in_array($module, $admin->sidebar_permissions, true)
                    || ($module === 'event_registrations' && in_array('event', $admin->sidebar_permissions, true));
                if (!$adminAllowed) {
                    return false;
                }
            }

            return $staff->hasModulePermission($module, $action);
        }

        return false;
    }

    /**
     * Map an admin route name to [module, action] for staff authorization.
     *
     * @return array{0: string, 1: string}|null
     */
    public static function resolveRoutePermission(?string $routeName): ?array
    {
        if (!$routeName) {
            return null;
        }

        $exactMap = [
            'admin.dashboard' => ['dashboard', 'view'],
            'admin.gallery.bulk-delete' => ['gallery', 'delete'],
            'admin.event.rsvp-details' => ['event', 'view'],
            'admin.event.attendance' => ['event', 'view'],
            'admin.event.rsvp-reports' => ['event', 'view'],
            'admin.event-programmes.registrations' => ['event_registrations', 'view'],
            'admin.event-programmes.registrations.store' => ['event_registrations', 'create'],
            'admin.event-programmes.registrations.edit' => ['event_registrations', 'edit'],
            'admin.event-programmes.registrations.update' => ['event_registrations', 'edit'],
            'admin.event-programmes.registrations.verify-payment' => ['event_registrations', 'edit'],
            'admin.event-programmes.reports' => ['event_registrations', 'view'],
            'admin.event-programmes.reports.export-csv' => ['event_registrations', 'view'],
            'admin.support_types.store' => ['support', 'create'],
            'admin.support_categories.store' => ['support', 'create'],
            'admin.customers.bulk-upload-form' => ['customer', 'create'],
            'admin.customers.bulk-upload' => ['customer', 'create'],
            'admin.customer.scan-create-form' => ['customer', 'create'],
            'admin.customer-plans.get-customer-details' => ['customer_plan', 'view'],
            'admin.bills.customer.details' => ['bills', 'view'],
            'admin.about-us.index' => ['about_us', 'view'],
            'admin.about-us.update' => ['about_us', 'edit'],
            'admin.polls.toggle-active' => ['polls', 'edit'],
        ];

        if (isset($exactMap[$routeName])) {
            return $exactMap[$routeName];
        }

        $prefixMap = [
            'admin.gallery.' => 'gallery',
            'admin.banner.' => 'banner',
            'admin.notice.' => 'notice',
            'admin.village.' => 'village',
            'admin.event.' => 'event',
            'admin.event-programmes.' => 'event_registrations',
            'admin.news.' => 'news',
            'admin.supports.' => 'support',
            'admin.committee.' => 'committee',
            'admin.customers.' => 'customer',
            'admin.customer.family.' => 'customer',
            'admin.customer.' => 'customer',
            'admin.customer-plan.' => 'customer_plan',
            'admin.bills.' => 'bills',
            'admin.polls.' => 'polls',
            'admin.links.' => 'links',
            'admin.qr-codes.' => 'qrcode',
            'admin.helpline.' => 'helpline',
            'admin.greeting-templates.' => 'greeting_templates',
            'admin.staff.' => 'staff',
        ];

        foreach ($prefixMap as $prefix => $module) {
            if (str_starts_with($routeName, $prefix)) {
                $actionPart = substr($routeName, strlen($prefix));

                return match ($actionPart) {
                    'index', 'show' => [$module, 'view'],
                    'create', 'store' => [$module, 'create'],
                    'edit', 'update' => [$module, 'edit'],
                    'destroy' => [$module, 'delete'],
                    default => [$module, 'view'],
                };
            }
        }

        return null;
    }

    /**
     * Get the first accessible route for the currently logged-in staff member.
     */
    public static function firstStaffRoute(): string
    {
        return route('admin.dashboard');
    }
}
