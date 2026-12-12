@php
    $editing = isset($eventProgramme);
    $isPaidOld = old('is_paid', $editing ? ($eventProgramme->is_paid ? '1' : '0') : '0');
    $transportOptionsOld = old('transport_options', $editing ? ($eventProgramme->transport_options ?? []) : []);
    $transportOptionsSeed = collect(is_array($transportOptionsOld) ? $transportOptionsOld : [])
        ->values()
        ->map(fn ($item) => [
            'key' => is_array($item) ? (string) ($item['key'] ?? '') : '',
            'label' => is_array($item) ? (string) ($item['label'] ?? '') : '',
            'mode' => (is_array($item) && ($item['mode'] ?? 'mmlp') === 'self') ? 'self' : 'mmlp',
            'details' => is_array($item) ? (string) ($item['details'] ?? '') : '',
        ])
        ->all();
@endphp

@if ($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 text-sm">
        <strong class="font-semibold">Please fix the following errors:</strong>
        <ul class="list-disc pl-5 mt-1 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="space-y-6" x-data='{
    isPaid: {{ $isPaidOld ? "true" : "false" }},
    preSunset: {{ old("pre_sunset_meal_available", $editing && $eventProgramme->pre_sunset_meal_available ? "true" : "false") }},
    transportOptions: @json($transportOptionsSeed),
    addTransportOption() {
        this.transportOptions.push({ key: "", label: "", mode: "mmlp", details: "" });
    },
    removeTransportOption(idx) {
        this.transportOptions.splice(idx, 1);
    }
}'>
    {{-- 1. Basic Programme Information --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b border-gray-100">1. Programme Details</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Programme Name <span class="text-red-500">*</span></label>
                <input type="text" id="name" name="name" required
                       value="{{ old('name', $editing ? $eventProgramme->name : '') }}"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="venue" class="block text-sm font-medium text-gray-700 mb-1">Venue <span class="text-red-500">*</span></label>
                <input type="text" id="venue" name="venue" required
                       value="{{ old('venue', $editing ? $eventProgramme->venue : '') }}"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="programme_date" class="block text-sm font-medium text-gray-700 mb-1">Programme Date <span class="text-red-500">*</span></label>
                <input type="date" id="programme_date" name="programme_date" required
                       value="{{ old('programme_date', $editing && $eventProgramme->programme_date ? $eventProgramme->programme_date->format('Y-m-d') : '') }}"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="last_confirmation_date" class="block text-sm font-medium text-gray-700 mb-1">Last Date for Confirmation <span class="text-red-500">*</span></label>
                <input type="date" id="last_confirmation_date" name="last_confirmation_date" required
                       value="{{ old('last_confirmation_date', $editing && $eventProgramme->last_confirmation_date ? $eventProgramme->last_confirmation_date->format('Y-m-d') : '') }}"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                <p class="text-xs text-gray-500 mt-1">Members can register or edit until this date. After this date, only Admin can modify.</p>
            </div>

            <div>
                <label for="arrival_at" class="block text-sm font-medium text-gray-700 mb-1">Arrival Date &amp; Time</label>
                <input type="datetime-local" id="arrival_at" name="arrival_at"
                       value="{{ old('arrival_at', $editing && $eventProgramme->arrival_at ? $eventProgramme->arrival_at->format('Y-m-d\TH:i') : '') }}"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="departure_at" class="block text-sm font-medium text-gray-700 mb-1">Departure Date &amp; Time</label>
                <input type="datetime-local" id="departure_at" name="departure_at"
                       value="{{ old('departure_at', $editing && $eventProgramme->departure_at ? $eventProgramme->departure_at->format('Y-m-d\TH:i') : '') }}"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status <span class="text-red-500">*</span></label>
                <select id="status" name="status" required
                        class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="active" {{ old('status', $editing ? $eventProgramme->status : 'active') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status', $editing ? $eventProgramme->status : 'active') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div>
                <label for="banner_image" class="block text-sm font-medium text-gray-700 mb-1">Programme Banner / Poster (Optional)</label>
                <input type="file" id="banner_image" name="banner_image" accept="image/*"
                       class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                @if($editing && $eventProgramme->banner_image)
                    <img src="{{ asset('storage/' . $eventProgramme->banner_image) }}" alt="Current banner" class="mt-2 h-20 rounded-lg border border-gray-200 object-cover">
                @endif
            </div>
        </div>

        <div class="mt-5">
            <label for="schedule" class="block text-sm font-medium text-gray-700 mb-1">Programme Schedule</label>
            <textarea id="schedule" name="schedule" rows="4"
                      placeholder="e.g.&#10;08:30 AM - Arrival & Welcome&#10;09:00 AM - Breakfast&#10;10:30 AM - Main Programme&#10;01:00 PM - Lunch"
                      class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">{{ old('schedule', $editing ? $eventProgramme->schedule : '') }}</textarea>
        </div>
    </div>

    {{-- 2. Food Arrangements --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b border-gray-100">2. Food Arrangements</h3>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-2">Meals Provided</label>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach(['has_breakfast' => 'Breakfast', 'has_lunch' => 'Lunch', 'has_dinner' => 'Dinner', 'has_snacks' => 'Snacks'] as $field => $label)
                    <label class="flex items-center space-x-2.5 p-3 rounded-lg border border-gray-200 hover:bg-gray-50 cursor-pointer">
                        <input type="checkbox" name="{{ $field }}" value="1"
                               {{ old($field, $editing ? $eventProgramme->{$field} : false) ? 'checked' : '' }}
                               class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                        <span class="text-sm font-medium text-gray-700">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <label class="flex items-center space-x-3 p-3.5 rounded-lg border border-purple-200 bg-purple-50/40 cursor-pointer">
                <input type="checkbox" name="jain_food_available" value="1"
                       {{ old('jain_food_available', $editing ? $eventProgramme->jain_food_available : false) ? 'checked' : '' }}
                       class="h-4 w-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500">
                <div>
                    <span class="text-sm font-semibold text-gray-800 block">Jain Food Available</span>
                    <span class="text-xs text-gray-500">Allow members to enter Jain meal requirements.</span>
                </div>
            </label>

            <label class="flex items-center space-x-3 p-3.5 rounded-lg border border-orange-200 bg-orange-50/40 cursor-pointer">
                <input type="checkbox" name="pre_sunset_meal_available" value="1" x-model="preSunset"
                       {{ old('pre_sunset_meal_available', $editing ? $eventProgramme->pre_sunset_meal_available : false) ? 'checked' : '' }}
                       class="h-4 w-4 text-orange-600 border-gray-300 rounded focus:ring-orange-500">
                <div>
                    <span class="text-sm font-semibold text-gray-800 block">Pre-Sunset Meal Arrangement</span>
                    <span class="text-xs text-gray-500">Allow members to specify pre-sunset meal count.</span>
                </div>
            </label>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div x-show="preSunset">
                <label for="pre_sunset_notes" class="block text-sm font-medium text-gray-700 mb-1">Pre-Sunset Meal Timing / Notes</label>
                <input type="text" id="pre_sunset_notes" name="pre_sunset_notes"
                       placeholder="e.g. Served between 5:30 PM and 6:15 PM"
                       value="{{ old('pre_sunset_notes', $editing ? $eventProgramme->pre_sunset_notes : '') }}"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div class="md:col-span-2">
                <label for="food_notes" class="block text-sm font-medium text-gray-700 mb-1">Additional Food Notes</label>
                <textarea id="food_notes" name="food_notes" rows="2"
                          placeholder="Optional menu or dietary notes"
                          class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">{{ old('food_notes', $editing ? $eventProgramme->food_notes : '') }}</textarea>
            </div>
        </div>
    </div>

    {{-- 3. Transport, Coordinator & Cancellation Policy --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b border-gray-100">3. Transport, Coordinator &amp; Policy</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="transport_mode" class="block text-sm font-medium text-gray-700 mb-1">Transport Arrangements <span class="text-red-500">*</span></label>
                <select id="transport_mode" name="transport_mode" required
                        class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                    @php $tMode = old('transport_mode', $editing ? $eventProgramme->transport_mode : 'both'); @endphp
                    <option value="both" {{ $tMode === 'both' ? 'selected' : '' }}>Provided by MMLP or Self-arranged by Members</option>
                    <option value="mmlp" {{ $tMode === 'mmlp' ? 'selected' : '' }}>Provided by MMLP</option>
                    <option value="self" {{ $tMode === 'self' ? 'selected' : '' }}>Self-arranged by Members Only</option>
                </select>
            </div>

            <div>
                <label for="transport_details" class="block text-sm font-medium text-gray-700 mb-1">Transport Details / Pickup Info</label>
                <input type="text" id="transport_details" name="transport_details"
                       placeholder="e.g. Bus departs from MMLP Bhavan at 7:00 AM"
                       value="{{ old('transport_details', $editing ? $eventProgramme->transport_details : '') }}"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div class="md:col-span-2 rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
                    <div>
                        <div class="text-sm font-semibold text-gray-800">Custom Transport Arrangements</div>
                        <p class="text-xs text-gray-500">Click "Add New" to add specific buses, routes, pickup points, or custom travel options shown in the API &amp; reports.</p>
                    </div>
                    <button type="button" @click="addTransportOption()"
                            class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm shrink-0">
                        + Add New
                    </button>
                </div>

                <template x-if="transportOptions.length === 0">
                    <div class="text-xs text-gray-500 italic">
                        No custom transport options added yet. Default options based on "Transport Arrangements" above will be used.
                    </div>
                </template>

                <div class="space-y-3" x-show="transportOptions.length > 0">
                    <template x-for="(opt, idx) in transportOptions" :key="idx">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-start bg-white p-3 rounded-lg border border-gray-200">
                            <input type="hidden" :name="`transport_options[${idx}][key]`" x-model="opt.key">
                            <div class="md:col-span-4">
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">Transport Option Name</label>
                                <input type="text" :name="`transport_options[${idx}][label]`" x-model="opt.label"
                                       placeholder="e.g. AC Bus - Dadar (7:00 AM)"
                                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">Type</label>
                                <select :name="`transport_options[${idx}][mode]`" x-model="opt.mode"
                                        class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="mmlp">MMLP Provided</option>
                                    <option value="self">Self-arranged</option>
                                </select>
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-[11px] font-medium text-gray-600 mb-1">Pickup / Route Details (Optional)</label>
                                <input type="text" :name="`transport_options[${idx}][details]`" x-model="opt.details"
                                       placeholder="e.g. Outside Dadar TT Circle"
                                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                            </div>
                            <div class="md:col-span-1 flex md:justify-end pt-5">
                                <button type="button" @click="removeTransportOption(idx)"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100">
                                    Remove
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div>
                <label for="coordinator_name" class="block text-sm font-medium text-gray-700 mb-1">Programme Coordinator Name <span class="text-red-500">*</span></label>
                <input type="text" id="coordinator_name" name="coordinator_name" required
                       value="{{ old('coordinator_name', $editing ? $eventProgramme->coordinator_name : '') }}"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="coordinator_contact" class="block text-sm font-medium text-gray-700 mb-1">Coordinator Contact Number <span class="text-red-500">*</span></label>
                <input type="text" id="coordinator_contact" name="coordinator_contact" required
                       value="{{ old('coordinator_contact', $editing ? $eventProgramme->coordinator_contact : '') }}"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div class="md:col-span-2">
                <label for="cancellation_policy" class="block text-sm font-medium text-gray-700 mb-1">Cancellation &amp; Refund Policy</label>
                <textarea id="cancellation_policy" name="cancellation_policy" rows="3"
                          placeholder="Describe cancellation terms and refund eligibility..."
                          class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">{{ old('cancellation_policy', $editing ? $eventProgramme->cancellation_policy : '') }}</textarea>
            </div>
        </div>
    </div>

    {{-- 4. Payment Configuration --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-4 pb-2 border-b border-gray-100">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">4. Payment Settings</h3>
                <p class="text-xs text-gray-500">Configure whether this programme requires payment &amp; screenshot upload.</p>
            </div>
            <label class="inline-flex items-center space-x-2 cursor-pointer">
                <input type="hidden" name="is_paid" value="0">
                <input type="checkbox" name="is_paid" value="1" x-model="isPaid"
                       {{ $isPaidOld ? 'checked' : '' }}
                       class="h-5 w-5 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                <span class="text-sm font-semibold text-gray-800">Paid Programme</span>
            </label>
        </div>

        <div x-show="isPaid" class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="registration_fee" class="block text-sm font-medium text-gray-700 mb-1">Registration Fee (₹)</label>
                <input type="number" step="0.01" min="0" id="registration_fee" name="registration_fee"
                       value="{{ old('registration_fee', $editing ? $eventProgramme->registration_fee : '') }}"
                       class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="fee_type" class="block text-sm font-medium text-gray-700 mb-1">Fee Calculation Type</label>
                @php $feeType = old('fee_type', $editing ? $eventProgramme->fee_type : 'per_family'); @endphp
                <select id="fee_type" name="fee_type"
                        class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="per_family" {{ $feeType === 'per_family' ? 'selected' : '' }}>Per Family (Flat)</option>
                    <option value="per_person" {{ $feeType === 'per_person' ? 'selected' : '' }}>Per Person (Adults + Children)</option>
                </select>
            </div>

            <div>
                <label for="payment_instructions" class="block text-sm font-medium text-gray-700 mb-1">Payment Instructions (UPI / Bank Details)</label>
                <textarea id="payment_instructions" name="payment_instructions" rows="3"
                          placeholder="UPI ID, Account Number, IFSC, etc."
                          class="w-full px-3.5 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">{{ old('payment_instructions', $editing ? $eventProgramme->payment_instructions : '') }}</textarea>
            </div>

            <div>
                <label for="payment_qr_image" class="block text-sm font-medium text-gray-700 mb-1">Payment QR Code Image (Optional)</label>
                <input type="file" id="payment_qr_image" name="payment_qr_image" accept="image/*"
                       class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                @if($editing && $eventProgramme->payment_qr_image)
                    <img src="{{ asset('storage/' . $eventProgramme->payment_qr_image) }}" alt="Payment QR" class="mt-2 h-24 rounded-lg border border-gray-200 object-contain">
                @endif
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit"
                class="inline-flex items-center px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
            {{ $editing ? 'Update Programme' : 'Create Programme' }}
        </button>
        <a href="{{ route('admin.event-programmes.index') }}"
           class="inline-flex items-center px-5 py-2.5 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 transition">
            Cancel
        </a>
    </div>
</div>
