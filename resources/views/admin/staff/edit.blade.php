@extends('admin.layout.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Edit Staff: {{ $staff->name }}</h4>
        <a href="{{ route('admin.staff.index') }}" class="btn btn-secondary">Back to List</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form action="{{ route('admin.staff.update', $staff->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $staff->name) }}" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $staff->email) }}">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="number" class="form-label">Phone Number</label>
                        <input type="text" name="number" id="number" class="form-control" value="{{ old('number', $staff->number) }}">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label">New Password <small class="text-muted">(Leave blank to keep current)</small></label>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Minimum 6 characters">
                    </div>
                </div>

                <hr>

                @include('admin.staff._permissions_table', ['modules' => $modules, 'staff' => $staff])

                <button type="submit" class="btn btn-success">Update Staff</button>
            </form>
        </div>
    </div>
</div>
@endsection
