@extends('customer.layout')

@section('title', $eventProgramme->name)
@section('subtitle', 'Programme details and family registration')

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('customer.event-programmes.index') }}"
           class="inline-flex items-center px-3.5 py-2 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50">
            ← Back to Programmes
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Committee Information Card --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        @if($eventProgramme->banner_image)
            <img src="{{ asset('storage/' . $eventProgramme->banner_image) }}" alt="{{ $eventProgramme->name }}"
                 class="w-full max-h-72 object-cover rounded-xl mb-5 border border-gray-100">
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-gray-100">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">{{ $eventProgramme->name }}</h2>
                <p class="text-sm text-gray-600 mt-1">{{ $eventProgramme->venue }}</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-semibold self-start {{ $eventProgramme->is_registration_open ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700' }}">
                {{ $eventProgramme->is_registration_open ? 'Registration Open Until ' . $eventProgramme->last_confirmation_date?->format('d M Y') : 'Registration Locked (Closed ' . $eventProgramme->last_confirmation_date?->format('d M Y') . ')' }}
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-5 text-sm text-gray-700">
            <div><strong>Programme Date:</strong> {{ $eventProgramme->programme_date?->format('d M Y') }}</div>
            <div><strong>Last Date for Confirmation:</strong> {{ $eventProgramme->last_confirmation_date?->format('d M Y') }}</div>
            <div><strong>Arrival Timing:</strong> {{ $eventProgramme->arrival_at ? $eventProgramme->arrival_at->format('d M Y, h:i A') : 'Not specified' }}</div>
            <div><strong>Departure Timing:</strong> {{ $eventProgramme->departure_at ? $eventProgramme->departure_at->format('d M Y, h:i A') : 'Not specified' }}</div>
            <div><strong>Programme Coordinator:</strong> {{ $eventProgramme->coordinator_name }}</div>
            <div><strong>Coordinator Contact:</strong> <a href="tel:{{ $eventProgramme->coordinator_contact }}" class="text-indigo-600 font-semibold">{{ $eventProgramme->coordinator_contact }}</a></div>

            <div class="md:col-span-2">
                <strong>Food Arrangements:</strong>
                <div class="flex flex-wrap gap-2 mt-1.5">
                    @forelse($eventProgramme->getIncludedMealsList() as $meal)
                        <span class="px-2.5 py-1 rounded-md bg-blue-50 text-blue-800 text-xs font-semibold">{{ $meal }}</span>
                    @empty
                        <span class="text-gray-500">None specified</span>
                    @endforelse
                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold {{ $eventProgramme->jain_food_available ? 'bg-purple-100 text-purple-800' : 'bg-gray-100 text-gray-600' }}">
                        Jain Food: {{ $eventProgramme->jain_food_available ? 'Available' : 'Not Available' }}
                    </span>
                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold {{ $eventProgramme->pre_sunset_meal_available ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-600' }}">
                        Pre-Sunset Meal: {{ $eventProgramme->pre_sunset_meal_available ? 'Available' : 'Not Available' }}
                    </span>
                </div>
                @if($eventProgramme->pre_sunset_notes)
                    <p class="text-xs text-orange-700 mt-1.5">Pre-Sunset Info: {{ $eventProgramme->pre_sunset_notes }}</p>
                @endif
                @if($eventProgramme->food_notes)
                    <p class="text-xs text-gray-600 mt-1">{{ $eventProgramme->food_notes }}</p>
                @endif
            </div>

            <div class="md:col-span-2">
                <strong>Transport Arrangements:</strong> {{ $eventProgramme->transport_mode_label }}
                @if($eventProgramme->transport_details)
                    <p class="text-xs text-gray-600 mt-1">{{ $eventProgramme->transport_details }}</p>
                @endif
            </div>

            @if($eventProgramme->schedule)
                <div class="md:col-span-2">
                    <strong>Programme Schedule:</strong>
                    <div class="mt-1.5 p-3.5 rounded-lg bg-gray-50 border border-gray-200 whitespace-pre-line text-xs text-gray-700">{{ $eventProgramme->schedule }}</div>
                </div>
            @endif

            @if($eventProgramme->cancellation_policy)
                <div class="md:col-span-2">
                    <strong>Cancellation &amp; Refund Policy:</strong>
                    <div class="mt-1.5 p-3.5 rounded-lg bg-amber-50 border border-amber-100 whitespace-pre-line text-xs text-amber-900">{{ $eventProgramme->cancellation_policy }}</div>
                </div>
            @endif
        </div>
    </div>

    {{-- Member Registration / Modification Form --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4 pb-3 border-b border-gray-100">
            <div>
                <h3 class="text-xl font-bold text-gray-900">
                    {{ $registration ? 'Your Family Registration' : 'Register for This Programme' }}
                </h3>
                @if($registration)
                    <p class="text-xs text-gray-500 mt-0.5">
                        Current Status: <strong class="{{ $registration->status === 'confirmed' ? 'text-green-700' : 'text-red-700' }}">{{ ucfirst($registration->status) }}</strong>
                        • Last Updated: {{ $registration->updated_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}
                    </p>
                @endif
            </div>

            @if($registration && $registration->status === 'confirmed' && $eventProgramme->is_registration_open && !$customer->isFamilyViewer())
                <form action="{{ route('customer.event-programmes.cancel', $eventProgramme->id) }}" method="POST"
                      onsubmit="return confirm('Are you sure you want to cancel your registration?');">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-lg text-xs font-semibold text-red-700 bg-red-50 border border-red-200 hover:bg-red-100">
                        Cancel Registration
                    </button>
                </form>
            @endif
        </div>

        @if($customer->isFamilyViewer())
            <div class="p-4 rounded-lg bg-purple-50 border border-purple-200 text-sm text-purple-900 mb-5">
                <strong>Family Viewer (View-Only Access):</strong> Event registrations, modifications, cancellations, and payments can only be made through the primary member login.
            </div>
        @elseif(!$eventProgramme->is_registration_open)
            <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-sm text-red-800 mb-5">
                <strong>Registration Closed:</strong> The confirmation deadline ({{ $eventProgramme->last_confirmation_date?->format('d M Y') }}) has passed.
                Members cannot add or modify registrations online. Please contact <strong>{{ $eventProgramme->coordinator_name }}</strong> at <strong>{{ $eventProgramme->coordinator_contact }}</strong> for any changes.
            </div>
        @endif

        @php
            $canEdit = $eventProgramme->is_registration_open && !$customer->isFamilyViewer();
            $adultsVal = old('adults_count', $registration ? $registration->adults_count : 1);
            $childrenVal = old('children_count', $registration ? $registration->children_count : 0);
            $jainVal = old('jain_meals_count', $registration ? $registration->jain_meals_count : 0);
            $preSunsetVal = old('pre_sunset_meals_count', $registration ? $registration->pre_sunset_meals_count : 0);
            $breakfastVal = old('breakfast_count', $registration ? $registration->breakfast_count : 0);
            $lunchVal = old('lunch_count', $registration ? $registration->lunch_count : 0);
            $snacksVal = old('snacks_count', $registration ? $registration->snacks_count : 0);
            $dinnerVal = old('dinner_count', $registration ? $registration->dinner_count : 0);
            $transportVal = old('transport_preference', $registration ? $registration->transport_preference : ($eventProgramme->transport_mode === 'mmlp' ? 'mmlp' : 'self'));
            $mmlpCountVal = old('mmlp_transport_count', $registration ? $registration->mmlp_transport_count : 1);
        @endphp

        <form action="{{ route('customer.event-programmes.save', $eventProgramme->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <fieldset {{ !$canEdit ? 'disabled' : '' }}>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="adults_count" class="block text-sm font-medium text-gray-700 mb-1">Number of Adults <span class="text-red-500">*</span></label>
                        <input type="number" id="adults_count" name="adults_count" min="0" value="{{ $adultsVal }}" required
                               class="form-control">
                    </div>

                    <div>
                        <label for="children_count" class="block text-sm font-medium text-gray-700 mb-1">Number of Children <span class="text-red-500">*</span></label>
                        <input type="number" id="children_count" name="children_count" min="0" value="{{ $childrenVal }}" required
                               class="form-control">
                    </div>

                    <div class="md:col-span-2 p-3 rounded-lg bg-indigo-50 border border-indigo-100 text-sm text-indigo-900 flex flex-wrap gap-4">
                        <span>Total Family Members Attending: <strong id="calc_total_members">{{ $adultsVal + $childrenVal }}</strong></span>
                        <span>Regular Meals: <strong id="calc_regular_meals">{{ max(0, ($adultsVal + $childrenVal) - $jainVal) }}</strong></span>
                    </div>

                    @if($eventProgramme->jain_food_available)
                        <div>
                            <label for="jain_meals_count" class="block text-sm font-medium text-gray-700 mb-1">Individual Jain Food Required (Members Count)</label>
                            <input type="number" id="jain_meals_count" name="jain_meals_count" min="0" value="{{ $jainVal }}"
                                   class="form-control">
                            <p class="text-xs text-gray-500 mt-1">Remaining members will receive regular meals.</p>
                        </div>
                    @endif

                    @if($eventProgramme->pre_sunset_meal_available)
                        <div>
                            <label for="pre_sunset_meals_count" class="block text-sm font-medium text-gray-700 mb-1">Individual Pre-Sunset Meal Required (Members Count)</label>
                            <input type="number" id="pre_sunset_meals_count" name="pre_sunset_meals_count" min="0" value="{{ $preSunsetVal }}"
                                   class="form-control">
                        </div>
                    @endif

                    @if($eventProgramme->has_breakfast)
                        <div>
                            <label for="breakfast_count" class="block text-sm font-medium text-gray-700 mb-1">Breakfast Attending (Members Count)</label>
                            <input type="number" id="breakfast_count" name="breakfast_count" min="0" value="{{ $breakfastVal }}"
                                   class="form-control meal-count-input">
                        </div>
                    @endif

                    @if($eventProgramme->has_lunch)
                        <div>
                            <label for="lunch_count" class="block text-sm font-medium text-gray-700 mb-1">Lunch Attending (Members Count)</label>
                            <input type="number" id="lunch_count" name="lunch_count" min="0" value="{{ $lunchVal }}"
                                   class="form-control meal-count-input">
                        </div>
                    @endif

                    @if($eventProgramme->has_snacks)
                        <div>
                            <label for="snacks_count" class="block text-sm font-medium text-gray-700 mb-1">Snacks Attending (Members Count)</label>
                            <input type="number" id="snacks_count" name="snacks_count" min="0" value="{{ $snacksVal }}"
                                   class="form-control meal-count-input">
                        </div>
                    @endif

                    @if($eventProgramme->has_dinner)
                        <div>
                            <label for="dinner_count" class="block text-sm font-medium text-gray-700 mb-1">Dinner Attending (Members Count)</label>
                            <input type="number" id="dinner_count" name="dinner_count" min="0" value="{{ $dinnerVal }}"
                                   class="form-control meal-count-input">
                        </div>
                    @endif

                    <div>
                        <label for="transport_preference" class="block text-sm font-medium text-gray-700 mb-1">Transport Preference <span class="text-red-500">*</span></label>
                        <select id="transport_preference" name="transport_preference" class="form-select">
                            @if($eventProgramme->transport_mode !== 'self')
                                <option value="mmlp" {{ $transportVal === 'mmlp' ? 'selected' : '' }}>MMLP Provided Transport</option>
                            @endif
                            <option value="self" {{ $transportVal === 'self' ? 'selected' : '' }}>Own Arrangement</option>
                        </select>
                    </div>

                    <div id="mmlp_count_wrapper" style="{{ $transportVal === 'mmlp' && $eventProgramme->transport_mode !== 'self' ? '' : 'display:none;' }}">
                        <label for="mmlp_transport_count" class="block text-sm font-medium text-gray-700 mb-1">Number of Members Requiring MMLP Transport</label>
                        <input type="number" id="mmlp_transport_count" name="mmlp_transport_count" min="1" value="{{ $mmlpCountVal }}"
                               class="form-control">
                    </div>
                </div>

                @if($eventProgramme->is_paid)
                    <div class="mt-6 pt-5 border-t border-gray-200">
                        <h4 class="text-md font-bold text-gray-800 mb-3">Payment Details</h4>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 bg-amber-50/50 border border-amber-200 rounded-xl p-4 mb-4">
                            <div class="text-sm text-gray-700 space-y-1.5">
                                <div>
                                    <strong>Fee:</strong> ₹{{ number_format((float)$eventProgramme->registration_fee, 2) }}
                                    ({{ $eventProgramme->fee_type === 'per_person' ? 'Per Person' : 'Per Family' }})
                                </div>
                                <div>
                                    <strong>Your Total Payable Amount:</strong>
                                    <span class="text-lg font-bold text-indigo-700">₹<span id="calc_payable">{{ number_format($eventProgramme->calculateExpectedFee($adultsVal + $childrenVal), 2, '.', '') }}</span></span>
                                </div>
                                @if($registration)
                                    <div>
                                        <strong>Payment Status:</strong>
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-white border border-gray-300">
                                            {{ ucfirst(str_replace('_', ' ', $registration->payment_status)) }}
                                        </span>
                                        @if($registration->payment_remark)
                                            <div class="text-xs text-red-600 mt-1">Committee Remark: {{ $registration->payment_remark }}</div>
                                        @endif
                                    </div>
                                @endif
                                @if($eventProgramme->payment_instructions)
                                    <div class="pt-2 text-xs whitespace-pre-line text-gray-700">
                                        <strong>Instructions:</strong><br>{{ $eventProgramme->payment_instructions }}
                                    </div>
                                @endif
                            </div>

                            @if($eventProgramme->payment_qr_image)
                                <div class="flex flex-col items-start md:items-end">
                                    <span class="text-xs font-semibold text-gray-600 mb-1">Scan QR to Pay</span>
                                    <img src="{{ asset('storage/' . $eventProgramme->payment_qr_image) }}" alt="Payment QR" class="h-40 rounded-lg border border-gray-200 bg-white p-1">
                                </div>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="payment_reference" class="block text-sm font-medium text-gray-700 mb-1">Transaction / UTR Reference (Optional)</label>
                                <input type="text" id="payment_reference" name="payment_reference"
                                       value="{{ old('payment_reference', $registration?->payment_reference) }}"
                                       class="form-control">
                            </div>

                            <div>
                                <label for="payment_screenshot" class="block text-sm font-medium text-gray-700 mb-1">Upload Payment Screenshot</label>
                                <input type="file" id="payment_screenshot" name="payment_screenshot" accept="image/*" class="form-control">
                                @if($registration && $registration->payment_screenshot)
                                    <a href="{{ asset('storage/' . $registration->payment_screenshot) }}" target="_blank" class="inline-block mt-1.5 text-xs text-indigo-600 hover:underline">
                                        View Uploaded Screenshot
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <div class="mt-5">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes / Special Requests (Optional)</label>
                    <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes', $registration?->notes) }}</textarea>
                </div>

                @if($canEdit)
                    <div class="mt-6">
                        <button type="submit" class="px-6 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm">
                            {{ $registration ? 'Update Registration' : 'Submit Registration' }}
                        </button>
                    </div>
                @endif
            </fieldset>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const adultsInput = document.getElementById('adults_count');
    const childrenInput = document.getElementById('children_count');
    const jainInput = document.getElementById('jain_meals_count');
    const preSunsetInput = document.getElementById('pre_sunset_meals_count');
    const transportSelect = document.getElementById('transport_preference');
    const mmlpWrapper = document.getElementById('mmlp_count_wrapper');
    const mmlpInput = document.getElementById('mmlp_transport_count');
    const totalEl = document.getElementById('calc_total_members');
    const regularEl = document.getElementById('calc_regular_meals');
    const payableEl = document.getElementById('calc_payable');

    const isPaid = {{ $eventProgramme->is_paid ? 'true' : 'false' }};
    const fee = {{ (float) ($eventProgramme->registration_fee ?? 0) }};
    const feeType = '{{ $eventProgramme->fee_type }}';

    function recalculate() {
        const adults = Math.max(0, parseInt(adultsInput?.value || 0, 10));
        const children = Math.max(0, parseInt(childrenInput?.value || 0, 10));
        const total = adults + children;
        const jain = Math.max(0, parseInt(jainInput?.value || 0, 10));

        if (totalEl) totalEl.textContent = total;
        if (regularEl) regularEl.textContent = Math.max(0, total - jain);

        if (jainInput) jainInput.max = total;
        if (preSunsetInput) preSunsetInput.max = total;
        if (mmlpInput) mmlpInput.max = total;
        document.querySelectorAll('.meal-count-input').forEach(function (el) {
            el.max = total;
        });

        if (payableEl && isPaid) {
            const amount = feeType === 'per_person' ? (fee * total) : fee;
            payableEl.textContent = amount.toFixed(2);
        }

        if (mmlpWrapper && transportSelect) {
            mmlpWrapper.style.display = transportSelect.value === 'mmlp' ? '' : 'none';
        }
    }

    [adultsInput, childrenInput, jainInput, preSunsetInput, transportSelect].forEach(function (el) {
        if (el) el.addEventListener('input', recalculate);
        if (el) el.addEventListener('change', recalculate);
    });

    recalculate();
});
</script>
@endsection
