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
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Member Name</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Mobile</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Members</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Payment Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase print:hidden">Screenshot &amp; Verify</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($pendingPaymentRegistrations as $reg)
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $reg->customer->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $reg->customer->mobile ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $reg->total_members }} ({{ $reg->adults_count }}A / {{ $reg->children_count }}C)</td>
                            <td class="px-4 py-3 font-semibold text-gray-800">₹{{ number_format((float)$reg->payment_amount, 2) }}</td>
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

    {{-- Section: Full Participating Families Breakdown --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 bg-gray-50 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">All Participating Families ({{ $confirmedRegistrations->total() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Family / Member</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Mobile</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Adults</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Children</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Jain</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Regular</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Pre-Sunset</th>
                        @if($eventProgramme->has_breakfast)<th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Breakfast</th>@endif
                        @if($eventProgramme->has_lunch)<th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Lunch</th>@endif
                        @if($eventProgramme->has_snacks)<th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Snacks</th>@endif
                        @if($eventProgramme->has_dinner)<th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Dinner</th>@endif
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">MMLP Trans.</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Own Trans.</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Payment</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($confirmedRegistrations as $index => $reg)
                        <tr>
                            <td class="px-4 py-3 text-gray-500">{{ ($confirmedRegistrations->firstItem() ?? 1) + $index }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $reg->customer->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $reg->customer->mobile ?? '' }}</td>
                            <td class="px-4 py-3 text-center">{{ $reg->adults_count }}</td>
                            <td class="px-4 py-3 text-center">{{ $reg->children_count }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-purple-700">{{ $reg->jain_meals_count }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-blue-700">{{ $reg->regular_meals_count }}</td>
                            <td class="px-4 py-3 text-center font-semibold text-orange-600">{{ $reg->pre_sunset_meals_count }}</td>
                            @if($eventProgramme->has_breakfast)<td class="px-4 py-3 text-center">{{ $reg->breakfast_count }}</td>@endif
                            @if($eventProgramme->has_lunch)<td class="px-4 py-3 text-center">{{ $reg->lunch_count }}</td>@endif
                            @if($eventProgramme->has_snacks)<td class="px-4 py-3 text-center">{{ $reg->snacks_count }}</td>@endif
                            @if($eventProgramme->has_dinner)<td class="px-4 py-3 text-center">{{ $reg->dinner_count }}</td>@endif
                            <td class="px-4 py-3 text-center font-semibold text-teal-700">{{ $reg->mmlp_transport_count }}</td>
                            <td class="px-4 py-3 text-center">{{ $reg->own_transport_count }}</td>
                            <td class="px-4 py-3 text-xs">{{ ucfirst(str_replace('_', ' ', $reg->payment_status)) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-6 py-6 text-center text-gray-500">No confirmed registrations yet.</td>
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
