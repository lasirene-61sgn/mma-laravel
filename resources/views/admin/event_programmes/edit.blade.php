@extends('admin.layout.app')

@section('title', 'Edit Programme')

@section('content')
<div class="p-4 md:p-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 tracking-tight">Edit Programme: {{ $eventProgramme->name }}</h2>
            <p class="text-sm text-gray-500 mt-1">Update programme details, confirmation deadline, or payment settings.</p>
        </div>
        <a href="{{ route('admin.event-programmes.index') }}"
           class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50">
            Back to List
        </a>
    </div>

    <form action="{{ route('admin.event-programmes.update', $eventProgramme->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.event_programmes._form', ['eventProgramme' => $eventProgramme])
    </form>
</div>
@endsection
