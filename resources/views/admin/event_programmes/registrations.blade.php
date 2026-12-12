@extends('admin.layout.app')

@section('title', 'Programme Registrations')

@section('content')
<div class="p-4 md:p-6" x-data="{ showAddModal: false, previewUrl: null }">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 tracking-tight">Registrations: {{ $eventProgramme->name }}</h2>
            <p class="text-sm text-gray-500 mt-1">
                Date: {{ $eventProgramme->programme_date?->format('d M Y') }} • Venue: {{ $eventProgramme->venue }} •
                Closing Date: {{ $eventProgramme->last_confirmation_date?->format('d M Y') }}
                <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-semibold {{ $eventProgramme->is_registration_open ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700' }}">
                    {{ $eventProgramme->is_registration_open ? 'Open for Members' : 'Locked for Members (Admin Only)' }}
                </span>
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.event-programmes.index') }}"
               class="px-3.5 py-2 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50">
                Back to Programmes
            </a>
            @if(\App\Support\AdminPanel::can('event_registrations', 'create'))
            <button type="button" @click="showAddModal = !showAddModal"
                    class="px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700">
                + Add Member Registration
            </button>
            @endif
            <a href="{{ route('admin.event-programmes.reports', $eventProgramme->id) }}"
               class="px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700">
                Committee Reports
            </a>
        </div>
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

    {{-- Summary Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 mb-6">
        <div class="bg-white rounded-xl border border-gray-200 p-3.5">
            <div class="text-xs text-gray-500">Families</div>
            <div class="text-xl font-bold text-gray-900 mt-0.5">{{ $summary['total_families'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3.5">
            <div class="text-xs text-gray-500">Adults / Children</div>
            <div class="text-xl font-bold text-indigo-700 mt-0.5">{{ $summary['total_adults'] }} / {{ $summary['total_children'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3.5">
            <div class="text-xs text-gray-500">Total Members</div>
            <div class="text-xl font-bold text-gray-900 mt-0.5">{{ $summary['total_members'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3.5">
            <div class="text-xs text-gray-500">Jain Meals</div>
            <div class="text-xl font-bold text-purple-700 mt-0.5">{{ $summary['jain_meals_required'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3.5">
            <div class="text-xs text-gray-500">Regular Meals</div>
            <div class="text-xl font-bold text-blue-700 mt-0.5">{{ $summary['regular_meals_required'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3.5">
            <div class="text-xs text-gray-500">Pre-Sunset</div>
            <div class="text-xl font-bold text-orange-600 mt-0.5">{{ $summary['pre_sunset_meals_required'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3.5">
            <div class="text-xs text-gray-500">MMLP / Own</div>
            <div class="text-xl font-bold text-teal-700 mt-0.5">{{ $summary['mmlp_transport_members'] }} / {{ $summary['own_transport_members'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-3.5">
            <div class="text-xs text-gray-500">Pending Pay</div>
            <div class="text-xl font-bold text-red-600 mt-0.5">{{ $summary['pending_payments_count'] }}</div>
        </div>
    </div>

    {{-- Admin Add Registration Panel --}}
    @if(\App\Support\AdminPanel::can('event_registrations', 'create'))
    <div x-show="showAddModal" style="display: none;" class="bg-white rounded-xl shadow-sm border border-indigo-200 p-6 mb-6">
        <div class="flex items-center justify-between mb-4 pb-2 border-b border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800">Add Member Registration (Admin)</h3>
            <button type="button" @click="showAddModal = false" class="text-sm text-gray-500 hover:text-gray-700">Close</button>
        </div>

        @if($availableCustomers->isEmpty())
            <p class="text-sm text-gray-500">All members are already registered for this programme.</p>
        @else
            <form action="{{ route('admin.event-programmes.registrations.store', $eventProgramme->id) }}" method="POST" enctype="multipart/form-data"
                  x-data="{
                      adults: 1,
                      children: 0,
                      jain: 0,
                      preSunset: 0,
                      transport: '{{ $eventProgramme->transport_mode === 'self' ? 'self' : 'mmlp' }}',
                      mmlpCount: 1,
                      get total() { return (parseInt(this.adults) || 0) + (parseInt(this.children) || 0); },
                      get regular() { return Math.max(0, this.total - (parseInt(this.jain) || 0)); }
                  }">
                @csrf
                <input type="hidden" name="status" value="confirmed">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select Member <span class="text-red-500">*</span></label>
                        <select name="customer_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <option value="">-- Choose Member --</option>
                            @foreach($availableCustomers as $cust)
                                <option value="{{ $cust->id }}">{{ $cust->name }} ({{ $cust->mobile }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Adults Count <span class="text-red-500">*</span></label>
                        <input type="number" name="adults_count" min="0" x-model.number="adults" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Children Count <span class="text-red-500">*</span></label>
                        <input type="number" name="children_count" min="0" x-model.number="children" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>

                    @if($eventProgramme->jain_food_available)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jain Meals Count (Max <span x-text="total"></span>)</label>
                            <input type="number" name="jain_meals_count" min="0" :max="total" x-model.number="jain" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <p class="text-xs text-gray-500 mt-1">Regular meals: <strong x-text="regular"></strong></p>
                        </div>
                    @endif

                    @if($eventProgramme->pre_sunset_meal_available)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Pre-Sunset Meals Count (Max <span x-text="total"></span>)</label>
                            <input type="number" name="pre_sunset_meals_count" min="0" :max="total" x-model.number="preSunset" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                    @endif

                    @if($eventProgramme->has_breakfast)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Breakfast Count (Max <span x-text="total"></span>)</label>
                            <input type="number" name="breakfast_count" min="0" :max="total" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                    @endif

                    @if($eventProgramme->has_lunch)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Lunch Count (Max <span x-text="total"></span>)</label>
                            <input type="number" name="lunch_count" min="0" :max="total" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                    @endif

                    @if($eventProgramme->has_snacks)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Snacks Count (Max <span x-text="total"></span>)</label>
                            <input type="number" name="snacks_count" min="0" :max="total" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                    @endif

                    @if($eventProgramme->has_dinner)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Dinner Count (Max <span x-text="total"></span>)</label>
                            <input type="number" name="dinner_count" min="0" :max="total" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Transport Preference</label>
                        <select name="transport_preference" x-model="transport" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            @if($eventProgramme->transport_mode !== 'self')
                                <option value="mmlp">MMLP Provided Transport</option>
                            @endif
                            <option value="self">Own Arrangement</option>
                        </select>
                    </div>

                    <div x-show="transport === 'mmlp'">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Members Using MMLP Transport</label>
                        <input type="number" name="mmlp_transport_count" min="1" :max="total" x-model.number="mmlpCount" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>

                    @if($eventProgramme->is_paid)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                            <select name="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                <option value="pending">Pending</option>
                                <option value="submitted">Submitted (Awaiting Verification)</option>
                                <option value="paid">Paid (Verified)</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Payment Screenshot</label>
                            <input type="file" name="payment_screenshot" accept="image/*" class="w-full text-xs text-gray-500">
                        </div>
                    @endif

                    <div class="md:col-span-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                        <input type="text" name="notes" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700">
                        Save Registration
                    </button>
                </div>
            </form>
        @endif
    </div>
    @endif

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.event-programmes.registrations', $eventProgramme->id) }}"
          class="bg-white rounded-xl border border-gray-200 p-4 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search member name or mobile..."
               class="px-3 py-2 border border-gray-300 rounded-lg text-sm">

        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <option value="">All Statuses</option>
            <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
            <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
        </select>

        <select name="payment_status" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <option value="">All Payment Statuses</option>
            <option value="pending" {{ request('payment_status') === 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="submitted" {{ request('payment_status') === 'submitted' ? 'selected' : '' }}>Submitted</option>
            <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid (Verified)</option>
            <option value="rejected" {{ request('payment_status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
            <option value="not_required" {{ request('payment_status') === 'not_required' ? 'selected' : '' }}>Free / Not Required</option>
        </select>

        <select name="transport_preference" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <option value="">All Transport</option>
            <option value="mmlp" {{ request('transport_preference') === 'mmlp' ? 'selected' : '' }}>MMLP Transport</option>
            <option value="self" {{ request('transport_preference') === 'self' ? 'selected' : '' }}>Own Arrangement</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-gray-800 hover:bg-gray-900">Filter</button>
            <a href="{{ route('admin.event-programmes.registrations', $eventProgramme->id) }}" class="px-3 py-2 rounded-lg text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200">Reset</a>
        </div>
    </form>

    {{-- Registrations Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Member</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Family Count</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Meals</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Transport</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Payment</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 text-sm">
                    @forelse($registrations as $reg)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-gray-900">{{ $reg->customer->name ?? 'N/A' }}</div>
                                <div class="text-xs text-gray-500">{{ $reg->customer->mobile ?? '' }}</div>
                                @if($reg->notes)
                                    <div class="text-xs text-gray-500 mt-1 italic">{{ Str::limit($reg->notes, 60) }}</div>
                                @endif
                                @if($reg->members && $reg->members->isNotEmpty())
                                    <div class="mt-2 space-y-1">
                                        @foreach($reg->members as $att)
                                            @php
                                                $pickedMeals = [];
                                                if ($att->breakfast) $pickedMeals[] = 'B';
                                                if ($att->lunch) $pickedMeals[] = 'L';
                                                if ($att->snacks) $pickedMeals[] = 'S';
                                                if ($att->dinner) $pickedMeals[] = 'D';
                                                if ($att->jain_food) $pickedMeals[] = 'Jain';
                                                if ($att->pre_sunset_meal) $pickedMeals[] = 'Pre-Sunset';
                                            @endphp
                                            <div class="text-[11px] bg-gray-50 border border-gray-200 rounded px-2 py-0.5 text-gray-700">
                                                <strong>{{ $att->member_name }}</strong> ({{ $att->relationship ?? ucfirst($att->person_type) }})
                                                • {{ strtoupper($att->transport_preference) }}
                                                @if(!empty($pickedMeals))
                                                    • {{ implode(', ', $pickedMeals) }}
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                <div class="font-semibold text-gray-900">Total: {{ $reg->total_members }}</div>
                                <div class="text-gray-600">Adults: {{ $reg->adults_count }} • Children: {{ $reg->children_count }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                <div>Jain: <strong class="text-purple-700">{{ $reg->jain_meals_count }}</strong></div>
                                <div>Regular: <strong class="text-blue-700">{{ $reg->regular_meals_count }}</strong></div>
                                <div>Pre-Sunset: <strong class="text-orange-600">{{ $reg->pre_sunset_meals_count }}</strong></div>
                                @if($eventProgramme->has_breakfast)<div>Breakfast: <strong>{{ $reg->breakfast_count }}</strong></div>@endif
                                @if($eventProgramme->has_lunch)<div>Lunch: <strong>{{ $reg->lunch_count }}</strong></div>@endif
                                @if($eventProgramme->has_snacks)<div>Snacks: <strong>{{ $reg->snacks_count }}</strong></div>@endif
                                @if($eventProgramme->has_dinner)<div>Dinner: <strong>{{ $reg->dinner_count }}</strong></div>@endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                @if($reg->transport_preference === 'mmlp')
                                    <span class="px-2 py-0.5 rounded bg-teal-50 text-teal-700 font-semibold">MMLP ({{ $reg->mmlp_transport_count }})</span>
                                    @if($reg->own_transport_count > 0)
                                        <div class="text-gray-500 mt-1">Own: {{ $reg->own_transport_count }}</div>
                                    @endif
                                @else
                                    <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 font-medium">Own ({{ $reg->own_transport_count }})</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                @php
                                    $payBadge = match($reg->payment_status) {
                                        'paid' => 'bg-green-100 text-green-800',
                                        'submitted' => 'bg-blue-100 text-blue-800',
                                        'pending' => 'bg-amber-100 text-amber-800',
                                        'rejected' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-100 text-gray-600',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full font-semibold {{ $payBadge }}">
                                    {{ ucfirst(str_replace('_', ' ', $reg->payment_status)) }}
                                </span>
                                @if($eventProgramme->is_paid)
                                    <div class="mt-1 text-gray-600">₹{{ number_format((float)$reg->payment_amount, 2) }}</div>
                                @endif
                                @if($reg->payment_screenshot)
                                    <button type="button"
                                            @click="previewUrl = '{{ asset('storage/' . $reg->payment_screenshot) }}'"
                                            class="mt-1 text-indigo-600 hover:underline block font-medium">
                                        View Screenshot
                                    </button>
                                @endif
                                @if(\App\Support\AdminPanel::can('event_registrations', 'edit') && $eventProgramme->is_paid && $reg->payment_status !== 'paid')
                                    <div class="flex gap-1 mt-1.5">
                                        <form action="{{ route('admin.event-programmes.registrations.verify-payment', [$eventProgramme->id, $reg->id]) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="payment_status" value="paid">
                                            <button type="submit" class="px-2 py-0.5 rounded bg-green-600 text-white hover:bg-green-700">Verify</button>
                                        </form>
                                        <form action="{{ route('admin.event-programmes.registrations.verify-payment', [$eventProgramme->id, $reg->id]) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="payment_status" value="rejected">
                                            <button type="submit" class="px-2 py-0.5 rounded bg-red-600 text-white hover:bg-red-700">Reject</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                <span class="px-2.5 py-1 rounded-full font-semibold {{ $reg->status === 'confirmed' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700' }}">
                                    {{ ucfirst($reg->status) }}
                                </span>
                                @if($reg->updated_by_admin)
                                    <div class="text-[11px] text-gray-400 mt-1">Edited by Admin</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-right text-xs font-medium">
                                @if(\App\Support\AdminPanel::can('event_registrations', 'edit'))
                                <a href="{{ route('admin.event-programmes.registrations.edit', [$eventProgramme->id, $reg->id]) }}"
                                   class="inline-flex items-center px-3 py-1.5 rounded bg-amber-500 text-white hover:bg-amber-600">
                                    Edit
                                </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-gray-500">No registrations found matching your criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $registrations->links() }}
        </div>
    </div>

    {{-- Screenshot Preview Modal --}}
    <div x-show="previewUrl" style="display: none;"
         class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4"
         @click.self="previewUrl = null">
        <div class="bg-white rounded-xl max-w-lg w-full p-4 shadow-xl">
            <div class="flex justify-between items-center mb-3">
                <h4 class="font-semibold text-gray-800">Payment Screenshot</h4>
                <button type="button" @click="previewUrl = null" class="text-sm text-gray-500 hover:text-gray-800">Close</button>
            </div>
            <img :src="previewUrl" alt="Payment screenshot" class="w-full max-h-[75vh] object-contain rounded-lg border border-gray-200">
        </div>
    </div>
</div>
@endsection
