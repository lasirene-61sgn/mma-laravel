<?php

namespace App\Models;

use App\Support\AdminPanel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Staff extends Authenticatable
{
    use Notifiable, HasApiTokens;

    protected $table = 'staff';

    protected $fillable = [
        'admin_id',
        'name',
        'email',
        'number',
        'password',
        'sidebar_permissions',
        'module_permissions',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'sidebar_permissions' => 'array',
        'module_permissions' => 'array',
    ];

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }

    /**
     * Determine whether this staff member has a given permission on a module.
     */
    public function hasModulePermission(string $module, string $action = 'view'): bool
    {
        if ($module === 'staff' || $action === 'delete') {
            return false;
        }

        $modulePerms = $this->module_permissions;

        if (is_array($modulePerms) && !empty($modulePerms)) {
            $perms = $modulePerms[$module] ?? null;
            if (!is_array($perms)) {
                return false;
            }

            if ($action === 'view') {
                return !empty($perms['view']) || !empty($perms['create']) || !empty($perms['edit']);
            }

            return !empty($perms[$action]);
        }

        // Legacy fallback when only sidebar_permissions exists (view-only)
        if ($action === 'view' && is_array($this->sidebar_permissions)) {
            return in_array($module, $this->sidebar_permissions, true);
        }

        return false;
    }

    /**
     * Build a structured list of granted modules and actions for display.
     *
     * @return array<string, array{label: string, route: string, actions: array<int, string>}>
     */
    public function getPermissionsSummary(): array
    {
        $summary = [];

        foreach (AdminPanel::modules() as $key => $config) {
            $granted = [];
            foreach ($config['actions'] as $action) {
                if ($this->hasModulePermission($key, $action)) {
                    $granted[] = $action;
                }
            }

            if (!empty($granted)) {
                $summary[$key] = [
                    'label' => $config['label'],
                    'route' => $config['route'],
                    'actions' => $granted,
                ];
            }
        }

        return $summary;
    }
}
