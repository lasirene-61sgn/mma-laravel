<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Support\AdminPanel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    private function getAdminId(): ?int
    {
        return AdminPanel::adminId();
    }

    private function availableModules(): array
    {
        $modules = AdminPanel::modules();
        $admin = AdminPanel::admin();

        if ($admin && !empty($admin->sidebar_permissions)) {
            return array_filter(
                $modules,
                function (array $config, string $key) use ($admin): bool {
                    if ($key === 'event_registrations' && in_array('event', $admin->sidebar_permissions, true)) {
                        return true;
                    }

                    return in_array($key, $admin->sidebar_permissions, true);
                },
                ARRAY_FILTER_USE_BOTH
            );
        }

        return $modules;
    }

    /**
     * Extract normalized [sidebar_permissions, module_permissions] from request.
     *
     * @return array{0: array<int, string>, 1: array<string, array{view: bool, create: bool, edit: bool}>}
     */
    private function extractPermissions(Request $request): array
    {
        $input = $request->input('permissions', []);
        $modules = $this->availableModules();
        $sidebarPermissions = [];
        $modulePermissions = [];

        foreach ($modules as $key => $config) {
            $row = is_array($input[$key] ?? null) ? $input[$key] : [];
            $view = !empty($row['view']);
            $create = in_array('create', $config['actions'], true) && !empty($row['create']);
            $edit = in_array('edit', $config['actions'], true) && !empty($row['edit']);

            if ($create || $edit) {
                $view = true;
            }

            if ($view) {
                $sidebarPermissions[] = $key;
                $modulePermissions[$key] = [
                    'view' => true,
                    'create' => $create,
                    'edit' => $edit,
                ];
            }
        }

        return [$sidebarPermissions, $modulePermissions];
    }

    private function authorizeStaff(Staff $staff): void
    {
        if ($staff->admin_id !== null && (int) $staff->admin_id !== (int) $this->getAdminId()) {
            abort(403);
        }
    }

    public function index()
    {
        $staffs = Staff::where('admin_id', $this->getAdminId())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('admin.staff.index', compact('staffs'));
    }

    public function create()
    {
        $modules = $this->availableModules();

        return view('admin.staff.create', compact('modules'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:staff,email|required_without:number',
            'number' => 'nullable|string|max:255|unique:staff,number|required_without:email',
            'password' => 'required|string|min:6',
            'permissions' => 'nullable|array',
        ]);

        [$sidebarPermissions, $modulePermissions] = $this->extractPermissions($request);

        $staff = Staff::create([
            'admin_id' => $this->getAdminId(),
            'name' => $request->name,
            'email' => $request->email ?: null,
            'number' => $request->number ?: null,
            'password' => Hash::make($request->password),
            'sidebar_permissions' => $sidebarPermissions,
            'module_permissions' => $modulePermissions,
        ]);

        return redirect()->route('admin.staff.index')
            ->with('status', 'New Staff (' . $staff->name . ') created successfully.');
    }

    public function edit(Staff $staff)
    {
        $this->authorizeStaff($staff);
        $modules = $this->availableModules();

        return view('admin.staff.edit', compact('staff', 'modules'));
    }

    public function update(Request $request, Staff $staff)
    {
        $this->authorizeStaff($staff);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:staff,email,' . $staff->id . '|required_without:number',
            'number' => 'nullable|string|max:255|unique:staff,number,' . $staff->id . '|required_without:email',
            'password' => 'nullable|string|min:6',
            'permissions' => 'nullable|array',
        ]);

        [$sidebarPermissions, $modulePermissions] = $this->extractPermissions($request);

        $updateData = [
            'admin_id' => $staff->admin_id ?? $this->getAdminId(),
            'name' => $request->name,
            'email' => $request->email ?: null,
            'number' => $request->number ?: null,
            'sidebar_permissions' => $sidebarPermissions,
            'module_permissions' => $modulePermissions,
        ];

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $staff->update($updateData);

        return redirect()->route('admin.staff.index')
            ->with('status', 'Staff (' . $staff->name . ') updated successfully.');
    }

    public function destroy(Staff $staff)
    {
        $this->authorizeStaff($staff);
        $staff->delete();

        return redirect()->route('admin.staff.index')
            ->with('status', 'Staff deleted successfully.');
    }
}
