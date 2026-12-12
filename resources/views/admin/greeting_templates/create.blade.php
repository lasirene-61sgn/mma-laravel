@extends('admin.layout.app')

@section('title', 'Create Wish Template')

@section('content')
<div class="p-6 md:p-8 max-w-4xl">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800 tracking-tight">Create Birthday / Anniversary Template</h2>
        <p class="text-sm text-gray-500 mt-1">Create reusable or custom wish messages with automatic <code>{name}</code> personalization.</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form action="{{ route('admin.greeting-templates.store') }}" method="POST">
            @csrf
            @include('admin.greeting_templates._form')
        </form>
    </div>
</div>
@endsection
