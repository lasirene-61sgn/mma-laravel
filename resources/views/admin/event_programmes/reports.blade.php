@extends('admin.layout.app')

@section('title', 'Committee Reports')

@section('content')
<div class="p-4 md:p-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6 print:hidden">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 tracking-tight">Committee Report: {{ $eventProgramme->name }}</h2>
            <p class="text-sm text-gray-500 mt-1">
                Date: {{ $eventProgramme->programme_date?->format('d M Y') }} • Venue: {{ $eventProgramme->venue }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.event-programmes.registrations', $eventProgramme->id) }}"
               class="px-3.5 py-2 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50">
                Manage Registrations
            </a>
            <a href="{{ route('admin.event-programmes.reports.export-csv', ['eventProgramme' => $eventProgramme->id, 'scope' => 'all']) }}"
               class="px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700">
                Export All CSV
            </a>
            <a href="{{ route('admin.event-programmes.reports.export-csv', ['eventProgramme' => $eventProgramme->id, 'scope' => 'pending_payments']) }}"
               class="px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-amber-600 hover:bg-amber-700">
                Export Pending Payments CSV
            </a>
            <button type="button" onclick="window.print()"
                    class="px-3.5 py-2 rounded-lg text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700">
                Print Report
            </button>
        </div>
    </div>

    {{-- Print Header --}}
    <div class="hidden print:block mb-4 border-b pb-3">
        <h1 class="text-xl font-bold">{{ $eventProgramme->name }} — Committee Report</h1>
        <p class="text-sm">Date: {{ $eventProgramme->programme_date?->format('d M Y') }} | Venue: {{ $eventProgramme->venue }} | Coordinator: {{ $eventProgramme->coordinator_name }} ({{ $eventProgramme->coordinator_contact }})</p>
    </div>

    {{-- All 8 Required Committee Metrics --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="text-xs font-semibold text-gray-500 uppercase">Total Participating Families</div>
            <div class="text-3xl font-bold text-gray-900 mt-1">{{ $summary['total_families'] }}</div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="text-xs font-semibold text-gray-500 uppercase">Total Adults &amp; Children</div>
            <div class="text-2xl font-bold text-indigo-700 mt-1">
                {{ $summary['total_adults'] }} Adults + {{ $summary['total_children'] }} Children
            </div>
            <div class="text-xs text-gray-500 mt-1">Grand Total: {{ $summary['total_members'] }} members</div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="text-xs font-semibold text-gray-500 uppercase">Meal Requirements</div>
            <div class="mt-1 space-y-0.5 text-sm">
                <div>Jain Meals: <strong class="text-purple-700">{{ $summary['jain_meals_required'] }}</strong></div>
                <div>Regular Meals: <strong class="text-blue-700">{{ $summary['regular_meals_required'] }}</strong></div>
                <div>Pre-Sunset Meals: <strong class="text-orange-600">{{ $summary['pre_sunset_meals_required'] }}</strong></div>
                @if($eventProgramme->has_breakfast)<div>Breakfast: <strong>{{ $summary['breakfast_meals_required'] }}</strong></div>@endif
                @if($eventProgramme->has_lunch)<div>Lunch: <strong>{{ $summary['lunch_meals_required'] }}</strong></div>@endif
                @if($eventProgramme->has_snacks)<div>Snacks: <strong>{{ $summary['snacks_meals_required'] }}</strong></div>@endif
                @if($eventProgramme->has_dinner)<div>Dinner: <strong>{{ $summary['dinner_meals_required'] }}</strong></div>@endif
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="text-xs font-semibold text-gray-500 uppercase">Transport &amp; Payments</div>
            <div class="mt-1 space-y-0.5 text-sm">
                <div>MMLP Transport: <strong class="text-teal-700">{{ $summary['mmlp_transport_members'] }}</strong></div>
                <div>Own Transport: <strong class="text-gray-800">{{ $summary['own_transport_members'] }}</strong></div>
                <div>Pending Payments: <strong class="text-red-600">{{ $summary['pending_payments_count'] }}</strong></div>
            </div>
        </div>
    </div>

    {{-- Section: Pending Payments List --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm mb-8 overflow-hidden">
        <div class="px-5 py-4 bg-amber-50 border-b border-amber-100 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold text-amber-900">Members with Pending Payments ({{ $pendingPaymentRegistrations->total() }})</h3>
                <p class="text-xs text-amber-700">Includes unpaid, screenshot-submitted (awaiting verification), and rejected payments.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Main Member</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Mobile</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Family / Attending</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Amount &amp; Reference</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Payment Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase print:hidden">Screenshot &amp; Verify</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($pendingPaymentRegistrations as $reg)
                        @php
                            $profileFamilyCount = ($reg->customer?->familyMembers?->count() ?? 0) + 1;
                            $totalHouseholdCount = max($reg->total_members, $profileFamilyCount);
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-900">
                                {{ $reg->customer->name ?? 'N/A' }}
                                @if($reg->notes)
                                    <div class="text-xs font-normal text-gray-500 mt-0.5">Note: {{ $reg->notes }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $reg->customer->mobile ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-gray-700 text-xs">
                                <div><span class="font-semibold text-indigo-700">{{ $reg->total_members }}</span> Attending / <span class="font-semibold">{{ $totalHouseholdCount }}</span> Total Family</div>
                                <div class="text-gray-500">({{ $reg->adults_count }} Adults, {{ $reg->children_count }} Children)</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-800">₹{{ number_format((float)$reg->payment_amount, 2) }}</div>
                                @if($reg->payment_reference)
                                    <div class="text-xs text-gray-500">Ref: {{ $reg->payment_reference }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $reg->payment_status === 'submitted' ? 'bg-blue-100 text-blue-800' : ($reg->payment_status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ ucfirst($reg->payment_status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 print:hidden">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    @if($reg->payment_screenshot)
                                        <a href="{{ asset('storage/' . $reg->payment_screenshot) }}" target="_blank" class="text-indigo-600 hover:underline font-medium">View Screenshot</a>
                                    @else
                                        <span class="text-gray-400">No screenshot</span>
                                    @endif
                                    <form action="{{ route('admin.event-programmes.registrations.verify-payment', [$eventProgramme->id, $reg->id]) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="payment_status" value="paid">
                                        <button type="submit" class="px-2 py-1 rounded bg-green-600 text-white hover:bg-green-700">Mark Paid</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-6 text-center text-gray-500">No pending payments.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pendingPaymentRegistrations->hasPages())
            <div class="px-4 py-3 border-t border-gray-200 print:hidden">
                {{ $pendingPaymentRegistrations->links() }}
            </div>
        @endif
    </div>

    {{-- Section: Full Participating Families Breakdown (Per-Member Table) --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 bg-gray-50 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">All Participating Families ({{ $confirmedRegistrations->total() }})</h3>
                <p class="text-xs text-gray-500">Shows main member, total household members vs attending count, and each member's meal, transport, and payment details.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            @php
                $transportLabels = collect($eventProgramme->getTransportOptions())->pluck('label', 'key')->all();
            @endphp
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Main Member</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Mobile</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Family Count</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Member / Family Member</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Attendance</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Meal Preference</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Transport Preference</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Payment</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($confirmedRegistrations as $index => $reg)
                        @php
                            $profileFamily = $reg->customer?->familyMembers ?? collect();
                            $savedAttendees = $reg->members ?? collect();
                            $totalHouseholdCount = max($reg->total_members, $profileFamily->count() + 1);
                            $notAttendingCount = max(0, $totalHouseholdCount - $reg->total_members);
                            $memberRows = [];

                            $formatAttendeeMeals = function ($att) {
                                $parts = [];
                                if ($att->breakfast) $parts[] = 'Breakfast';
                                if ($att->lunch) $parts[] = 'Lunch';
                                if ($att->snacks) $parts[] = 'Snacks';
                                if ($att->dinner) $parts[] = 'Dinner';
                                $parts[] = $att->jain_food ? 'Jain Food' : 'Regular Food';
                                if ($att->pre_sunset_meal) $parts[] = 'Pre-Sunset';
                                return implode(', ', $parts);
                            };

                            $formatAttendeeTransport = function ($att) use ($transportLabels) {
                                if ($att->transport_option_key && isset($transportLabels[$att->transport_option_key])) {
                                    return $transportLabels[$att->transport_option_key];
                                }
                                return $att->transport_preference === 'mmlp' ? 'Provided by MMLP' : 'Self-arranged';
                            };

                            if ($savedAttendees->isNotEmpty()) {
                                $savedSelf = $savedAttendees->firstWhere('family_member_id', null);
                                $savedByFamilyId = $savedAttendees->whereNotNull('family_member_id')->keyBy('family_member_id');
                                $seenSavedIds = [];

                                $memberRows[] = [
                                    'name' => $reg->customer->name ?? 'Primary Member',
                                    'meta' => 'Self • ' . ucfirst((string) ($savedSelf?->person_type ?? 'adult')),
                                    'attending' => (bool) $savedSelf,
                                    'meals' => $savedSelf ? $formatAttendeeMeals($savedSelf) : '—',
                                    'transport' => $savedSelf ? $formatAttendeeTransport($savedSelf) : '—',
                                ];

                                foreach ($profileFamily as $fm) {
                                    $matched = $savedByFamilyId->get($fm->id);
                                    if ($matched) {
                                        $seenSavedIds[] = $matched->id;
                                    }
                                    $defaultType = ($fm->date_of_birth && \Carbon\Carbon::parse($fm->date_of_birth)->age < 18) ? 'Child' : 'Adult';
                                    $memberRows[] = [
                                        'name' => $fm->name,
                                        'meta' => ($fm->relationship ?? 'Family') . ' • ' . ucfirst((string) ($matched?->person_type ?? $defaultType)),
                                        'attending' => (bool) $matched,
                                        'meals' => $matched ? $formatAttendeeMeals($matched) : '—',
                                        'transport' => $matched ? $formatAttendeeTransport($matched) : '—',
                                    ];
                                }

                                foreach ($savedAttendees as $extraAtt) {
                                    if ($extraAtt->family_member_id !== null && !in_array($extraAtt->id, $seenSavedIds, true)) {
                                        $memberRows[] = [
                                            'name' => $extraAtt->member_name,
                                            'meta' => ($extraAtt->relationship ?? 'Family') . ' • ' . ucfirst((string) $extraAtt->person_type),
                                            'attending' => true,
                                            'meals' => $formatAttendeeMeals($extraAtt),
                                            'transport' => $formatAttendeeTransport($extraAtt),
                                        ];
                                    }
                                }
                            } else {
                                $aggMeals = [];
                                if ($eventProgramme->has_breakfast && $reg->breakfast_count > 0) $aggMeals[] = 'Breakfast: ' . $reg->breakfast_count;
                                if ($eventProgramme->has_lunch && $reg->lunch_count > 0) $aggMeals[] = 'Lunch: ' . $reg->lunch_count;
                                if ($eventProgramme->has_snacks && $reg->snacks_count > 0) $aggMeals[] = 'Snacks: ' . $reg->snacks_count;
                                if ($eventProgramme->has_dinner && $reg->dinner_count > 0) $aggMeals[] = 'Dinner: ' . $reg->dinner_count;
                                if ($reg->jain_meals_count > 0) $aggMeals[] = 'Jain: ' . $reg->jain_meals_count;
                                if ($reg->regular_meals_count > 0) $aggMeals[] = 'Regular: ' . $reg->regular_meals_count;
                                if ($reg->pre_sunset_meals_count > 0) $aggMeals[] = 'Pre-Sunset: ' . $reg->pre_sunset_meals_count;

                                $aggTransport = [];
                                if ($reg->mmlp_transport_count > 0) $aggTransport[] = 'MMLP: ' . $reg->mmlp_transport_count;
                                if ($reg->own_transport_count > 0) $aggTransport[] = 'Self: ' . $reg->own_transport_count;

                                $memberRows[] = [
                                    'name' => ($reg->customer->name ?? 'Primary Member') . ' (Family Summary)',
                                    'meta' => $reg->adults_count . ' Adult(s), ' . $reg->children_count . ' Child(ren)',
                                    'attending' => $reg->total_members > 0,
                                    'meals' => !empty($aggMeals) ? implode(', ', $aggMeals) : '—',
                                    'transport' => !empty($aggTransport) ? implode(', ', $aggTransport) : '—',
                                ];
                            }

                            $rowCount = count($memberRows);
                            $serialNumber = ($confirmedRegistrations->firstItem() ?? 1) + $index;
                        @endphp

                        @foreach($memberRows as $rowIndex => $mRow)
                            <tr class="{{ $rowIndex === 0 ? 'border-t-2 border-gray-300' : 'bg-gray-50/40' }}">
                                @if($rowIndex === 0)
                                    <td rowspan="{{ $rowCount }}" class="px-4 py-3 text-gray-500 align-top font-medium">{{ $serialNumber }}</td>
                                    <td rowspan="{{ $rowCount }}" class="px-4 py-3 align-top">
                                        <div class="font-semibold text-gray-900">{{ $reg->customer->name ?? 'N/A' }}</div>
                                        @if($reg->notes)
                                            <div class="text-xs text-gray-500 mt-1">Note: {{ $reg->notes }}</div>
                                        @endif
                                    </td>
                                    <td rowspan="{{ $rowCount }}" class="px-4 py-3 text-gray-700 align-top whitespace-nowrap">{{ $reg->customer->mobile ?? 'N/A' }}</td>
                                    <td rowspan="{{ $rowCount }}" class="px-4 py-3 align-top text-xs space-y-1 min-w-[150px]">
                                        <div class="font-semibold text-gray-900">Total Family: {{ $totalHouseholdCount }}</div>
                                        <div class="text-emerald-700 font-semibold">Attending: {{ $reg->total_members }} ({{ $reg->adults_count }}A / {{ $reg->children_count }}C)</div>
                                        @if($notAttendingCount > 0)
                                            <div class="text-gray-500">Not Attending: {{ $notAttendingCount }}</div>
                                        @endif
                                    </td>
                                @endif

                                <td class="px-4 py-2.5 align-top">
                                    <div class="font-medium text-gray-900">{{ $mRow['name'] }}</div>
                                    <div class="text-xs text-gray-500">{{ $mRow['meta'] }}</div>
                                </td>
                                <td class="px-4 py-2.5 align-top whitespace-nowrap">
                                    @if($mRow['attending'])
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Attending</span>
                                    @else
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">Not Attending</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 align-top text-xs text-gray-700">
                                    {{ $mRow['meals'] }}
                                </td>
                                <td class="px-4 py-2.5 align-top text-xs text-gray-700 whitespace-nowrap">
                                    {{ $mRow['transport'] }}
                                </td>

                                @if($rowIndex === 0)
                                    <td rowspan="{{ $rowCount }}" class="px-4 py-3 align-top text-xs space-y-1 min-w-[150px]">
                                        @if($eventProgramme->is_paid)
                                            <div class="font-semibold text-gray-900 text-sm">₹{{ number_format((float) $reg->payment_amount, 2) }}</div>
                                            <div class="text-gray-500">
                                                @if($eventProgramme->fee_type === 'per_person')
                                                    ₹{{ number_format((float) $eventProgramme->registration_fee, 2) }} &times; {{ $reg->total_members }}
                                                @else
                                                    Per Family
                                                @endif
                                            </div>
                                        @else
                                            <div class="font-medium text-gray-600">Free</div>
                                        @endif
                                        <div>
                                            <span class="inline-flex px-2 py-0.5 rounded-full font-semibold {{ $reg->payment_status === 'paid' ? 'bg-green-100 text-green-800' : ($reg->payment_status === 'submitted' ? 'bg-blue-100 text-blue-800' : ($reg->payment_status === 'rejected' ? 'bg-red-100 text-red-800' : ($reg->payment_status === 'not_required' ? 'bg-gray-100 text-gray-700' : 'bg-amber-100 text-amber-800'))) }}">
                                                {{ ucfirst(str_replace('_', ' ', $reg->payment_status)) }}
                                            </span>
                                        </div>
                                        @if($reg->payment_reference)
                                            <div class="text-gray-600 break-all">Ref: {{ $reg->payment_reference }}</div>
                                        @endif
                                        @if($reg->payment_screenshot)
                                            <div>
                                                <a href="{{ asset('storage/' . $reg->payment_screenshot) }}" target="_blank" class="text-indigo-600 hover:underline font-medium print:hidden">View Screenshot</a>
                                            </div>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-6 text-center text-gray-500">No confirmed registrations yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($confirmedRegistrations->hasPages())
            <div class="px-4 py-3 border-t border-gray-200 print:hidden">
                {{ $confirmedRegistrations->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
