@extends('admin.layout.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Staff Management</h4>
        <a href="{{ route('admin.staff.create') }}" class="btn btn-primary">+ Add New Staff</a>
    </div>

    @if(session('status'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone Number</th>
                        <th>Permissions</th>
                        <th width="160">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffs as $index => $staff)
                        @php
                            $summary = $staff->getPermissionsSummary();
                        @endphp
                        <tr>
                            <td>{{ $staffs->firstItem() + $index }}</td>
                            <td>{{ $staff->name ?? 'N/A' }}</td>
                            <td>{{ $staff->email ?? 'N/A' }}</td>
                            <td>{{ $staff->number ?? 'N/A' }}</td>
                            <td>
                                @if(!empty($summary))
                                    @foreach($summary as $perm)
                                        <span class="badge bg-info text-dark mb-1">
                                            {{ $perm['label'] }}
                                            ({{ implode(', ', array_map('ucfirst', $perm['actions'])) }})
                                        </span>
                                    @endforeach
                                @else
                                    <span class="text-muted">None</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.staff.edit', $staff->id) }}" class="btn btn-sm btn-warning">
                                    Edit
                                </a>

                                <form action="{{ route('admin.staff.destroy', $staff->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Are you sure you want to delete this staff member?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">No staff members found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="mt-3">
                {{ $staffs->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
