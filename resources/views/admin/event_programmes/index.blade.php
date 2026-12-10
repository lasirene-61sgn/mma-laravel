@extends('admin.layout.app')

@section('title', 'Event Registration')

@section('content')
<div class="p-4 md:p-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 tracking-tight">Event Registration (Programmes)</h2>
            <p class="text-sm text-gray-500 mt-1">Manage event programmes, member registrations, payment verifications, and committee reports.</p>
        </div>
        @if(\App\Support\AdminPanel::can('event_registrations', 'create'))
        <a href="{{ route('admin.event-programmes.create') }}"
           class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            Add New Programme
        </a>
        @endif
    </div>

    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div x-data="{ tab: 'upcoming' }">
        <div class="mb-4 border-b border-gray-200">
            <ul class="flex flex-wrap -mb-px text-sm font-medium text-center" role="tablist">
                <li class="mr-2">
                    <button type="button"
                            @click="tab = 'upcoming'"
                            :class="tab === 'upcoming' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                            class="inline-block p-4 border-b-2 rounded-t-lg font-semibold">
                        Upcoming Programmes ({{ $upcomingProgrammes->total() }})
                    </button>
                </li>
                <li class="mr-2">
                    <button type="button"
                            @click="tab = 'past'"
                            :class="tab === 'past' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                            class="inline-block p-4 border-b-2 rounded-t-lg font-semibold">
                        Past Programmes ({{ $pastProgrammes->total() }})
                    </button>
                </li>
            </ul>
        </div>

        <div x-show="tab === 'upcoming'">
            @include('admin.event_programmes.partials.table', ['programmesList' => $upcomingProgrammes])
        </div>

        <div x-show="tab === 'past'" style="display: none;">
            @include('admin.event_programmes.partials.table', ['programmesList' => $pastProgrammes])
        </div>
    </div>
</div>
@endsection
