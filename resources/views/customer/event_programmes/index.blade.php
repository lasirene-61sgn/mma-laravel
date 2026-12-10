@extends('customer.layout')

@section('title', 'Event Registration')
@section('subtitle', 'View upcoming programmes, register your family, and manage your food and transport preferences.')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- Upcoming Programmes --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Upcoming Programmes ({{ $upcomingProgrammes->count() }})</h2>

        @if($upcomingProgrammes->isEmpty())
            <p class="text-gray-500 text-sm py-4">No upcoming programmes available for registration right now.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach($upcomingProgrammes as $programme)
                    @php $myReg = $programme->registrations->first(); @endphp
                    <div class="border border-gray-200 rounded-xl p-5 hover:shadow-md transition bg-white flex flex-col justify-between">
                        <div>
                            @if($programme->banner_image)
                                <img src="{{ asset('storage/' . $programme->banner_image) }}" alt="{{ $programme->name }}" class="w-full h-40 object-cover rounded-lg mb-4 border border-gray-100">
                            @endif

                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-lg font-bold text-gray-900">{{ $programme->name }}</h3>
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold flex-shrink-0 {{ $programme->is_registration_open ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700' }}">
                                    {{ $programme->is_registration_open ? 'Open' : 'Closed' }}
                                </span>
                            </div>

                            <div class="mt-2 text-sm text-gray-600 space-y-1">
                                <div><strong>Date:</strong> {{ $programme->programme_date?->format('d M Y') }}</div>
                                <div><strong>Venue:</strong> {{ $programme->venue }}</div>
                                <div><strong>Last Date to Confirm:</strong> {{ $programme->last_confirmation_date?->format('d M Y') }}</div>
                                <div><strong>Coordinator:</strong> {{ $programme->coordinator_name }} ({{ $programme->coordinator_contact }})</div>
                                @if($programme->is_paid)
                                    <div><strong>Fee:</strong> ₹{{ number_format((float)$programme->registration_fee, 2) }} ({{ $programme->fee_type === 'per_person' ? 'Per Person' : 'Per Family' }})</div>
                                @else
                                    <div><strong>Fee:</strong> <span class="text-emerald-700 font-medium">Free</span></div>
                                @endif
                            </div>

                            @if($myReg)
                                <div class="mt-3 p-3 rounded-lg bg-indigo-50 border border-indigo-100 text-xs text-indigo-900">
                                    <div class="font-semibold">
                                        Your Status: {{ ucfirst($myReg->status) }}
                                        @if($myReg->status === 'confirmed')
                                            ({{ $myReg->total_members }} Members: {{ $myReg->adults_count }}A / {{ $myReg->children_count }}C)
                                        @endif
                                    </div>
                                    @if($programme->is_paid && $myReg->status === 'confirmed')
                                        <div class="mt-0.5">Payment: <strong>{{ ucfirst(str_replace('_', ' ', $myReg->payment_status)) }}</strong></div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="mt-4 pt-3 border-t border-gray-100">
                            <a href="{{ route('customer.event-programmes.show', $programme->id) }}"
                               class="w-full inline-flex justify-center items-center px-4 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition">
                                @if($customer->isFamilyViewer())
                                    View Details (Read-Only)
                                @elseif($myReg && $programme->is_registration_open)
                                    View / Modify Registration
                                @elseif($myReg)
                                    View Registration Details
                                @elseif($programme->is_registration_open)
                                    View Details &amp; Register
                                @else
                                    View Programme Details
                                @endif
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Past Programmes --}}
    @if($pastProgrammes->isNotEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Past Programmes ({{ $pastProgrammes->count() }})</h2>
            <div class="space-y-3">
                @foreach($pastProgrammes as $programme)
                    @php $myReg = $programme->registrations->first(); @endphp
                    <div class="border border-gray-200 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <div class="font-semibold text-gray-900">{{ $programme->name }}</div>
                            <div class="text-xs text-gray-500">{{ $programme->programme_date?->format('d M Y') }} • {{ $programme->venue }}</div>
                            @if($myReg)
                                <div class="text-xs text-indigo-700 mt-1">Registered: {{ $myReg->total_members }} members ({{ ucfirst($myReg->status) }})</div>
                            @endif
                        </div>
                        <a href="{{ route('customer.event-programmes.show', $programme->id) }}"
                           class="px-3.5 py-2 rounded-lg text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 text-center">
                            View Details
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
