<div class="bg-white shadow-sm border border-gray-200 rounded-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Programme</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Schedule & Cutoff</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Arrangements</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Coordinator</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Families</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($programmesList as $programme)
                    <tr class="hover:bg-gray-50">
                        <td class="px-5 py-4">
                            <div class="flex items-center space-x-3">
                                @if($programme->banner_image)
                                    <img src="{{ asset('storage/' . $programme->banner_image) }}" alt="{{ $programme->name }}" class="w-12 h-12 rounded-lg object-cover border border-gray-200 flex-shrink-0">
                                @else
                                    <div class="w-12 h-12 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-sm flex-shrink-0">
                                        {{ strtoupper(substr($programme->name, 0, 2)) }}
                                    </div>
                                @endif
                                <div>
                                    <div class="text-sm font-semibold text-gray-900">{{ $programme->name }}</div>
                                    <div class="text-xs text-gray-500 mt-0.5">{{ $programme->venue }}</div>
                                    @if($programme->is_paid)
                                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-800">
                                            Paid: ₹{{ number_format((float)$programme->registration_fee, 2) }} / {{ $programme->fee_type === 'per_person' ? 'Person' : 'Family' }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-800">
                                            Free Event
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                            <div class="font-semibold text-gray-800">{{ $programme->programme_date?->format('d M Y') }}</div>
                            @if($programme->arrival_at)
                                <div class="mt-0.5">Arr: {{ $programme->arrival_at->format('d M, h:i A') }}</div>
                            @endif
                            @if($programme->departure_at)
                                <div>Dep: {{ $programme->departure_at->format('d M, h:i A') }}</div>
                            @endif
                            <div class="mt-1">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $programme->is_registration_open ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700' }}">
                                    Cutoff: {{ $programme->last_confirmation_date?->format('d M Y') }}
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-xs text-gray-600">
                            <div class="flex flex-wrap gap-1 mb-1">
                                @forelse($programme->getIncludedMealsList() as $meal)
                                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-medium">{{ $meal }}</span>
                                @empty
                                    <span class="text-gray-400">No meals set</span>
                                @endforelse
                            </div>
                            <div class="space-y-0.5">
                                @if($programme->jain_food_available)
                                    <span class="inline-block px-2 py-0.5 rounded bg-purple-50 text-purple-700 font-medium">Jain Available</span>
                                @endif
                                @if($programme->pre_sunset_meal_available)
                                    <span class="inline-block px-2 py-0.5 rounded bg-orange-50 text-orange-700 font-medium">Pre-Sunset</span>
                                @endif
                            </div>
                            <div class="mt-1 text-gray-500">Transport: {{ $programme->transport_mode_label }}</div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600">
                            <div class="font-medium text-gray-900">{{ $programme->coordinator_name }}</div>
                            <div>{{ $programme->coordinator_contact }}</div>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <a href="{{ route('admin.event-programmes.registrations', $programme->id) }}"
                               class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100">
                                {{ $programme->confirmed_registrations_count }} Families
                            </a>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <span class="px-2.5 py-1 inline-flex text-xs leading-4 font-semibold rounded-full {{ $programme->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                                {{ ucfirst($programme->status) }}
                            </span>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap text-right text-xs font-medium">
                            <div class="flex flex-wrap justify-end gap-1.5">
                                <a href="{{ route('admin.event-programmes.registrations', $programme->id) }}"
                                   class="px-2.5 py-1.5 rounded bg-blue-600 text-white hover:bg-blue-700">
                                    Registrations
                                </a>
                                <a href="{{ route('admin.event-programmes.reports', $programme->id) }}"
                                   class="px-2.5 py-1.5 rounded bg-emerald-600 text-white hover:bg-emerald-700">
                                    Reports
                                </a>
                                @if(\App\Support\AdminPanel::can('event_registrations', 'edit'))
                                <a href="{{ route('admin.event-programmes.edit', $programme->id) }}"
                                   class="px-2.5 py-1.5 rounded bg-amber-500 text-white hover:bg-amber-600">
                                    Edit
                                </a>
                                @endif
                                @if(\App\Support\AdminPanel::can('event_registrations', 'delete'))
                                <form action="{{ route('admin.event-programmes.destroy', $programme->id) }}" method="POST"
                                      onsubmit="return confirm('Delete this programme and all its registrations?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded bg-red-600 text-white hover:bg-red-700">
                                        Delete
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">
                            No programmes found. Click "Add New Programme" to create one.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $programmesList->links() }}
</div>
