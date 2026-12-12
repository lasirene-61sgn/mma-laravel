@extends('admin.layout.app')

@section('title', 'Edit Wish Template')

@section('content')
<div class="p-6 md:p-8 max-w-4xl">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-800 tracking-tight">Edit Wish Template</h2>
        <p class="text-sm text-gray-500 mt-1">Update the category, message text, or status for this greeting template.</p>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form action="{{ route('admin.greeting-templates.update', $greetingTemplate->id) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.greeting_templates._form', ['greetingTemplate' => $greetingTemplate])
        </form>
    </div>
</div>
@endsection
