@extends('admin.layout.app')

@section('title', 'Birthday & Anniversary Templates')

@section('content')
<div class="p-6 md:p-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 tracking-tight">Birthday &amp; Anniversary Wish Templates</h2>
            <p class="text-sm text-gray-500 mt-1">Create and edit message templates using <code>{name}</code> to personalize wishes for today's celebrants.</p>
        </div>
        @if(\App\Support\AdminPanel::can('greeting_templates', 'create'))
            <a href="{{ route('admin.greeting-templates.create') }}"
               class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm">
                + Add New Template
            </a>
        @endif
    </div>

    {{-- Today's Celebrants Summary --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold text-pink-700 uppercase">Today's Birthdays ({{ $todayBirthdays->count() }})</h3>
                <span class="text-xs text-gray-400">{{ now()->format('d M Y') }}</span>
            </div>
            @if($todayBirthdays->isNotEmpty())
                <div class="flex flex-wrap gap-1.5">
                    @foreach($todayBirthdays as $person)
                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-pink-50 text-pink-800 border border-pink-200">
                            {{ $person->name }}
                        </span>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-gray-500">No member birthdays today.</p>
            @endif
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold text-purple-700 uppercase">Today's Anniversaries ({{ $todayAnniversaries->count() }})</h3>
                <span class="text-xs text-gray-400">{{ now()->format('d M Y') }}</span>
            </div>
            @if($todayAnniversaries->isNotEmpty())
                <div class="flex flex-wrap gap-1.5">
                    @foreach($todayAnniversaries as $person)
                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-purple-50 text-purple-800 border border-purple-200">
                            {{ $person->name }}
                        </span>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-gray-500">No member anniversaries today.</p>
            @endif
        </div>
    </div>

    {{-- Filter Tabs --}}
    <div class="flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.greeting-templates.index') }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold border {{ !$typeFilter ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            All Templates
        </a>
        <a href="{{ route('admin.greeting-templates.index', ['type' => 'birthday']) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold border {{ $typeFilter === 'birthday' ? 'bg-pink-600 text-white border-pink-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            Birthdays
        </a>
        <a href="{{ route('admin.greeting-templates.index', ['type' => 'anniversary']) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold border {{ $typeFilter === 'anniversary' ? 'bg-purple-600 text-white border-purple-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            Anniversaries
        </a>
        <a href="{{ route('admin.greeting-templates.index', ['type' => 'custom']) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold border {{ $typeFilter === 'custom' ? 'bg-teal-600 text-white border-teal-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            Custom
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Type</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Title</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Template Message &amp; Today Preview</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($templates as $tpl)
                        @php
                            $samplePerson = match ($tpl->type) {
                                'birthday' => $todayBirthdays->first(),
                                'anniversary' => $todayAnniversaries->first(),
                                default => $todayBirthdays->first() ?? $todayAnniversaries->first(),
                            };
                        @endphp
                        <tr>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $tpl->type === 'birthday' ? 'bg-pink-100 text-pink-800' : ($tpl->type === 'anniversary' ? 'bg-purple-100 text-purple-800' : 'bg-teal-100 text-teal-800') }}">
                                    {{ ucfirst($tpl->type) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 font-semibold text-gray-900">{{ $tpl->title }}</td>
                            <td class="px-5 py-3 text-gray-700">
                                <div>{{ $tpl->message }}</div>
                                @if($samplePerson)
                                    <div class="mt-1 text-xs text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded">
                                        <strong>Today ({{ $samplePerson->name }}):</strong> {{ $tpl->renderForRecipient($samplePerson->name) }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $tpl->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                                    {{ ucfirst($tpl->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                @if(\App\Support\AdminPanel::can('greeting_templates', 'edit'))
                                    <a href="{{ route('admin.greeting-templates.edit', $greetingTemplate = $tpl->id) }}"
                                       class="text-indigo-600 hover:underline font-medium">Edit</a>
                                @endif
                                @if(\App\Support\AdminPanel::can('greeting_templates', 'delete'))
                                    <form action="{{ route('admin.greeting-templates.destroy', $tpl->id) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Delete this template?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline font-medium">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                No greeting templates created yet. Click <strong>+ Add New Template</strong> to create Birthday or Anniversary wishes.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($templates->hasPages())
            <div class="px-5 py-3 border-t border-gray-200">
                {{ $templates->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
