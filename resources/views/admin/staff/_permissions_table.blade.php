@php
    $existingModulePermissions = old('permissions');
    if (!is_array($existingModulePermissions)) {
        $existingModulePermissions = [];
        if (isset($staff)) {
            foreach ($modules as $key => $config) {
                $existingModulePermissions[$key] = [
                    'view' => $staff->hasModulePermission($key, 'view'),
                    'create' => $staff->hasModulePermission($key, 'create'),
                    'edit' => $staff->hasModulePermission($key, 'edit'),
                ];
            }
        }
    }
@endphp

<div class="mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
        <div>
            <label class="form-label fw-bold mb-0">Module Permissions</label>
            <small class="text-muted d-block">
                Select which modules this staff member can view, create, or edit. Staff cannot delete records.
            </small>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllPermsBtn">Select All</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllPermsBtn">Clear All</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Module</th>
                    <th class="text-center" width="120">
                        <div class="form-check d-inline-flex align-items-center gap-1 mb-0">
                            <input type="checkbox" class="form-check-input col-toggle" data-action="view" id="colToggleView">
                            <label class="form-check-label fw-semibold" for="colToggleView">View</label>
                        </div>
                    </th>
                    <th class="text-center" width="120">
                        <div class="form-check d-inline-flex align-items-center gap-1 mb-0">
                            <input type="checkbox" class="form-check-input col-toggle" data-action="create" id="colToggleCreate">
                            <label class="form-check-label fw-semibold" for="colToggleCreate">Create</label>
                        </div>
                    </th>
                    <th class="text-center" width="120">
                        <div class="form-check d-inline-flex align-items-center gap-1 mb-0">
                            <input type="checkbox" class="form-check-input col-toggle" data-action="edit" id="colToggleEdit">
                            <label class="form-check-label fw-semibold" for="colToggleEdit">Edit</label>
                        </div>
                    </th>
                </tr>
            </thead>
            <tbody>
                @foreach($modules as $key => $config)
                    @php
                        $actions = $config['actions'];
                        $rowPerms = $existingModulePermissions[$key] ?? [];
                    @endphp
                    <tr data-module="{{ $key }}">
                        <td class="fw-medium">{{ $config['label'] }}</td>
                        <td class="text-center">
                            <input
                                type="checkbox"
                                class="form-check-input perm-checkbox perm-view"
                                name="permissions[{{ $key }}][view]"
                                value="1"
                                data-module="{{ $key }}"
                                data-action="view"
                                {{ !empty($rowPerms['view']) ? 'checked' : '' }}
                            >
                        </td>
                        <td class="text-center">
                            @if(in_array('create', $actions, true))
                                <input
                                    type="checkbox"
                                    class="form-check-input perm-checkbox perm-create"
                                    name="permissions[{{ $key }}][create]"
                                    value="1"
                                    data-module="{{ $key }}"
                                    data-action="create"
                                    {{ !empty($rowPerms['create']) ? 'checked' : '' }}
                                >
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if(in_array('edit', $actions, true))
                                <input
                                    type="checkbox"
                                    class="form-check-input perm-checkbox perm-edit"
                                    name="permissions[{{ $key }}][edit]"
                                    value="1"
                                    data-module="{{ $key }}"
                                    data-action="edit"
                                    {{ !empty($rowPerms['edit']) ? 'checked' : '' }}
                                >
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function syncColumnToggles() {
        ['view', 'create', 'edit'].forEach(function (action) {
            const boxes = document.querySelectorAll('.perm-' + action);
            const toggle = document.querySelector('.col-toggle[data-action="' + action + '"]');
            if (!toggle || boxes.length === 0) return;
            toggle.checked = Array.from(boxes).every(function (cb) { return cb.checked; });
        });
    }

    document.querySelectorAll('.perm-checkbox').forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            const moduleKey = this.dataset.module;
            const action = this.dataset.action;
            const row = document.querySelector('tr[data-module="' + moduleKey + '"]');
            if (!row) return;

            const viewBox = row.querySelector('.perm-view');
            const createBox = row.querySelector('.perm-create');
            const editBox = row.querySelector('.perm-edit');

            if ((action === 'create' || action === 'edit') && this.checked && viewBox) {
                viewBox.checked = true;
            }

            if (action === 'view' && !this.checked) {
                if (createBox) createBox.checked = false;
                if (editBox) editBox.checked = false;
            }

            syncColumnToggles();
        });
    });

    document.querySelectorAll('.col-toggle').forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            const action = this.dataset.action;
            const checked = this.checked;
            document.querySelectorAll('.perm-' + action).forEach(function (cb) {
                cb.checked = checked;
                cb.dispatchEvent(new Event('change'));
            });
        });
    });

    const selectAllBtn = document.getElementById('selectAllPermsBtn');
    const clearAllBtn = document.getElementById('clearAllPermsBtn');

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function () {
            document.querySelectorAll('.perm-checkbox').forEach(function (cb) {
                cb.checked = true;
            });
            syncColumnToggles();
        });
    }

    if (clearAllBtn) {
        clearAllBtn.addEventListener('click', function () {
            document.querySelectorAll('.perm-checkbox').forEach(function (cb) {
                cb.checked = false;
            });
            syncColumnToggles();
        });
    }

    syncColumnToggles();
});
</script>
@endsection
