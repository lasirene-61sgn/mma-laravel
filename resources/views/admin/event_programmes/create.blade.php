@extends('admin.layout.app')

@section('title', 'Create Programme')

@section('content')
<div class="p-4 md:p-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 tracking-tight">Add New Event Programme</h2>
            <p class="text-sm text-gray-500 mt-1">Provide programme schedule, food, transport, coordinator, and registration details.</p>
        </div>
        <a href="{{ route('admin.event-programmes.index') }}"
           class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50">
            Back to List
        </a>
    </div>

    <form action="{{ route('admin.event-programmes.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('admin.event_programmes._form')
    </form>
</div>
@endsection
