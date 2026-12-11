@extends('admin.layout.app')

@section('title', 'Edit Member Registration')

@section('content')
<div class="p-4 md:p-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 tracking-tight">Edit Registration: {{ $registration->customer->name }}</h2>
            <p class="text-sm text-gray-500 mt-1">
                Programme: <strong>{{ $eventProgramme->name }}</strong> • Mobile: {{ $registration->customer->mobile }}
            </p>
        </div>
        <a href="{{ route('admin.event-programmes.registrations', $eventProgramme->id) }}"
           class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50">
            Back to Registrations
        </a>
    </div>

    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-5 text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.event-programmes.registrations.update', [$eventProgramme->id, $registration->id]) }}"
          method="POST"
          enctype="multipart/form-data"
          class="bg-white rounded-xl shadow-sm border border-gray-200 p-6"
          x-data="{
              adults: {{ (int) old('adults_count', $registration->adults_count) }},
              children: {{ (int) old('children_count', $registration->children_count) }},
              jain: {{ (int) old('jain_meals_count', $registration->jain_meals_count) }},
              preSunset: {{ (int) old('pre_sunset_meals_count', $registration->pre_sunset_meals_count) }},
              transport: '{{ old('transport_preference', $registration->transport_preference) }}',
              mmlpCount: {{ (int) old('mmlp_transport_count', $registration->mmlp_transport_count ?: $registration->total_members) }},
              fee: {{ (float) ($eventProgramme->registration_fee ?? 0) }},
              feeType: '{{ $eventProgramme->fee_type }}',
              isPaid: {{ $eventProgramme->is_paid ? 'true' : 'false' }},
              get total() { return (parseInt(this.adults) || 0) + (parseInt(this.children) || 0); },
              get regular() { return Math.max(0, this.total - (parseInt(this.jain) || 0)); },
              get expectedFee() {
                  if (!this.isPaid) return 0;
                  return this.feeType === 'per_person' ? (this.fee * this.total).toFixed(2) : this.fee.toFixed(2);
              }
          }">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Registration Status</label>
                <select name="status" class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
                    <option value="confirmed" {{ old('status', $registration->status) === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                    <option value="cancelled" {{ old('status', $registration->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div class="flex items-end">
                <div class="w-full px-4 py-2.5 rounded-lg bg-indigo-50 border border-indigo-200 text-sm text-indigo-800">
                    Total Family Members Attending: <strong class="text-lg" x-text="total"></strong>
                </div>
            </div>

            <div>
                <label for="adults_count" class="block text-sm font-medium text-gray-700 mb-1">Adults Count <span class="text-red-500">*</span></label>
                <input type="number" id="adults_count" name="adults_count" min="0" x-model.number="adults" required
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
            </div>

            <div>
                <label for="children_count" class="block text-sm font-medium text-gray-700 mb-1">Children Count <span class="text-red-500">*</span></label>
                <input type="number" id="children_count" name="children_count" min="0" x-model.number="children" required
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
            </div>

            @if($eventProgramme->jain_food_available)
                <div>
                    <label for="jain_meals_count" class="block text-sm font-medium text-gray-700 mb-1">Jain Meals Required</label>
                    <input type="number" id="jain_meals_count" name="jain_meals_count" min="0" :max="total" x-model.number="jain"
                           class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
                    <p class="text-xs text-gray-500 mt-1">Auto-computed Regular Meals: <strong x-text="regular"></strong></p>
                </div>
            @endif

            @if($eventProgramme->pre_sunset_meal_available)
                <div>
                    <label for="pre_sunset_meals_count" class="block text-sm font-medium text-gray-700 mb-1">Pre-Sunset Meals Required</label>
                    <input type="number" id="pre_sunset_meals_count" name="pre_sunset_meals_count" min="0" :max="total" x-model.number="preSunset"
                           class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
                </div>
            @endif

            @if($eventProgramme->has_breakfast)
                <div>
                    <label for="breakfast_count" class="block text-sm font-medium text-gray-700 mb-1">Breakfast Attending Count</label>
                    <input type="number" id="breakfast_count" name="breakfast_count" min="0" :max="total"
                           value="{{ (int) old('breakfast_count', $registration->breakfast_count) }}"
                           class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
                </div>
            @endif

            @if($eventProgramme->has_lunch)
                <div>
                    <label for="lunch_count" class="block text-sm font-medium text-gray-700 mb-1">Lunch Attending Count</label>
                    <input type="number" id="lunch_count" name="lunch_count" min="0" :max="total"
                           value="{{ (int) old('lunch_count', $registration->lunch_count) }}"
                           class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
                </div>
            @endif

            @if($eventProgramme->has_snacks)
                <div>
                    <label for="snacks_count" class="block text-sm font-medium text-gray-700 mb-1">Snacks Attending Count</label>
                    <input type="number" id="snacks_count" name="snacks_count" min="0" :max="total"
                           value="{{ (int) old('snacks_count', $registration->snacks_count) }}"
                           class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
                </div>
            @endif

            @if($eventProgramme->has_dinner)
                <div>
                    <label for="dinner_count" class="block text-sm font-medium text-gray-700 mb-1">Dinner Attending Count</label>
                    <input type="number" id="dinner_count" name="dinner_count" min="0" :max="total"
                           value="{{ (int) old('dinner_count', $registration->dinner_count) }}"
                           class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
                </div>
            @endif

            <div>
                <label for="transport_preference" class="block text-sm font-medium text-gray-700 mb-1">Transport Preference</label>
                <select id="transport_preference" name="transport_preference" x-model="transport"
                        class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
                    @if($eventProgramme->transport_mode !== 'self')
                        <option value="mmlp">MMLP Provided Transport</option>
                    @endif
                    <option value="self">Own Arrangement</option>
                </select>
            </div>

            <div x-show="transport === 'mmlp'">
                <label for="mmlp_transport_count" class="block text-sm font-medium text-gray-700 mb-1">Members Requiring MMLP Transport</label>
                <input type="number" id="mmlp_transport_count" name="mmlp_transport_count" min="1" :max="total" x-model.number="mmlpCount"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
            </div>
        </div>

        @if($eventProgramme->is_paid)
            <div class="mt-6 pt-5 border-t border-gray-200 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                    @php $payStatus = old('payment_status', $registration->payment_status); @endphp
                    <select id="payment_status" name="payment_status" class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
                        <option value="pending" {{ $payStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="submitted" {{ $payStatus === 'submitted' ? 'selected' : '' }}>Submitted (Awaiting Verification)</option>
                        <option value="paid" {{ $payStatus === 'paid' ? 'selected' : '' }}>Paid (Verified)</option>
                        <option value="rejected" {{ $payStatus === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Calculated Expected Amount: ₹<strong x-text="expectedFee"></strong></p>
                </div>

                <div>
                    <label for="payment_reference" class="block text-sm font-medium text-gray-700 mb-1">Transaction / UTR Reference</label>
                    <input type="text" id="payment_reference" name="payment_reference"
                           value="{{ old('payment_reference', $registration->payment_reference) }}"
                           class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
                </div>

                <div>
                    <label for="payment_remark" class="block text-sm font-medium text-gray-700 mb-1">Payment Remark</label>
                    <input type="text" id="payment_remark" name="payment_remark"
                           value="{{ old('payment_remark', $registration->payment_remark) }}"
                           class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">
                </div>

                <div>
                    <label for="payment_screenshot" class="block text-sm font-medium text-gray-700 mb-1">Replace Payment Screenshot</label>
                    <input type="file" id="payment_screenshot" name="payment_screenshot" accept="image/*" class="w-full text-sm text-gray-500">
                    @if($registration->payment_screenshot)
                        <a href="{{ asset('storage/' . $registration->payment_screenshot) }}" target="_blank" class="inline-block mt-2 text-xs text-indigo-600 hover:underline">
                            View Current Screenshot
                        </a>
                    @endif
                </div>
            </div>
        @endif

        <div class="mt-5">
            <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
            <textarea id="notes" name="notes" rows="2" class="w-full px-3.5 py-2 border border-gray-300 rounded-lg">{{ old('notes', $registration->notes) }}</textarea>
        </div>

        <div class="mt-6 flex gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700">
                Save Changes
            </button>
            <a href="{{ route('admin.event-programmes.registrations', $eventProgramme->id) }}"
               class="px-5 py-2.5 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection
